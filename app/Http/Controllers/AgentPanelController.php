<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CreditNote;
use App\Models\News;
use App\Models\Number;
use App\Models\Setting;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\AccountContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The smaller pages of the IMS-style agent panel. Each is a scoped read over
 * data the platform already keeps; only the *Child methods write.
 */
class AgentPanelController extends Controller
{
    /**
     * Test numbers are platform-wide on purpose: they exist so anyone may
     * check whether a range delivers before taking numbers on it.
     */
    public function testPanel(Request $request): View
    {
        $q = trim((string) $request->input('q'));

        $tests = Number::acrossAllAccounts()
            ->where('numbers.status', 'test')
            ->join('number_ranges', 'number_ranges.id', '=', 'numbers.range_id')
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s
                ->where('number_ranges.name', 'ilike', "%{$q}%")
                ->orWhere('numbers.msisdn', 'like', "%{$q}%")))
            ->orderBy('number_ranges.name')
            ->orderBy('numbers.msisdn')
            ->select('numbers.id', 'numbers.msisdn', 'number_ranges.name as range_name', 'number_ranges.prefix')
            ->paginate($this->perPage($request), ['*'], 'tp')
            ->withQueryString();

        $inbound = SmsMessage::query()
            ->join('numbers', 'numbers.id', '=', 'sms_messages.number_id')
            ->leftJoin('number_ranges', 'number_ranges.id', '=', 'sms_messages.range_id')
            ->where('numbers.status', 'test')
            ->where('sms_messages.received_at', '>=', now()->subDay())
            ->orderByDesc('sms_messages.received_at')
            ->limit(100)
            ->get(['sms_messages.received_at', 'sms_messages.msisdn', 'sms_messages.cli',
                'sms_messages.message', 'number_ranges.name as range_name']);

        return view('panel.test-panel', ['tests' => $tests, 'inbound' => $inbound, 'q' => $q]);
    }

    public function clients(Request $request): View
    {
        $user = $request->user();
        $q = trim((string) $request->input('q'));

        $clients = User::where('parent_id', $user->id)
            ->when($q !== '', fn ($w) => $w->where('username', 'ilike', "%{$q}%"))
            ->addSelect([
                'numbers_count' => DB::table('numbers')->selectRaw('count(*)')
                    ->whereColumn($user->hasRole('manager') ? 'assigned_agent_id' : 'assigned_client_id', 'users.id'),
                'sms_30d' => DB::table('sms_messages')->selectRaw('count(*)')
                    ->whereColumn($user->hasRole('manager') ? 'agent_id' : 'client_id', 'users.id')
                    ->where('received_at', '>=', now()->subDays(30)),
            ])
            ->orderBy('username')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('panel.clients', ['clients' => $clients, 'q' => $q, 'isManager' => $user->hasRole('manager')]);
    }

    /**
     * The account tree grows one level at a time: a manager opens agents, an
     * agent opens clients, always directly under themselves.
     */
    public function storeChild(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,32}$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        $role = $request->user()->hasRole('manager') ? AccountContext::ROLE_AGENT : AccountContext::ROLE_CLIENT;

        // Role and parent are set here, never taken from the form.
        $child = User::create($data + [
            'role' => $role,
            'parent_id' => $request->user()->id,
            'currency' => $request->user()->currency ?? 'USD',
            'status' => 'active',
            'api_token' => Str::random(24),
        ]);

        ActivityLog::record($request->user()->id, "{$role}:create", "Created {$role} {$child->username}");

        return redirect(route('clients.index'))->with('status', ucfirst($role) . ' created.');
    }

    public function updateChild(Request $request, User $user): RedirectResponse
    {
        $this->ownChild($request, $user);

        // Its own bag, so a failed edit does not reopen the Add dialog.
        $data = $request->validateWithBag('edit', [
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        ActivityLog::record($request->user()->id, "{$user->role}:update", "Updated {$user->role} {$user->username}");

        return back()->with('status', "{$user->username} updated.");
    }

    public function toggleChild(Request $request, User $user): RedirectResponse
    {
        $this->ownChild($request, $user);

        $user->update(['status' => $user->status === 'active' ? 'disabled' : 'active']);
        ActivityLog::record($request->user()->id, "{$user->role}:{$user->status}", "Set {$user->username} {$user->status}");

        return back()->with('status', "{$user->username} is now {$user->status}.");
    }

    /**
     * Deleting a user also deletes their credit notes, payment requests and
     * ledger rows, so an account with money history can only be disabled.
     */
    public function destroyChild(Request $request, User $user): RedirectResponse
    {
        $this->ownChild($request, $user);

        $reason = match (true) {
            $user->children()->exists() => 'still has accounts under it; delete those first',
            collect(['credit_notes', 'payment_requests', 'ledger_entries'])
                ->contains(fn ($t) => DB::table($t)->where('user_id', $user->id)->exists()) => 'has billing history; disable it instead',
            default => null,
        };
        if ($reason) {
            // The edit bag, so the Add dialog does not pop open.
            return back()->withErrors(['delete' => "{$user->username} {$reason}."], 'edit');
        }

        DB::transaction(function () use ($user) {
            // An agent's numbers return to the pool; a client's stay with the agent (FK set null).
            DB::table('numbers')->where('assigned_agent_id', $user->id)->update([
                'status' => 'free',
                'assigned_agent_id' => null,
                'assigned_client_id' => null,
                'payment_term' => null,
                'allocated_at' => null,
                'auto_unassign_at' => null,
            ]);
            $user->delete();
        });
        ActivityLog::record($request->user()->id, "{$user->role}:delete", "Deleted {$user->role} {$user->username}");

        return back()->with('status', "{$user->username} deleted.");
    }

    /** Only direct children: 404 rather than 403, so other accounts stay invisible. */
    private function ownChild(Request $request, User $user): void
    {
        abort_unless($user->parent_id === $request->user()->id, 404);
    }

    public function notifications(Request $request): View
    {
        return view('panel.notifications', [
            'news' => News::visibleTo($request->user())->orderByDesc('created_at')->paginate($this->perPage($request)),
        ]);
    }

    public function credits(Request $request): View
    {
        return view('panel.credits', [
            'notes' => CreditNote::where('user_id', $request->user()->id)
                ->orderByDesc('period_end')
                ->paginate($this->perPage($request)),
        ]);
    }

    /**
     * Admins see every actor; everyone else sees their own actions and those
     * of the accounts under them, the same visibility as the rest of the panel.
     */
    public function audit(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'actor_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $context = app(AccountContext::class);
        $from = $request->date('from') ?? now()->subDays(6)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $q = trim((string) $request->input('q'));

        $actors = $context->seesEverything()
            ? User::query()
            : User::whereIn('id', $context->visibleUserIds());

        $entries = ActivityLog::query()
            ->with('actor:id,username,role')
            ->when(! $context->seesEverything(), fn ($w) => $w->whereIn('actor_id', $context->visibleUserIds()))
            ->whereBetween('created_at', [$from, $to])
            ->when($request->filled('actor_id'), fn ($w) => $w->where('actor_id', (int) $request->input('actor_id')))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s
                ->where('action', 'ilike', "%{$q}%")
                ->orWhere('detail', 'ilike', "%{$q}%")
                ->orWhereRaw('host(ip) like ?', ["%{$q}%"])
                ->orWhereHas('actor', fn ($a) => $a->where('username', 'ilike', "%{$q}%"))))
            ->orderByDesc('created_at')
            ->paginate($this->perPage($request, 50))
            ->withQueryString();

        return view('panel.audit', [
            'entries' => $entries,
            'actors' => $actors->orderBy('username')->get(['id', 'username', 'role']),
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'q' => $q,
        ]);
    }

    private function perPage(Request $request, ?int $default = null): int
    {
        $n = (int) $request->input('per_page', $default ?? Setting::get('per_page', '25'));

        return in_array($n, [10, 25, 50, 100, 500, 1000], true) ? $n : 25;
    }
}
