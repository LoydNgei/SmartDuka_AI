<?php

use App\Http\Controllers\SmsWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| SmartDuka AI API endpoints for Africa's Talking SMS integration.
|
*/

// Africa's Talking SMS Webhooks
Route::prefix('sms')->group(function () {
    // Main SMS callback - processes async via queue
    Route::post('/callback', [SmsWebhookController::class, 'handle']);

    // Sync endpoint for testing (returns response immediately)
    Route::post('/callback/sync', [SmsWebhookController::class, 'handleSync']);

    // Delivery report callback (optional)
    Route::post('/delivery', [SmsWebhookController::class, 'deliveryReport']);
});

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'SmartDuka AI',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Authenticated user endpoint (for future expansion)
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
