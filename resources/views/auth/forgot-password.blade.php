<x-auth-recovery-layout title="{{ __('Forgot password') }}">
    <h1 id="recovery-heading" class="text-3xl font-bold tracking-tight">{{ __('Forgot your password?') }}</h1>
    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('Enter the email you use to sign in. We’ll send you a link to choose a new password.') }}</p>

    @php
        $status = session('status');
        $email = old('email');
        $buttonLabel = $status ? __('Request another link') : __('Send reset link');
        $brokerConfig = 'auth.passwords.'.config('auth.defaults.passwords');
    @endphp

    <!-- Session Status -->
    @if ($status)
        <div role="status" class="mt-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-800">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-5"/></svg>
            <div>
                <p class="mb-1 font-semibold">{{ __('Check your email') }}</p>
                <p>{{ $status }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" x-data="{ submitting: false }" @submit="submitting = true" :aria-busy="submitting">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Email address') }}</label>
            <div class="group relative">
                <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ is_string($email) ? $email : '' }}" required autocomplete="email" maxlength="255" inputmode="email" autocapitalize="none" spellcheck="false"
                    placeholder="{{ __('Enter your registered email') }}"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="auth-field pr-3 @error('email') border-red-500 @else border-slate-300 @enderror">
            </div>
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" :disabled="submitting" class="gradient-primary flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-700/20 hover:from-violet-700 hover:to-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 disabled:cursor-wait disabled:opacity-60">
            <span x-text="submitting ? @js(__('Sending request…')) : @js($buttonLabel)">{{ $buttonLabel }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200 pt-4 text-xs leading-relaxed text-slate-600">
        <p>{{ __('Reset links expire after') }} {{ config($brokerConfig.'.expire') }} {{ __('minutes and can be used once.') }}</p>
        <p class="mt-1.5">{{ __('If the email doesn’t arrive, check your spam folder, confirm the address, and wait') }} {{ config($brokerConfig.'.throttle') }} {{ __('seconds before requesting another link.') }}</p>
    </div>
</x-auth-recovery-layout>
