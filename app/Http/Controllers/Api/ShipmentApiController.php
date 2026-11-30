<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentApiController extends Controller
{
    protected ShipmentService $shipmentService;
    protected TrackingService $trackingService;

    public function __construct(ShipmentService $shipmentService, TrackingService $trackingService)
    {
        $this->shipmentService = $shipmentService;
        $this->trackingService = $trackingService;
    }

    /**
     * GET /api/shipments
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Shipment::with(['carrier', 'origin', 'destination', 'currentLocation', 'customer', 'openExceptions']);

        // Role authorization check (Slide 05 & 13)
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // Filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->carrier_id);
        }

        if ($request->filled('is_delayed')) {
            $query->where('is_delayed', filter_var($request->is_delayed, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('origin_id')) {
            $query->where('origin_id', $request->origin_id);
        }

        if ($request->filled('destination_id')) {
            $query->where('destination_id', $request->destination_id);
        }

        // Date range
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('expected_departure', [$request->start_date, $request->end_date]);
        }

        $sort = $request->get('sort', 'created_at');
        $direction = $request->get('direction', 'desc');
        $query->orderBy($sort, $direction);

        $perPage = (int) $request->get('per_page', 15);
        $shipments = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $shipments,
        ], 200);
    }

    /**
     * POST /api/shipments
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized. Customers cannot create shipments directly.'], 403);
        }

        $validated = $request->validate([
            'shipment_number' => 'nullable|string|unique:shipments,shipment_number',
            'customer_id' => 'required|exists:users,id',
            'carrier_id' => 'required|exists:carriers,id',
            'origin_id' => 'required|exists:locations,id',
            'destination_id' => 'required|exists:locations,id|different:origin_id',
            'cargo_type' => 'required|string|max:100',
            'weight_kg' => 'required|numeric|min:0.01',
            'volume_cbm' => 'nullable|numeric|min:0',
            'expected_departure' => 'required|date',
            'expected_arrival' => 'required|date|after:expected_departure',
            'estimated_arrival' => 'nullable|date',
            'notes' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*.item_name' => 'required_with:items|string',
            'items.*.weight_kg' => 'required_with:items|numeric|min:0.01',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.declared_value' => 'nullable|numeric|min:0',
        ]);

        $shipment = $this->shipmentService->createShipment($validated, $validated['items'] ?? []);

        return response()->json([
            'status' => 'success',
            'message' => 'Shipment created successfully.',
            'data' => $shipment->load(['carrier', 'origin', 'destination', 'items', 'trackingEvents']),
        ], 201);
    }

    /**
     * GET /api/shipments/{id}
     */
    public function show(Request $request, $id)
    {
        $shipment = Shipment::with([
            'carrier',
            'origin',
            'destination',
            'currentLocation',
            'customer',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver'
        ])->findOrFail($id);

        $user = $request->user();
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized access to this shipment.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $shipment,
        ], 200);
    }

    /**
     * PUT/PATCH /api/shipments/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'status' => 'nullable|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,OUT_FOR_DELIVERY,DELIVERED,CANCELLED',
            'cargo_type' => 'nullable|string',
            'weight_kg' => 'nullable|numeric',
            'volume_cbm' => 'nullable|numeric',
            'carrier_id' => 'nullable|exists:carriers,id',
            'notes' => 'nullable|string',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        if (!empty($validated['status']) && $validated['status'] !== $shipment->status) {
            $this->shipmentService->updateStatus($shipment, $validated['status'], $validated['notes'] ?? null, $validated['location_id'] ?? null);
            unset($validated['status']);
        }

        $shipment->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Shipment updated successfully.',
            'data' => $shipment->fresh(['carrier', 'origin', 'destination']),
        ], 200);
    }

    /**
     * DELETE /api/shipments/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only admins can delete shipments.'], 403);
        }

        $shipment = Shipment::findOrFail($id);
        $shipment->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }

    /**
     * GET /api/shipments/{id}/tracking
     */
    public function tracking(Request $request, $id)
    {
        $shipment = Shipment::findOrFail($id);
        $user = $request->user();

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        $events = $shipment->trackingEvents()->with('location')->get();

        return response()->json([
            'status' => 'success',
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->status,
            'is_delayed' => $shipment->is_delayed,
            'delay_severity' => $shipment->delay_severity,
            'data' => $events,
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/tracking
     */
    public function storeTracking(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'event_type' => 'required|string',
            'status_code' => 'nullable|string',
            'event_time' => 'required|date',
            'location_id' => 'nullable|exists:locations,id',
            'location_name' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'description' => 'required|string',
            'is_exception' => 'nullable|boolean',
            'new_estimated_arrival' => 'nullable|date',
            'delay_reason' => 'nullable|string',
        ]);

        $event = $this->trackingService->addTrackingEvent($shipment, $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Tracking event added successfully.',
            'data' => $event->load('location'),
        ], 201);
    }
}
