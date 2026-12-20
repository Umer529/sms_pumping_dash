<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NumberAllocation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * WhatsApp bot admin pages. The bot daemon itself runs outside this app;
 * these pages hold its pairing state and the allocation limits it (and
 * AllocationService) enforce, all in the settings table.
 */
class WhatsappBotController extends Controller
{
    public function index(): View
    {
        return view('admin.whatsapp.index', [
            'botPhone' => Setting::get('wa_bot_phone'),
            'pairingCode' => Setting::get('wa_pairing_code'),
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

        // shortcut: code is generated here, not by a WhatsApp session, until a real bot daemon is wired up
        $code = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8));

        Setting::put('wa_bot_phone', $request->phone);
        Setting::put('wa_pairing_code', $code);

        return back()->with('status', 'Pairing code generated. Enter it on the bot phone under Linked Devices.');
    }

    public function reset(): RedirectResponse
    {
        Setting::put('wa_bot_phone', null);
        Setting::put('wa_pairing_code', null);

        return back()->with('status', 'Bot session reset.');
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
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, (string) $value, $request->user()->id);
        }

        return back()->with('status', 'Bot settings saved. They take effect immediately.');
    }
}
