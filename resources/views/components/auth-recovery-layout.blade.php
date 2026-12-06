@props(['title', 'step' => 1, 'showSteps' => true])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — TalentSys</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <x-theme-head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <main class="min-h-screen supports-[height:100svh]:min-h-[100svh] lg:grid lg:grid-cols-[45%_55%]">
        <x-auth-intro>
            <p id="intro-heading" class="mt-5 max-w-sm text-2xl font-bold leading-tight tracking-tight sm:text-3xl lg:mt-12 lg:text-[2.75rem] lg:leading-[1.08] xl:text-[3.25rem]">{{ __('Get back to') }} <span class="text-violet-200 lg:block">{{ __('your account') }}</span></p>
        </x-auth-intro>

        <section class="auth-panel flex min-w-0 flex-col justify-center px-5 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-4 sm:px-10 sm:pt-6 lg:px-8 lg:py-10 xl:px-14" aria-labelledby="recovery-heading">
            <div class="mx-auto w-full max-w-[29rem]">
                <a href="{{ route('login') }}" class="mb-2 inline-flex min-h-11 items-center gap-2 rounded text-sm font-semibold text-violet-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
                    {{ __('Back to sign in') }}
                </a>

                <div class="sm:rounded-[1.75rem] sm:border sm:border-slate-200 sm:bg-white sm:p-8 sm:shadow-xl sm:shadow-indigo-950/10 xl:p-10">
                    @if ($showSteps)
                        <ol class="mb-6 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs font-semibold" aria-label="{{ __('Password recovery steps') }}">
                            @foreach (['Request link', 'New password'] as $label)
                                @php($current = $step === $loop->iteration)
                                <li @if ($current) aria-current="step" @endif
                                    class="flex items-center gap-2 {{ $current ? 'text-violet-700' : 'text-slate-600' }}">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $current ? 'bg-violet-600 text-white' : 'bg-violet-100 text-violet-700' }}" aria-hidden="true">{{ $loop->iteration < $step ? '✓' : $loop->iteration }}</span>
                                    {{ __($label) }}
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    {{ $slot }}
                </div>
                <p class="mt-5 text-center text-xs leading-relaxed text-slate-500">&copy; {{ now()->year }} {{ __('TalentSys · Faculty of Computer Science & Information Technology (FSKTM), Universiti Tun Hussein Onn Malaysia') }}</p>
            </div>
        </section>
    </main>
</body>
</html>
