<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;

class ResourceApiController extends Controller
{
    protected ExceptionService $exceptionService;

    public function __construct(ExceptionService $exceptionService)
    {
        $this->exceptionService = $exceptionService;
    }

    /**
     * GET /api/carriers
     */
    public function getCarriers()
    {
        return response()->json([
            'status' => 'success',
            'data' => Carrier::where('is_active', true)->get(),
        ], 200);
    }

    /**
     * POST /api/carriers
     */
    public function storeCarrier(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only admins can create carriers.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:carriers,code',
            'contact_email' => 'nullable|email',
            'phone' => 'nullable|string',
            'tracking_url_template' => 'nullable|string',
        ]);

        $carrier = Carrier::create($validated);

        return response()->json([
            'status' => 'success',
            'data' => $carrier,
        ], 201);
    }

    /**
     * GET /api/locations
     */
    public function getLocations()
    {
        return response()->json([
            'status' => 'success',
            'data' => Location::all(),
        ], 200);
    }

    /**
     * POST /api/locations
     */
    public function storeLocation(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only admins can create locations.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:locations,code',
            'type' => 'required|in:PORT,AIRPORT,WAREHOUSE,HUB,CUSTOMS,CUSTOMER_SITE',
            'city' => 'required|string',
            'country' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'address' => 'nullable|string',
        ]);

        $location = Location::create($validated);

        return response()->json([
            'status' => 'success',
            'data' => $location,
        ], 201);
    }

    /**
     * GET /api/shipments/{id}/exceptions
     */
    public function getShipmentExceptions(Request $request, $id)
    {
        $shipment = Shipment::findOrFail($id);
        $user = $request->user();

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $shipment->exceptions()->with(['reporter', 'resolver'])->get(),
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/exceptions
     */
    public function storeShipmentException(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized. Customers cannot report operational exceptions.'], 403);
        }

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity' => 'required|in:LOW,MEDIUM,HIGH,CRITICAL',
            'description' => 'required|string',
            'detected_at' => 'nullable|date',
        ]);

        $exception = $this->exceptionService->raiseException($shipment, $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Exception logged successfully.',
            'data' => $exception,
        ], 201);
    }

    /**
     * PATCH /api/exceptions/{id}
     */
    public function updateException(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $exception = ShipmentException::findOrFail($id);

        $validated = $request->validate([
            'status' => 'nullable|in:OPEN,INVESTIGATING,RESOLVED',
            'resolution_notes' => 'required_if:status,RESOLVED|nullable|string',
        ]);

        if (($validated['status'] ?? null) === 'RESOLVED') {
            $this->exceptionService->resolveException($exception, $validated['resolution_notes']);
        } else {
            $exception->update($validated);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Exception updated successfully.',
            'data' => $exception->fresh(),
        ], 200);
    }
}
