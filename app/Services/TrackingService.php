<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\Location;
use App\Services\AuditService;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    protected EtaService $etaService;

    public function __construct(EtaService $etaService)
    {
        $this->etaService = $etaService;
    }

    public function addTrackingEvent(Shipment $shipment, array $data): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data) {
            $eventTime = Carbon::parse($data['event_time'] ?? now());

            // Validate chronological order: new event should not precede creation time
            if ($eventTime->lessThan($shipment->created_at->subMinutes(5))) {
                throw ValidationException::withMessages([
                    'event_time' => ['Tracking event time cannot precede shipment creation.'],
                ]);
            }

            // Location coordinates
            $latitude = $data['latitude'] ?? null;
            $longitude = $data['longitude'] ?? null;
            $locationName = $data['location_name'] ?? null;

            if (!empty($data['location_id'])) {
                $loc = Location::find($data['location_id']);
                if ($loc) {
                    $latitude = $latitude ?? $loc->latitude;
                    $longitude = $longitude ?? $loc->longitude;
                    $locationName = $locationName ?? $loc->name;
                }
            }

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $data['event_type'] ?? 'IN_TRANSIT',
                'status_code' => $data['status_code'] ?? ($data['event_type'] ?? 'IN_TRANSIT'),
                'event_time' => $eventTime,
                'location_id' => $data['location_id'] ?? null,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description'],
                'is_exception' => $data['is_exception'] ?? false,
                'created_by' => auth()->id(),
            ]);

            // Update shipment's current location & coordinates
            if ($latitude !== null && $longitude !== null) {
                $shipment->current_latitude = $latitude;
                $shipment->current_longitude = $longitude;
                if (!empty($data['location_id'])) {
                    $shipment->current_location_id = $data['location_id'];
                }
                $shipment->save();
            }

            // If new estimated arrival is passed with tracking event
            if (!empty($data['new_estimated_arrival'])) {
                $newEta = Carbon::parse($data['new_estimated_arrival']);
                $eval = $this->etaService->evaluateDelay($shipment, $newEta, $data['delay_reason'] ?? null);
                
                $shipment->estimated_arrival = $newEta;
                $shipment->is_delayed = $eval['is_delayed'];
                $shipment->delay_minutes = $eval['delay_minutes'];
                $shipment->delay_severity = $eval['delay_severity'];
                $shipment->delay_reason = $eval['delay_reason'];
                $shipment->save();
            }

            AuditService::log('CREATE', 'TrackingEvent', $event->id, null, $event->toArray());

            return $event;
        });
    }
}
