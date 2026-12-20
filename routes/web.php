<?php

use App\Http\Controllers\AllocationController;
use App\Http\Controllers\UnassignController;
use App\Http\Controllers\Admin\HttpReceiveController as AdminHttpReceiveController;
use App\Http\Controllers\Admin\SmppController;
use App\Http\Controllers\Admin\HttpSendController;
use App\Http\Controllers\Admin\CrApiController;
use App\Http\Controllers\Admin\PoolController;
use App\Http\Controllers\Admin\RangeController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::redirect('/dashboard', '/');

    Route::get('numbers', [App\Http\Controllers\NumberController::class, 'index'])->name('numbers.index');
    Route::post('numbers/export', [App\Http\Controllers\NumberController::class, 'export'])->name('numbers.export');
    Route::patch('numbers/{number}/toggleTest', [App\Http\Controllers\NumberController::class, 'toggleTest'])->name('numbers.toggleTest');
    Route::delete('numbers/{number}', [App\Http\Controllers\NumberController::class, 'destroy'])->name('numbers.destroy');

    Route::get('allocate', [AllocationController::class, 'index'])->name('allocate.index');
    Route::post('allocate', [AllocationController::class, 'store'])->name('allocate.store');

    Route::middleware('role:manager,admin')->group(function () {
        Route::get('unassign', [UnassignController::class, 'index'])->name('unassign.index');
        Route::post('unassign', [UnassignController::class, 'store'])->name('unassign.store');
    });

    Route::get('allocate/{allocation}/download', [AllocationController::class, 'download'])->name('allocate.download');
    Route::post('numbers/bulk', [App\Http\Controllers\NumberController::class, 'bulk'])->name('numbers.bulk');

    Route::get('profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [App\Http\Controllers\ProfileController::class, 'password'])->name('profile.password');
    Route::post('profile/token', [App\Http\Controllers\ProfileController::class, 'regenerateToken'])->name('profile.token');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('cli-lists', [App\Http\Controllers\Admin\CliListController::class, 'index'])->name('cli-lists.index');
        Route::post('cli-lists', [App\Http\Controllers\Admin\CliListController::class, 'store'])->name('cli-lists.store');
        Route::put('cli-lists/{cliList}', [App\Http\Controllers\Admin\CliListController::class, 'update'])->name('cli-lists.update');
        Route::delete('cli-lists/{cliList}', [App\Http\Controllers\Admin\CliListController::class, 'destroy'])->name('cli-lists.destroy');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/upload', [SettingController::class, 'upload'])->name('settings.upload');
        Route::resource('ranges', RangeController::class);
        Route::get('pool', [PoolController::class, 'index'])->name('pool.index');
        Route::post('pool', [PoolController::class, 'store'])->name('pool.store');
        Route::get('http-receive', [AdminHttpReceiveController::class, 'index'])->name('http-receive.index');
        Route::post('http-receive', [AdminHttpReceiveController::class, 'store'])->name('http-receive.store');
        Route::put('http-receive/{connection}', [AdminHttpReceiveController::class, 'update'])->name('http-receive.update');
        Route::delete('http-receive/{connection}', [AdminHttpReceiveController::class, 'destroy'])->name('http-receive.destroy');

        Route::get('smpp', [SmppController::class, 'index'])->name('smpp.index');
        Route::get('smpp/send', [SmppController::class, 'sendIndex'])->name('smpp.send');
        Route::post('smpp', [SmppController::class, 'store'])->name('smpp.store');
        Route::post('smpp/test', [SmppController::class, 'sendTestForm'])->name('smpp.test');
        Route::post('smpp/{connection}/stop', [SmppController::class, 'stop'])->name('smpp.stop');
        Route::post('smpp/{connection}/restart', [SmppController::class, 'restart'])->name('smpp.restart');
        Route::post('smpp/{connection}/test', [SmppController::class, 'sendTest'])->name('smpp.sendTest');
        Route::delete('smpp/{connection}', [SmppController::class, 'destroy'])->name('smpp.destroy');

        Route::get('http/send', [HttpSendController::class, 'index'])->name('http-send.index');
        Route::post('http/send', [HttpSendController::class, 'store'])->name('http-send.store');
        Route::delete('http/send/{connection}', [HttpSendController::class, 'destroy'])->name('http-send.destroy');

        Route::get('crapi', [CrApiController::class, 'index'])->name('crapi.index');
        Route::post('crapi', [CrApiController::class, 'store'])->name('crapi.store');
        Route::delete('crapi/{connection}', [CrApiController::class, 'destroy'])->name('crapi.destroy');
    });
});
