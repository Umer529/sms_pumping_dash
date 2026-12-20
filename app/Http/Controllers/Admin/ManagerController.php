<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ManagerController extends Controller
{
    public function index(Request $request): View
    {
        $managers = User::where('role', 'manager')
            ->when($request->filled('q'), function ($w) use ($request) {
                $q = '%' . $request->q . '%';
                $w->where(fn ($s) => $s->where('username', 'ilike', $q)
                    ->orWhere('company', 'ilike', $q)
                    ->orWhere('email', 'ilike', $q));
            })
            ->when(in_array($request->status, ['active', 'disabled'], true), fn ($w) => $w->where('status', $request->status))
            ->withCount(['children as agents_count' => fn ($w) => $w->where('role', 'agent')])
            ->addSelect([
                'numbers_count' => DB::table('numbers')->selectRaw('count(*)')
                    ->whereIn('assigned_agent_id', DB::table('users as a')->select('a.id')->whereColumn('a.parent_id', 'users.id')),
                'sms_30d' => DB::table('sms_messages')->selectRaw('count(*)')
                    ->whereColumn('manager_id', 'users.id')
                    ->where('received_at', '>=', now()->subDays(30)),
            ])
            ->orderBy('username')
            ->paginate((int) $request->input('per_page', 25))
            ->withQueryString();

        return view('admin.accounts.managers', [
            'managers' => $managers,
            'agents' => User::where('role', 'agent')
                ->with('parent:id,username,role')
                ->orderBy('username')
                ->paginate(25, ['*'], 'agents_page')
                ->withQueryString(),
            'managerOptions' => User::where('role', 'manager')->orderBy('username')->get(['id', 'username']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,32}$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:120'],
            'currency' => ['nullable', 'in:USD,EUR,GBP'],
        ]);

        User::create($data + [
            'role' => 'manager',
            'parent_id' => $request->user()->id,
            'api_token' => Str::random(24),
        ]);

        return back()->with('status', 'Manager created.');
    }

    public function password(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'manager', 404);

        $request->validate(['password' => ['required', 'string', 'min:6']]);
        $user->update(['password' => $request->password]);

        return back()->with('status', "Password updated for {$user->username}.");
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_unless($user->role === 'manager', 404);

        $user->update(['status' => $user->status === 'active' ? 'disabled' : 'active']);

        return back()->with('status', "{$user->username} is now {$user->status}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->role === 'manager', 404);

        // Agents fall back to the admin pool via the FK's on delete set null.
        $user->delete();

        return back()->with('status', 'Manager deleted.');
    }

    /** Move an agent under a manager (or back to "no manager"). */
    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'agent_id' => ['required', 'integer'],
            'manager_id' => ['nullable', 'integer'],
        ]);

        $agent = User::where('role', 'agent')->findOrFail($data['agent_id']);
        $manager = $data['manager_id']
            ? User::where('role', 'manager')->findOrFail($data['manager_id'])
            : null;

        $agent->update(['parent_id' => $manager?->id]);

        return back()->with('status', $manager
            ? "{$agent->username} moved under {$manager->username}."
            : "{$agent->username} detached from its manager.");
    }
}
