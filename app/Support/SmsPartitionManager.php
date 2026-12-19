<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Manage sms_messages table partitions. Partitioned by range(received_at).
 * Advisory lock prevents concurrent partition creation.
 */
class SmsPartitionManager
{
    private const LOCK_ID = 42;

    /** Ensure a partition exists for the given date. */
    public function ensure(\DateTimeInterface $date): void
    {
        $this->withLock(fn () => $this->createPartition($date));
    }

    /** Ensure partitions exist ahead by N days. */
    public function ensureAhead(int $days = 45): void
    {
        $this->withLock(function () use ($days) {
            $start = now();
            for ($i = 0; $i < $days; $i++) {
                $this->createPartition($start->clone()->addDays($i));
            }
        });
    }

    /** Archive (drop) partitions before the given date. */
    public function archiveBefore(\DateTimeInterface $before): void
    {
        $this->withLock(function () use ($before) {
            $before = $before->format('Y-m-d');
            $partitions = DB::select("
                SELECT schemaname, tablename FROM pg_tables
                WHERE schemaname = 'public' AND tablename LIKE 'sms_messages_p_%'
            ");

            foreach ($partitions as $p) {
                // Extract date from tablename (sms_messages_p_2026_01_15)
                if (preg_match('/p_(\d{4})_(\d{2})_(\d{2})$/', $p->tablename, $m)) {
                    $date = "{$m[1]}-{$m[2]}-{$m[3]}";
                    if ($date < $before) {
                        DB::statement("DROP TABLE IF EXISTS public.{$p->tablename}");
                    }
                }
            }
        });
    }

    private function createPartition(\DateTimeInterface $date): void
    {
        $dateStr = $date->format('Y-m-d');
        $dateEnd = $date->clone()->addDay()->format('Y-m-d');
        $partName = $date->format('sms_messages_p_Y_m_d');

        try {
            DB::statement("
                CREATE TABLE IF NOT EXISTS $partName PARTITION OF sms_messages
                FOR VALUES FROM ('$dateStr') TO ('$dateEnd')
            ");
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
