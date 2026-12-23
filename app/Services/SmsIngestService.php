<?php

namespace App\Services;

use App\Models\Connection;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use Illuminate\Support\Facades\DB;

/**
 * Ingest SMS: normalise, longest-prefix match to range, cap check, split, insert.
 */
class SmsIngestService
{
    private string $msisdn;
    private string $message;
    private ?int $rangeId = null;
    private ?NumberRange $range = null;
    private ?string $reason = null;

    public function __construct(string $msisdn, string $message)
    {
        $this->msisdn = $this->normalise($msisdn);
        $this->message = $message;
    }

    /**
     * Returns the stored message id, or null when the SMS was rejected —
     * reason() then says why, which the HTTP endpoint reports back.
     */
    public function ingest(int $connectionId, ?string $operatorRef = null, ?string $remoteIp = null, ?int $rangeId = null): ?int
    {
        $this->rangeId = $rangeId;

        if (!$this->rangeId) {
            $this->findRange();
        }

        if (!$this->rangeId) {
            $this->reason = 'no range covers this number';
            $this->note($connectionId, 'mo', "{$operatorRef} -> {$this->msisdn} : REJECTED (no range covers this number)", 'warn', $remoteIp);
            $this->countFailure($connectionId);

            return null;
        }

        $this->checkCap();

        if (!$this->rangeId) {
            $this->reason = 'daily cap reached for this range';
            $this->note($connectionId, 'mo', "{$operatorRef} -> {$this->msisdn} : REJECTED (daily cap reached)", 'warn', $remoteIp);
            $this->countFailure($connectionId);

            return null;
        }

        $id = $this->insertMessage($connectionId, $operatorRef);

        $this->note($connectionId, 'mo', "submit_sm {$operatorRef} -> {$this->msisdn} : DELIVERED", 'info', $remoteIp);

        Connection::whereKey($connectionId)->update([
            'in_count' => DB::raw('in_count + 1'),
            'last_hit_at' => now(),
        ]);

        return $id;
    }

    public function reason(): ?string
    {
        return $this->reason;
    }

    private function countFailure(int $connectionId): void
    {
        Connection::whereKey($connectionId)->update([
            'fail_count' => DB::raw('fail_count + 1'),
            'last_hit_at' => now(),
        ]);
    }

    /** Log the MO against its connection; a missing connection must not break ingest. */
    private function note(int $connectionId, string $event, string $message, string $level, ?string $remoteIp): void
    {
        Connection::find($connectionId)?->log($event, $message, $level, $remoteIp);
    }

    private function normalise(string $msisdn): string
    {
        return preg_replace('/\D+/', '', $msisdn);
    }

    private function findRange(): void
    {
        $ranges = NumberRange::orderBy(DB::raw('LENGTH(prefix)'), 'desc')
            ->pluck('id', 'prefix')
            ->all();

        foreach ($ranges as $prefix => $rangeId) {
            if (str_starts_with($this->msisdn, $prefix)) {
                $this->rangeId = $rangeId;
                break;
            }
        }
    }

    private function checkCap(): void
    {
        $range = $this->range = NumberRange::with('cliList')->find($this->rangeId);

        if (!$range) {
            $this->rangeId = null;
            return;
        }

        // Check daily cap (system context: bypass account scope)
        $count = Number::acrossAllAccounts()
            ->where('range_id', $range->id)
            ->where('status', 'in_use')
            ->where(DB::raw('DATE(last_sms_at)'), now()->toDateString())
            ->count();

        if ($count >= $range->daily_limit) {
            $this->rangeId = null;
        }
    }

    private function insertMessage(int $connectionId, ?string $operatorRef): int
    {
        $number = Number::acrossAllAccounts()
            ->where('range_id', $this->rangeId)
            ->where('msisdn', $this->msisdn)
            ->first();

        // A CLI on the range's limit list still delivers but earns nothing.
        $blocked = (bool) $this->range?->cliList?->blocks($operatorRef);

        $agentRate = $blocked ? 0.0 : (float) ($number?->agent_payout ?? 0);
        // The client's share is taken out of the agent's payout, never paid on top of it.
        $clientRate = $number?->assigned_client_id ? min($agentRate, (float) ($number->client_payout ?? 0)) : 0.0;

        $sms = SmsMessage::create([
            'msisdn' => $this->msisdn,
            'cli' => $operatorRef,
            'message' => mb_substr($this->message, 0, 160),
            'source' => match (Connection::whereKey($connectionId)->value('kind')) {
                'smpp_receive', 'smpp_send' => 'smpp',
                'cr_api' => 'cr_api',
                default => 'http',
            },
            'status' => 'delivered',
            'reject_reason' => $blocked ? 'cli_blocked' : null,
            'range_id' => $this->rangeId,
            'number_id' => $number?->id,
            'agent_id' => $number?->assigned_agent_id,
            'client_id' => $number?->assigned_client_id,
            'agent_payout' => $agentRate - $clientRate,
            'client_payout' => $clientRate,
            'received_at' => now(),
        ]);

        if ($number) {
            $number->update(['last_sms_at' => now()]);
        }

        return (int) $sms->id;
    }
}
