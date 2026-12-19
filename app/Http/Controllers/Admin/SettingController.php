<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.index', ['settings' => Setting::all()]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $uid = $request->user()->id;

        foreach ($request->validated()['settings'] as $key => $value) {
            Setting::put($key, $value, $uid);
        }

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('branding', 'local');
            Setting::put('logo_path', $path, $uid);
        }

        return back()->with('status', 'Settings saved.');
    }
}
