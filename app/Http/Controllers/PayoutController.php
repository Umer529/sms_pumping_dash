<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\PaymentRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * An agent asking to be paid what it has earned. The request lands on the
 * admin's Payment Requests page, which approves, rejects or settles it.
 * One open request at a time: a second would double-spend the same balance.
 */
class PayoutController extends Controller
{
    public const MODES = [
        'bank' => 'Bank transfer',
        'easypaisa' => 'Easypaisa',
        'jazzcash' => 'JazzCash',
        'usdt' => 'USDT (TRC20)',
        'other' => 'Other',
    ];

    public function index(): View
    {
        $user = auth()->user();

        return view('payouts.index', [
            'requests' => PaymentRequest::where('user_id', $user->id)
                ->orderByDesc('created_at')->limit(25)->get(),
            'open' => $this->openRequest($user->id),
            'balance' => $user->balance_cents / 100,
            'pendingNotes' => CreditNote::where('user_id', $user->id)
                ->where('status', 'pending')->sum('amount'),
            'minPayout' => (float) Setting::get('min_payout', '15'),
            'currency' => Setting::get('currency', 'USD'),
            'modes' => self::MODES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $min = (float) Setting::get('min_payout', '15');
        $balance = $user->balance_cents / 100;

        if ($this->openRequest($user->id)) {
            return back()->withErrors('You already have a payout request awaiting a decision.');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . $min, 'max:' . max($min, $balance)],
            'mode' => ['required', Rule::in(array_keys(self::MODES))],
            'details' => ['required', 'string', 'max:190'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.min' => "The minimum payout request is {$min}.",
            'amount.max' => "You can request at most your balance of {$balance}.",
        ]);

        PaymentRequest::create([
            'user_id' => $user->id,
            'amount' => $data['amount'],
            'currency' => Setting::get('currency', 'USD'),
            'mode' => $data['mode'],
            'details' => $data['details'],
            'remarks' => $data['remarks'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Payout request submitted.');
    }

    public function destroy(PaymentRequest $paymentRequest): RedirectResponse
    {
        abort_unless($paymentRequest->user_id === auth()->id(), 403);
        abort_unless($paymentRequest->status === 'pending', 422);

        $paymentRequest->delete();

        return back()->with('status', 'Payout request withdrawn.');
    }

    private function openRequest(int $userId): ?PaymentRequest
    {
        return PaymentRequest::where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved'])
            ->first();
    }
}
