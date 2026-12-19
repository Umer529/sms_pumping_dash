<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    /**
     * Default platform settings. Upserted so re-running is idempotent and
     * never clobbers an operator's edited value.
     */
    public const DEFAULTS = [
        'min_payout' => '15',
        'max_per_agent_per_range' => '50',
        'request_batch_sizes' => '5,10,20,30,40,50,100',
        'test_numbers_per_range' => '3',
        'currency' => 'USD',
        'login_captcha' => '1',
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key,
                'value' => $value,
                'updated_at' => now(),
            ]);
        }
    }
}
