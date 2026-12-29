<?php

use App\Http\Controllers\Api\V1\Admin\AdminBookingController;
use App\Http\Controllers\Api\V1\Admin\AdminDepartureController;
use App\Http\Controllers\Api\V1\Admin\AdminPackageController;
use App\Http\Controllers\Api\V1\Admin\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\DestinationController;
use App\Http\Controllers\Api\V1\PackageController;
use App\Http\Controllers\Api\V1\PaymentController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (versioned under /api/v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    /*
    | Public: health check
    */
    Route::get('health', function () {
        $databaseConnected = true;
        $databaseError = null;

        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $databaseConnected = false;
            $databaseError = $e->getMessage();
        }

        return response()->json([
            'success' => true,
            'message' => 'Ghurbo API is healthy.',
            'data' => [
                'app' => config('app.name'),
                'environment' => app()->environment(),
                'status' => $databaseConnected ? 'ok' : 'degraded',
                'database' => [
                    'driver' => config('database.default'),
                    'connected' => $databaseConnected,
                    'error' => $databaseError,
                ],
                'timezone' => 'Asia/Dhaka',
                'timestamp' => now()->timezone('Asia/Dhaka')->toIso8601String(),
            ],
            'meta' => null,
        ], $databaseConnected ? 200 : 503);
    });

    /*
    | Public: authentication
    */
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);

    /*
    | Public: catalog (Web + Flutter)
    */
    Route::get('destinations', [DestinationController::class, 'index']);
    Route::get('destinations/{slug}', [DestinationController::class, 'show']);
    Route::get('packages', [PackageController::class, 'index']);
    Route::get('packages/{slug}', [PackageController::class, 'show']);

    /*
    | Public: payment gateway callback (idempotent on gateway + trx_id)
    */
    Route::post('payments/webhook', [PaymentController::class, 'webhook']);

    /*
    | Protected: Sanctum Bearer token (+ demo-mode guard)
    */
    Route::middleware(['auth:sanctum', 'demo'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        // Bookings (hold -> pending_payment -> confirmed)
        Route::get('bookings', [BookingController::class, 'index']);
        Route::post('bookings/hold', [BookingController::class, 'hold']);
        Route::get('bookings/{code}', [BookingController::class, 'show']);
        Route::post('bookings/{code}/cancel', [BookingController::class, 'cancel']);

        // Payments (simulated gateways)
        Route::post('payments/initiate', [PaymentController::class, 'initiate']);

        // Admin / Operator
        Route::middleware('role:admin,operator')->prefix('admin')->group(function () {
            Route::get('analytics', [AnalyticsController::class, 'index']);

            Route::get('bookings', [AdminBookingController::class, 'index']);
            Route::get('bookings/{code}', [AdminBookingController::class, 'show']);

            Route::apiResource('packages', AdminPackageController::class);
            Route::apiResource('departures', AdminDepartureController::class);
        });
    });
});
