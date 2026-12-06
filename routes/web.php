<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentItemController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicTrackingController::class, 'home'])->name('home');
Route::post('/lacak', [PublicTrackingController::class, 'lookup'])->name('track.lookup');
Route::get('/lacak/{trackingNumber}', [PublicTrackingController::class, 'show'])->name('track.show');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Area aplikasi (butuh login)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])
        ->middleware('role:admin,operator')->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])
        ->middleware('role:admin,operator')->name('shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::get('/shipments/{shipment}/weather', [ShipmentController::class, 'weather'])->name('shipments.weather');
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])
        ->middleware('role:admin,operator')->name('shipments.edit');
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])
        ->middleware('role:admin,operator')->name('shipments.update');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])
        ->middleware('role:admin')->name('shipments.destroy');

    // Shipment Items Management
    Route::post('/shipments/{shipment}/items', [ShipmentItemController::class, 'store'])
        ->middleware('role:admin,operator')->name('shipments.items.store');
    Route::put('/shipments/{shipment}/items/{item}', [ShipmentItemController::class, 'update'])
        ->middleware('role:admin,operator')->name('shipments.items.update');
    Route::delete('/shipments/{shipment}/items/{item}', [ShipmentItemController::class, 'destroy'])
        ->middleware('role:admin,operator')->name('shipments.items.destroy');

    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])
        ->middleware('role:admin,operator')->name('tracking.store');

    Route::get('/peta', [MapController::class, 'index'])->name('map.index');

    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])
        ->middleware('role:admin,operator')->name('exceptions.store');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])
        ->middleware('role:admin,operator')->name('exceptions.update');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Carrier Management
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/carriers/create', [CarrierController::class, 'create'])->name('carriers.create');
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::get('/carriers/{carrier}/edit', [CarrierController::class, 'edit'])->name('carriers.edit');
        Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
