<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Manage sms_messages table partitions. Partitioned by range(received_at)
 * monthly. Advisory lock prevents concurrent partition creation.
 */
class SmsPartitionManager
{
    private const LOCK_ID = 42;

    /** Ensure a partition exists for the given date's month. */
    public function ensure(\DateTimeInterface $date): void
    {
        $this->withLock(fn () => $this->createMonthlyPartition($date));
    }

    /** Ensure monthly partitions exist ahead by N days. */
    public function ensureAhead(int $days = 45): void
    {
        $this->withLock(function () use ($days) {
            $start = new \DateTimeImmutable();
            $months = ceil($days / 30) + 1;
            for ($i = 0; $i < $months; $i++) {
                $this->createMonthlyPartition($start->modify("+{$i} month"));
            }
        });
    }

    /** Archive (drop) partitions before the given date. */
    public function archiveBefore(\DateTimeInterface $before): void
    {
        $this->withLock(function () use ($before) {
            $beforeStr = $before->format('Y_m');
            $partitions = DB::select("
                SELECT tablename FROM pg_tables
                WHERE schemaname = 'public' AND tablename LIKE 'sms_messages_%'
            ");

            foreach ($partitions as $p) {
                if (preg_match('/^sms_messages_(\d{4})_(\d{2})$/', $p->tablename, $m)) {
                    $partMonth = "{$m[1]}_{$m[2]}";
                    if ($partMonth < $beforeStr) {
                        DB::statement("DROP TABLE IF EXISTS public.{$p->tablename}");
                    }
                }
            }
        });
    }

    private function createMonthlyPartition(\DateTimeInterface $date): void
    {
        $date = $date instanceof \DateTimeImmutable ? $date : \DateTimeImmutable::createFromInterface($date);
        $monthStart = $date->modify('first day of this month')->setTime(0, 0, 0);
        $monthEnd = $monthStart->modify('+1 month');
        $partName = 'sms_messages_' . $monthStart->format('Y_m');

        try {
            DB::statement(sprintf(
                "CREATE TABLE IF NOT EXISTS %s PARTITION OF sms_messages FOR VALUES FROM ('%s') TO ('%s')",
                $partName,
                $monthStart->format('Y-m-d H:i:s'),
                $monthEnd->format('Y-m-d H:i:s')
            ));
        } catch (\Throwable) {
            // Table may already exist; ignore
        }
    }

    private function withLock(\Closure $callback): void
    {
        try {
            DB::statement("SELECT pg_advisory_lock(" . self::LOCK_ID . ")");
            $callback();
        } finally {
            DB::statement("SELECT pg_advisory_unlock(" . self::LOCK_ID . ")");
        }
    }
}
