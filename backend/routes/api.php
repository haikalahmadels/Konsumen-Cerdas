<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

// Mounted at /api/v1 (bootstrap/app.php).
Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
