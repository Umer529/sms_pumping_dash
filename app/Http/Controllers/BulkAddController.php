<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BulkAdd;
use App\Models\NumberRange;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * An agent hands its own numbers to one of its clients in bulk: N numbers
 * from each picked range (or every range matching a prefix), at a client
 * rate and payout term. Only numbers the agent holds and no client has yet
 * are eligible, so nothing here can reach another agent's numbers.
 */
class BulkAddController extends Controller
{
    public const FORMATS = [
        'full' => 'full number',
        'cc' => 'country code : number',
        'cc_country' => 'country code : number : country',
    ];

    public function index(Request $request): View
    {
        $agent = $request->user();

        return view('bulk-add.index', [
            'clients' => $this->clients($agent)->orderBy('username')->get(['id', 'username']),
            'ranges' => $this->spare($agent)
                ->join('number_ranges as r', 'r.id', '=', 'numbers.range_id')
                ->groupBy('r.id', 'r.name', 'r.prefix')
                ->orderBy('r.name')
                ->get(['r.id', 'r.name', 'r.prefix', DB::raw('count(*) as free'), DB::raw('min(numbers.agent_payout) as rate')]),
            'terms' => array_keys(NumberRange::TERMS),
            'history' => BulkAdd::with('client:id,username')
                ->where('agent_id', $agent->id)
                ->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(in_array((int) $request->input('per_page'), [10, 25, 50, 100], true) ? (int) $request->input('per_page') : 25)
                ->withQueryString(),
            'formats' => self::FORMATS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $agent = $request->user();

        $data = $request->validate([
            'client_id' => ['required', 'integer', Rule::exists('users', 'id')
                ->where('parent_id', $agent->id)->where('role', 'client')],
            'mode' => ['required', Rule::in(['ranges', 'prefix'])],
            'range_ids' => ['required_if:mode,ranges', 'array'],
            'range_ids.*' => ['integer'],
            'prefix' => ['required_if:mode,prefix', 'nullable', 'regex:/^\d{1,15}$/'],
            'count' => ['required', 'integer', 'min:1', 'max:10000'],
            'client_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_term' => ['required', Rule::in(array_keys(NumberRange::TERMS))],
            'random' => ['nullable', 'boolean'],
        ]);

        $prefix = $data['mode'] === 'prefix' ? $data['prefix'] : null;
        $client = User::findOrFail($data['client_id']);

        $bulk = DB::transaction(function () use ($agent, $client, $data, $prefix) {
            $rangeIds = $this->spare($agent)
                ->when($prefix !== null, fn (Builder $q) => $q->where('msisdn', 'like', $prefix . '%'))
                ->when($prefix === null, fn (Builder $q) => $q->whereIn('range_id', $data['range_ids'] ?? []))
                ->distinct()->pluck('range_id');

            if ($rangeIds->isEmpty()) {
                return null;
            }

            $ranges = NumberRange::whereIn('id', $rangeIds)->orderBy('name')->get(['id', 'name', 'country_code', 'country_name']);
            $given = [];

            foreach ($ranges as $range) {
                $picked = $this->spare($agent)
                    ->where('range_id', $range->id)
                    ->when($prefix !== null, fn (Builder $q) => $q->where('msisdn', 'like', $prefix . '%'))
                    ->when(! empty($data['random']), fn (Builder $q) => $q->inRandomOrder(), fn (Builder $q) => $q->orderBy('msisdn'))
                    ->limit($data['count'])
                    ->lock('for update skip locked')
                    ->get(['id', 'msisdn']);

                DB::table('numbers')->whereIn('id', $picked->pluck('id'))->update([
                    'assigned_client_id' => $client->id,
                    'client_payout' => $data['client_rate'] ?? null,
                    'client_term' => $data['payment_term'],
                    'updated_at' => now(),
                ]);

                foreach ($picked as $n) {
                    $given[] = [$n->msisdn, $range->country_code, $range->country_name];
                }
            }

            return BulkAdd::create([
                'agent_id' => $agent->id,
                'client_id' => $client->id,
                'range_names' => $ranges->pluck('name')->implode(', '),
                'client_rate' => $data['client_rate'] ?? null,
                'payment_term' => $data['payment_term'],
                'requested' => $data['count'] * $ranges->count(),
                'given' => count($given),
                'msisdns' => $given,
            ]);
        });

        if (! $bulk) {
            return back()->withErrors(['range_ids' => 'None of the picked ranges have numbers free for a client.'])->withInput();
        }

        ActivityLog::record($agent->id, 'bulk_add', "{$bulk->given} numbers to {$client->username}", $request->ip());

        return back()->with('status', "Gave {$bulk->given} of {$bulk->requested} numbers to {$client->username}.");
    }

    public function download(Request $request, BulkAdd $bulkAdd): Response
    {
        abort_unless($bulkAdd->agent_id === $request->user()->id, 404);

        $format = array_key_exists($request->input('format'), self::FORMATS) ? $request->input('format') : 'full';

        $lines = array_map(fn (array $n) => match ($format) {
            'cc' => "{$n[1]}:{$n[0]}",
            'cc_country' => "{$n[1]}:{$n[0]}:{$n[2]}",
            default => $n[0],
        }, $bulkAdd->msisdns ?? []);

        $name = 'bulk_' . $bulkAdd->id . '_' . ($bulkAdd->client?->username ?? 'client') . '.txt';

        return response(implode("\r\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /** The agent's numbers that no client holds yet; test numbers stay with the agent. */
    private function spare(User $agent): Builder
    {
        return DB::table('numbers')
            ->where('numbers.assigned_agent_id', $agent->id)
            ->whereNull('numbers.assigned_client_id')
            ->whereIn('numbers.status', ['assigned', 'in_use']);
    }

    private function clients(User $agent)
    {
        return User::where('parent_id', $agent->id)->where('role', 'client');
    }
}
