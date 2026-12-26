<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebController;

// Public Pages
Route::get('/', [WebController::class, 'landing'])->name('landing');
Route::get('/terms', [WebController::class, 'terms'])->name('terms');
Route::get('/policy', [WebController::class, 'policy'])->name('policy');
Route::get('/auth/login', [WebController::class, 'login'])->name('login');
Route::get('/auth/register', [WebController::class, 'register'])->name('register');
Route::get('/auth/forgot-password', [WebController::class, 'forgotPassword'])->name('password.request');
Route::get('/auth/reset-password/{token}', [WebController::class, 'resetPassword'])->name('password.reset');

// Customer Dining & Order Pages (Legacy UUID QR URLs — kept permanently intact!)
Route::get('/order/{ownerId}/{tableNumber}', [WebController::class, 'customerOrder'])->name('customer.order');
Route::get('/order/{ownerId}/{tableNumber}/success', [WebController::class, 'customerOrderSuccess'])->name('customer.success');

// Clean Slug-Based QR URLs & Hotel Common-Area QRs (additive, never replaces legacy URLs)
Route::get('/r/{slug}/{shortCode}', [WebController::class, 'slugTableOrder'])->name('customer.slug.table');
Route::get('/h/{slug}/area/{areaCode}', [WebController::class, 'areaOrder'])->name('customer.slug.area');
Route::get('/h/{slug}/{shortCode}', [WebController::class, 'slugRoomOrder'])->name('customer.slug.room');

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
    Route::get('/bills', [WebController::class, 'bills'])->name('dashboard.bills')
        ->middleware('tenant.role:MANAGER,CASHIER,FRONT_DESK,ACCOUNTANT');
    Route::get('/coupons', [WebController::class, 'coupons'])->name('dashboard.coupons')
        ->middleware('tenant.role:MANAGER');
    Route::get('/cash-reconciliation', [WebController::class, 'cashReconciliation'])->name('dashboard.cash_reconciliation')
        ->middleware('tenant.role:MANAGER,CASHIER,ACCOUNTANT');
    Route::get('/menu', [WebController::class, 'menu'])->name('dashboard.menu')
        ->middleware('tenant.role:MANAGER,WAITER');
    Route::get('/combos', [WebController::class, 'combos'])->name('dashboard.combos')
        ->middleware('tenant.role:MANAGER');
    Route::get('/tables', [WebController::class, 'tables'])->name('dashboard.tables')
        ->middleware('tenant.role:MANAGER,WAITER');
    Route::get('/qr-print', [WebController::class, 'qrPrint'])->name('dashboard.qr_print')
        ->middleware('tenant.role:MANAGER');
    Route::get('/reservations', [WebController::class, 'reservations'])->name('dashboard.reservations')
        ->middleware('tenant.role:MANAGER,WAITER,FRONT_DESK,RECEPTIONIST');
    Route::get('/floor-plan', [WebController::class, 'floorPlan'])->name('dashboard.floor_plan')
        ->middleware('tenant.role:MANAGER,WAITER');
    Route::get('/waiter', [WebController::class, 'waiter'])->name('dashboard.waiter')
        ->middleware('tenant.role:MANAGER,WAITER');
    Route::get('/reports', [WebController::class, 'reports'])->name('dashboard.reports')
        ->middleware('tenant.role:MANAGER,CASHIER');
    Route::get('/staff', [WebController::class, 'staff'])->name('dashboard.staff')
        ->middleware('tenant.role:MANAGER');
    Route::get('/settings', [WebController::class, 'settings'])->name('dashboard.settings')
        ->middleware('tenant.role:MANAGER');
    Route::get('/setup-wizard', [WebController::class, 'setupWizard'])->name('dashboard.setup_wizard')
        ->middleware('tenant.role:MANAGER');
    Route::get('/notifications', [WebController::class, 'notifications'])->name('dashboard.notifications');
    Route::get('/audit-logs', [WebController::class, 'auditLogs'])->name('dashboard.audit_logs')
        ->middleware('tenant.role:MANAGER');
    Route::get('/inventory', [WebController::class, 'inventory'])->name('dashboard.inventory')
        ->middleware('tenant.role:MANAGER,CHEF');
    Route::get('/staff-hr', [WebController::class, 'staffHr'])->name('dashboard.staff_hr')
        ->middleware('tenant.role:MANAGER');
    Route::get('/feedback', [WebController::class, 'feedback'])->name('dashboard.feedback')
        ->middleware('tenant.role:MANAGER');
    Route::get('/hotel-requests', [WebController::class, 'hotelRequests'])->name('dashboard.hotel_requests')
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
        Route::get('/housekeeping', [WebController::class, 'hotelHousekeeping'])->name('hotel.housekeeping')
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
