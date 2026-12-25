<?php

use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminActivityLogController;
use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminCatalogController;
use App\Http\Controllers\AdminComplaintController;
use App\Http\Controllers\AdminCourtController;
use App\Http\Controllers\AdminCrmController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminDebtController;
use App\Http\Controllers\AdminManagerController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AdminNotificationTemplateController;
use App\Http\Controllers\AdminPolicyController;
use App\Http\Controllers\AdminReconciliationController;
use App\Http\Controllers\AdminRolePermissionController;
use App\Http\Controllers\AdminPricingController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminRefundController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminScheduleController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\AdminVenueController;
use App\Http\Controllers\AdminVoucherController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContentHubController;
use App\Http\Controllers\CourtBookingController;
use App\Http\Controllers\CustomerBookingController;
use App\Http\Controllers\CustomerSupportController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\FavoriteVenueController;
use App\Http\Controllers\MatchHistoryController;
use App\Http\Controllers\MatchmakingController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\RecurringBookingController;
use App\Http\Controllers\StaffDeskController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\MomoController;
use App\Http\Controllers\ZaloPayController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VnpayController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - GoSport Badminton System
|--------------------------------------------------------------------------
*/

// Public Client Routes
Route::get('/', [ExploreController::class, 'index'])->name('home');
Route::get('/explore', [ExploreController::class, 'index'])->name('explore');
Route::get('/venues/{slug}', [CourtBookingController::class, 'showVenue'])->name('venues.show');
Route::get('/venue/{slug}', [CourtBookingController::class, 'showVenue'])->name('explore.venue');
Route::get('/hub', [ContentHubController::class, 'index'])->name('hub');
Route::get('/terms', [ContentHubController::class, 'terms'])->name('terms');
Route::get('/customer-support-policy', [ContentHubController::class, 'customerSupportPolicy'])->name('customer-support-policy');
Route::get('/about', [ContentHubController::class, 'about'])->name('about');
Route::get('/faq', [ContentHubController::class, 'faq'])->name('faq');
Route::get('/hub/{post:slug}', [ContentHubController::class, 'show'])->name('hub.show');
Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
Route::get('/api/courts/{id}/slots', [CourtBookingController::class, 'getSlotsApi'])->name('api.courts.slots');
Route::get('/api/courts/{id}/suggestions', [CourtBookingController::class, 'suggestions'])->middleware('throttle:60,1')->name('api.courts.suggestions');

