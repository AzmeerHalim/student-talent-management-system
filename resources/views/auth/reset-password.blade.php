<x-auth-recovery-layout title="{{ __('Reset password') }}" :step="2" :show-steps="$linkValid">
    @if (!$linkValid)
        <h1 id="recovery-heading" class="text-3xl font-bold tracking-tight">{{ __('Let’s get you a new link') }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('This password reset link has expired, has already been used, or is incomplete.') }}</p>
        <a href="{{ route('password.request') }}" class="gradient-primary mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-700/20 hover:from-violet-700 hover:to-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
            {{ __('Request a new reset link') }}
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </a>
        <p class="mt-5 text-xs leading-relaxed text-slate-600">{{ __('If you requested more than one email, use the link in the most recent one.') }}</p>
    @else
        <h1 id="recovery-heading" class="text-3xl font-bold tracking-tight">{{ __('Choose a new password') }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('After saving, you’ll return to sign in with your new password.') }}</p>

        <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4" x-data="{ password: '', confirmation: '', submitting: false }" @submit="submitting = true" :aria-busy="submitting">
            @csrf

            <!-- Password Reset Token -->
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <!-- Email Address -->
            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Account email') }}</label>
                <div class="group relative">
                    <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <input id="email" name="email" type="email" value="{{ $request->query('email') }}" readonly required autocomplete="username"
                        @if ($errors->has('email') || $errors->has('token')) aria-describedby="{{ trim(($errors->has('email') ? 'email-error ' : '').($errors->has('token') ? 'token-error' : '')) }}" aria-invalid="true" @endif
                        class="auth-field bg-slate-50 pr-3 text-slate-600 {{ $errors->has('email') || $errors->has('token') ? 'border-red-500' : 'border-slate-200' }}">
                </div>
                @error('email')
                    <p id="email-error" role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
                @error('token')
                    <p id="token-error" role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password -->
            <x-auth-password-input name="password" label="{{ __('New password') }}" minlength="8" x-model="password" hint="{{ __('Use at least 8 characters. A longer mix of words, numbers, and symbols is harder to guess.') }}" />

            <!-- Confirm Password -->
            <div>
                <x-auth-password-input name="password_confirmation" label="{{ __('Confirm new password') }}" minlength="8" x-model="confirmation" />
                <p class="text-xs leading-relaxed" :class="password === confirmation ? 'text-emerald-700' : 'text-amber-700'" aria-live="polite">
                    <span class="block" :class="{ 'mt-1.5': confirmation }" x-text="confirmation ? (password === confirmation ? @js(__('Passwords match.')) : @js(__('Passwords must match.'))) : ''"></span>
                </p>
            </div>

            <button type="submit" :disabled="submitting" class="gradient-primary flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-700/20 hover:from-violet-700 hover:to-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 disabled:cursor-wait disabled:opacity-60">
                <span x-text="submitting ? @js(__('Updating password…')) : @js(__('Save new password'))">{{ __('Save new password') }}</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </button>
        </form>
    @endif
</x-auth-recovery-layout>
