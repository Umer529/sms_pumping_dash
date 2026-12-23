<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditNote;
use App\Models\LedgerEntry;
use App\Models\NumberRange;
use App\Models\User;
use App\Services\CreditNoteGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CreditNoteController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->window($request);

        $query = CreditNote::with('user:id,username')
            ->whereBetween('generated_at', [$from, $to])
            ->when($request->filled('role'), fn ($w) => $w->where('role', $request->role))
            ->when($request->filled('user_id'), fn ($w) => $w->where('user_id', (int) $request->user_id))
            ->when($request->filled('term'), fn ($w) => $w->where('payment_term', $request->term))
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->status));

        $totals = (clone $query)->reorder()
            ->groupBy('currency')
            ->select('currency', DB::raw('sum(sms_count) as sms'), DB::raw('sum(amount) as amount'))
            ->get()
            ->keyBy('currency');

        return view('admin.billing.credit-notes', [
            'notes' => $query->orderByDesc('generated_at')->orderByDesc('id')
                ->paginate((int) $request->input('per_page', 25))
                ->withQueryString(),
            'totals' => $totals,
            'totalSms' => (int) $totals->sum('sms'),
            'from' => $from,
            'to' => $to,
            'terms' => array_keys(NumberRange::TERMS),
            'accounts' => User::whereIn('role', ['agent', 'manager', 'client'])
                ->orderBy('username')->get(['id', 'username', 'role']),
        ]);
    }

    public function generate(CreditNoteGenerator $generator): RedirectResponse
    {
        $result = $generator->generate();

        return back()->with('status', $result['notes'] === 0
            ? 'No new credit notes: every closed billing cycle is already covered.'
            : "Generated {$result['notes']} credit notes totalling {$result['amount']}.");
    }

    /** Payment made: mark the note paid and settle the balance it credited. */
    public function complete(Request $request, CreditNote $creditNote): RedirectResponse
    {
        if ($creditNote->status === 'paid') {
            return back()->with('status', $creditNote->reference() . ' is already paid.');
        }

        DB::transaction(function () use ($creditNote, $request) {
            $creditNote->update([
                'status' => 'paid',
                'completed_at' => now(),
                'completed_by' => $request->user()->id,
            ]);

            LedgerEntry::create([
                'user_id' => $creditNote->user_id,
                'type' => 'payout',
                'amount_cents' => -$creditNote->amountCents(),
                'ref_type' => 'credit_note',
                'ref_id' => $creditNote->id,
                'memo' => 'Paid ' . $creditNote->reference(),
            ]);

            User::whereKey($creditNote->user_id)->decrement('balance_cents', $creditNote->amountCents());
        });

        return back()->with('status', $creditNote->reference() . ' marked paid and settled.');
    }

    /** Deleting an unpaid note takes back the credit it granted. */
    public function destroy(CreditNote $creditNote): RedirectResponse
    {
        if ($creditNote->status === 'paid') {
            return back()->withErrors(['note' => 'A paid credit note cannot be deleted.']);
        }

        DB::transaction(function () use ($creditNote) {
            LedgerEntry::create([
                'user_id' => $creditNote->user_id,
                'type' => 'adjustment',
                'amount_cents' => -$creditNote->amountCents(),
                'ref_type' => 'credit_note',
                'ref_id' => $creditNote->id,
                'memo' => 'Reversed ' . $creditNote->reference(),
            ]);

            User::whereKey($creditNote->user_id)->decrement('balance_cents', $creditNote->amountCents());
            $creditNote->delete();
        });

        return back()->with('status', 'Credit note deleted and its credit reversed.');
    }

    private function window(Request $request): array
    {
        return [
            $request->input('from') ?: now()->subDays(60)->startOfDay()->format('Y-m-d H:i:s'),
            $request->input('to') ?: now()->endOfDay()->format('Y-m-d H:i:s'),
        ];
    }
}
