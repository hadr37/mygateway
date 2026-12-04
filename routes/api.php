<?php

use App\Http\Controllers\Api\GatewayController;
use App\Http\Controllers\GowaWebhookController;
use App\Http\Middleware\DeviceToken;
use Illuminate\Support\Facades\Route;

// Events from the GOWA engine (signed per device with HMAC).
Route::post('/gowa/webhook/{gowaId}', GowaWebhookController::class)->name('gowa.webhook');

// Fonnte-compatible API. Fonnte clients use POST; GET is accepted too.
Route::middleware([DeviceToken::class, 'throttle:gateway'])->group(function () {
    Route::match(['get', 'post'], '/send', [GatewayController::class, 'send']);
    Route::match(['get', 'post'], '/validate', [GatewayController::class, 'validateNumbers']);
    Route::match(['get', 'post'], '/device', [GatewayController::class, 'deviceInfo']);
    Route::match(['get', 'post'], '/status', [GatewayController::class, 'messageStatus']);
    Route::match(['get', 'post'], '/get-whatsapp-group', [GatewayController::class, 'groups']);
    Route::match(['get', 'post'], '/qr', [GatewayController::class, 'qr']);
    Route::match(['get', 'post'], '/disconnect', [GatewayController::class, 'disconnect']);
});
