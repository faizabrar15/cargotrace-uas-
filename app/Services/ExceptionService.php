<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\Notification;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function raiseException(Shipment $shipment, array $data): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data) {
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $data['type'], // CUSTOMS_HOLD, WEATHER_DELAY, etc.
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'description' => $data['description'],
                'detected_at' => $data['detected_at'] ?? now(),
                'reported_by' => auth()->id(),
            ]);

            // Add an exception tracking event automatically
            $shipment->trackingEvents()->create([
                'event_type' => 'EXCEPTION',
                'status_code' => $data['type'],
                'event_time' => $data['detected_at'] ?? now(),
                'location_id' => $shipment->current_location_id,
                'location_name' => optional($shipment->currentLocation)->name,
                'latitude' => $shipment->current_latitude,
                'longitude' => $shipment->current_longitude,
                'description' => "EXCEPTION RAISED [{$data['type']}]: " . $data['description'],
                'is_exception' => true,
                'created_by' => auth()->id(),
            ]);

            // In-app alert notification
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Shipment Exception: {$data['type']}",
                'message' => "An operational exception ({$data['type']}) was raised for shipment {$shipment->shipment_number}.",
                'type' => 'danger',
            ]);

            AuditService::log('EXCEPTION_RAISED', 'ShipmentException', $exception->id, null, $exception->toArray());

            return $exception;
        });
    }

    public function resolveException(ShipmentException $exception, string $resolutionNotes): ShipmentException
    {
        return DB::transaction(function () use ($exception, $resolutionNotes) {
            $old = $exception->toArray();
            $exception->status = 'RESOLVED';
            $exception->resolved_at = now();
            $exception->resolution_notes = $resolutionNotes;
            $exception->resolved_by = auth()->id();
            $exception->save();

            $shipment = $exception->shipment;

            // Add tracking event for resolution
            $shipment->trackingEvents()->create([
                'event_type' => 'IN_TRANSIT',
                'status_code' => 'EXCEPTION_RESOLVED',
                'event_time' => now(),
                'location_id' => $shipment->current_location_id,
                'location_name' => optional($shipment->currentLocation)->name,
                'latitude' => $shipment->current_latitude,
                'longitude' => $shipment->current_longitude,
                'description' => "EXCEPTION RESOLVED [{$exception->type}]: {$resolutionNotes}",
                'is_exception' => false,
                'created_by' => auth()->id(),
            ]);

            // Notify customer
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Shipment Exception Resolved: {$exception->type}",
                'message' => "The exception on {$shipment->shipment_number} has been resolved: {$resolutionNotes}",
                'type' => 'success',
            ]);

            AuditService::log('EXCEPTION_RESOLVED', 'ShipmentException', $exception->id, $old, $exception->toArray());

            return $exception;
        });
    }
}
