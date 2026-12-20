<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\WhatsappBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The only door between the Node WhatsApp daemon (wa-bot/) and the app.
 * The daemon polls sync() every few seconds: it reports its live state
 * (kept in the cache, so a dead daemon simply ages out) and picks up the
 * admin's pending pair/reset requests, acking them on the next call.
 */
class WaBridgeController extends Controller
{
    public const STATE_KEY = 'wa-bot:state';

    public function sync(Request $request): JsonResponse
    {
        $this->authorizeDaemon($request);

        $data = $request->validate([
            'status' => ['required', 'in:open,connecting,pairing,closed,logged_out'],
            'me' => ['nullable', 'string', 'max:32'],
            'code' => ['nullable', 'string', 'max:16'],
            'error' => ['nullable', 'string', 'max:255'],
            'started_at' => ['nullable', 'string', 'max:40'],
            'ack_pair' => ['nullable', 'string', 'max:40'],
            'ack_reset' => ['nullable', 'string', 'max:40'],
        ]);

        Cache::put(self::STATE_KEY, $data + ['seen_at' => now()->toIso8601String()], 30);

        // Only clear a request the daemon actually handled, not a newer one.
        foreach (['ack_pair' => 'wa_pair_request', 'ack_reset' => 'wa_reset_request'] as $ack => $key) {
            if (! empty($data[$ack]) && Setting::get($key) === $data[$ack]) {
                Setting::put($key, null);
            }
        }

        return response()->json([
            'pair' => Setting::get('wa_pair_request')
                ? ['stamp' => Setting::get('wa_pair_request'), 'phone' => Setting::get('wa_bot_phone')]
                : null,
            'reset' => Setting::get('wa_reset_request'),
        ]);
    }

    public function message(Request $request, WhatsappBot $bot): JsonResponse
    {
        $this->authorizeDaemon($request);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'text' => ['required', 'string', 'max:2000'],
        ]);

        return response()->json(['reply' => $bot->reply($data['phone'], $data['text'])]);
    }

    private function authorizeDaemon(Request $request): void
    {
        $secret = (string) config('services.wa_bot.secret');

        abort_unless(
            strlen($secret) >= 16 && hash_equals($secret, (string) $request->header('X-Bot-Secret')),
            401,
        );
    }
}
