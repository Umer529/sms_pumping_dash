<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClientAccountController extends Controller
{
    public function index(Request $request): View
    {
        $clients = User::where('role', 'client')
            ->when($request->filled('q'), fn ($w) => $w->where('username', 'ilike', '%' . $request->q . '%'))
            ->when($request->filled('agent_id'), fn ($w) => $w->where('parent_id', (int) $request->agent_id))
            ->with('parent:id,username')
            ->addSelect([
                'numbers_count' => DB::table('numbers')->selectRaw('count(*)')
                    ->whereColumn('assigned_client_id', 'users.id'),
                'sms_30d' => DB::table('sms_messages')->selectRaw('count(*)')
                    ->whereColumn('client_id', 'users.id')
                    ->where('received_at', '>=', now()->subDays(30)),
            ])
            ->orderBy('username')
            ->paginate((int) $request->input('per_page', 25))
            ->withQueryString();

        return view('admin.accounts.clients', [
            'clients' => $clients,
            'agentOptions' => User::where('role', 'agent')->orderBy('username')->get(['id', 'username']),
        ]);
    }

    public function password(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'client', 404);

        $request->validate(['password' => ['required', 'string', 'min:6']]);
        $user->update(['password' => $request->password]);

        return back()->with('status', "Password updated for {$user->username}.");
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_unless($user->role === 'client', 404);

        $user->update(['status' => $user->status === 'active' ? 'disabled' : 'active']);

        return back()->with('status', "{$user->username} is now {$user->status}.");
    }
}
