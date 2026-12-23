<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Turns delivered SMS into credit notes, one per closed billing cycle.
 *
 * A payment term reads CYCLE/DELAY in days: "7/1" bills a 7-day window and
 * falls due one day after it ends. Only windows that have fully elapsed are
 * billed, so traffic still arriving in today's window is never cut in half.
 *
 * Re-running is safe twice over: each user+term resumes from the end of its
 * last note, and the unique index on
 * (user_id, payment_term, period_start, period_end) rejects a repeat.
 */
class CreditNoteGenerator
{
    private const TERM = "coalesce(n.payment_term, r.default_term, '7/7')";

    private const CLIENT_TERM = "coalesce(n.client_term, n.payment_term, r.default_term, '7/7')";

    /** @return array{notes:int, amount:float} */
    public function generate(): array
    {
        $notes = 0;
        $amount = 0.0;

        foreach ($this->pendingTraffic() as $row) {
            $made = $this->notesFor($row);
            $notes += $made['notes'];
            $amount += $made['amount'];
        }

        return ['notes' => $notes, 'amount' => round($amount, 2)];
    }

    /**
     * Delivered, unbilled traffic per user and term. The term comes from the
     * number the SMS landed on, falling back to its range's default.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function pendingTraffic()
    {
        // Clients bill on the term their agent gave them, on their own share.
        $clients = DB::table('sms_messages as s')
            ->join('users as u', 'u.id', '=', 's.client_id')
            ->leftJoin('numbers as n', 'n.id', '=', 's.number_id')
            ->leftJoin('number_ranges as r', 'r.id', '=', 's.range_id')
            ->where('s.status', 'delivered')
            ->where('s.client_payout', '>', 0)
            ->selectRaw('u.id as user_id, u.role as role, ' . self::CLIENT_TERM . ' as term,'
                . ' min(date(s.received_at)) as first_day, max(date(s.received_at)) as last_day')
            ->groupBy('u.id', 'u.role', DB::raw(self::CLIENT_TERM))
            ->get();

        return DB::table('sms_messages as s')
            ->join('users as u', 'u.id', '=', DB::raw('coalesce(s.agent_id, s.manager_id)'))
            ->leftJoin('numbers as n', 'n.id', '=', 's.number_id')
            ->leftJoin('number_ranges as r', 'r.id', '=', 's.range_id')
            ->where('s.status', 'delivered')
            ->whereIn('u.role', ['agent', 'manager'])
            ->selectRaw(<<<'SQL'
                u.id as user_id,
                u.role as role,
                coalesce(n.payment_term, r.default_term, '7/7') as term,
                min(date(s.received_at)) as first_day,
                max(date(s.received_at)) as last_day
            SQL)
            ->groupBy('u.id', 'u.role', DB::raw("coalesce(n.payment_term, r.default_term, '7/7')"))
            ->get()
            ->concat($clients);
    }

    /** @return array{notes:int, amount:float} */
    private function notesFor(object $row): array
    {
        [$cycle, $delay] = $this->parseTerm($row->term);

        // Resume after the last note for this user+term, else from day one.
        $watermark = CreditNote::where('user_id', $row->user_id)
            ->where('payment_term', $row->term)
            ->max('period_end');

        $cursor = $watermark
            ? Carbon::parse($watermark)->addDay()->startOfDay()
            : Carbon::parse($row->first_day)->startOfDay();

        $today = Carbon::today();
        $notes = 0;
        $total = 0.0;

        while ($cursor->copy()->addDays($cycle - 1)->lt($today)) {
            $windowStart = $cursor->copy();
            $windowEnd = $cursor->copy()->addDays($cycle - 1);

            $note = $this->createNote($row, $windowStart, $windowEnd, $delay);
            if ($note) {
                $notes++;
                $total += (float) $note->amount;
            }

            $cursor = $windowEnd->copy()->addDay();
        }

        return ['notes' => $notes, 'amount' => $total];
    }

    private function createNote(object $row, Carbon $start, Carbon $end, int $delay): ?CreditNote
    {
        [$ownerColumn, $payoutColumn, $term] = match ($row->role) {
            'manager' => ['manager_id', 'manager_payout', self::TERM],
            'client' => ['client_id', 'client_payout', self::CLIENT_TERM],
            default => ['agent_id', 'agent_payout', self::TERM],
        };

        $totals = DB::table('sms_messages as s')
            ->leftJoin('numbers as n', 'n.id', '=', 's.number_id')
            ->leftJoin('number_ranges as r', 'r.id', '=', 's.range_id')
            ->where('s.status', 'delivered')
            ->where("s.$ownerColumn", $row->user_id)
            ->whereRaw("$term = ?", [$row->term])
            ->whereBetween(DB::raw('date(s.received_at)'), [$start->toDateString(), $end->toDateString()])
            ->selectRaw("count(*) as sms, coalesce(sum(s.$payoutColumn), 0) as amount, min(s.currency) as currency")
            ->first();

        if (! $totals || (int) $totals->sms === 0 || (float) $totals->amount <= 0) {
            return null;
        }

        // The credit and the note move together, or neither does.
        return DB::transaction(function () use ($row, $start, $end, $delay, $totals) {
            $note = CreditNote::create([
                'user_id' => $row->user_id,
                'role' => $row->role,
                'payment_term' => $row->term,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'sms_count' => (int) $totals->sms,
                'amount' => round((float) $totals->amount, 2),
                'currency' => $totals->currency ?: 'USD',
                'due_date' => $end->copy()->addDays($delay)->toDateString(),
                'status' => 'pending',
                'generated_at' => now(),
            ]);

            $note->update(['filename' => sprintf(
                '%s_to_%s_%s', $start->toDateString(), $end->toDateString(), $note->reference()
            )]);

            $this->credit($note);

            return $note;
        });
    }

    /** Generating a note credits the user's balance. */
    private function credit(CreditNote $note): void
    {
        LedgerEntry::create([
            'user_id' => $note->user_id,
            'type' => 'credit_note',
            'amount_cents' => $note->amountCents(),
            'ref_type' => 'credit_note',
            'ref_id' => $note->id,
            'memo' => $note->reference() . ' ' . $note->period_start->toDateString() . ' to ' . $note->period_end->toDateString(),
        ]);

        User::whereKey($note->user_id)->increment('balance_cents', $note->amountCents());
    }

    /** "7/1" => [7, 1]; anything unknown bills weekly with no delay. */
    private function parseTerm(string $term): array
    {
        $parts = explode('/', $term);

        return [max(1, (int) ($parts[0] ?? 7)), max(0, (int) ($parts[1] ?? 0))];
    }
}
