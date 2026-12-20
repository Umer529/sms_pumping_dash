<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\WaBridgeController;
use App\Http\Controllers\Controller;
use App\Models\NumberAllocation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * WhatsApp bot admin pages. The daemon (wa-bot/, the sms_wa container)
 * picks pair/reset requests up from the settings table through
 * WaBridgeController and reports its live state into the cache.
 */
class WhatsappBotController extends Controller
{
    public function index(): View
    {
        return view('admin.whatsapp.index', [
            'botPhone' => Setting::get('wa_bot_phone'),
            'state' => Cache::get(WaBridgeController::STATE_KEY),
            'pending' => Setting::get('wa_pair_request') || Setting::get('wa_reset_request'),
            'linked' => User::whereIn('role', ['agent', 'client'])
                ->whereNotNull('phone')
                ->orderByDesc('created_at')
                ->get(),
            'autoCreated' => User::where('created_via', 'wa_bot')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function pair(Request $request): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'regex:/^[0-9]{8,15}$/']]);

        Setting::put('wa_bot_phone', $request->phone, $request->user()->id);
        Setting::put('wa_pair_request', now()->toIso8601String(), $request->user()->id);

        return back()->with('status', 'Pairing requested. The code appears here within a few seconds.');
    }

    public function reset(Request $request): RedirectResponse
    {
        Setting::put('wa_pair_request', null);
        Setting::put('wa_reset_request', now()->toIso8601String(), $request->user()->id);

        return back()->with('status', 'Logout requested. The bot unlinks within a few seconds.');
    }

    public function control(): View
    {
        $limit = (int) Setting::get('daily_max_per_agent', '1000');

        $today = NumberAllocation::where('allocated_at', '>=', now()->startOfDay())
            ->selectRaw('agent_id, sum(given) as today')
            ->groupBy('agent_id')
            ->pluck('today', 'agent_id');

        return view('admin.whatsapp.control', [
            'maxPerRequest' => (int) Setting::get('wa_max_alloc_per_request', '300'),
            'dailyPerAgent' => $limit,
            'maxSignups' => (int) Setting::get('wa_daily_max_signups', '30'),
            'signupManager' => Setting::get('wa_signup_manager_id'),
            'managers' => User::where('role', 'manager')->where('status', 'active')->orderBy('username')->pluck('username', 'id'),
            'todayPerAgent' => $today,
            'agentNames' => User::whereIn('id', $today->keys())->pluck('username', 'id'),
            'signupsToday' => User::where('created_via', 'wa_bot')
                ->where('created_at', '>=', now()->startOfDay())
                ->count(),
            'meta' => $meta = Setting::query()
                ->whereIn('key', ['wa_max_alloc_per_request', 'daily_max_per_agent', 'wa_daily_max_signups'])
                ->get()
                ->keyBy('key'),
            'updaterNames' => User::whereIn('id', $meta->pluck('updated_by')->filter())
                ->pluck('username', 'id'),
        ]);
    }

    public function saveControl(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'wa_max_alloc_per_request' => ['required', 'integer', 'min:1', 'max:1000'],
            'daily_max_per_agent' => ['required', 'integer', 'min:1', 'max:100000'],
            'wa_daily_max_signups' => ['required', 'integer', 'min:0', 'max:10000'],
            'wa_signup_manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'manager')],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value === null ? null : (string) $value, $request->user()->id);
        }

        return back()->with('status', 'Bot settings saved. They take effect immediately.');
    }
}
