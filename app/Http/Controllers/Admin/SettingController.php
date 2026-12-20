<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use App\Services\FilenameTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = Setting::all();
        $samples = ['user' => 'agent1', 'role' => 'agent', 'range' => 'Mauritania_FB', 'count' => 50];

        return view('admin.settings.index', [
            'settings' => $settings,
            'previews' => [
                'Allocated numbers (.txt)' => FilenameTemplate::render(($settings['tpl_allocated'] ?? '{range}_{user}_{date}') . '.txt', $samples),
                'Agent numbers' => FilenameTemplate::render(($settings['tpl_agent_numbers'] ?? '{user}_numbers_{date}') . '.csv', $samples),
                'Client numbers' => FilenameTemplate::render(($settings['tpl_client_numbers'] ?? '{user}_numbers_{date}') . '.csv', ['user' => 'client1'] + $samples),
                'CDR report' => FilenameTemplate::render(($settings['tpl_cdr'] ?? '{user}_sms_cdr_{date}') . '.csv', ['user' => 'admin'] + $samples),
            ],
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $uid = $request->user()->id;

        foreach ($request->validated()['settings'] as $key => $value) {
            Setting::put($key, $value, $uid);
        }

        return back()->with('status', 'Settings saved.');
    }

    /** The branding panel: store an image under public/uploads and point the chosen setting at it. */
    public function upload(Request $request): RedirectResponse
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'apply_to' => ['required', 'in:login_logo_url,panel_logo_url,favicon_url'],
            'image' => ['required', 'file', 'mimes:png,jpg,jpeg,svg', 'max:3072'],
        ]);

        $file = $request->file('image');
        $name = now()->getTimestampMs() . '_' . preg_replace('/[^\w.\-]+/', '_', $file->getClientOriginalName());
        $file->move(public_path('uploads'), $name);

        Setting::put($data['apply_to'], '/uploads/' . $name, $request->user()->id);

        return back()->with('status', 'Image uploaded and applied.');
    }
}
