<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;

class EtaService
{
    /**
     * Evaluate ETA and calculate delay duration, severity and reason.
     * Business rules:
     * - Compare estimated arrival with expected arrival.
     * - If estimated_arrival > expected_arrival -> is_delayed = true.
     * - Delay threshold rules (Slide 08 & 23):
     *   - 0 < delay <= 6 hours: LOW
     *   - 6 < delay <= 24 hours: MEDIUM
     *   - > 24 hours: HIGH
     */
    public function evaluateDelay(Shipment $shipment, ?Carbon $newEstimatedArrival = null, ?string $reason = null): array
    {
        $estimatedArrival = $newEstimatedArrival ?? ($shipment->estimated_arrival ? Carbon::parse($shipment->estimated_arrival) : Carbon::parse($shipment->expected_arrival));
        $expectedArrival = Carbon::parse($shipment->expected_arrival);

        $lowThresholdHours = config('services.cargotrace.threshold_low', env('CARGOTRACE_DELAY_THRESHOLD_LOW', 6));
        $mediumThresholdHours = config('services.cargotrace.threshold_medium', env('CARGOTRACE_DELAY_THRESHOLD_MEDIUM', 12));
        $highThresholdHours = config('services.cargotrace.threshold_high', env('CARGOTRACE_DELAY_THRESHOLD_HIGH', 24));

        if ($estimatedArrival->greaterThan($expectedArrival)) {
            $delayMinutes = $expectedArrival->diffInMinutes($estimatedArrival, false);
            $delayHours = $delayMinutes / 60;

            $severity = 'LOW';
            if ($delayHours > $highThresholdHours) {
                $severity = 'HIGH';
            } elseif ($delayHours > $lowThresholdHours) {
                $severity = 'MEDIUM';
            }

            $delayReason = $reason ?: "ETA is delayed by " . round($delayHours, 1) . " hours beyond expected arrival schedule.";

            return [
                'is_delayed' => true,
                'delay_minutes' => $delayMinutes,
                'delay_severity' => $severity,
                'delay_reason' => $delayReason,
                'estimated_arrival' => $estimatedArrival,
            ];
        }

        return [
            'is_delayed' => false,
            'delay_minutes' => 0,
            'delay_severity' => 'NONE',
            'delay_reason' => null,
            'estimated_arrival' => $estimatedArrival,
        ];
    }
}
