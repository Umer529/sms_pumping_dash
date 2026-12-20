<?php

use App\Http\Controllers\Api\HttpReceiveController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// The URL providers are given. GET and POST (JSON or form) behave the same.
Route::match(['get', 'post'], '/apis', [HttpReceiveController::class, 'store'])
    ->middleware('App\Http\Middleware\WhitelistProviderIp')
    ->name('api.apis');

Route::match(['get', 'post'], '/sms/receive', [HttpReceiveController::class, 'store'])
    ->middleware('App\Http\Middleware\WhitelistProviderIp')
    ->name('api.sms.receive');
