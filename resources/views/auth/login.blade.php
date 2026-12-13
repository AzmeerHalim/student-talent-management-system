<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Sign in — TalentSys') }}</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <x-theme-head />
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="TalentSys">
    <x-brand-icons />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</head>
<body class="bg-white text-slate-900 antialiased">
    <main class="min-h-screen supports-[height:100svh]:min-h-[100svh] lg:grid lg:grid-cols-[52%_48%]">
        <x-auth-intro>
            <h1 id="intro-heading" class="mt-5 text-2xl font-bold leading-tight tracking-tight sm:text-3xl lg:mt-12 lg:text-[2.75rem] lg:leading-[1.08] xl:text-[3.25rem]">{{ __('Your achievements,') }} <span class="text-violet-200 lg:block">{{ __('recognised.') }}</span></h1>
            <p class="mt-2 max-w-md text-sm leading-relaxed text-indigo-100 lg:mt-5 lg:text-base">{{ __('Record your activities, submit achievements for verification, and track your merit points with FSKTM, UTHM.') }}</p>

            <div class="mt-9 hidden max-w-md rounded-3xl border border-white/15 bg-white/5 p-5 shadow-lg shadow-indigo-950/20 lg:block xl:p-6">
                <h2 class="mb-3.5 text-sm font-semibold text-indigo-100">{{ __('Achievement review') }}</h2>
                <div class="relative pl-5">
                    <div class="login-timeline-track absolute bottom-6 left-1 top-6 w-px bg-violet-200/30" aria-hidden="true"></div>
                    <ol class="grid gap-2">
                        @foreach ([
                            'file-up' => 'Evidence submitted',
                            'shield-check' => 'Lecturer verified',
                            'badge-check' => 'Coordinator approved',
                        ] as $icon => $stage)
                            <li class="login-timeline-step flex min-h-12 items-center gap-3 rounded-xl border border-white/10 bg-indigo-950/25 px-2.5 py-1 text-sm font-medium">
                                <span class="login-timeline-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-violet-300/30 bg-violet-500/25 text-violet-100">
                                    <i data-lucide="{{ $icon }}" class="h-4 w-4" aria-hidden="true"></i>
                                </span>
                                {{ __($stage) }}
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </x-auth-intro>

        <section class="auth-panel flex flex-col justify-center bg-slate-50 px-5 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-7 sm:px-10 sm:pt-10 lg:px-8 lg:py-10 xl:px-14" aria-labelledby="sign-in-heading">
            <div class="mx-auto w-full max-w-[29rem]">
                <div class="sm:rounded-[1.75rem] sm:border sm:border-slate-200 sm:bg-white sm:shadow-xl sm:shadow-indigo-950/10">
                    <div class="sm:p-8 xl:px-10 xl:py-9">
                        <h2 id="sign-in-heading" class="text-3xl font-bold tracking-tight xl:text-4xl">{{ __('Sign in') }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('Use your registered email and account role.') }}</p>

                        @if (session('status'))
                            <div role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                                {{ session('status') }} {{ __('Sign in below with your new password and account role.') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4 sm:mt-6">
                            @csrf

                            <div>
                                <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Email address') }}</label>
                                <div class="group relative">
                                    <i data-lucide="mail" class="auth-field-icon" aria-hidden="true"></i>
                                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required
                                        placeholder="{{ __('Enter your email') }}"
                                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                        class="auth-field pr-3 @error('email') border-red-500 @else border-slate-300 @enderror">
                                </div>
                                @error('email')
                                    <p id="email-error" class="mt-1.5 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <x-auth-password-input name="password" label="{{ __('Password') }}" autocomplete="current-password" placeholder="{{ __('Enter your password') }}" />

                            <fieldset @error('role') aria-describedby="role-error" @enderror>
                                <legend class="mb-1.5 text-sm font-semibold text-slate-700">{{ __('Account role') }}</legend>
                                <div class="grid gap-2 min-[400px]:grid-cols-2">
                                    @foreach (\App\Enums\UserRole::cases() as $role)
                                        @php
                                            $icon = match ($role) {
                                                \App\Enums\UserRole::Student => 'graduation-cap',
                                                \App\Enums\UserRole::Coordinator => 'clipboard-check',
                                                \App\Enums\UserRole::Lecturer => 'book-open',
                                                \App\Enums\UserRole::ItcAdmin => 'calendar-days',
                                            };
                                        @endphp
                                        <label class="relative cursor-pointer">
                                            <input type="radio" name="role" value="{{ $role->value }}" required
                                                @checked(old('role') === $role->value)
                                                @error('role') aria-invalid="true" @enderror
                                                class="peer sr-only">
                                            <span class="flex h-full min-h-14 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 py-2 pl-2.5 pr-7 text-sm font-semibold leading-tight text-slate-700 hover:border-violet-300 peer-checked:border-violet-600 peer-checked:bg-violet-50 peer-checked:text-violet-700 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-violet-600">
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100" aria-hidden="true">
                                                    <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
                                                </span>
                                                {{ $role->label() }}
                                            </span>
                                            <span aria-hidden="true" class="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 text-violet-700 peer-checked:block">
                                                <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('role')
                                    <p id="role-error" class="mt-1.5 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <div class="flex flex-wrap items-center justify-between gap-x-3 text-sm">
                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-slate-700">
                                    <input type="checkbox" name="remember" @checked(old('remember'))
                                        class="rounded border-slate-400 text-violet-600 focus:ring-violet-600">
                                    {{ __('Remember me') }}
                                </label>
                                <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center font-semibold text-violet-700 hover:underline focus-visible:outline-violet-600">{{ __('Forgot password?') }}</a>
                            </div>

                            <button type="submit" class="gradient-primary flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-700/20 hover:from-violet-700 hover:to-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
                                {{ __('Sign in') }}
                                <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>

                    <p class="mt-5 border-t border-slate-200 pt-5 text-center text-sm text-slate-600 sm:mt-0 sm:rounded-b-[1.75rem] sm:bg-slate-50 sm:px-6 sm:py-5">
                        {{ __('New to TalentSys?') }}
                        <a href="{{ route('register') }}" class="font-semibold text-violet-700 hover:underline focus-visible:outline-violet-600">{{ __('Create a student account') }}</a>
                    </p>
                </div>
                <p class="mt-5 text-center text-xs leading-relaxed text-slate-500">&copy; {{ now()->year }} {{ __('TalentSys · FSKTM Student Affairs · UTHM') }}</p>
            </div>
        </section>
    </main>
</body>
</html>
