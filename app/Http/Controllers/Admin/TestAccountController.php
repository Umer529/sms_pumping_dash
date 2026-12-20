<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TestAccountController extends Controller
{
    public function index(): View
    {
        return view('admin.accounts.test', [
            'accounts' => User::where('role', 'test')->orderBy('username')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,32}$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        User::create($data + ['role' => 'test', 'api_token' => Str::random(24)]);

        return back()->with('status', 'Test account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'test', 404);

        $data = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,32}$/', 'unique:users,username,' . $user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['status'] = $request->boolean('active') ? 'active' : 'disabled';

        $user->update($data);

        return back()->with('status', "Credentials saved for {$user->username}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->role === 'test', 404);

        $user->delete();

        return back()->with('status', 'Test account deleted.');
    }
}
