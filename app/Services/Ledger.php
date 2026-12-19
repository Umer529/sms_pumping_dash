<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Append-only money ledger. A user's balance is always SUM(amount_cents);
 * idempotency comes from the (type, ref_type, ref_id) identity of an entry.
 */
class Ledger
{
    public static function balance(int $userId): int
    {
        return (int) DB::table('ledger_entries')
            ->where('user_id', $userId)
            ->sum('amount_cents');
    }

    /**
     * Record an entry. $type must be credit_note|payout|adjustment.
     * When ref_type/ref_id are given, re-recording the same reference is a
     * no-op, which makes billing commands idempotent.
     */
    public static function record(
        int $userId,
        int $amountCents,
        string $type,
        ?string $refType = null,
        ?int $refId = null,
        ?string $memo = null,
    ): bool {
        if ($refType !== null && $refId !== null) {
            $exists = DB::table('ledger_entries')
                ->where('user_id', $userId)
                ->where('type', $type)
                ->where('ref_type', $refType)
                ->where('ref_id', $refId)
                ->exists();

            if ($exists) {
                return false;
            }
        }

        DB::table('ledger_entries')->insert([
            'user_id' => $userId,
            'amount_cents' => $amountCents,
            'type' => $type,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'memo' => $memo,
            'created_at' => now(),
        ]);

        return true;
    }
}
