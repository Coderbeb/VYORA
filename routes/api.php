<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SuperAdminController;
use App\Http\Controllers\Api\PublicMenuController;
use App\Http\Controllers\Api\PublicOrderController;
use App\Http\Controllers\Api\ServiceRequestController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\HotelRoomController;
use App\Http\Controllers\Api\HotelBookingController;
use App\Http\Controllers\Api\HotelFolioController;
use App\Http\Controllers\Api\HotelServiceController;
use App\Http\Controllers\Api\HotelPartnerController;
use App\Http\Controllers\Api\PublicRoomPortalController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\PlanUpgradeController;
use App\Http\Controllers\Api\TakeawayController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\QrCodeController;
use App\Http\Controllers\Api\PropertyAreaController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\CashReconciliationController;
use App\Http\Controllers\Api\MenuSuiteController;
use App\Http\Controllers\Api\HousekeepingTaskController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\FloorPlanController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\StaffHrController;
use App\Http\Controllers\Api\FeedbackAndCrmController;
use App\Http\Controllers\Api\EnterpriseController;

// Public Auth Endpoints
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:120,1,auth_login');
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:30,1,auth_register');
Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgotPassword'])->middleware('throttle:10,1,auth_forgot');
Route::post('/auth/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:15,1,auth_reset');

// Public Customer Dining Endpoints (Restaurant)
Route::get('/public/featured', [PublicMenuController::class, 'featured']);
Route::get('/public/menu', [PublicMenuController::class, 'index'])->middleware('throttle:120,1,public_menu');
Route::get('/public/orders', [PublicOrderController::class, 'index'])->middleware('throttle:120,1,public_orders_get');
Route::post('/public/orders', [PublicOrderController::class, 'store'])->middleware('throttle:60,1,public_orders_post');
Route::post('/public/orders/verify-payment', [PublicOrderController::class, 'verifyPayment'])->middleware('throttle:30,1,public_orders_verify');
Route::post('/public/orders/request-bill', [PublicOrderController::class, 'requestBill'])->middleware('throttle:20,1,public_orders_bill');
Route::post('/public/coupons/validate', [CouponController::class, 'validateCode'])->middleware('throttle:30,1,public_coupons_val');
Route::post('/public/feedback', [FeedbackAndCrmController::class, 'submitPublicFeedback'])->middleware('throttle:20,1,public_feedback');
Route::post('/service-request', [ServiceRequestController::class, 'store'])->middleware('throttle:60,1,service_request');

// Public Takeaway / Self-Pickup Endpoints
Route::get('/public/takeaway/venues', [TakeawayController::class, 'venues'])->middleware('throttle:60,1,takeaway_venues');
Route::get('/public/takeaway/menu', [TakeawayController::class, 'menu'])->middleware('throttle:120,1,takeaway_menu');
Route::post('/public/takeaway/create-order', [TakeawayController::class, 'createOrder'])->middleware('throttle:30,1,takeaway_create');
Route::post('/public/takeaway/verify-payment', [TakeawayController::class, 'verifyPayment'])->middleware('throttle:30,1,takeaway_verify');
Route::post('/public/takeaway/payment-callback', [TakeawayController::class, 'paymentCallback'])->middleware('throttle:30,1,takeaway_callback');
Route::get('/public/takeaway/track', [TakeawayController::class, 'track'])->middleware('throttle:60,1,takeaway_track');

// Public In-Room Guest Portal Endpoints (Hotel)
Route::get('/public/room/info', [PublicRoomPortalController::class, 'info'])->middleware('throttle:60,1,room_info');
Route::post('/public/room/orders', [PublicRoomPortalController::class, 'placeOrder'])->middleware('throttle:60,1,room_orders_post');
Route::post('/public/room/services', [PublicRoomPortalController::class, 'requestService'])->middleware('throttle:60,1,room_services');
Route::get('/public/room/orders', [PublicRoomPortalController::class, 'liveOrders'])->middleware('throttle:60,1,room_orders_get');

