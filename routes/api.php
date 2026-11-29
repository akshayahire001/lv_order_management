<?php

use App\Http\Controllers\Api\AdminReportController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::post('webhooks/payment', PaymentWebhookController::class)
    ->middleware('payment.webhook.signature');

Route::middleware('auth:sanctum')->group(function () {
    // Read access for every role (customers see active products only); writes are admin-only via ProductPolicy.
    Route::apiResource('products', ProductController::class);

    // Customers place and see only their own orders (OrderPolicy); admins can view all.
    Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store']);

    Route::middleware('role:admin')->prefix('admin/reports')->group(function () {
        Route::get('top-products', [AdminReportController::class, 'topProducts']);
    });
});
