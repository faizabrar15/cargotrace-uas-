<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\Notification;
use App\Models\ShipmentItem;
use App\Services\AuditService;
use App\Services\EtaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class ShipmentService
{
    protected EtaService $etaService;

    // Strict status transition rules (Slide 06)
    // CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> OUT_FOR_DELIVERY -> DELIVERED
    // CANCELLED can occur before DELIVERED. Terminal status (DELIVERED, CANCELLED) cannot transition back.
    protected array $validTransitions = [
        'CREATED' => ['BOOKED', 'CANCELLED'],
        'BOOKED' => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP' => ['IN_TRANSIT', 'CANCELLED'],
        'IN_TRANSIT' => ['OUT_FOR_DELIVERY', 'DELIVERED', 'CANCELLED'],
        'OUT_FOR_DELIVERY' => ['DELIVERED', 'IN_TRANSIT', 'CANCELLED'],
        'DELIVERED' => [], // Terminal status
        'CANCELLED' => [], // Terminal status
    ];

    public function __construct(EtaService $etaService)
    {
        $this->etaService = $etaService;
    }

    public function validateStatusTransition(string $currentStatus, string $newStatus): bool
    {
        if ($currentStatus === $newStatus) {
            return true;
        }

        $allowed = $this->validTransitions[$currentStatus] ?? [];
        return in_array($newStatus, $allowed, true);
    }

    public function createShipment(array $data, array $items = []): Shipment
    {
        return DB::transaction(function () use ($data, $items) {
            if (empty($data['shipment_number'])) {
                $data['shipment_number'] = 'CT-' . strtoupper(uniqid());
            }

            if (empty($data['status'])) {
                $data['status'] = 'CREATED';
            }

            if (!empty($data['estimated_arrival'])) {
                $etaEval = $this->etaService->evaluateDelay(
                    new Shipment([
                        'expected_arrival' => $data['expected_arrival'],
                        'estimated_arrival' => $data['estimated_arrival'],
                    ]),
                    Carbon::parse($data['estimated_arrival'])
                );
                $data['is_delayed'] = $etaEval['is_delayed'];
                $data['delay_minutes'] = $etaEval['delay_minutes'];
                $data['delay_severity'] = $etaEval['delay_severity'];
                $data['delay_reason'] = $etaEval['delay_reason'];
            } else {
                $data['estimated_arrival'] = $data['expected_arrival'];
            }

            $shipment = Shipment::create($data);

            if (!empty($items)) {
                foreach ($items as $item) {
                    $item['shipment_id'] = $shipment->id;
                    ShipmentItem::create($item);
                }
            }

            // Create tracking event for creation
            $shipment->trackingEvents()->create([
                'event_type' => 'CREATED',
                'status_code' => 'CREATED',
                'event_time' => now(),
                'location_id' => $shipment->origin_id,
                'location_name' => optional($shipment->origin)->name,
                'latitude' => optional($shipment->origin)->latitude,
                'longitude' => optional($shipment->origin)->longitude,
                'description' => 'Shipment created in system with initial status CREATED.',
                'is_exception' => false,
                'created_by' => auth()->id(),
            ]);

            // Notify customer
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => 'Shipment Booked: ' . $shipment->shipment_number,
                'message' => 'Your shipment ' . $shipment->shipment_number . ' has been registered.',
                'type' => 'info',
            ]);

            AuditService::log('CREATE', 'Shipment', $shipment->id, null, $shipment->toArray());

            return $shipment;
        });
    }

    public function updateStatus(Shipment $shipment, string $newStatus, ?string $notes = null, ?int $locationId = null): Shipment
    {
        if (!$this->validateStatusTransition($shipment->status, $newStatus)) {
            throw ValidationException::withMessages([
                'status' => ["Invalid status transition from '{$shipment->status}' to '{$newStatus}'."],
            ]);
        }

        $oldStatus = $shipment->status;
        $shipment->status = $newStatus;

        if ($newStatus === 'PICKED_UP' && !$shipment->actual_departure) {
            $shipment->actual_departure = now();
        }

        if ($newStatus === 'DELIVERED') {
            $shipment->actual_arrival = now();
        }

        if ($locationId) {
            $shipment->current_location_id = $locationId;
        }

        $shipment->save();

        AuditService::log('STATUS_CHANGE', 'Shipment', $shipment->id, ['status' => $oldStatus], ['status' => $newStatus, 'notes' => $notes]);

        // In-app notification
        Notification::create([
            'user_id' => $shipment->customer_id,
            'shipment_id' => $shipment->id,
            'title' => "Shipment Status Updated: {$newStatus}",
            'message' => "Shipment {$shipment->shipment_number} status changed to {$newStatus}.",
            'type' => $newStatus === 'DELIVERED' ? 'success' : 'info',
        ]);

        return $shipment;
    }
}
