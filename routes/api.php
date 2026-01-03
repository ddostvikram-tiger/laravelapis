<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Test route to check API
Route::get('/test', function () {
    return response()->json([
        'message' => 'API is working!',
        'status' => 'success',
        'timestamp' => now(),
        'endpoints' => [
            'POST /api/auth/check-user' => 'Check if user exists',
            'POST /api/auth/send-otp' => 'Send OTP to email/phone',
            'POST /api/auth/login' => 'Login with OTP',
            'POST /api/auth/signup' => 'Signup with OTP',
            'POST /api/auth/logout' => 'Logout (requires token)',
            'GET /api/auth/me' => 'Get current user (requires token)'
        ]
    ]);
});

// Auth routes
Route::prefix('auth')->group(function () {
    // Check user existence
    Route::post('/check-user', [AuthController::class, 'checkUser']);
    
    // Send OTP
    Route::post('/send-otp', [AuthController::class, 'sendOtp']);
    
    // Login with OTP
    Route::post('/login', [AuthController::class, 'login']);
    
    // Signup with OTP
    Route::post('/signup', [AuthController::class, 'signup']);
    
    // Protected routes (require authentication)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// Fallback route
Route::fallback(function () {
    return response()->json([
        'message' => 'API endpoint not found. Check /api/test for available endpoints.',
        'status' => 'error'
    ], 404);
});