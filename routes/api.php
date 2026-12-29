<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (versioned under /api/v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Public: authentication
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);

    // Protected: Sanctum Bearer token
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        // Role-scoped example (admin only)
        Route::middleware('role:admin')->get('admin/ping', function () {
            return response()->json([
                'success' => true,
                'message' => 'Admin access granted.',
                'data' => ['role' => 'admin'],
                'meta' => null,
            ]);
        });
    });
});
