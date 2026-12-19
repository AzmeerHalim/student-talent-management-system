@extends('layouts.talentsys')

@section('title', __('Change Password'))

@section('content')
@php
    $inputClass = 'w-full px-4 py-2.5 rounded-lg border bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition';
@endphp

<div class="max-w-xl mx-auto space-y-6">
    <div>
        <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
            <i data-lucide="key-round" class="w-6 h-6 text-violet-600"></i>
            {{ __('Change Password') }}
        </h2>
        <p class="mt-1 text-sm text-slate-500">{{ auth()->user()->email }}</p>
    </div>

    @if ($mustChange)
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-800">
            <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <div>
                <p class="font-semibold">{{ __('Please set a new password') }}</p>
                <p class="mt-0.5">{{ __('Your account is using a temporary password. Choose a personal password to continue to the portal.') }}</p>
            </div>
        </div>
    @endif

    @if (session('status') === 'password-updated')
        <div role="status" class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            <i data-lucide="check-circle" class="w-4 h-4"></i> {{ __('Your password has been changed.') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf @method('PUT')

            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Current Password') }}</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                    @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror
                    class="{{ $inputClass }} {{ $errors->has('current_password') ? 'border-red-400' : 'border-slate-300' }}">
                @error('current_password')
                    <p id="current_password-error" class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('New Password') }}</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" minlength="8"
                    aria-describedby="password-hint @error('password') password-error @enderror"
                    @error('password') aria-invalid="true" @enderror
                    class="{{ $inputClass }} {{ $errors->has('password') ? 'border-red-400' : 'border-slate-300' }}">
                <p id="password-hint" class="mt-1.5 text-xs text-slate-500">{{ __('Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.') }}</p>
                @error('password')
                    <p id="password-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Confirm New Password') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    class="{{ $inputClass }} border-slate-300">
            </div>

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                @if ($mustChange)
                    <button type="submit" form="password-logout-form" class="min-h-11 rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                        {{ __('Log Out') }}
                    </button>
                @else
                    <span></span>
                @endif
                <button type="submit" :disabled="submitting"
                    class="min-h-11 px-5 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg shadow-md disabled:cursor-wait disabled:opacity-60">{{ __('Update Password') }}</button>
            </div>
        </form>
        @if ($mustChange)
            <form id="password-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
        @endif
    </div>
</div>
@endsection
