<?php

use App\Http\Controllers\Api\HttpReceiveController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/sms/receive', [HttpReceiveController::class, 'store'])
    ->middleware('App\Http\Middleware\WhitelistProviderIp')
    ->name('api.sms.receive');
