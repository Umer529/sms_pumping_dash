@extends('layouts.zenix')

@section('title', 'Settings')

@push('styles')
    <style>
        .set-grid { display: grid; grid-template-columns: 3fr 2fr; gap: 18px; align-items: start; }
        @media (max-width: 1100px) { .set-grid { grid-template-columns: 1fr; } }
        .sec { font-size: 17px; color: var(--ink); border-bottom: 1px solid var(--line); padding: 18px 0 8px; margin-bottom: 14px; }
        .sec:first-child { padding-top: 0; }
        .zx-form .row2 label { text-align: right; }
        .brand-box { border-radius: 4px; padding: 24px; text-align: center; margin: 14px; }
        .brand-box img { max-height: 70px; max-width: 90%; }
        .brand-box .cap { display: block; margin-top: 10px; font-size: 12px; }
        input[type=color] { padding: 1px; height: 30px; width: 90px; border: 1px solid var(--line); border-radius: 3px; background: var(--surface); }
    </style>
@endpush

@section('content')
<p class="info-lead">Branding for the whole platform, plus the file-name patterns used when agents and clients
download their numbers or CDR.</p>

<div class="set-grid">
    <div class="panel">
        <div class="head">Site Settings</div>
        <div class="body">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="zx-form">
                @csrf @method('PUT')

                <div class="sec">Identity</div>
                <div class="row2"><label>Site Name</label>
                    <span><input type="text" name="settings[site_name]" value="{{ $settings['site_name'] ?? 'ZENIX SMS' }}">
                    <small class="hint">Shown in the browser title, login page and footer.</small></span></div>
                <div class="row2"><label>Short Name</label>
                    <span><input type="text" name="settings[short_name]" value="{{ $settings['short_name'] ?? 'ZENIX' }}">
                    <small class="hint">Used as the SMPP system_id we answer with.</small></span></div>
                <div class="row2"><label>Footer Text</label>
                    <input type="text" name="settings[footer_text]" value="{{ $settings['footer_text'] ?? 'IPRN Billing & SMS Platform' }}"></div>

                <div class="sec">Logo</div>
                <div class="row2"><label>Login Logo URL</label>
                    <input type="text" name="settings[login_logo_url]" value="{{ $settings['login_logo_url'] ?? '' }}"></div>
                <div class="row2"><label>Panel Logo URL</label>
                    <input type="text" name="settings[panel_logo_url]" value="{{ $settings['panel_logo_url'] ?? '' }}"></div>
                <div class="row2"><label>Favicon URL</label>
                    <input type="text" name="settings[favicon_url]" value="{{ $settings['favicon_url'] ?? '' }}"></div>
                <div class="row2"><label>Theme</label>
                    <select name="settings[theme]" style="max-width:220px">
                        {{-- Only Blue exists; nothing renders a second theme yet. --}}
                        @foreach (['blue' => 'Blue'] as $v => $label)
                            <option value="{{ $v }}" @selected(($settings['theme'] ?? 'blue') === $v)>{{ $label }}</option>
                        @endforeach
                    </select></div>

                <div class="sec">Networking</div>
                <div class="row2"><label>Our public IP</label>
                    <span><input type="text" name="settings[public_ip]" value="{{ $settings['public_ip'] ?? '' }}">
                    <small class="hint">Shown on the HTTP Send page as the address customers must whitelist.</small></span></div>

                <div class="sec">Login page colours</div>
                <div class="row2"><label>Background gradient</label>
                    <span style="display:flex;gap:8px;align-items:center">
                        <input type="color" name="settings[login_bg_from]" value="{{ $settings['login_bg_from'] ?? '#3b1d5e' }}">
                        <input type="color" name="settings[login_bg_to]" value="{{ $settings['login_bg_to'] ?? '#1d1a2b' }}">
                        <small class="hint">The page behind the form fades from the first colour to the second.</small>
                    </span></div>
                <div class="row2"><label>Login box</label>
                    <span style="display:flex;gap:8px;align-items:center">
                        <input type="color" name="settings[login_box_colour]" value="{{ $settings['login_box_colour'] ?? '#ffffff' }}">
                        <input type="color" name="settings[login_box_text_colour]" value="{{ $settings['login_box_text_colour'] ?? '#1f2a44' }}">
                        <small class="hint">Box colour and its text colour. <a href="{{ route('login') }}" target="_blank">Preview the login page</a> after saving.</small>
                    </span></div>
                <div class="row2"><label>Title colour</label>
                    <span style="display:flex;gap:8px;align-items:center">
                        <input type="color" name="settings[login_title_colour]" value="{{ $settings['login_title_colour'] ?? '#0b1f4d' }}">
                        <small class="hint">Colour of the &quot;Please sign in to continue&quot; heading on the login page.</small>
                    </span></div>

                <div class="sec">Download file names</div>
                <div class="row2"><label>Allocated numbers (.txt) file</label>
                    <span><input type="text" name="settings[tpl_allocated]" value="{{ $settings['tpl_allocated'] ?? '' }}" placeholder="{range}_{user}_{date}">
                    <small class="hint">Placeholders: <span class="code-chip">{user}</span> <span class="code-chip">{range}</span>
                        <span class="code-chip">{date}</span> <span class="code-chip">{count}</span></small></span></div>
                <div class="row2"><label>Agent numbers file</label>
                    <span><input type="text" name="settings[tpl_agent_numbers]" value="{{ $settings['tpl_agent_numbers'] ?? '' }}" placeholder="{user}_numbers_{date}">
                    <small class="hint">Tokens: <span class="code-chip">{user}</span> <span class="code-chip">{role}</span>
                        <span class="code-chip">{range}</span> <span class="code-chip">{date}</span> <span class="code-chip">{datetime}</span></small></span></div>
                <div class="row2"><label>Client numbers file</label>
                    <input type="text" name="settings[tpl_client_numbers]" value="{{ $settings['tpl_client_numbers'] ?? '' }}" placeholder="{user}_numbers_{date}"></div>
                <div class="row2"><label>CDR / report file</label>
                    <input type="text" name="settings[tpl_cdr]" value="{{ $settings['tpl_cdr'] ?? '' }}" placeholder="{user}_sms_cdr_{date}"></div>

                <div class="sec">Defaults</div>
                <div class="row2"><label>Currency / Per page</label>
                    <span style="display:flex;gap:8px">
                        <select name="settings[currency]">
                            @foreach (['USD', 'EUR', 'GBP'] as $cur)
                                <option @selected(($settings['currency'] ?? 'USD') === $cur)>{{ $cur }}</option>
                            @endforeach
                        </select>
                        <select name="settings[per_page]">
                            @foreach ([25, 50, 100, 500, 1000] as $pp)
                                <option value="{{ $pp }}" @selected((int) ($settings['per_page'] ?? 25) === $pp)>{{ $pp }} per page</option>
                            @endforeach
                        </select>
                    </span></div>
                <div class="row2"><label>Minimum Payout Request</label>
                    <span><input type="number" name="settings[min_payout]" value="{{ $settings['min_payout'] ?? 15 }}" style="max-width:220px">
                    <small class="hint">Minimum amount an agent can request for payout (in default currency).</small></span></div>
                <div class="row2"><label>Test numbers per range</label>
                    <span><select name="settings[test_numbers_per_range]" style="max-width:220px">
                        @foreach ([0, 1, 2, 3, 4, 5, 10] as $n)
                            <option value="{{ $n }}" @selected((int) ($settings['test_numbers_per_range'] ?? 3) === $n)>{{ $n === 0 ? 'Disabled' : $n . ' number(s)' }}</option>
                        @endforeach
                    </select>
                    <small class="hint">How many numbers of each range are picked automatically as SMS Test Panel numbers when you add numbers to the pool.</small></span></div>
                <div class="row2"><label>Max numbers per agent, per range</label>
                    <span><input type="number" name="settings[max_per_agent_per_range]" value="{{ $settings['max_per_agent_per_range'] ?? 50 }}" style="max-width:220px">
                    <small class="hint">Default ceiling when an agent requests numbers itself. A range can override this on its own edit form.</small></span></div>
                <div class="row2"><label>Request batch sizes</label>
                    <span><input type="text" name="settings[request_batch_sizes]" value="{{ $settings['request_batch_sizes'] ?? '' }}" placeholder="5,10,20,30,40,50,100">
                    <small class="hint">Comma-separated choices in the agent's Request Numbers dropdown.</small></span></div>
                <div class="row2"><label>Login captcha</label>
                    <span><input type="hidden" name="settings[login_captcha]" value="0">
                        <label style="font-weight:600"><input type="checkbox" name="settings[login_captcha]" value="1"
                            @checked(($settings['login_captcha'] ?? '0') === '1')> Ask the arithmetic question on the login page</label>
                    </span></div>

                <div style="border-top:1px solid var(--line);margin-top:18px;padding-top:14px">
                    <button class="zx-btn blue">Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="head">Current Branding</div>
            <div class="brand-box" style="background:#fafafa;border:1px solid #eee">
                @if (!empty($settings['login_logo_url']))
                    <img src="{{ $settings['login_logo_url'] }}" alt="Login logo">
                @else
                    <strong style="font-size:22px;color:var(--brand)">{{ $settings['site_name'] ?? 'ZENIX SMS' }}</strong>
                @endif
                <span class="cap" style="color:var(--ink-3)">Login logo</span>
            </div>
            <div class="brand-box" style="background:#333">
                @if (!empty($settings['panel_logo_url']))
                    <img src="{{ $settings['panel_logo_url'] }}" alt="Panel logo">
                @else
                    <strong style="font-size:22px;color:#fff">{{ $settings['site_name'] ?? 'ZENIX SMS' }}</strong>
                @endif
                <span class="cap" style="color:#bbb">Panel logo</span>
            </div>
        </div>

        <div class="panel">
            <div class="head">Upload an Image</div>
            <div class="body">
                <form method="POST" action="{{ route('admin.settings.upload') }}" enctype="multipart/form-data" class="zx-form">
                    @csrf
                    <label style="display:block;font-weight:700;margin-bottom:6px">Apply to</label>
                    <select name="apply_to" style="margin-bottom:12px">
                        <option value="login_logo_url">Login logo</option>
                        <option value="panel_logo_url">Panel logo</option>
                        <option value="favicon_url">Favicon</option>
                    </select>
                    <label style="display:block;font-weight:700;margin-bottom:6px">Image file</label>
                    <input type="file" name="image" accept=".png,.jpg,.jpeg,.svg" required>
                    <p class="hint" style="color:var(--ink-3)">PNG / JPG / SVG up to 3 MB.</p>
                    <button class="zx-btn blue">Upload &amp; Apply</button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="head">File Name Preview</div>
            <table>
                @foreach ($previews as $label => $preview)
                    <tr><td>{{ $label }}</td><td class="num"><span class="code-chip">{{ $preview }}</span></td></tr>
                @endforeach
            </table>
        </div>
    </div>
</div>
@endsection
