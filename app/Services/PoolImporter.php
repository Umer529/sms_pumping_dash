<?php

namespace App\Services;

use App\Models\Number;
use App\Models\NumberRange;
use Illuminate\Support\Facades\DB;

/**
 * Import MSISDNs from paste, CSV, or ranges. Handles 1000-row chunks,
 * skips duplicates, auto-marks test numbers per range config.
 */
class PoolImporter
{
    private NumberRange $range;
    private array $existing = [];
    private int $imported = 0;
    private int $duplicates = 0;
    private int $testCount = 0;

    public function __construct(NumberRange $range)
    {
        $this->range = $range;
        // Preload existing MSISDNs for this range. System-level import:
        // the account scope would hide rows and let duplicates through.
        $this->existing = Number::acrossAllAccounts()
            ->where('range_id', $range->id)
            ->pluck('msisdn')
            ->flip()
            ->all();
    }

    /**
     * Parse and import numbers. Supports:
     * - Paste: one MSISDN per line
     * - Range: 300123450000-300123450999 (from-to)
     * - Prefix+count: 300123450000:1000 (prefix with count)
     * - CSV: comma/newline separated
     */
    public function import(string $input, float $agentPayout = 0): array
    {
        $numbers = $this->parse($input);
        $numbers = array_unique($numbers);
        $this->insertChunked($numbers, $agentPayout);

        return [
            'imported' => $this->imported,
            'duplicates' => $this->duplicates,
            'test_numbers_created' => $this->testCount,
        ];
    }

    private function parse(string $input): array
    {
        $numbers = [];
        $lines = array_map('trim', explode("\n", $input));

        foreach ($lines as $line) {
            if (empty($line)) {
                continue;
            }

            // Range format: 300123450000-300123450999
            if (str_contains($line, '-') && is_numeric(str_replace('-', '', $line))) {
                [$from, $to] = explode('-', $line);
                $numbers = array_merge($numbers, $this->rangeToNumbers($from, $to));
                continue;
            }

            // Prefix+count: 300123450000:1000
            if (str_contains($line, ':')) {
                [$prefix, $count] = explode(':', $line);
                if (is_numeric($count)) {
                    $numbers = array_merge($numbers, $this->prefixToNumbers($prefix, (int) $count));
                    continue;
                }
            }

            // Single MSISDN or CSV-like
            $parts = str_getcsv($line);
            foreach ($parts as $part) {
                $part = trim($part);
                if (is_numeric($part) && strlen($part) >= 7) {
                    $numbers[] = $part;
                }
            }
        }

        return $numbers;
    }

    private function rangeToNumbers(string $from, string $to): array
    {
        $from = (int) $from;
        $to = (int) $to;
        $numbers = [];

        for ($i = $from; $i <= $to; $i++) {
            $numbers[] = (string) $i;
        }

        return $numbers;
    }

    private function prefixToNumbers(string $prefix, int $count): array
    {
        $numbers = [];
        $start = (int) $prefix;

        for ($i = 0; $i < $count; $i++) {
            $numbers[] = (string) ($start + $i);
        }

        return $numbers;
    }

    private function insertChunked(array $numbers, float $agentPayout = 0): void
    {
        // The range's test count is a total, not a per-import quota: count the
        // test numbers it already has so a second import does not add more.
        $testLimit = (int) $this->range->test_number_count;
        $testCreated = Number::acrossAllAccounts()
            ->where('range_id', $this->range->id)
            ->where('status', 'test')
            ->count();

        foreach (array_chunk($numbers, 1000) as $chunk) {
            $rows = [];

            foreach ($chunk as $msisdn) {
                if (isset($this->existing[$msisdn])) {
                    $this->duplicates++;
                    continue;
                }

                $status = 'free';
                if ($testCreated < $testLimit) {
                    $status = 'test';
                    $testCreated++;
                    $this->testCount++;
                }

                $rows[] = [
                    'range_id' => $this->range->id,
                    'msisdn' => $msisdn,
                    'status' => $status,
                    'agent_payout' => $agentPayout,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (!empty($rows)) {
                DB::table('numbers')->insert($rows);
                $this->imported += count($rows);
            }
        }
    }
}
