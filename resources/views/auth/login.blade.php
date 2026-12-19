<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} | Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100">
    <div class="flex min-h-full items-center justify-center px-4 py-12">
        <div class="w-full max-w-sm">

            <div class="mb-6 text-center">
                @if (!empty($logo))
                    <img src="{{ $logo }}" alt="{{ config('app.name') }}"
                         class="mx-auto h-12 w-auto">
                @else
                    <span class="text-2xl font-bold tracking-tight text-teal-700">
                        {{ config('app.name') }}
                    </span>
                @endif
            </div>

            <div class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <p class="mb-5 text-center text-sm text-slate-600">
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
                        <label for="username" class="block text-sm font-medium text-slate-700">
                            Username
                        </label>
                        <input id="username" name="username" type="text" required autofocus
                               autocomplete="username" maxlength="64"
                               value="{{ old('username') }}"
                               class="mt-1 block w-full rounded-md border-slate-300 shadow-sm
                                      focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">
                            Password
                        </label>
                        <input id="password" name="password" type="password" required
                               autocomplete="current-password"
                               class="mt-1 block w-full rounded-md border-slate-300 shadow-sm
                                      focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                    </div>

                    {{-- Rendered only when login_captcha is on; the toggle
                         removes the field entirely rather than hiding it. --}}
                    @if ($captcha)
                        <div>
                            <label for="captcha" class="block text-sm font-medium text-slate-700">
                                {{ $captcha['question'] }}
                            </label>
                            <input id="captcha" name="captcha" type="number" required
                                   inputmode="numeric" autocomplete="off"
                                   class="mt-1 block w-full rounded-md border-slate-300 shadow-sm
                                          focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                        </div>
                    @endif

                    <div class="flex items-center">
                        <input id="remember" name="remember" type="checkbox" value="1"
                               class="h-4 w-4 rounded border-slate-300 text-teal-600
                                      focus:ring-teal-500">
                        <label for="remember" class="ml-2 text-sm text-slate-600">
                            Remember me
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold
                                   text-white shadow-sm hover:bg-teal-700 focus:outline-none
                                   focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                        Login
                    </button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} {{ config('app.name') }}
            </p>
        </div>
    </div>
</body>
</html>
