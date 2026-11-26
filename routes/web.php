<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebController;

// Public Pages
Route::get('/', [WebController::class, 'landing'])->name('landing');
Route::get('/terms', [WebController::class, 'terms'])->name('terms');
Route::get('/policy', [WebController::class, 'policy'])->name('policy');
Route::get('/auth/login', [WebController::class, 'login'])->name('login');
Route::get('/auth/register', [WebController::class, 'register'])->name('register');

// Customer Dining & Order Pages (Restaurant)
Route::get('/order/{ownerId}/{tableNumber}', [WebController::class, 'customerOrder'])->name('customer.order');
Route::get('/order/{ownerId}/{tableNumber}/success', [WebController::class, 'customerOrderSuccess'])->name('customer.success');

// Customer Takeaway / Self-Pickup Pages
Route::get('/takeaway', [WebController::class, 'takeawayDirectory'])->name('customer.takeaway.directory');
Route::get('/takeaway/{username}', [WebController::class, 'takeaway'])->name('customer.takeaway');
Route::get('/takeaway/{username}/track/{token}', [WebController::class, 'takeawayTrack'])->name('customer.takeaway.track');

// Customer In-Room Guest Portal (Hotel)
Route::get('/room/{hotelId}/{roomNumber}', [WebController::class, 'customerRoom'])->name('customer.room');

// Management Dashboard (Adaptive for Restaurant, Hotel, Both)
Route::prefix('dashboard')->middleware(['jwt.auth'])->group(function () {
    Route::get('/', [WebController::class, 'dashboard'])->name('dashboard')
        ->middleware('tenant.role:MANAGER');
    Route::get('/orders', [WebController::class, 'orders'])->name('dashboard.orders')
        ->middleware('tenant.role:MANAGER,CHEF,WAITER,CASHIER,FRONT_DESK');
    Route::get('/kds', [WebController::class, 'kds'])->name('dashboard.kds')
        ->middleware('tenant.role:MANAGER,CHEF');
    Route::get('/billing', [WebController::class, 'billing'])->name('dashboard.billing')
        ->middleware('tenant.role:MANAGER,WAITER,CASHIER,FRONT_DESK');
    Route::get('/menu', [WebController::class, 'menu'])->name('dashboard.menu')
        ->middleware('tenant.role:MANAGER,WAITER');
    Route::get('/tables', [WebController::class, 'tables'])->name('dashboard.tables')
        ->middleware('tenant.role:MANAGER,WAITER');
    Route::get('/reports', [WebController::class, 'reports'])->name('dashboard.reports')
        ->middleware('tenant.role:MANAGER,CASHIER');
    Route::get('/staff', [WebController::class, 'staff'])->name('dashboard.staff')
        ->middleware('tenant.role:MANAGER');
    Route::get('/settings', [WebController::class, 'settings'])->name('dashboard.settings')
        ->middleware('tenant.role:MANAGER');

    // Hotel PMS Specific Routes
    Route::prefix('hotel')->group(function () {
        Route::get('/rooms', [WebController::class, 'hotelRooms'])->name('hotel.rooms')
            ->middleware('tenant.role:HOTEL_VENUE,MANAGER,FRONT_DESK,HOUSEKEEPING');
        Route::get('/guests', [WebController::class, 'hotelGuests'])->name('hotel.guests')
            ->middleware('tenant.role:HOTEL_VENUE,MANAGER,FRONT_DESK');
        Route::get('/folio/{bookingId}', [WebController::class, 'hotelFolio'])->name('hotel.folio')
            ->middleware('tenant.role:HOTEL_VENUE,MANAGER,FRONT_DESK');
        Route::get('/services', [WebController::class, 'hotelServices'])->name('hotel.services')
            ->middleware('tenant.role:HOTEL_VENUE,MANAGER,FRONT_DESK,HOUSEKEEPING');
        Route::get('/partner', [WebController::class, 'hotelPartner'])->name('hotel.partner')
            ->middleware('tenant.role:HOTEL_VENUE,MANAGER,FRONT_DESK');
    });
});

// Super Admin Dashboard
Route::prefix('superadmin')->middleware(['jwt.auth', 'superadmin'])->group(function () {
    Route::get('/', [WebController::class, 'superadmin'])->name('superadmin');
    Route::get('/restaurants', [WebController::class, 'superadminRestaurants'])->name('superadmin.restaurants');
    Route::get('/activity', [WebController::class, 'superadminActivity'])->name('superadmin.activity');
    Route::get('/settings', [WebController::class, 'superadminSettings'])->name('superadmin.settings');
});
