<?php

use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AllocationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Donor;
use App\Http\Controllers\FraudReportController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\Recipient;
use App\Http\Controllers\Rider;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/certificates/verify/{code}', [HomeController::class, 'verifyCertificate'])->name('certificates.verify');

/*
|--------------------------------------------------------------------------
| Any signed-in user (including pending accounts)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/account/status', [AccountStatusController::class, 'show'])->name('account.status');
    Route::post('/account/verification', [AccountStatusController::class, 'storeVerification'])
        ->middleware('throttle:uploads')->name('account.verification');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/settings', [ProfileController::class, 'updateRoleProfile'])->name('profile.settings');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/live/notifications', [NotificationController::class, 'live'])->middleware('throttle:live')->name('live.notifications');
});

/*
|--------------------------------------------------------------------------
| Active participants — shared donation features
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/allocations/{allocation}', [AllocationController::class, 'show'])->name('allocations.show');
    Route::get('/live/allocations/{allocation}', [AllocationController::class, 'live'])->middleware('throttle:live')->name('live.allocation');
    Route::get('/live/allocations/{allocation}/messages', [MessageController::class, 'index'])->middleware('throttle:live')->name('live.messages');
    Route::post('/allocations/{allocation}/messages', [MessageController::class, 'store'])->middleware('throttle:messages')->name('allocations.messages.store');
    Route::post('/allocations/{allocation}/ratings', [RatingController::class, 'store'])->name('allocations.ratings.store');

    Route::get('/handover/{token}', [HandoverController::class, 'show'])->name('handover.scan');
    Route::post('/handover/{token}', [HandoverController::class, 'confirm'])->middleware('throttle:otp')->name('handover.confirm');

    Route::get('/reports', [FraudReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/new', [FraudReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [FraudReportController::class, 'store'])->middleware('throttle:uploads')->name('reports.store');
});

/*
|--------------------------------------------------------------------------
| Donor module
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:donor'])->prefix('donor')->name('donor.')->group(function () {
    Route::get('/', Donor\DashboardController::class)->name('dashboard');

    Route::get('/listings/bulk', [Donor\BulkListingController::class, 'create'])->name('listings.bulk');
    Route::post('/listings/bulk', [Donor\BulkListingController::class, 'store'])->middleware('throttle:uploads')->name('listings.bulk.store');
    Route::resource('listings', Donor\ListingController::class)->except('destroy');
    Route::post('/listings/{listing}/cancel', [Donor\ListingController::class, 'cancel'])->name('listings.cancel');
    Route::post('/listings/{listing}/allocate', [Donor\ListingController::class, 'allocateNow'])->name('listings.allocate');

    Route::resource('recurring', Donor\RecurringDonationController::class)->except('show');
    Route::post('/recurring/{recurring}/toggle', [Donor\RecurringDonationController::class, 'toggle'])->name('recurring.toggle');

    Route::get('/handovers', [Donor\HandoverController::class, 'index'])->name('handovers.index');
    Route::post('/handovers/{allocation}/confirm', [Donor\HandoverController::class, 'confirm'])->middleware('throttle:otp')->name('handovers.confirm');

    Route::get('/impact', [Donor\ImpactController::class, 'index'])->name('impact');
    Route::post('/certificates', [Donor\ImpactController::class, 'issue'])->name('certificates.store');
    Route::get('/certificates/{certificate}/download', [Donor\ImpactController::class, 'download'])->name('certificates.download');
});

/*
|--------------------------------------------------------------------------
| Recipient module
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:recipient'])->prefix('recipient')->name('recipient.')->group(function () {
    Route::get('/', Recipient\DashboardController::class)->name('dashboard');
    Route::get('/food', [Recipient\BrowseController::class, 'index'])->name('listings.index');
    Route::get('/food/{listing}', [Recipient\BrowseController::class, 'show'])->name('listings.show');
    Route::get('/live/food', [Recipient\BrowseController::class, 'live'])->middleware('throttle:live')->name('listings.live');
    Route::post('/food/{listing}/claim', [Recipient\ClaimController::class, 'store'])->middleware('throttle:claims')->name('claims.store');
    Route::get('/claims', [Recipient\ClaimController::class, 'index'])->name('claims.index');
    Route::post('/claims/{claim}/cancel', [Recipient\ClaimController::class, 'cancel'])->name('claims.cancel');
});

/*
|--------------------------------------------------------------------------
| Rider / volunteer module
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:rider'])->prefix('rider')->name('rider.')->group(function () {
    Route::get('/', Rider\DashboardController::class)->name('dashboard');
    Route::get('/tasks', [Rider\TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/history', [Rider\TaskController::class, 'history'])->name('tasks.history');
    Route::get('/tasks/{task}', [Rider\TaskController::class, 'show'])->name('tasks.show');
    Route::post('/tasks/{task}/accept', [Rider\TaskController::class, 'accept'])->name('tasks.accept');
    Route::post('/tasks/{task}/reject', [Rider\TaskController::class, 'reject'])->name('tasks.reject');
    Route::post('/tasks/{task}/pickup', [Rider\TaskController::class, 'pickup'])->middleware('throttle:otp')->name('tasks.pickup');
    Route::post('/tasks/{task}/deliver', [Rider\TaskController::class, 'deliver'])->middleware('throttle:otp')->name('tasks.deliver');
    Route::post('/availability', [Rider\AvailabilityController::class, 'update'])->name('availability');
    Route::get('/rewards', [Rider\AvailabilityController::class, 'rewards'])->name('rewards');
});

/*
|--------------------------------------------------------------------------
| Admin module
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/review', [Admin\UserDecisionController::class, 'review'])->name('users.review');
    Route::get('/users/{user}/request-info', [Admin\UserDecisionController::class, 'requestInfo'])->name('users.request-info');
    Route::get('/users/{user}/approve', [Admin\UserDecisionController::class, 'approve'])->name('users.approve.form');
    Route::get('/users/{user}/reject', [Admin\UserDecisionController::class, 'reject'])->name('users.reject.form');
    Route::get('/users/{user}/suspend', [Admin\UserDecisionController::class, 'suspend'])->name('users.suspend.form');
    Route::get('/users/{user}/outcome', [Admin\UserDecisionController::class, 'outcome'])->name('users.outcome');
    Route::post('/users/{user}/approve', [Admin\UserController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [Admin\UserController::class, 'reject'])->name('users.reject');
    Route::post('/users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/reinstate', [Admin\UserController::class, 'reinstate'])->name('users.reinstate');
    Route::post('/users/{user}/role', [Admin\UserController::class, 'changeRole'])->name('users.role');
    Route::post('/users/{user}/priority', [Admin\UserController::class, 'updatePriority'])->name('users.priority');

    Route::get('/verifications', [Admin\VerificationController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/{verification}/document', [Admin\VerificationController::class, 'document'])->name('verifications.document');

    Route::get('/listings', [Admin\ListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/{listing}', [Admin\ListingController::class, 'show'])->withTrashed()->name('listings.show');
    Route::post('/listings/{listing}/cancel', [Admin\ListingController::class, 'cancel'])->withTrashed()->name('listings.cancel');
    Route::post('/listings/{listing}/dispute', [Admin\ListingController::class, 'dispute'])->withTrashed()->name('listings.dispute');

    Route::get('/deliveries', [Admin\DeliveryController::class, 'index'])->name('deliveries.index');
    Route::post('/deliveries/{allocation}/cancel', [Admin\DeliveryController::class, 'cancel'])->name('deliveries.cancel');

    Route::get('/reports', [Admin\FraudReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [Admin\FraudReportController::class, 'show'])->name('reports.show');
    Route::patch('/reports/{report}', [Admin\FraudReportController::class, 'update'])->name('reports.update');

    Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::patch('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/announcements', [Admin\AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [Admin\AnnouncementController::class, 'store'])->name('announcements.store');

    Route::get('/csr-reports', [Admin\CsrReportController::class, 'index'])->name('csr.index');
    Route::post('/csr-reports', [Admin\CsrReportController::class, 'store'])->name('csr.store');
    Route::get('/csr-reports/{certificate}/download', [Admin\CsrReportController::class, 'download'])->name('csr.download');

    Route::get('/analytics', [Admin\AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/exports/{type}', [Admin\AnalyticsController::class, 'export'])->whereIn('type', ['donations', 'listings', 'users'])->name('exports');
});

require __DIR__.'/auth.php';
