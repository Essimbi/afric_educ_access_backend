<?php

use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\AccessLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Afric'Éduc Access Backend
|--------------------------------------------------------------------------
*/

// Public Authentication
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

// Authenticated Routes
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

    // Auth & Profile
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::get('/users/me/profile', [UserController::class, 'profile']);
    Route::patch('/users/me/profile', [UserController::class, 'updateProfile']);
    Route::get('/users/me/badge', [BadgeController::class, 'myBadge']);

    // Access Control (Verification)
    Route::post('/access/verify', [AccessControlController::class, 'verify'])->middleware('throttle:10,1');

    // User Access Logs History (own logs)
    Route::get('/access-logs/me', [AccessLogController::class, 'myLogs']);

    // Badge Owner View
    Route::get('/badges/{badge}', [BadgeController::class, 'show']);

    // Admin Only Routes
    Route::middleware('role:admin')->group(function () {
        // User Management
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::patch('/users/{user}/activate', [UserController::class, 'activate']);
        Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate']);

        // Badge Management
        Route::post('/badges', [BadgeController::class, 'store']);
        Route::patch('/badges/{badge}/disable', [BadgeController::class, 'disable']);
        Route::patch('/badges/{badge}/reactivate', [BadgeController::class, 'reactivate']);
        Route::patch('/badges/{badge}/renew', [BadgeController::class, 'renew']);

        // Global Access Audit Logs
        Route::get('/access-logs', [AccessLogController::class, 'index']);
    });
});
