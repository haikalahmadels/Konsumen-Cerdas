<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\MasterController;
use App\Http\Controllers\Api\V1\RiskIndicatorController;
use Illuminate\Support\Facades\Route;

// Mounted at /api/v1 (bootstrap/app.php).
Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::get('platforms', [MasterController::class, 'platforms']);
Route::get('product-categories', [MasterController::class, 'productCategories']);
Route::get('risk-indicators', [RiskIndicatorController::class, 'index']);

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // Admin endpoints (docs/API.md §12) are added here by each feature plan.
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        //
    });
});
