<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\ExceptionService;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    protected ShipmentService $shipmentService;
    protected TrackingService $trackingService;
    protected ExceptionService $exceptionService;
    protected WeatherService $weatherService;

    public function __construct(
        ShipmentService $shipmentService,
        TrackingService $trackingService,
        ExceptionService $exceptionService,
        WeatherService $weatherService
    ) {
        $this->shipmentService = $shipmentService;
        $this->trackingService = $trackingService;
        $this->exceptionService = $exceptionService;
        $this->weatherService = $weatherService;
    }

    /**
     * Display a listing of shipments with search, filtering, and server-side pagination (Slide 10)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Shipment::with(['carrier', 'origin', 'destination', 'customer', 'openExceptions']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // Search & filter
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('shipment_number', 'like', "%{$q}%")
                    ->orWhere('cargo_type', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->carrier_id);
        }

        if ($request->filled('origin_id')) {
            $query->where('origin_id', $request->origin_id);
        }

        if ($request->filled('destination_id')) {
            $query->where('destination_id', $request->destination_id);
        }

        if ($request->filled('delayed')) {
            if ($request->delayed === 'yes') {
                $query->where('is_delayed', true);
            } elseif ($request->delayed === 'no') {
                $query->where('is_delayed', false);
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expected_departure', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expected_departure', '<=', $request->date_to);
        }

        $sortField = $request->get('sort', 'created_at');
        $sortOrder = $request->get('order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        $shipments = $query->paginate(10)->withQueryString();

        $carriers = Carrier::where('is_active', true)->get();
        $locations = Location::all();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    /**
     * Show shipment creation form
     */
    public function create()
    {
        $this->authorize('create', Shipment::class);

        $customers = User::where('role', 'customer')->get();
        $carriers = Carrier::where('is_active', true)->get();
        $locations = Location::all();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    /**
     * Store new shipment
     */
    public function store(Request $request)
    {
        $this->authorize('create', Shipment::class);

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
        ]);

        $shipment = $this->shipmentService->createShipment($validated);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    /**
     * Show single shipment with Leaflet Map, Timeline, Weather, and Exceptions (Slide 07, 08, 09)
     */
    public function show(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'carrier',
            'origin',
            'destination',
            'currentLocation',
            'customer',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        // Get weather at current or origin location
        $lat = $shipment->current_latitude ?? $shipment->origin->latitude;
        $lng = $shipment->current_longitude ?? $shipment->origin->longitude;
        $weather = $this->weatherService->getWeather((float) $lat, (float) $lng);

        $locations = Location::all();

        return view('shipments.show', compact('shipment', 'weather', 'locations'));
    }

    /**
     * Add tracking event via Web Form
     */
    public function addTracking(Request $request, Shipment $shipment)
    {
        $this->authorize('manageTracking', $shipment);

        $validated = $request->validate([
            'event_type' => 'required|string',
            'event_time' => 'required|date',
            'location_id' => 'nullable|exists:locations,id',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'description' => 'required|string',
            'new_estimated_arrival' => 'nullable|date',
            'delay_reason' => 'nullable|string',
        ]);

        $this->trackingService->addTrackingEvent($shipment, $validated);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', 'Tracking event logged successfully.');
    }

    /**
     * Update shipment status via Web Form
     */
    public function updateStatus(Request $request, Shipment $shipment)
    {
        $this->authorize('update', $shipment);

        $validated = $request->validate([
            'status' => 'required|string',
            'notes' => 'nullable|string',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        try {
            $this->shipmentService->updateStatus($shipment, $validated['status'], $validated['notes'] ?? null, $validated['location_id'] ?? null);
            return redirect()->route('shipments.show', $shipment->id)
                ->with('success', "Status updated to {$validated['status']}.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', $e->getMessage());
        }
    }

    /**
     * Raise exception via Web Form
     */
    public function addException(Request $request, Shipment $shipment)
    {
        $this->authorize('manageTracking', $shipment);

        $validated = $request->validate([
            'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity' => 'required|in:LOW,MEDIUM,HIGH,CRITICAL',
            'description' => 'required|string',
        ]);

        $this->exceptionService->raiseException($shipment, $validated);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('warning', "Exception [{$validated['type']}] logged on shipment.");
    }

    /**
     * Resolve exception via Web Form
     */
    public function resolveException(Request $request, Shipment $shipment, $exceptionId)
    {
        $this->authorize('manageTracking', $shipment);

        $validated = $request->validate([
            'resolution_notes' => 'required|string',
        ]);

        $exception = $shipment->exceptions()->findOrFail($exceptionId);
        $this->exceptionService->resolveException($exception, $validated['resolution_notes']);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Exception resolved successfully.");
    }
}
