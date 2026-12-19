<x-auth-recovery-layout title="{{ __('Verify your email') }}" :show-steps="false">
    @php
        $status = session('status');
        $email = auth()->user()->email;
    @endphp

    <h1 id="recovery-heading" class="text-3xl font-bold tracking-tight">{{ __('Verify your email') }}</h1>
    <p class="mt-2 text-sm leading-relaxed text-slate-600">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>
    <p class="mt-3 break-all rounded-xl bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-800">{{ $email }}</p>

    @if ($status === 'verification-link-sent')
        <div role="status" class="mt-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-800">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-5"/></svg>
            <div>
                <p class="mb-1 font-semibold">{{ __('Check your email') }}</p>
                <p>{{ __('A new verification link has been sent to the email address you provided during registration.') }}</p>
            </div>
        </div>
    @elseif ($status === 'verification-link-failed')
        <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-relaxed text-red-800">
            {{ __('We could not send the verification email. Check your connection and try again in a moment.') }}
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6" x-data="{ submitting: false }" @submit="submitting = true" :aria-busy="submitting">
        @csrf
        <button type="submit" :disabled="submitting" class="gradient-primary flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-700/20 hover:from-violet-700 hover:to-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 disabled:cursor-wait disabled:opacity-60">
            {{ __('Resend Verification Email') }}
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="flex min-h-11 w-full items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
            {{ __('Log Out') }}
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200 pt-4 text-xs leading-relaxed text-slate-600">
        <p>{{ __('Verification links expire after :minutes minutes.', ['minutes' => config('auth.verification.expire', 60)]) }}</p>
        <p class="mt-1.5">{{ __('If the email doesn’t arrive, check your spam folder and confirm the address above.') }}</p>
    </div>
</x-auth-recovery-layout>
