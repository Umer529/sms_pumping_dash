<?php

use App\Http\Controllers\Api\HttpReceiveController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Agent-panel REST API: Bearer api_token, read-only, scoped to the caller's subtree.
// The token middleware runs first so the limit is counted per account.
Route::prefix('v1')->name('api.v1.')
    ->middleware([App\Http\Middleware\AuthenticateApiToken::class, 'throttle:60,1'])
    ->controller(App\Http\Controllers\Api\V1Controller::class)
    ->group(function () {
        Route::get('me', 'me')->name('me');
        Route::get('numbers', 'numbers')->name('numbers');
        Route::get('sms', 'sms')->name('sms');
        Route::get('stats', 'stats')->name('stats');
    });

// WhatsApp daemon bridge, guarded by the X-Bot-Secret shared secret.
Route::prefix('internal/wa')->controller(App\Http\Controllers\Api\WaBridgeController::class)->group(function () {
    Route::post('sync', 'sync')->name('api.wa.sync');
    Route::post('message', 'message')->name('api.wa.message');
});

// The URL providers are given. GET and POST (JSON or form) behave the same.
Route::match(['get', 'post'], '/apis', [HttpReceiveController::class, 'store'])
    ->middleware('App\Http\Middleware\WhitelistProviderIp')
    ->name('api.apis');

Route::match(['get', 'post'], '/sms/receive', [HttpReceiveController::class, 'store'])
    ->middleware('App\Http\Middleware\WhitelistProviderIp')
    ->name('api.sms.receive');
