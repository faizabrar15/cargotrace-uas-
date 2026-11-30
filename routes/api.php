<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\ResourceApiController;

/*
|--------------------------------------------------------------------------
| REST API Routes (CargoTrace Specification - Slide 12)
|--------------------------------------------------------------------------
*/

// Public Authentication Endpoints
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Endpoints (Requires Laravel Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Shipments
    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{id}', [ShipmentApiController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentApiController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy']);

    // Tracking
    Route::get('/shipments/{id}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::post('/shipments/{id}/tracking', [ShipmentApiController::class, 'storeTracking']);

    // Related Resources: Carriers & Locations
    Route::get('/carriers', [ResourceApiController::class, 'getCarriers']);
    Route::post('/carriers', [ResourceApiController::class, 'storeCarrier']);
    Route::get('/locations', [ResourceApiController::class, 'getLocations']);
    Route::post('/locations', [ResourceApiController::class, 'storeLocation']);

    // Exceptions
    Route::get('/shipments/{id}/exceptions', [ResourceApiController::class, 'getShipmentExceptions']);
    Route::post('/shipments/{id}/exceptions', [ResourceApiController::class, 'storeShipmentException']);
    Route::patch('/exceptions/{id}', [ResourceApiController::class, 'updateException']);
});
