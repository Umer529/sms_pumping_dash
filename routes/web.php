<?php

use App\Http\Controllers\AllocationController;
use App\Http\Controllers\UnassignController;
use App\Http\Controllers\Admin\HttpReceiveController as AdminHttpReceiveController;
use App\Http\Controllers\Admin\SmppController;
use App\Http\Controllers\Admin\SmppLogController;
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
// Phones reopen /logout as a plain page load after a failed press. A GET must not sign anyone out,
// so it only sends them on: the login page, or the dashboard if they are still signed in.
Route::get('/logout', fn () => redirect()->route('login'));

// Bare 'role' only checks the account (and everyone above it) is still active.
Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::redirect('/dashboard', '/');

    Route::get('numbers', [App\Http\Controllers\NumberController::class, 'index'])->name('numbers.index');
    Route::post('numbers/export', [App\Http\Controllers\NumberController::class, 'export'])->name('numbers.export');
    Route::patch('numbers/{number}/toggleTest', [App\Http\Controllers\NumberController::class, 'toggleTest'])->name('numbers.toggleTest');
    Route::delete('numbers/{number}', [App\Http\Controllers\NumberController::class, 'destroy'])->name('numbers.destroy');

    Route::get('allocate', [AllocationController::class, 'index'])->name('allocate.index');
    Route::post('allocate', [AllocationController::class, 'store'])->name('allocate.store');

    // Platform-wide, on purpose: it answers "is this sender live anywhere",
    // which is useless if narrowed to the ranges the viewer already holds.
    Route::middleware('role:agent,manager,admin,client')->group(function () {
        Route::get('cli-search', [App\Http\Controllers\CliSearchController::class, 'index'])->name('cli-search.index');
    });

    // Chat along the account tree; every action re-checks room membership.
    Route::prefix('chat')->name('chat.')->controller(App\Http\Controllers\ChatController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('settings', 'settings')->name('settings');
        Route::post('start/{other}', 'start')->name('start');
        Route::get('rooms/{room}/messages', 'poll')->name('poll');
        Route::post('rooms/{room}/messages', 'send')->middleware('throttle:30,1')->name('send');
        Route::patch('rooms/{room}/replies', 'replies')->name('replies');
        Route::post('rooms/{room}/lock', 'lock')->name('lock');
        Route::post('rooms/{room}/unlock', 'unlock')->middleware('throttle:10,1')->name('unlock');
        Route::post('rooms/{room}/unlock-for-good', 'unlockForGood')->middleware('throttle:10,1')->name('unlock-for-good');
    });

    // The smaller IMS panel pages, each scoped in the controller. Only the clients.* routes below the index write.
    Route::controller(App\Http\Controllers\AgentPanelController::class)->group(function () {
        Route::get('test-panel', 'testPanel')->middleware('role:agent,manager,admin,client')->name('test-panel.index');
        Route::get('clients', 'clients')->middleware('role:agent,manager')->name('clients.index');
        Route::post('clients', 'storeChild')->middleware('role:agent,manager')->name('clients.store');
        Route::put('clients/{user}', 'updateChild')->middleware('role:agent,manager')->name('clients.update');
        Route::patch('clients/{user}/toggle', 'toggleChild')->middleware('role:agent,manager')->name('clients.toggle');
        Route::delete('clients/{user}', 'destroyChild')->middleware('role:agent,manager')->name('clients.destroy');
        Route::get('notifications', 'notifications')->name('notifications.index');
        Route::get('credits', 'credits')->middleware('role:agent,manager,client')->name('credits.index');
        Route::get('audit', 'audit')->name('audit.index');
    });

    // Own traffic. Admins have the full reports under the SMS Module instead.
    Route::middleware('role:agent,manager,client')->group(function () {
        Route::get('my-sms', [App\Http\Controllers\MySmsController::class, 'index'])->name('my-sms.index');
        Route::view('rest-api', 'rest-api.index')->name('rest-api.index');
    });

    // Agent self-service: ask for numbers, ask to be paid.
    Route::middleware('role:agent')->group(function () {
        Route::get('request-numbers', [App\Http\Controllers\RequestNumbersController::class, 'index'])->name('request-numbers.index');
        Route::post('request-numbers', [App\Http\Controllers\RequestNumbersController::class, 'store'])->name('request-numbers.store');

        Route::get('bulk-add', [App\Http\Controllers\BulkAddController::class, 'index'])->name('bulk-add.index');
        Route::post('bulk-add', [App\Http\Controllers\BulkAddController::class, 'store'])->middleware('throttle:30,1')->name('bulk-add.store');
        Route::get('bulk-add/{bulkAdd}/download', [App\Http\Controllers\BulkAddController::class, 'download'])->name('bulk-add.download');
    });

    Route::middleware('role:agent,manager,client')->group(function () {
        Route::get('payouts', [App\Http\Controllers\PayoutController::class, 'index'])->name('payouts.index');
        Route::post('payouts', [App\Http\Controllers\PayoutController::class, 'store'])->name('payouts.store');
        Route::delete('payouts/{paymentRequest}', [App\Http\Controllers\PayoutController::class, 'destroy'])->name('payouts.destroy');
    });

    Route::middleware('role:manager,admin')->group(function () {
        Route::get('unassign', [UnassignController::class, 'index'])->name('unassign.index');
        Route::post('unassign', [UnassignController::class, 'store'])->name('unassign.store');
        Route::post('unassign/block', [UnassignController::class, 'block'])->name('unassign.block');
    });

    Route::get('allocate/{allocation}/download', [AllocationController::class, 'download'])->name('allocate.download');
    Route::post('numbers/return', [App\Http\Controllers\NumberController::class, 'giveBack'])->middleware('role:client')->name('numbers.return');
    Route::post('numbers/bulk', [App\Http\Controllers\NumberController::class, 'bulk'])->name('numbers.bulk');

    Route::get('profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [App\Http\Controllers\ProfileController::class, 'password'])->name('profile.password');
    Route::post('profile/token', [App\Http\Controllers\ProfileController::class, 'regenerateToken'])->name('profile.token');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('news', [App\Http\Controllers\Admin\NewsController::class, 'index'])->name('news.index');
        Route::post('news', [App\Http\Controllers\Admin\NewsController::class, 'store'])->name('news.store');
        Route::put('news/{news}', [App\Http\Controllers\Admin\NewsController::class, 'update'])->name('news.update');
        Route::delete('news/{news}', [App\Http\Controllers\Admin\NewsController::class, 'destroy'])->name('news.destroy');

        Route::get('billing/credit-notes', [App\Http\Controllers\Admin\CreditNoteController::class, 'index'])->name('credit-notes.index');
        Route::post('billing/credit-notes/generate', [App\Http\Controllers\Admin\CreditNoteController::class, 'generate'])->name('credit-notes.generate');
        Route::post('billing/credit-notes/{creditNote}/complete', [App\Http\Controllers\Admin\CreditNoteController::class, 'complete'])->name('credit-notes.complete');
        Route::delete('billing/credit-notes/{creditNote}', [App\Http\Controllers\Admin\CreditNoteController::class, 'destroy'])->name('credit-notes.destroy');

        Route::get('billing/payment-requests', [App\Http\Controllers\Admin\PaymentRequestController::class, 'index'])->name('payment-requests.index');
        Route::post('billing/payment-requests/{paymentRequest}/approve', [App\Http\Controllers\Admin\PaymentRequestController::class, 'approve'])->name('payment-requests.approve');
        Route::post('billing/payment-requests/{paymentRequest}/reject', [App\Http\Controllers\Admin\PaymentRequestController::class, 'reject'])->name('payment-requests.reject');
        Route::post('billing/payment-requests/{paymentRequest}/pay', [App\Http\Controllers\Admin\PaymentRequestController::class, 'pay'])->name('payment-requests.pay');

        Route::get('sms/details', [App\Http\Controllers\Admin\SmsReportController::class, 'details'])->name('sms.details');
        Route::get('sms/summary', [App\Http\Controllers\Admin\SmsReportController::class, 'summary'])->name('sms.summary');
        Route::get('sms/agent-stats', [App\Http\Controllers\Admin\SmsReportController::class, 'agentStats'])->name('sms.agent-stats');
        Route::get('sms/range-stats', [App\Http\Controllers\Admin\SmsReportController::class, 'rangeStats'])->name('sms.range-stats');
        Route::get('sms/failed', [App\Http\Controllers\Admin\SmsReportController::class, 'failed'])->name('sms.failed');

        Route::get('accounts/managers', [App\Http\Controllers\Admin\ManagerController::class, 'index'])->name('managers.index');
        Route::post('accounts/managers', [App\Http\Controllers\Admin\ManagerController::class, 'store'])->name('managers.store');
        Route::post('accounts/managers/assign', [App\Http\Controllers\Admin\ManagerController::class, 'assign'])->name('managers.assign');
        Route::put('accounts/managers/{user}/password', [App\Http\Controllers\Admin\ManagerController::class, 'password'])->name('managers.password');
        Route::patch('accounts/managers/{user}/toggle', [App\Http\Controllers\Admin\ManagerController::class, 'toggle'])->name('managers.toggle');
        Route::delete('accounts/managers/{user}', [App\Http\Controllers\Admin\ManagerController::class, 'destroy'])->name('managers.destroy');

        Route::get('accounts/agents', [App\Http\Controllers\Admin\AgentAccountController::class, 'index'])->name('agents.index');
        Route::get('accounts/agents/add', [App\Http\Controllers\Admin\AgentAccountController::class, 'create'])->name('agents.create');
        Route::post('accounts/agents', [App\Http\Controllers\Admin\AgentAccountController::class, 'store'])->name('agents.store');
        Route::get('accounts/agents/{user}/edit', [App\Http\Controllers\Admin\AgentAccountController::class, 'edit'])->name('agents.edit');
        Route::put('accounts/agents/{user}', [App\Http\Controllers\Admin\AgentAccountController::class, 'update'])->name('agents.update');
        Route::patch('accounts/agents/{user}/toggle', [App\Http\Controllers\Admin\AgentAccountController::class, 'toggle'])->name('agents.toggle');
        Route::delete('accounts/agents/{user}', [App\Http\Controllers\Admin\AgentAccountController::class, 'destroy'])->name('agents.destroy');

        Route::get('accounts/performance', [App\Http\Controllers\Admin\AgentPerformanceController::class, 'index'])->name('performance.index');

        Route::get('accounts/test', [App\Http\Controllers\Admin\TestAccountController::class, 'index'])->name('test-accounts.index');
        Route::post('accounts/test', [App\Http\Controllers\Admin\TestAccountController::class, 'store'])->name('test-accounts.store');
        Route::put('accounts/test/{user}', [App\Http\Controllers\Admin\TestAccountController::class, 'update'])->name('test-accounts.update');
        Route::delete('accounts/test/{user}', [App\Http\Controllers\Admin\TestAccountController::class, 'destroy'])->name('test-accounts.destroy');

        Route::get('accounts/clients', [App\Http\Controllers\Admin\ClientAccountController::class, 'index'])->name('clients.index');
        Route::put('accounts/clients/{user}/password', [App\Http\Controllers\Admin\ClientAccountController::class, 'password'])->name('clients.password');
        Route::patch('accounts/clients/{user}/toggle', [App\Http\Controllers\Admin\ClientAccountController::class, 'toggle'])->name('clients.toggle');

        Route::get('whatsapp', [App\Http\Controllers\Admin\WhatsappBotController::class, 'index'])->name('whatsapp.index');
        Route::post('whatsapp/pair', [App\Http\Controllers\Admin\WhatsappBotController::class, 'pair'])->name('whatsapp.pair');
        Route::post('whatsapp/reset', [App\Http\Controllers\Admin\WhatsappBotController::class, 'reset'])->name('whatsapp.reset');
        Route::get('whatsapp/control', [App\Http\Controllers\Admin\WhatsappBotController::class, 'control'])->name('whatsapp.control');
        Route::put('whatsapp/control', [App\Http\Controllers\Admin\WhatsappBotController::class, 'saveControl'])->name('whatsapp.saveControl');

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
        Route::post('pool/test-numbers', [PoolController::class, 'topUpTestNumbers'])->name('pool.test-numbers');
        Route::post('pool/test-numbers/{range}', [PoolController::class, 'rePickTestNumbers'])->name('pool.re-pick');
        Route::get('http-receive', [AdminHttpReceiveController::class, 'index'])->name('http-receive.index');
        Route::post('http-receive', [AdminHttpReceiveController::class, 'store'])->name('http-receive.store');
        Route::put('http-receive/{connection}', [AdminHttpReceiveController::class, 'update'])->name('http-receive.update');
        Route::delete('http-receive/{connection}', [AdminHttpReceiveController::class, 'destroy'])->name('http-receive.destroy');

        Route::get('smpp', [SmppController::class, 'index'])->name('smpp.index');
        Route::get('smpp/send', [SmppController::class, 'sendIndex'])->name('smpp.send');
        Route::post('smpp', [SmppController::class, 'store'])->name('smpp.store');
        Route::post('smpp/test', [SmppController::class, 'sendTestForm'])->name('smpp.test');
        Route::get('smpp/logs/{connection}', [SmppLogController::class, 'show'])->name('smpp.log');
        Route::delete('smpp/logs/{connection}', [SmppLogController::class, 'clear'])->name('smpp.log.clear');
        Route::put('smpp/{connection}', [SmppController::class, 'update'])->name('smpp.update');
        Route::post('smpp/{connection}/stop', [SmppController::class, 'stop'])->name('smpp.stop');
        Route::post('smpp/{connection}/restart', [SmppController::class, 'restart'])->name('smpp.restart');
        Route::delete('smpp/{connection}', [SmppController::class, 'destroy'])->name('smpp.destroy');

        Route::get('http/send', [HttpSendController::class, 'index'])->name('http-send.index');
        Route::post('http/send', [HttpSendController::class, 'store'])->name('http-send.store');
        Route::delete('http/send/{connection}', [HttpSendController::class, 'destroy'])->name('http-send.destroy');

        Route::get('crapi', [CrApiController::class, 'index'])->name('crapi.index');
        Route::post('crapi', [CrApiController::class, 'store'])->name('crapi.store');
        Route::delete('crapi/{connection}', [CrApiController::class, 'destroy'])->name('crapi.destroy');
    });
});
