<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Renames the stored site name only where it is still the old default.
return new class extends Migration
{
    private const SWAPS = ['site_name' => ['ZENIX SMS', 'ZYNTRAX'], 'short_name' => ['ZENIX', 'ZYNTRAX']];

    public function up(): void
    {
        foreach (self::SWAPS as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }
        Cache::forget('settings.all');
    }

    public function down(): void
    {
        foreach (self::SWAPS as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $old]);
        }
        Cache::forget('settings.all');
    }
};
