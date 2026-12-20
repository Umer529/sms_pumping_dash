<?php

namespace App\Services;

use App\Models\Number;
use App\Models\NumberRange;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Keeps each range's SMS Test Panel numbers at its target count. Only free
 * numbers are ever promoted and only test numbers demoted, so an allocated
 * number is never taken away from an agent.
 */
class TestNumberPicker
{
    /** Bring one range to its target; returns the net change. */
    public function topUp(NumberRange $range, ?int $target = null): int
    {
        $target ??= (int) $range->test_number_count;
        $target = max(0, $target);

        $current = Number::acrossAllAccounts()
            ->where('range_id', $range->id)
            ->where('status', 'test')
            ->count();

        if ($current === $target) {
            return 0;
        }

        if ($current > $target) {
            $ids = Number::acrossAllAccounts()
                ->where('range_id', $range->id)
                ->where('status', 'test')
                ->orderByDesc('id')
                ->limit($current - $target)
                ->pluck('id');

            DB::table('numbers')->whereIn('id', $ids)->update(['status' => 'free', 'updated_at' => now()]);

            return -$ids->count();
        }

        $ids = Number::acrossAllAccounts()
            ->where('range_id', $range->id)
            ->where('status', 'free')
            ->orderBy('id')
            ->limit($target - $current)
            ->pluck('id');

        DB::table('numbers')->whereIn('id', $ids)->update(['status' => 'test', 'updated_at' => now()]);

        return $ids->count();
    }

    /**
     * Drop a range's current test numbers back to free and pick a fresh set.
     * Returns how many test numbers it ended up with.
     */
    public function rePick(NumberRange $range): int
    {
        DB::table('numbers')
            ->where('range_id', $range->id)
            ->where('status', 'test')
            ->update(['status' => 'free', 'updated_at' => now()]);

        $this->topUp($range);

        return Number::acrossAllAccounts()
            ->where('range_id', $range->id)
            ->where('status', 'test')
            ->count();
    }

    /**
     * Top every range up to the platform default. Ranges are left alone when
     * they already meet it, so this is safe to press repeatedly.
     *
     * @return array{ranges:int, added:int}
     */
    public function topUpAll(): array
    {
        $target = (int) Setting::get('test_numbers_per_range', '3');
        $touched = 0;
        $added = 0;

        foreach (NumberRange::orderBy('id')->get() as $range) {
            $change = $this->topUp($range, $target);

            if ($change !== 0) {
                $touched++;
                $added += $change;
            }
        }

        return ['ranges' => $touched, 'added' => $added];
    }
}
