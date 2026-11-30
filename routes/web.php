<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\OperationalController;

/*
|--------------------------------------------------------------------------
| Web Routes (CargoTrace)
|--------------------------------------------------------------------------
*/

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Shipments
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create')->middleware('role:admin,operator');
    Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store')->middleware('role:admin,operator');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::post('/shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.status')->middleware('role:admin,operator');
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking'])->name('shipments.tracking')->middleware('role:admin,operator');
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'addException'])->name('shipments.exceptions.create')->middleware('role:admin,operator');
    Route::post('/shipments/{shipment}/exceptions/{exception}/resolve', [ShipmentController::class, 'resolveException'])->name('shipments.exceptions.resolve')->middleware('role:admin,operator');

    // Operational Centers
    Route::get('/exceptions', [OperationalController::class, 'exceptions'])->name('operational.exceptions');
    Route::get('/notifications', [OperationalController::class, 'notifications'])->name('operational.notifications');
    Route::get('/audit-logs', [OperationalController::class, 'auditLogs'])->name('operational.audit_logs')->middleware('role:admin');
});
