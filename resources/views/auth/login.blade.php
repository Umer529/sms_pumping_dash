@php($s = \App\Models\Setting::all())
@php($siteName = $s['site_name'] ?? config('app.name'))
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $siteName }} | Login</title>
    @if (!empty($s['favicon_url']))
        <link rel="icon" href="{{ $s['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full"
      style="background: linear-gradient({{ $s['login_bg_from'] ?? '#16486e' }}, {{ $s['login_bg_to'] ?? '#2a7cc3' }})">
    <div class="flex min-h-full items-center justify-center px-4 py-12">
        <div class="w-full max-w-sm">

            <div class="mb-6 text-center">
                @if (!empty($s['login_logo_url']))
                    <img src="{{ $s['login_logo_url'] }}" alt="{{ $siteName }}" class="mx-auto h-16 w-auto">
                @else
                    <span class="text-3xl font-bold italic tracking-tight text-white">{{ $siteName }}</span>
                @endif
            </div>

            <div class="rounded-lg p-6 shadow-lg"
                 style="background: {{ $s['login_box_colour'] ?? '#ffffff' }}; color: {{ $s['login_box_text_colour'] ?? '#333333' }}">
                <p class="mb-5 text-center text-sm font-semibold"
                   style="color: {{ $s['login_title_colour'] ?? ($s['login_box_text_colour'] ?? '#333333') }}">
                    Please sign in to continue.
                </p>

                @if ($errors->any())
                    <div role="alert"
                         class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700 ring-1 ring-red-200">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="username" class="block text-sm font-medium">Username</label>
                        <input id="username" name="username" type="text" required autofocus
                               autocomplete="username" maxlength="64"
                               value="{{ old('username') }}"
                               class="mt-1 block w-full rounded-md border-slate-300 text-slate-900 shadow-sm
                                      focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium">Password</label>
                        <input id="password" name="password" type="password" required
                               autocomplete="current-password"
                               class="mt-1 block w-full rounded-md border-slate-300 text-slate-900 shadow-sm
                                      focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    </div>

                    {{-- Rendered only when login_captcha is on; the toggle
                         removes the field entirely rather than hiding it. --}}
                    @if ($captcha)
                        <div>
                            <label for="captcha" class="block text-sm font-medium">
                                {{ $captcha['question'] }}
                            </label>
                            <input id="captcha" name="captcha" type="number" required
                                   inputmode="numeric" autocomplete="off"
                                   class="mt-1 block w-full rounded-md border-slate-300 text-slate-900 shadow-sm
                                          focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                        </div>
                    @endif

                    <div class="flex items-center">
                        <input id="remember" name="remember" type="checkbox" value="1"
                               class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        <label for="remember" class="ml-2 text-sm">Remember me</label>
                    </div>

                    <button type="submit"
                            class="w-full rounded-md px-4 py-2 text-sm font-semibold text-white shadow-sm
                                   hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2"
                            style="background: {{ $s['login_bg_from'] ?? '#16486e' }}">
                        Login
                    </button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs text-white/70">
                &copy; {{ date('Y') }} {{ $siteName }} &mdash; {{ $s['footer_text'] ?? 'IPRN Billing & SMS Platform' }}
            </p>
        </div>
    </div>
</body>
</html>
