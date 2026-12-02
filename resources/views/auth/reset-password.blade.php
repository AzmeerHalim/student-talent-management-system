<x-auth-recovery-layout title="Reset password" :step="2">
    @if (!$linkValid)
        <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <h1 id="recovery-heading" class="text-2xl font-bold tracking-tight text-slate-900">Let’s get you a new link</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-500">This password reset link has expired, has already been used, or is incomplete. Request a new link to continue.</p>
        <a href="{{ route('password.request') }}" class="mt-7 inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-violet-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-violet-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">Request a new reset link</a>
        <p class="mt-5 text-xs leading-relaxed text-slate-500">If you requested more than one email, use the link in the most recent one.</p>
    @else
        <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-600">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
        </div>
        <h1 id="recovery-heading" class="text-2xl font-bold tracking-tight text-slate-900">Choose a new password</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">Set a password you haven’t used elsewhere. You’ll use it the next time you sign in.</p>

        <form method="POST" action="{{ route('password.store') }}" class="mt-7 space-y-5" x-data="{ password: '', confirmation: '', submitting: false }" @submit="submitting = true" :aria-busy="submitting">
            @csrf

            <!-- Password Reset Token -->
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <!-- Email Address -->
            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Account email</label>
                <input id="email" name="email" type="email" value="{{ $request->query('email') }}" readonly required autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="email-error" @enderror
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                @error('email') <p id="email-error" role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('token') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <!-- Password -->
            <x-recovery-password-input name="password" label="New password" model="password" />
            <p id="password-help" class="!mt-2 text-xs leading-relaxed text-slate-500">Use at least 8 characters. A longer mix of words, numbers, and symbols is harder to guess.</p>

            <!-- Confirm Password -->
            <x-recovery-password-input name="password_confirmation" label="Confirm new password" model="confirmation" />
            <p x-cloak x-show="confirmation.length > 0" class="!mt-2 text-xs" :class="password === confirmation ? 'text-emerald-700' : 'text-amber-700'" x-text="password === confirmation ? 'Passwords match.' : 'Passwords must match.'" aria-live="polite"></p>

            <button type="submit" :disabled="submitting" class="min-h-12 w-full rounded-xl bg-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 disabled:cursor-wait disabled:opacity-60">
                <span x-text="submitting ? 'Updating password…' : 'Save new password'">Save new password</span>
            </button>
        </form>
        <p class="mt-6 text-center text-xs leading-relaxed text-slate-500">After saving, you’ll return to sign in with your new password.</p>
    @endif
</x-auth-recovery-layout>
