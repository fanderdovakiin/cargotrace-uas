<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\ExternalApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\ShipmentItemApiController;
use App\Http\Controllers\Api\TrackingApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API — versi v1
|--------------------------------------------------------------------------
| Autentikasi memakai token Laravel Sanctum (Bearer). Ambil token lewat
| POST /api/login, lalu kirim header: Authorization: Bearer <token>
*/

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Publik (tanpa token)
Route::get('/track/{trackingNumber}', [TrackingApiController::class, 'publicTrack'])->name('api.track.public');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::get('/dashboard', [TrackingApiController::class, 'dashboard'])->name('api.dashboard');

    Route::get('/shipments', [ShipmentApiController::class, 'index'])->name('api.shipments.index');
    Route::post('/shipments', [ShipmentApiController::class, 'store'])->name('api.shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentApiController::class, 'show'])->name('api.shipments.show');
    Route::put('/shipments/{shipment}', [ShipmentApiController::class, 'update'])->name('api.shipments.update');
    Route::delete('/shipments/{shipment}', [ShipmentApiController::class, 'destroy'])->name('api.shipments.destroy');
    Route::post('/shipments/{shipment}/trackings', [ShipmentApiController::class, 'addTracking'])->name('api.shipments.trackings');

    // Shipment Items API
    Route::get('/shipments/{shipment}/items', [ShipmentItemApiController::class, 'index'])->name('api.shipments.items.index');
    Route::post('/shipments/{shipment}/items', [ShipmentItemApiController::class, 'store'])->name('api.shipments.items.store');
    Route::get('/shipments/{shipment}/items/{item}', [ShipmentItemApiController::class, 'show'])->name('api.shipments.items.show');
    Route::put('/shipments/{shipment}/items/{item}', [ShipmentItemApiController::class, 'update'])->name('api.shipments.items.update');
    Route::delete('/shipments/{shipment}/items/{item}', [ShipmentItemApiController::class, 'destroy'])->name('api.shipments.items.destroy');

    Route::get('/locations', [TrackingApiController::class, 'locations'])->name('api.locations');

    // Carrier API
    Route::get('/carriers', [CarrierApiController::class, 'index'])->name('api.carriers.index');
    Route::post('/carriers', [CarrierApiController::class, 'store'])->name('api.carriers.store');
    Route::get('/carriers/{carrier}', [CarrierApiController::class, 'show'])->name('api.carriers.show');
    Route::put('/carriers/{carrier}', [CarrierApiController::class, 'update'])->name('api.carriers.update');
    Route::delete('/carriers/{carrier}', [CarrierApiController::class, 'destroy'])->name('api.carriers.destroy');

    Route::get('/exceptions', [TrackingApiController::class, 'exceptions'])->name('api.exceptions.index');
    Route::post('/exceptions', [TrackingApiController::class, 'storeException'])->name('api.exceptions.store');
    Route::patch('/exceptions/{exception}', [TrackingApiController::class, 'updateException'])->name('api.exceptions.update');

    // External API Integration
    Route::get('/geocoding/search', [ExternalApiController::class, 'searchGeocoding'])->name('api.geocoding.search');
    Route::get('/shipments/{shipment}/weather', [ExternalApiController::class, 'getShipmentWeather'])->name('api.shipments.weather');
});
