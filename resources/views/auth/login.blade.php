@php
    $s = \App\Models\Setting::all();
    $siteName = $s['site_name'] ?? config('app.name');
    $short = $s['short_name'] ?? strtok($siteName, ' ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $siteName }} | Login</title>
    @if (!empty($s['favicon_url']))
        <link rel="icon" href="{{ $s['favicon_url'] }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Fira+Sans:wght@400;500;600;700&display=swap">
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body { font-family: "Fira Sans", "Segoe UI", system-ui, -apple-system, Roboto, sans-serif; color: #12201e;
            background:
                radial-gradient(ellipse at 15% 0%, rgba(255,255,255,.10), transparent 55%),
                linear-gradient(160deg, {{ $s['login_bg_from'] ?? '#0d2a2c' }}, {{ $s['login_bg_to'] ?? '#061314' }});
            display: grid; place-items: center; padding: 24px; }
        .card { width: 100%; max-width: 525px; min-height: 560px; border-radius: 8px; position: relative;
            background: {{ $s['login_box_colour'] ?? '#ffffff' }}; color: {{ $s['login_box_text_colour'] ?? '#12201e' }};
            box-shadow: 0 0 0 10px rgba(255,255,255,.06), 0 30px 60px rgba(0,0,0,.35);
            padding: 64px 62px 44px; display: flex; flex-direction: column; align-items: center; }
        .logo { height: 110px; display: grid; place-items: center; margin-bottom: 34px; }
        .logo img { max-height: 110px; max-width: 260px; }
        .mark { display: flex; align-items: center; gap: 12px; }
        .mark b { width: 58px; height: 58px; border-radius: 10px; display: grid; place-items: center; color: #fff;
            font-size: 30px; font-weight: 700; background: #0f766e; }
        .mark span { font-size: 34px; font-weight: 800; letter-spacing: -.02em; color: #12201e; }
        .mark span i { font-style: normal; color: #0f766e; margin-left: 6px; }
        h1 { font-size: 29px; font-weight: 400; margin: 0 0 6px;
            color: {{ $s['login_title_colour'] ?? '#12201e' }}; }
        .sub { margin: 0 0 30px; font-size: 13px; color: #5d6c69; }
        form { width: 100%; }
        .fld { position: relative; margin-bottom: 12px; }
        .fld .ico { position: absolute; left: 44px; top: 50%; transform: translateY(-50%); color: #12201e;
            display: flex; pointer-events: none; }
        .fld input { width: 100%; height: 63px; border: 1px solid transparent; border-radius: 5px; background: #eef3f2;
            padding: 0 52px 0 85px; font-size: 18px; color: #12201e; font-family: inherit; }
        .fld input::placeholder { color: #5d6c69; }
        .fld input:focus { outline: none; border-color: #0f766e; background: #fff; box-shadow: 0 0 0 3px #dff1ee; }
        .eye { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); border: none; background: none;
            color: #5d6c69; cursor: pointer; padding: 4px; display: flex; }
        .eye:hover { color: #12201e; }
        .captcha label { display: block; font-size: 14px; font-weight: 600; margin: 4px 0 8px; }
        .captcha input { padding-left: 20px; }
        .remember { display: flex; align-items: center; gap: 8px; font-size: 14px; color: #41504d; margin: 6px 0 0; }
        button.go { width: 100%; height: 63px; margin-top: 22px; border: none; border-radius: 5px; background: #0f766e;
            color: #fff; font-size: 18px; letter-spacing: .02em; cursor: pointer; font-family: inherit; }
        button.go:hover { filter: brightness(1.07); }
        .err { width: 100%; background: #fdecec; color: #b42318; border-radius: 5px; padding: 12px 14px;
            font-size: 14px; margin-bottom: 14px; }
        .foot { margin-top: auto; padding-top: 34px; font-size: 12px; color: #5d6c69; text-align: center; }
    </style>
</head>
<body>
    <main class="card">
        <div class="logo">
            @if (!empty($s['login_logo_url']))
                <img src="{{ $s['login_logo_url'] }}" alt="{{ $siteName }}">
            @else
                <div class="mark"><b>{{ mb_strtoupper(mb_substr($short, 0, 1)) }}</b><span>{{ $short }}<i>SMS</i></span></div>
            @endif
        </div>

        <h1>Account Login</h1>
        <p class="sub">Please sign in to continue.</p>

        @if ($errors->any())
            <div class="err" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="fld">
                <span class="ico"><x-icon name="mail" size="20" /></span>
                <input id="username" name="username" type="text" required autofocus autocomplete="username"
                       maxlength="64" value="{{ old('username') }}" placeholder="Username" aria-label="Username">
            </div>

            <div class="fld">
                <span class="ico"><x-icon name="lock" size="20" /></span>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       placeholder="Password" aria-label="Password">
                <button type="button" class="eye" aria-label="Show password" onclick="zxPw(this)">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 6a9.77 9.77 0 0 1 8.82 5.5A9.77 9.77 0 0 1 12 17a9.77 9.77 0 0 1-8.82-5.5A9.77 9.77 0 0 1 12 6m0-2C7 4 2.73 7.11 1 11.5 2.73 15.89 7 19 12 19s9.27-3.11 11-7.5C21.27 7.11 17 4 12 4zm0 5a2.5 2.5 0 0 1 0 5 2.5 2.5 0 0 1 0-5m0-2c-2.48 0-4.5 2.02-4.5 4.5S9.52 16 12 16s4.5-2.02 4.5-4.5S14.48 7 12 7z"/></svg>
                </button>
            </div>

            {{-- Rendered only when login_captcha is on; the toggle
                 removes the field entirely rather than hiding it. --}}
            @if ($captcha)
                <div class="fld captcha">
                    <label for="captcha">{{ $captcha['question'] }}</label>
                    <input id="captcha" name="captcha" type="number" required inputmode="numeric" autocomplete="off">
                </div>
            @endif

            <label class="remember"><input name="remember" type="checkbox" value="1"> Remember me</label>

            <button type="submit" class="go">LOGIN</button>
        </form>

        <div class="foot">&copy; {{ date('Y') }} {{ $siteName }} &mdash; {{ $s['footer_text'] ?? 'IPRN Billing & SMS Platform' }}</div>
    </main>

    <script>
        function zxPw(btn) {
            const input = document.getElementById('password');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        }
    </script>
</body>
</html>
