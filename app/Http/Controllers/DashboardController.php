<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\Carrier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display live operational metrics dashboard (Slide 10)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $shipmentQuery = Shipment::query();
        $exceptionQuery = ShipmentException::query();

        if ($user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
            $exceptionQuery->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }

        // Metrics (calculated dynamically from database, never static)
        $totalShipments = (clone $shipmentQuery)->count();
        $inTransitShipments = (clone $shipmentQuery)->where('status', 'IN_TRANSIT')->count();
        $deliveredShipments = (clone $shipmentQuery)->where('status', 'DELIVERED')->count();
        $delayedShipments = (clone $shipmentQuery)->where('is_delayed', true)->count();
        $openExceptions = (clone $exceptionQuery)->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        // Delay & Exception Rates
        $delayRate = $totalShipments > 0 ? round(($delayedShipments / $totalShipments) * 100, 1) : 0;
        $onTimeRate = $totalShipments > 0 ? round((($totalShipments - $delayedShipments) / $totalShipments) * 100, 1) : 100;

        // Shipments by Status (Chart data)
        $statusCounts = (clone $shipmentQuery)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // Shipments by Carrier (Chart data)
        $carrierCounts = (clone $shipmentQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name', DB::raw('count(shipments.id) as total'))
            ->groupBy('carriers.name')
            ->pluck('total', 'carriers.name')
            ->toArray();

        // Recent shipments
        $recentShipments = (clone $shipmentQuery)
            ->with(['carrier', 'origin', 'destination', 'customer'])
            ->orderBy('created_at', 'desc')
            ->limit(7)
            ->get();

        // Recent active exceptions
        $recentExceptions = (clone $exceptionQuery)
            ->with(['shipment', 'reporter'])
            ->whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->orderBy('detected_at', 'desc')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact(
            'totalShipments',
            'inTransitShipments',
            'deliveredShipments',
            'delayedShipments',
            'openExceptions',
            'delayRate',
            'onTimeRate',
            'statusCounts',
            'carrierCounts',
            'recentShipments',
            'recentExceptions'
        ));
    }
}
