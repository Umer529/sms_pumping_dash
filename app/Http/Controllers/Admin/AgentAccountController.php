<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgentAccountController extends Controller
{
    public function index(Request $request): View
    {
        $agents = User::where('role', 'agent')
            ->when($request->filled('q'), function ($w) use ($request) {
                $q = '%' . $request->q . '%';
                $w->where(fn ($s) => $s->where('username', 'ilike', $q)
                    ->orWhere('company', 'ilike', $q)
                    ->orWhere('email', 'ilike', $q));
            })
            ->when(in_array($request->status, ['active', 'disabled'], true), fn ($w) => $w->where('status', $request->status))
            ->withCount(['children as clients_count' => fn ($w) => $w->where('role', 'client')])
            ->addSelect([
                'numbers_count' => DB::table('numbers')->selectRaw('count(*)')
                    ->whereColumn('assigned_agent_id', 'users.id'),
                'sms_30d' => DB::table('sms_messages')->selectRaw('count(*)')
                    ->whereColumn('agent_id', 'users.id')
                    ->where('received_at', '>=', now()->subDays(30)),
            ])
            ->orderBy('username')
            ->paginate((int) $request->input('per_page', 25))
            ->withQueryString();

        return view('admin.accounts.agents', ['agents' => $agents]);
    }

    public function create(): View
    {
        return view('admin.accounts.agent-form', ['agent' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        User::create($data + [
            'role' => 'agent',
            'parent_id' => $request->user()->id,
            'api_token' => Str::random(24),
        ]);

        return redirect(route('admin.agents.index'))->with('status', 'Agent created.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->role === 'agent', 404);

        return view('admin.accounts.agent-form', ['agent' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'agent', 404);

        $data = $this->validated($request, $user->id);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect(route('admin.agents.index'))->with('status', 'Agent updated.');
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_unless($user->role === 'agent', 404);

        $user->update(['status' => $user->status === 'active' ? 'disabled' : 'active']);

        return back()->with('status', "{$user->username} is now {$user->status}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->role === 'agent', 404);

        // Free the agent's numbers so they return to the pool, then delete.
        DB::table('numbers')->where('assigned_agent_id', $user->id)->update([
            'status' => 'free',
            'assigned_agent_id' => null,
            'assigned_client_id' => null,
            'payment_term' => null,
            'allocated_at' => null,
            'auto_unassign_at' => null,
        ]);
        $user->delete();

        return back()->with('status', 'Agent deleted.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,32}$/', 'unique:users,username' . ($ignoreId ? ",$ignoreId" : '')],
            'password' => [$ignoreId ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
            'name' => ['nullable', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32'],
            'skype' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'size:2'],
            'currency' => ['nullable', 'in:USD,EUR,GBP'],
        ]);

        $data['status'] = $request->boolean('active') ? 'active' : 'disabled';
        if (!empty($data['country'])) {
            $data['country'] = strtoupper($data['country']);
        }

        return $data;
    }
}
