<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditNote;
use App\Models\LedgerEntry;
use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentRequestController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->window($request);

        return view('admin.billing.payment-requests', [
            'requests' => PaymentRequest::with('user:id,username')
                ->whereBetween('created_at', [$from, $to])
                ->when($request->filled('user_id'), fn ($w) => $w->where('user_id', (int) $request->user_id))
                ->when($request->filled('status'), fn ($w) => $w->where('status', $request->status))
                ->orderByDesc('created_at')
                ->paginate((int) $request->input('per_page', 25))
                ->withQueryString(),
            'from' => $from,
            'to' => $to,
            'agents' => User::where('role', 'agent')->orderBy('username')->get(['id', 'username']),
        ]);
    }

    public function approve(Request $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        abort_unless($paymentRequest->status === 'pending', 422);

        $paymentRequest->update(['status' => 'approved', 'updated_by' => $request->user()->id]);

        // Notes behind an approved request are locked as requested.
        CreditNote::where('user_id', $paymentRequest->user_id)
            ->where('status', 'pending')
            ->update(['status' => 'requested']);

        return back()->with('status', 'Payment request approved.');
    }

    public function reject(Request $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        abort_unless(in_array($paymentRequest->status, ['pending', 'approved'], true), 422);

        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:255']]);

        $paymentRequest->update([
            'status' => 'rejected',
            'remarks' => $data['remarks'] ?? $paymentRequest->remarks,
            'updated_by' => $request->user()->id,
        ]);

        // Release the notes it was holding.
        CreditNote::where('user_id', $paymentRequest->user_id)
            ->where('status', 'requested')
            ->update(['status' => 'pending']);

        return back()->with('status', 'Payment request rejected.');
    }

    /**
     * Confirm the payout: settle the credit notes behind it, oldest first,
     * up to the amount actually paid, and debit the agent's balance.
     */
    public function pay(Request $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        abort_unless(in_array($paymentRequest->status, ['pending', 'approved'], true), 422);

        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0.01'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($paymentRequest, $data, $request) {
            $paidCents = (int) round((float) $data['paid_amount'] * 100);

            $paymentRequest->update([
                'status' => 'paid',
                'paid_amount' => $data['paid_amount'],
                'remarks' => $data['remarks'] ?? $paymentRequest->remarks,
                'paid_at' => now(),
                'updated_by' => $request->user()->id,
            ]);

            $remaining = $paidCents;
            $notes = CreditNote::where('user_id', $paymentRequest->user_id)
                ->whereIn('status', ['pending', 'requested'])
                ->orderBy('period_end')
                ->lockForUpdate()
                ->get();

            foreach ($notes as $note) {
                if ($remaining < $note->amountCents()) {
                    break;
                }
                $note->update([
                    'status' => 'paid',
                    'completed_at' => now(),
                    'completed_by' => $request->user()->id,
                ]);
                $remaining -= $note->amountCents();
            }

            LedgerEntry::create([
                'user_id' => $paymentRequest->user_id,
                'type' => 'payout',
                'amount_cents' => -$paidCents,
                'ref_type' => 'payment_request',
                'ref_id' => $paymentRequest->id,
                'memo' => 'Payout for request #' . $paymentRequest->id,
            ]);

            User::whereKey($paymentRequest->user_id)->decrement('balance_cents', $paidCents);
        });

        return back()->with('status', 'Payment confirmed and credit notes settled.');
    }

    private function window(Request $request): array
    {
        return [
            $request->input('from') ?: now()->subDays(60)->startOfDay()->format('Y-m-d H:i:s'),
            $request->input('to') ?: now()->endOfDay()->format('Y-m-d H:i:s'),
        ];
    }
}
