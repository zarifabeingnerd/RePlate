<?php

/*
| Mobile API, version 1 (prefix /api/v1). Bearer tokens via Laravel Sanctum.
| Every endpoint calls the same services, policies and rate limits as the website.
*/

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AllocationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Donor;
use App\Http\Controllers\Api\MetaController;
use App\Http\Controllers\Api\Recipient;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\Rider;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::get('/meta', MetaController::class)->middleware('throttle:60,1,meta');
    Route::middleware('throttle:10,1,api-auth')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    });

    // Any signed-in user, including accounts that still wait for approval.
    Route::middleware(['auth:sanctum', 'throttle:live'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::put('/auth/password', [AuthController::class, 'changePassword'])->middleware('throttle:otp');

        Route::get('/account/verification', [AccountController::class, 'verification']);
        Route::post('/account/verification', [AccountController::class, 'storeVerification'])->middleware('throttle:uploads');
        Route::patch('/profile', [AccountController::class, 'updateProfile']);
        Route::patch('/profile/settings', [AccountController::class, 'updateSettings']);
        Route::delete('/profile', [AccountController::class, 'destroy'])->middleware('throttle:otp');
        Route::get('/badges', [AccountController::class, 'badges']);
        Route::get('/notifications', [AccountController::class, 'notifications']);
        Route::get('/notifications/unread', [AccountController::class, 'unreadCount']);
        Route::post('/notifications/read-all', [AccountController::class, 'readAllNotifications']);
        Route::post('/notifications/{id}/read', [AccountController::class, 'readNotification']);
    });

    Route::middleware(['auth:sanctum', 'active', 'throttle:live'])->group(function () {
        Route::get('/allocations/{allocation}', [AllocationController::class, 'show']);
        Route::get('/allocations/{allocation}/messages', [AllocationController::class, 'messages']);
        Route::post('/allocations/{allocation}/messages', [AllocationController::class, 'storeMessage'])->middleware('throttle:messages');
        Route::post('/allocations/{allocation}/ratings', [AllocationController::class, 'rate']);
        Route::get('/handover/{token}', [AllocationController::class, 'scan'])->middleware('throttle:otp');
        Route::post('/handover/{token}', [AllocationController::class, 'confirmScan'])->middleware('throttle:otp');
        Route::get('/reports', [ReportController::class, 'index']);
        Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:uploads');

        Route::middleware('role:donor')->prefix('donor')->group(function () {
            Route::get('/home', [Donor\ImpactController::class, 'home']);
            Route::get('/listings', [Donor\ListingController::class, 'index']);
            Route::post('/listings', [Donor\ListingController::class, 'store'])->middleware('throttle:uploads');
            Route::post('/listings/bulk', [Donor\ListingController::class, 'bulk'])->middleware('throttle:uploads');
            Route::get('/listings/{listing}', [Donor\ListingController::class, 'show']);
            Route::match(['put', 'patch'], '/listings/{listing}', [Donor\ListingController::class, 'update']);
            Route::post('/listings/{listing}/cancel', [Donor\ListingController::class, 'cancel']);
            Route::post('/listings/{listing}/allocate', [Donor\ListingController::class, 'allocateNow']);
            Route::get('/recurring', [Donor\RecurringController::class, 'index']);
            Route::post('/recurring', [Donor\RecurringController::class, 'store']);
            Route::match(['put', 'patch'], '/recurring/{recurring}', [Donor\RecurringController::class, 'update']);
            Route::post('/recurring/{recurring}/toggle', [Donor\RecurringController::class, 'toggle']);
            Route::delete('/recurring/{recurring}', [Donor\RecurringController::class, 'destroy']);
            Route::get('/handovers', [Donor\ImpactController::class, 'handovers']);
            Route::post('/handovers/{allocation}/confirm', [AllocationController::class, 'confirmPickup'])->middleware('throttle:otp');
            Route::get('/impact', [Donor\ImpactController::class, 'impact']);
            Route::post('/certificates', [Donor\ImpactController::class, 'issue']);
            Route::get('/certificates/{certificate}/download', [Donor\ImpactController::class, 'download']);
        });

        Route::middleware('role:recipient')->prefix('recipient')->group(function () {
            Route::get('/home', [Recipient\FoodController::class, 'home']);
            Route::get('/food', [Recipient\FoodController::class, 'index']);
            Route::get('/food/{listing}', [Recipient\FoodController::class, 'show']);
            Route::post('/food/{listing}/claim', [Recipient\FoodController::class, 'claim'])->middleware('throttle:claims');
            Route::get('/claims', [Recipient\FoodController::class, 'claims']);
            Route::post('/claims/{claim}/cancel', [Recipient\FoodController::class, 'cancelClaim']);
        });

        Route::middleware('role:rider')->prefix('rider')->group(function () {
            Route::get('/home', [Rider\TaskController::class, 'home']);
            Route::post('/availability', [Rider\TaskController::class, 'availability']);
            Route::get('/tasks/history', [Rider\TaskController::class, 'history']);
            Route::get('/tasks/{task}', [Rider\TaskController::class, 'show']);
            Route::post('/tasks/{task}/accept', [Rider\TaskController::class, 'accept']);
            Route::post('/tasks/{task}/reject', [Rider\TaskController::class, 'reject']);
            Route::post('/tasks/{task}/pickup', [Rider\TaskController::class, 'pickup'])->middleware('throttle:otp');
            Route::post('/tasks/{task}/deliver', [Rider\TaskController::class, 'deliver'])->middleware('throttle:otp');
        });

        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/overview', [Admin\AdminController::class, 'overview']);
            Route::get('/users', [Admin\UserController::class, 'index']);
            Route::get('/users/{user}', [Admin\UserController::class, 'show']);
            Route::post('/users/{user}/approve', [Admin\UserController::class, 'approve']);
            Route::post('/users/{user}/reject', [Admin\UserController::class, 'reject']);
            Route::post('/users/{user}/suspend', [Admin\UserController::class, 'suspend']);
            Route::post('/users/{user}/reinstate', [Admin\UserController::class, 'reinstate']);
            Route::get('/verifications/{verification}/document', [Admin\UserController::class, 'document']);
            Route::get('/listings', [Admin\AdminController::class, 'listings']);
            Route::post('/listings/{listing}/cancel', [Admin\AdminController::class, 'cancelListing']);
            Route::get('/deliveries', [Admin\AdminController::class, 'deliveries']);
            Route::post('/deliveries/{allocation}/cancel', [Admin\AdminController::class, 'cancelDelivery']);
            Route::get('/reports', [Admin\AdminController::class, 'reports']);
            Route::patch('/reports/{report}', [Admin\AdminController::class, 'updateReport']);
            Route::get('/announcements', [Admin\AdminController::class, 'announcements']);
            Route::post('/announcements', [Admin\AdminController::class, 'announce'])->middleware('throttle:uploads');
        });
    });
});
