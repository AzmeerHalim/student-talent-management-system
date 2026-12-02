@props(['title', 'step' => 1])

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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-violet-100 via-blue-50 to-indigo-100 font-sans text-slate-800 antialiased">
    <main class="min-h-screen flex items-center justify-center px-4 py-8 sm:px-6 sm:py-12">
        <div class="w-full max-w-4xl">
            <a href="{{ route('login') }}" class="mb-5 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-slate-600 hover:text-violet-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-violet-600">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
                Back to sign in
            </a>

            <div class="overflow-hidden rounded-3xl border border-white/70 bg-white shadow-xl shadow-indigo-900/10 md:grid md:grid-cols-5">
                <aside class="relative hidden flex-col justify-between bg-gradient-to-br from-violet-700 to-indigo-900 p-8 text-white md:col-span-2 md:flex">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-3 text-xl font-bold">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m2 9 10-5 10 5-10 5L2 9ZM6 11v6c4 3 8 3 12 0v-6M22 9v7"/></svg>
                        </span>
                        TalentSys
                    </a>
                    <div class="py-12">
                        <span class="mb-5 inline-flex rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-violet-100">Account recovery</span>
                        <h2 class="text-3xl font-bold leading-tight tracking-tight">Get back to<br>your next achievement.</h2>
                        <p class="mt-4 text-sm leading-relaxed text-indigo-100">Recover access to your FSKTM talent profile in a few simple steps.</p>
                        <ol class="mt-8 space-y-5 text-sm">
                            @foreach (['Enter your registered email', 'Open the link in your inbox', 'Choose a new password'] as $instruction)
                                <li class="flex items-center gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold">{{ $loop->iteration }}</span>{{ $instruction }}</li>
                            @endforeach
                        </ol>
                    </div>
                    <p class="text-xs leading-relaxed text-indigo-200">Faculty of Computer Science &amp; Information Technology<br>Universiti Tun Hussein Onn Malaysia</p>
                </aside>

                <section class="p-6 sm:p-10 md:col-span-3 md:p-10" aria-labelledby="recovery-heading">
                    <a href="{{ url('/') }}" class="mb-8 inline-block text-lg font-extrabold text-violet-700 md:hidden">TalentSys <span class="text-xs font-medium text-slate-400">FSKTM · UTHM</span></a>
                    <div class="mb-7 flex items-center gap-2 text-xs font-semibold" aria-label="Step {{ $step }} of 2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-violet-600 text-white">{{ $step === 2 ? '✓' : '1' }}</span>
                        <span class="{{ $step === 1 ? 'text-violet-700' : 'text-slate-500' }}">Request link</span>
                        <span class="mx-1 h-px w-6 bg-slate-200" aria-hidden="true"></span>
                        <span class="flex h-6 w-6 items-center justify-center rounded-full {{ $step === 2 ? 'bg-violet-600 text-white' : 'bg-slate-100 text-slate-400' }}">2</span>
                        <span class="{{ $step === 2 ? 'text-violet-700' : 'text-slate-400' }}">New password</span>
                    </div>
                    {{ $slot }}
                </section>
            </div>
            <p class="mt-6 text-center text-xs leading-relaxed text-slate-500">&copy; {{ now()->year }} TalentSys · FSKTM Student Affairs · UTHM</p>
        </div>
    </main>
</body>
</html>
