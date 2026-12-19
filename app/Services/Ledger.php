<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Ledger
{
    public static function balance(int $userId): int
    {
        return (int) DB::table('ledger_entries')
            ->where('user_id', $userId)
            ->sum('amount_cents');
    }

    public static function record(int $userId, int $amountCents, string $type, ?string $ref = null): void
    {
        DB::table('ledger_entries')->insert([
            'user_id' => $userId,
            'amount_cents' => $amountCents,
            'type' => $type,
            'reference' => $ref,
            'created_at' => now(),
        ]);
    }
}