// Authentication Routes
Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->whereIn('provider', ['google'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->whereIn('provider', ['google'])->name('social.callback');
Route::middleware('guest')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/register/verify-otp', [AuthController::class, 'showRegistrationOtp'])->name('register.challenge');
    Route::post('/register/verify-otp', [AuthController::class, 'verifyRegistration'])->middleware('throttle:10,1')->name('register.verify');
    Route::post('/register/resend-otp', [AuthController::class, 'resendRegistrationOtp'])->middleware('throttle:3,1')->name('register.otp.resend');
    Route::get('/forgot-password', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// VNPay server callbacks are public endpoints authenticated by VNPay HMAC.
Route::get('/payments/vnpay/return', [VnpayController::class, 'return'])->name('vnpay.return');
Route::get('/payments/vnpay/ipn', [VnpayController::class, 'ipn'])->name('vnpay.ipn');
Route::get('/payments/momo/return', [MomoController::class, 'return'])->name('momo.return');
Route::post('/payments/momo/ipn', [MomoController::class, 'ipn'])->name('momo.ipn');
Route::post('/payments/zalopay/callback', [ZaloPayController::class, 'callback'])->name('zalopay.callback');
Route::get('/payments/zalopay/return', [ZaloPayController::class, 'return'])->name('zalopay.return');

// Authenticated Client Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/my-notifications', [AdminNotificationController::class, 'inbox'])->name('inbox');
    Route::post('/my-notifications/read', [AdminNotificationController::class, 'markInboxRead'])->name('inbox.read');
    Route::post('/my-notifications/{id}/open', [AdminNotificationController::class, 'open'])->name('inbox.open');
    Route::get('/support', [CustomerSupportController::class, 'index'])->name('support.index');
    Route::post('/support', [CustomerSupportController::class, 'store'])->name('support.store');
    Route::post('/venues/{venue}/favorite', [FavoriteVenueController::class, 'store'])->name('venues.favorite.store');
    Route::delete('/venues/{venue}/favorite', [FavoriteVenueController::class, 'destroy'])->name('venues.favorite.destroy');
    Route::post('/promotions/{id}/save', [PromotionController::class, 'saveVoucher'])->name('promotions.save');
    Route::get('/wallet', [WalletController::class, 'show'])->name('wallet.show');
    Route::post('/wallet/topup', [WalletController::class, 'topup'])->name('wallet.topup');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/matchmaking', [MatchmakingController::class, 'index'])->name('matchmaking');
    Route::post('/matchmaking', [MatchmakingController::class, 'store'])->name('matchmaking.store');
    Route::get('/matchmaking/{matchPost}', [MatchmakingController::class, 'show'])->name('matchmaking.show');
    Route::post('/matchmaking/{matchPost}/join', [MatchmakingController::class, 'join'])->name('matchmaking.join');
    Route::post('/matchmaking/{matchPost}/vietqr', [MatchmakingController::class, 'generateVietQr'])->name('matchmaking.vietqr');
    Route::get('/match-history', [MatchHistoryController::class, 'index'])->name('match-history.index');
    Route::post('/match-history', [MatchHistoryController::class, 'store'])->name('match-history.store');
    Route::post('/booking/submit', [CourtBookingController::class, 'submitBooking'])->name('booking.submit');
    Route::get('/recurring-bookings/create', [RecurringBookingController::class, 'create'])->name('recurring-bookings.create');
    Route::post('/recurring-bookings/preview', [RecurringBookingController::class, 'preview'])->name('recurring-bookings.preview');
    Route::post('/recurring-bookings', [RecurringBookingController::class, 'store'])->name('recurring-bookings.store');
    Route::get('/my-recurring-bookings', [RecurringBookingController::class, 'mine'])->name('my-recurring-bookings');
    Route::post('/my-recurring-bookings/{contract}/sessions', [RecurringBookingController::class, 'bookSession'])->name('my-recurring-bookings.sessions.store');
    Route::post('/my-bookings/{id}/vnpay', [VnpayController::class, 'create'])->name('my-bookings.vnpay');
    Route::get('/my-bookings', [CustomerBookingController::class, 'index'])->name('my-bookings');
    Route::get('/my-bookings/list', [CustomerBookingController::class, 'index'])->name('my-bookings.index');
    Route::get('/my-bookings/{id}/reschedule', [CustomerBookingController::class, 'rescheduleForm'])->name('my-bookings.reschedule');
    Route::get('/my-bookings/{id}/reschedule/availability', [CustomerBookingController::class, 'rescheduleOptions'])->name('my-bookings.reschedule-options');
    Route::post('/my-bookings/{id}/reschedule', [CustomerBookingController::class, 'reschedule'])->name('my-bookings.reschedule.store');
    Route::get('/my-bookings/{id}/invoice', [CustomerBookingController::class, 'invoice'])->name('my-bookings.invoice');
    Route::get('/my-bookings/{id}', [CustomerBookingController::class, 'show'])->name('my-bookings.show');
    Route::get('/my-bookings/{id}/qr', [CustomerBookingController::class, 'qr'])->name('my-bookings.qr');
    Route::post('/my-bookings/{id}/cancel', [CustomerBookingController::class, 'cancel'])->name('my-bookings.cancel');
    Route::post('/my-bookings/{id}/review', [CustomerBookingController::class, 'submitReview'])->name('my-bookings.review');
});

Route::middleware(['auth', 'staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [StaffDeskController::class, 'index'])->name('dashboard');
    Route::get('/available-now', [StaffDeskController::class, 'availableNow'])->middleware('staff.permission:walk_in')->name('available-now');
    Route::get('/contacts', [StaffDeskController::class, 'contact'])->middleware('staff.permission:walk_in')->name('contacts.show');
    Route::post('/bookings/walk-in', [StaffDeskController::class, 'storeWalkInBooking'])->middleware('staff.permission:walk_in')->name('bookings.walk-in');
    Route::get('/bookings/{booking}/bill', [StaffDeskController::class, 'bill'])->name('bookings.bill');
    Route::post('/bookings/{booking}/services', [StaffDeskController::class, 'addService'])->middleware('staff.permission:walk_in')->name('bookings.services');
    Route::post('/bookings/{booking}/checkout', [StaffDeskController::class, 'checkout'])->middleware('staff.permission:payment')->name('bookings.checkout');
    Route::post('/bookings/{booking}/complete', [StaffDeskController::class, 'complete'])->middleware('staff.permission:check_in')->name('bookings.complete');
    Route::post('/bookings/extend', [StaffDeskController::class, 'extendBooking'])->middleware('staff.permission:walk_in')->name('bookings.extend');
    Route::post('/check-in', [StaffDeskController::class, 'checkIn'])->middleware('staff.permission:check_in')->name('check-in');
    Route::post('/bookings/{id}/confirm-payment', [AdminBookingController::class, 'confirmPayment'])->middleware('staff.permission:payment')->name('confirm-payment');
    Route::post('/bookings/{id}/record-payment', [AdminBookingController::class, 'recordPayment'])->middleware('staff.permission:payment')->name('record-payment');
});

Route::middleware(['auth', 'owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', [OwnerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/refund-policies', [OwnerDashboardController::class, 'cancellationPolicies'])->name('refund-policies.index');
    Route::get('/venues/{venueId}', [OwnerDashboardController::class, 'showVenue'])->name('venues.show');
    Route::post('/venues/{venueId}/cancellation-policies', [OwnerDashboardController::class, 'updateCancellationPolicies'])->name('venues.cancellation-policies.update');
    Route::post('/financial-statements', [OwnerDashboardController::class, 'createStatement'])->name('financial-statements.store');
    Route::post('/financial-statements/{statement}/withdrawals', [OwnerDashboardController::class, 'createWithdrawal'])->name('withdrawals.store');
});

// Admin Operations & Management Portal Routes (Strict Server-Side Authorization)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/activity-logs', [AdminActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::get('/reconciliation', [AdminReconciliationController::class, 'index'])->name('reconciliation.index');
    Route::get('/notification-templates', [AdminNotificationTemplateController::class, 'index'])->name('notification-templates.index');
    Route::put('/notification-templates/{template}', [AdminNotificationTemplateController::class, 'update'])->name('notification-templates.update');
    Route::get('/policies', [AdminPolicyController::class, 'index'])->name('policies.index');
    Route::put('/policies', [AdminPolicyController::class, 'update'])->name('policies.update');
    Route::get('/catalog', [AdminCatalogController::class, 'index'])->name('catalog.index');
    Route::post('/catalog/locations', [AdminCatalogController::class, 'storeLocation'])->name('catalog.locations.store');
    Route::put('/catalog/locations/{location}', [AdminCatalogController::class, 'updateLocation'])->name('catalog.locations.update');
    Route::delete('/catalog/locations/{location}', [AdminCatalogController::class, 'destroyLocation'])->name('catalog.locations.destroy');
    Route::post('/catalog/amenities', [AdminCatalogController::class, 'storeAmenity'])->name('catalog.amenities.store');
    Route::put('/catalog/amenities/{amenity}', [AdminCatalogController::class, 'updateAmenity'])->name('catalog.amenities.update');
    Route::delete('/catalog/amenities/{amenity}', [AdminCatalogController::class, 'destroyAmenity'])->name('catalog.amenities.destroy');
    Route::post('/catalog/court-types', [AdminCatalogController::class, 'storeCourtType'])->name('catalog.court-types.store');
    Route::put('/catalog/court-types/{courtType}', [AdminCatalogController::class, 'updateCourtType'])->name('catalog.court-types.update');
    Route::delete('/catalog/court-types/{courtType}', [AdminCatalogController::class, 'destroyCourtType'])->name('catalog.court-types.destroy');
    Route::get('/complaints', [AdminComplaintController::class, 'index'])->name('complaints.index');
    Route::patch('/complaints/{venueComplaint}', [AdminComplaintController::class, 'respond'])->name('complaints.respond');

    // Venues (Cụm sân)
    Route::get('/venues', [AdminVenueController::class, 'index'])->name('venues.index');
    Route::get('/venues/create', [AdminVenueController::class, 'create'])->name('venues.create');
    Route::post('/venues', [AdminVenueController::class, 'store'])->name('venues.store');
    Route::get('/venues/{id}/edit', [AdminVenueController::class, 'edit'])->name('venues.edit');
    Route::put('/venues/{id}', [AdminVenueController::class, 'update'])->name('venues.update');
    Route::post('/venues/{id}/toggle', [AdminVenueController::class, 'toggleActive'])->name('venues.toggle');
    Route::post('/venues/{id}/approve', [AdminVenueController::class, 'approve'])->name('venues.approve');
    Route::post('/venues/{id}/reject', [AdminVenueController::class, 'reject'])->name('venues.reject');

    // Child Courts (Sân con)
    Route::post('/venues/{venueId}/courts', [AdminCourtController::class, 'store'])->name('courts.store');
    Route::put('/courts/{id}', [AdminCourtController::class, 'update'])->name('courts.update');
    Route::post('/courts/{id}/toggle', [AdminCourtController::class, 'toggleActive'])->name('courts.toggle');
    Route::delete('/courts/{id}', [AdminCourtController::class, 'destroy'])->name('courts.destroy');
    Route::post('/courts/{id}/maintenance', [AdminCourtController::class, 'storeMaintenance'])->name('courts.maintenance.store');
    Route::post('/court-maintenance/{maintenanceId}/cancel', [AdminCourtController::class, 'cancelMaintenance'])->name('courts.maintenance.cancel');

    // Operating Hours & Hourly Pricing Rules (Giờ hoạt động & Bảng giá theo giờ)
    Route::get('/pricing', [AdminPricingController::class, 'index'])->name('pricing.index');
    Route::post('/pricing', [AdminPricingController::class, 'update'])->name('pricing.update');
    Route::post('/pricing/rule', [AdminPricingController::class, 'storeRule'])->name('pricing.storeRule');
    Route::delete('/pricing/rule/{id}', [AdminPricingController::class, 'destroyRule'])->name('pricing.destroyRule');
    Route::post('/pricing/operating-hours', [AdminPricingController::class, 'updateOperatingHours'])->name('pricing.operatingHours');
    Route::post('/pricing/holidays', [AdminPricingController::class, 'storeHoliday'])->name('pricing.holidays.store');
    Route::delete('/pricing/holidays/{id}', [AdminPricingController::class, 'destroyHoliday'])->name('pricing.holidays.destroy');

    // Bookings Management (Quản lý đơn đặt sân)
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{id}', [AdminBookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{id}/reschedule/availability', [AdminBookingController::class, 'rescheduleOptions'])->name('bookings.reschedule-options');
    Route::post('/bookings/{id}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{id}/confirm-payment', [AdminBookingController::class, 'confirmPayment'])->name('bookings.confirm-payment');
    Route::post('/bookings/{id}/check-in', [AdminBookingController::class, 'checkIn'])->name('bookings.check-in');
    Route::post('/bookings/{id}/complete', [AdminBookingController::class, 'complete'])->name('bookings.complete');
    Route::post('/bookings/{id}/reschedule', [AdminBookingController::class, 'reschedule'])->name('bookings.reschedule');
    Route::post('/bookings/{id}/note', [AdminBookingController::class, 'updateNote'])->name('bookings.note');
    Route::post('/bookings/{id}/no-show', [AdminBookingController::class, 'noShow'])->name('bookings.no-show');
    Route::post('/bookings/{id}/record-payment', [AdminBookingController::class, 'recordPayment'])->name('bookings.record-payment');
    Route::get('/schedule', [AdminScheduleController::class, 'index'])->name('schedule.index');
    Route::get('/debts', [AdminDebtController::class, 'index'])->name('debts.index');
    Route::get('/refunds', [AdminRefundController::class, 'index'])->name('refunds.index');

    // System Voucher Warehouse (Kho voucher hệ thống)
    Route::get('/vouchers', [AdminVoucherController::class, 'index'])->name('vouchers.index');
    Route::post('/vouchers', [AdminVoucherController::class, 'store'])->name('vouchers.store');
    Route::put('/vouchers/{voucher}', [AdminVoucherController::class, 'update'])->name('vouchers.update');
    Route::post('/vouchers/{voucher}/toggle', [AdminVoucherController::class, 'toggle'])->name('vouchers.toggle');

    Route::get('/crm', [AdminCrmController::class, 'index'])->name('crm.index');
    Route::post('/crm/membership', [AdminCrmController::class, 'assignMembership'])->name('crm.membership');
    Route::post('/crm/contracts', [AdminCrmController::class, 'storeContract'])->name('crm.contracts.store');
    Route::post('/crm/contracts/{contract}/toggle', [AdminCrmController::class, 'toggleContract'])->name('crm.contracts.toggle');
    Route::post('/crm/contracts/{contract}/generate', [AdminCrmController::class, 'generateContract'])->name('crm.contracts.generate');
    Route::put('/crm/contracts/{contract}', [AdminCrmController::class, 'updateContract'])->name('crm.contracts.update');
    Route::post('/crm/contracts/{contract}/cancel', [AdminCrmController::class, 'cancelContract'])->name('crm.contracts.cancel');

    Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
    Route::post('/customers/{customer}/notes', [AdminCustomerController::class, 'storeNote'])->name('customers.notes.store');

    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::post('/products/{product}/restock', [AdminProductController::class, 'restock'])->name('products.restock');
    Route::post('/products/{product}/sell', [AdminProductController::class, 'sell'])->name('products.sell');
    Route::post('/products/{product}/toggle', [AdminProductController::class, 'toggle'])->name('products.toggle');

    Route::get('/staff', [AdminStaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [AdminStaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{profile}', [AdminStaffController::class, 'update'])->name('staff.update');
    Route::post('/staff/{profile}/toggle', [AdminStaffController::class, 'toggle'])->name('staff.toggle');

    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');

    Route::get('/customer-care-policy', [\App\Http\Controllers\AdminCustomerCarePolicyController::class, 'edit'])->name('customer-care-policy.edit');
    Route::put('/customer-care-policy', [\App\Http\Controllers\AdminCustomerCarePolicyController::class, 'update'])->name('customer-care-policy.update');

    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [AdminNotificationController::class, 'markAllRead'])->name('notifications.read');

    Route::controller(\App\Http\Controllers\AdminContentController::class)->prefix('content')->name('content.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'edit')->name('create');
        Route::post('/', 'save')->name('store');
        Route::get('/{post}/edit', 'edit')->name('edit');
        Route::put('/{post}', 'save')->name('update');
    });
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/hide', [AdminReviewController::class, 'hide'])->name('reviews.hide');
    Route::post('/reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('/reviews/{review}/reply', [AdminReviewController::class, 'reply'])->name('reviews.reply');

    Route::get('/managers', [AdminManagerController::class, 'index'])->name('managers.index');
    Route::get('/role-permissions', [AdminRolePermissionController::class, 'index'])->name('role-permissions.index');
    Route::put('/role-permissions/{role}', [AdminRolePermissionController::class, 'update'])->name('role-permissions.update');
    Route::post('/managers', [AdminManagerController::class, 'store'])->name('managers.store');
    Route::put('/managers/{admin}', [AdminManagerController::class, 'update'])->name('managers.update');
    Route::put('/managers/{admin}/venues', [AdminManagerController::class, 'updateVenues'])->name('managers.venues');
    Route::put('/managers/{owner}/owner-venues', [AdminManagerController::class, 'updateOwnerVenues'])->name('managers.owner-venues');

    Route::get('/accounts', [AdminAccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts/{user}/toggle', [AdminAccountController::class, 'toggle'])->name('accounts.toggle');
});
