<?php

namespace App\Http\Controllers;

use App\Http\Requests\NumberFilterRequest;
use App\Models\ActivityLog;
use App\Models\ChatRoom;
use App\Models\Number;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\NumberExport;
use App\Support\AccountContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NumberController extends Controller
{
    public function index(NumberFilterRequest $request): View
    {
        $this->authorize('viewAny', Number::class);

        $query = Number::with('agent', 'client', 'range')
            ->addSelect(['sms_count' => SmsMessage::selectRaw('count(*)')
                ->whereColumn('number_id', 'numbers.id')]);

        if ($request->range_id) {
            $query->where('range_id', $request->range_id);
        }
        if ($request->agent_id) {
            $query->where('assigned_agent_id', $request->agent_id);
        }
        if ($request->client_id) {
            $query->where('assigned_client_id', $request->client_id);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->search) {
            $query->where('msisdn', 'ilike', '%' . $request->search . '%');
        }

        $numbers = $query->orderBy('msisdn')
            ->paginate((int) ($request->per_page ?: 25))
            ->withQueryString();

        // Through the model so the account scope applies: an agent or manager counts only its own numbers.
        $totals = Number::query()->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw('count(*) filter (where assigned_client_id is not null) as with_client')
            ->selectRaw("count(*) filter (where status in ('assigned','in_use')) as allocated")
            ->selectRaw("count(*) filter (where status = 'free') as free")
            ->first();

        $user = $request->user();

        return view('numbers.index', [
            'numbers' => $numbers,
            'ranges' => NumberRange::orderBy('name')->get(),
            'statuses' => ['free', 'assigned', 'test', 'in_use'],
            'totals' => $totals,
            'agents' => $user->hasRole('manager', 'admin')
                ? User::where('role', AccountContext::ROLE_AGENT)
                    ->when(!$user->isAdmin(), fn ($q) => $q->where('parent_id', $user->id))
                    ->orderBy('username')->get(['id', 'username'])
                : collect(),
            'clients' => $user->hasRole('manager', 'admin')
                ? User::where('role', AccountContext::ROLE_CLIENT)->orderBy('username')->get(['id', 'username'])
                : collect(),
        ]);
    }

    /** Bulk actions from the My Numbers list: allocate, unassign or delete the checked rows. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:allocate,unassign,delete'],
            'ids' => ['required', 'array', 'max:1000'],
            'ids.*' => ['integer'],
            'agent_id' => ['required_if:action,allocate', 'nullable', 'integer', 'exists:users,id'],
        ]);

        $done = 0;
        foreach (Number::whereIn('id', $data['ids'])->get() as $number) {
            if ($data['action'] === 'delete') {
                if ($request->user()->can('delete', $number)) {
                    $number->delete();
                    $done++;
                }
                continue;
            }

            if (!$request->user()->can('update', $number)) {
                continue;
            }

            if ($data['action'] === 'unassign') {
                $number->update([
                    'status' => 'free', 'assigned_agent_id' => null, 'assigned_client_id' => null,
                    'payment_term' => null, 'allocated_at' => null, 'auto_unassign_at' => null,
                ]);
            } else {
                $number->update([
                    'status' => 'assigned',
                    'assigned_agent_id' => $data['agent_id'],
                    'allocated_at' => now(),
                    'payment_term' => $number->payment_term ?: ($number->range->default_term ?? '7/7'),
                ]);
            }
            $done++;
        }

        return back()->with('status', ucfirst($data['action']) . " applied to $done numbers.");
    }

    /** A client hands numbers back: they stay with the agent, minus the client and its rate. */
    public function giveBack(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:1000'], 'ids.*' => ['integer']]);

        $client = $request->user();
        $mine = Number::whereIn('id', $data['ids'])->where('assigned_client_id', $client->id);
        $msisdns = (clone $mine)->orderBy('msisdn')->pluck('msisdn');

        $done = $mine->update(['assigned_client_id' => null, 'client_payout' => null, 'client_term' => null]);
        ActivityLog::record($client->id, 'numbers:return', "Returned $done numbers to the agent");

        // Tell the agent where they will see it: a system line in their chat with this client.
        if ($done && $client->parent_id) {
            $room = ChatRoom::firstOrCreate(['kind' => ChatRoom::DIRECT, 'owner_id' => $client->parent_id, 'peer_id' => $client->id]);
            $message = $room->messages()->create(['sender_id' => $client->id, 'is_system' => true,
                'body' => "{$client->username} returned $done numbers: " . $msisdns->take(20)->implode(', ')
                    . ($done > 20 ? ' and ' . ($done - 20) . ' more' : '')]);
            $room->forceFill(['last_message_at' => $message->created_at])->save();
        }

        return back()->with('status', "$done numbers returned.");
    }

    public function export(NumberFilterRequest $request): StreamedResponse
    {
        $this->authorize('export', Number::class);

        $exporter = new NumberExport($request);
        return $exporter->download();
    }

    public function toggleTest(Number $number): RedirectResponse
    {
        $this->authorize('update', $number);

        if ($number->status !== 'free' && $number->status !== 'test') {
            return back()->withErrors('Can only toggle free/test status.');
        }

        $number->update([
            'status' => $number->status === 'test' ? 'free' : 'test',
        ]);

        return back()->with('status', 'Number status updated.');
    }

    public function destroy(Number $number): RedirectResponse
    {
        $this->authorize('delete', $number);

        $number->delete();

        return back()->with('status', 'Number deleted.');
    }
}
