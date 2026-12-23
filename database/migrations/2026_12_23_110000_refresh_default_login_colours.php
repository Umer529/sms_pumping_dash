<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// The settings form saves every colour, so the old defaults are stored as if chosen.
// Swap only values still equal to an old default; a colour an admin picked is left alone.
return new class extends Migration
{
    private const SWAPS = [
        'login_bg_from' => ['#3b1d5e', '#0d2a2c'],
        'login_bg_to' => ['#1d1a2b', '#061314'],
        'login_box_text_colour' => ['#1f2a44', '#12201e'],
        'login_title_colour' => ['#0b1f4d', '#12201e'],
    ];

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
