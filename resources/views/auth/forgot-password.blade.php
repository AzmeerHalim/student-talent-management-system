<x-auth-recovery-layout title="Forgot password">
    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-600">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/></svg>
    </div>
    <h1 id="recovery-heading" class="text-2xl font-bold tracking-tight text-slate-900">Forgot your password?</h1>
    <p class="mt-2 text-sm leading-relaxed text-slate-500">Enter your registered email and we’ll send you a link to choose a new password.</p>

    <!-- Session Status -->
    @if (session('status'))
        <div role="status" class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-800">
            <p class="mb-1 font-bold">Check your email</p>
            <p>{{ session('status') }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-5" x-data="{ submitting: false }" @submit="submitting = true" :aria-busy="submitting">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" maxlength="255" inputmode="email" autocapitalize="none" spellcheck="false"
                placeholder="you@example.com" aria-describedby="email-help @error('email') email-error @enderror" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                class="w-full rounded-xl border {{ $errors->has('email') ? 'border-red-400' : 'border-slate-300' }} bg-white px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20">
            <p id="email-help" class="mt-2 text-xs leading-relaxed text-slate-500">Use the email you normally use to sign in to TalentSys.</p>
            @error('email') <p id="email-error" role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" :disabled="submitting" class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 disabled:cursor-wait disabled:opacity-60">
            <span x-text="submitting ? 'Sending request…' : '{{ session('status') ? 'Request another link' : 'Send reset link' }}'">{{ session('status') ? 'Request another link' : 'Send reset link' }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </button>
    </form>

    <div class="mt-7 rounded-xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-500">
        <p class="font-semibold text-slate-700">A little help with your reset</p>
        <p class="mt-1">Links expire after {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} minutes and work once. If you need another email, wait {{ config('auth.passwords.'.config('auth.defaults.passwords').'.throttle') }} seconds before requesting a new link.</p>
        <p class="mt-2">Can’t find it? Check your spam folder and make sure the email address is correct.</p>
    </div>
</x-auth-recovery-layout>