// Protected Routes for Restaurant & Hotel Owners, Staff, Admins
Route::middleware(['jwt.auth'])->group(function () {
    // Auth profile & password
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('/auth/force-logout', [PasswordResetController::class, 'forceLogout']);
    Route::get('/auth/verify', [AuthController::class, 'verify']);

    // Persistent In-App Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

    // PWA Web Push Notification Subscriptions (available to all authenticated owners & staff)
    Route::prefix('push')->group(function () {
        Route::get('/public-key', [PushSubscriptionController::class, 'publicKey']);
        Route::get('/subscriptions', [PushSubscriptionController::class, 'index']);
        Route::post('/subscribe', [PushSubscriptionController::class, 'store']);
        Route::delete('/unsubscribe', [PushSubscriptionController::class, 'destroy']);
        Route::post('/test', [PushSubscriptionController::class, 'test'])->middleware('throttle:6,1,push_test');
    });

    // Dashboard Overview & Live Sidebar Status Dots
    Route::get('/stats', [DashboardController::class, 'stats'])
        ->middleware('tenant.role:MANAGER,CHEF,WAITER,CASHIER,FRONT_DESK,HOUSEKEEPING');
    Route::get('/sidebar-status', [DashboardController::class, 'sidebarStatus'])
        ->middleware('tenant.role:MANAGER,CHEF,WAITER,CASHIER,FRONT_DESK,HOUSEKEEPING');

    // Orders & Operations
    Route::middleware(['tenant.role:MANAGER,CHEF,WAITER,CASHIER,FRONT_DESK'])->group(function () {
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders/manual', [OrderController::class, 'storeManual']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::put('/orders/{id}', [OrderController::class, 'update']);
        Route::put('/orders/{id}/items/{itemId}', [OrderController::class, 'updateItemStatus']);

        Route::get('/menu', [MenuController::class, 'index']);
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/tables', [TableController::class, 'index']);
        Route::get('/reservations', [ReservationController::class, 'index']);
        Route::post('/reservations', [ReservationController::class, 'store']);
        Route::put('/reservations/{id}/status', [ReservationController::class, 'updateStatus']);
        Route::post('/waitlist', [ReservationController::class, 'storeWaitlist']);
        Route::put('/waitlist/{id}', [ReservationController::class, 'updateWaitlist']);
        Route::get('/floor-plan', [FloorPlanController::class, 'index']);
        Route::post('/floor-plan/positions', [FloorPlanController::class, 'savePositions']);
        Route::post('/floor-plan/transfer', [FloorPlanController::class, 'transferTable']);
    });

    // Table Billing & Settlement
    Route::middleware(['tenant.role:MANAGER,WAITER,CASHIER,FRONT_DESK'])->group(function () {
        Route::get('/billing', [BillingController::class, 'index']);
        Route::put('/billing', [BillingController::class, 'settle']);
        Route::get('/bills', [BillController::class, 'index']);
        Route::get('/bills/{id}', [BillController::class, 'show']);
        Route::post('/bills/preview', [BillController::class, 'preview']);
        Route::post('/bills/{id}/payment', [BillController::class, 'addPayment']);
        Route::put('/bills/{id}/discount', [BillController::class, 'applyDiscount']);
        Route::post('/bills/{id}/email', [BillController::class, 'emailReceipt']);
        Route::post('/bills/{id}/mark-printed', [BillController::class, 'markPrinted']);
        Route::get('/cash-reconciliation', [CashReconciliationController::class, 'show']);
        Route::post('/cash-reconciliation', [CashReconciliationController::class, 'store']);
        Route::get('/service-requests', [ServiceRequestController::class, 'index']);
        Route::put('/service-requests/{id}', [ServiceRequestController::class, 'update']);
    });

    // Reports & Analytics
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('tenant.role:MANAGER,CASHIER');
    Route::get('/reports/advanced', [EnterpriseController::class, 'advancedReports'])
        ->middleware('tenant.role:MANAGER,CASHIER,ACCOUNTANT');
    Route::get('/reports/export', [EnterpriseController::class, 'exportOrdersCsv'])
        ->middleware('tenant.role:MANAGER,CASHIER,ACCOUNTANT');

    // Support Tickets & Announcements
    Route::get('/announcements', [EnterpriseController::class, 'announcements']);
    Route::get('/support-tickets', [EnterpriseController::class, 'listTickets']);
    Route::post('/support-tickets', [EnterpriseController::class, 'createTicket']);
    Route::post('/support-tickets/{id}/reply', [EnterpriseController::class, 'replyTicket']);

    // Menu, Categories, Tables Write, Uploads, Staff, Venue Settings & Plan Upgrades (Owner / Manager only)
    Route::middleware(['tenant.role:MANAGER'])->group(function () {
        Route::post('/menu', [MenuController::class, 'store']);
        Route::post('/menu/bulk-import', [MenuSuiteController::class, 'bulkImport']);
        Route::post('/menu/reorder', [MenuSuiteController::class, 'reorder']);
        Route::post('/menu/{id}/duplicate', [MenuSuiteController::class, 'duplicateItem']);
        Route::put('/menu/{id}', [MenuController::class, 'update']);
        Route::delete('/menu/{id}', [MenuController::class, 'destroy']);

        Route::get('/menus', [MenuSuiteController::class, 'listMenus']);
        Route::post('/menus', [MenuSuiteController::class, 'storeMenu']);
        Route::delete('/menus/{id}', [MenuSuiteController::class, 'destroyMenu']);

        Route::get('/combos', [MenuSuiteController::class, 'listCombos']);
        Route::post('/combos', [MenuSuiteController::class, 'storeCombo']);
        Route::delete('/combos/{id}', [MenuSuiteController::class, 'destroyCombo']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{id}', [CategoryController::class, 'update']);
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

        Route::post('/tables', [TableController::class, 'store']);
        Route::put('/tables/{id}', [TableController::class, 'update']);
        Route::delete('/tables/{id}', [TableController::class, 'destroy']);

        Route::get('/staff', [StaffController::class, 'index']);
        Route::post('/staff', [StaffController::class, 'store']);
        Route::put('/staff/{id}', [StaffController::class, 'update']);
        Route::delete('/staff/{id}', [StaffController::class, 'destroy']);

        Route::post('/upload', [UploadController::class, 'store']);

        Route::get('/settings/venue', [SettingsController::class, 'getVenue']);
        Route::put('/settings/venue', [SettingsController::class, 'updateVenue']);
        Route::put('/settings/go-live', [SettingsController::class, 'goLive']);
        Route::post('/settings/setup-complete', [SettingsController::class, 'completeSetup']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);

        Route::get('/qr-codes', [QrCodeController::class, 'index']);
        Route::put('/qr-codes/{id}/toggle', [QrCodeController::class, 'toggle']);
        Route::post('/qr-codes/{id}/regenerate', [QrCodeController::class, 'regenerate']);

        Route::get('/coupons', [CouponController::class, 'index']);
        Route::post('/coupons', [CouponController::class, 'store']);
        Route::put('/coupons/{id}', [CouponController::class, 'update']);
        Route::delete('/coupons/{id}', [CouponController::class, 'destroy']);

        Route::get('/inventory', [InventoryController::class, 'index']);
        Route::post('/inventory/ingredients', [InventoryController::class, 'storeIngredient']);
        Route::post('/inventory/ingredients/{id}/adjust', [InventoryController::class, 'adjustStock']);
        Route::post('/inventory/vendors', [InventoryController::class, 'storeVendor']);
        Route::post('/inventory/wastage', [InventoryController::class, 'recordWastage']);
        Route::post('/inventory/recipes', [InventoryController::class, 'linkRecipe']);

        Route::get('/staff-hr', [StaffHrController::class, 'overview']);
        Route::post('/staff-hr/clock-in', [StaffHrController::class, 'clockIn']);
        Route::post('/staff-hr/clock-out', [StaffHrController::class, 'clockOut']);
        Route::post('/staff-hr/leave', [StaffHrController::class, 'requestLeave']);
        Route::put('/staff-hr/leave/{id}', [StaffHrController::class, 'reviewLeave']);

        Route::get('/feedback', [FeedbackAndCrmController::class, 'listFeedback']);
        Route::put('/feedback/{id}/respond', [FeedbackAndCrmController::class, 'respondFeedback']);
        Route::get('/crm/guests', [FeedbackAndCrmController::class, 'listGuests']);
        Route::post('/crm/guests/{guestId}/loyalty', [FeedbackAndCrmController::class, 'adjustLoyalty']);

        Route::get('/plans/available', [PlanUpgradeController::class, 'available']);
        Route::post('/plans/create-order', [PlanUpgradeController::class, 'createOrder']);
        Route::post('/plans/verify-payment', [PlanUpgradeController::class, 'verifyPayment']);
    });

    // Hotel PMS & Room Management Endpoints
    Route::prefix('hotel')->group(function () {
        Route::middleware(['tenant.role:HOTEL_VENUE,MANAGER,FRONT_DESK,HOUSEKEEPING'])->group(function () {
            Route::get('/rooms', [HotelRoomController::class, 'index']);
            Route::get('/categories', [HotelRoomController::class, 'categories']);
            Route::put('/rooms/{id}', [HotelRoomController::class, 'update']);
            Route::get('/services', [HotelServiceController::class, 'index']);
            Route::put('/services/{id}', [HotelServiceController::class, 'update']);
            Route::get('/housekeeping-tasks', [HousekeepingTaskController::class, 'index']);
            Route::post('/housekeeping-tasks', [HousekeepingTaskController::class, 'store']);
            Route::put('/housekeeping-tasks/{id}', [HousekeepingTaskController::class, 'update']);
        });

        Route::middleware(['tenant.role:HOTEL_VENUE,MANAGER,FRONT_DESK'])->group(function () {
            Route::get('/bookings', [HotelBookingController::class, 'index']);
            Route::post('/check-in', [HotelBookingController::class, 'checkIn']);
            Route::post('/check-out', [HotelBookingController::class, 'checkOut']);
            Route::get('/folio/{bookingId}', [HotelFolioController::class, 'show']);
            Route::get('/partner', [HotelPartnerController::class, 'index']);
        });

        Route::middleware(['tenant.role:HOTEL_VENUE,MANAGER'])->group(function () {
            Route::post('/categories', [HotelRoomController::class, 'storeCategory']);
            Route::delete('/categories/{id}', [HotelRoomController::class, 'destroyCategory']);
            Route::post('/rooms', [HotelRoomController::class, 'store']);
            Route::delete('/rooms/{id}', [HotelRoomController::class, 'destroy']);
            Route::post('/partner', [HotelPartnerController::class, 'togglePartner']);
            Route::post('/partner/request', [HotelPartnerController::class, 'sendRequest']);
            Route::post('/partner/requests/{id}/withdraw', [HotelPartnerController::class, 'withdrawRequest']);

            Route::get('/areas', [PropertyAreaController::class, 'index']);
            Route::post('/areas', [PropertyAreaController::class, 'store']);
            Route::put('/areas/{id}', [PropertyAreaController::class, 'update']);
            Route::delete('/areas/{id}', [PropertyAreaController::class, 'destroy']);
        });
    });

    // Restaurant Incoming Hotel Partnership Requests (accept / reject with reason / counter)
    Route::middleware(['tenant.role:MANAGER'])->group(function () {
        Route::get('/restaurant/hotel-requests', [HotelPartnerController::class, 'incomingRequests']);
        Route::post('/restaurant/hotel-requests/{id}/respond', [HotelPartnerController::class, 'respondToRequest']);
        Route::put('/partnerships/{id}/status', [HotelPartnerController::class, 'updateStatus']);
        Route::get('/partnerships/{id}/settlements', [HotelPartnerController::class, 'listSettlements']);
        Route::post('/partnerships/{id}/settlements/generate', [HotelPartnerController::class, 'generateSettlement']);
        Route::post('/settlements/{id}/mark-settled', [HotelPartnerController::class, 'markSettled']);
        Route::post('/partnerships/{id}/disputes', [HotelPartnerController::class, 'raiseDispute']);
    });

    // Super Admin Area
    Route::middleware(['superadmin'])->prefix('superadmin')->group(function () {
        Route::get('/stats', [SuperAdminController::class, 'stats']);
        Route::get('/activity', [SuperAdminController::class, 'activity']);
        Route::get('/health', [SuperAdminController::class, 'health']);
        Route::get('/restaurants', [SuperAdminController::class, 'restaurants']);
        Route::get('/restaurants/{id}', [SuperAdminController::class, 'showTenant']);
        Route::post('/tenants', [SuperAdminController::class, 'createTenant']);
        Route::put('/restaurants', [SuperAdminController::class, 'updateRestaurant']);
        Route::delete('/restaurants/{id}', [SuperAdminController::class, 'deleteRestaurant']);

        // Platform Customization Settings
        Route::get('/settings', [SuperAdminController::class, 'getSettings']);
        Route::post('/settings', [SuperAdminController::class, 'updateSettings']);

        // SaaS Subscription Plans
        Route::get('/plans', [SuperAdminController::class, 'getPlans']);
        Route::post('/plans', [SuperAdminController::class, 'savePlan']);
        Route::delete('/plans/{id}', [SuperAdminController::class, 'deletePlan']);

        // Enterprise Super Admin: Impersonation, Audit Logs, Announcements, Tickets
        Route::post('/impersonate/{ownerId}', [EnterpriseController::class, 'impersonateOwner']);
        Route::get('/audit-logs', [EnterpriseController::class, 'superadminAuditLogs']);
        Route::get('/support-tickets', [EnterpriseController::class, 'listTickets']);
        Route::post('/announcements', [EnterpriseController::class, 'createAnnouncement']);
    });
});
