@extends('layouts.talentsys')

@section('title', __('Account Settings'))

@section('content')
@php
    $inputClass = 'w-full px-4 py-2.5 rounded-lg border bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition';
    $passwordErrors = $errors->getBag('updatePassword');
@endphp

<div class="max-w-3xl mx-auto space-y-6">

    <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
        <i data-lucide="settings" class="w-6 h-6 text-violet-600"></i>
        {{ __('Account Settings') }}
    </h2>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Profile Information') }}</h3>
        <form method="POST" action="{{ route('coordinator.settings.update') }}" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label for="settings-name" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Name') }}</label>
                <input id="settings-name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required autocomplete="name"
                    @error('name') aria-invalid="true" aria-describedby="settings-name-error" @enderror
                    class="{{ $inputClass }} {{ $errors->has('name') ? 'border-red-400' : 'border-slate-300' }}">
                @error('name')
                    <p id="settings-name-error" class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="settings-email" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Email') }}</label>
                <input id="settings-email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="email"
                    @error('email') aria-invalid="true" aria-describedby="settings-email-error" @enderror
                    class="{{ $inputClass }} {{ $errors->has('email') ? 'border-red-400' : 'border-slate-300' }}">
                @error('email')
                    <p id="settings-email-error" class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="settings-email-password" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Current Password') }}</label>
                <input id="settings-email-password" type="password" name="current_password" autocomplete="current-password"
                    aria-describedby="settings-email-password-hint @error('current_password') settings-email-password-error @enderror"
                    @error('current_password') aria-invalid="true" @enderror
                    class="{{ $inputClass }} {{ $errors->has('current_password') ? 'border-red-400' : 'border-slate-300' }}">
                <p id="settings-email-password-hint" class="mt-1.5 text-xs text-slate-500">{{ __('Required only when you change your email.') }}</p>
                @error('current_password')
                    <p id="settings-email-password-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2">
                <button type="submit"
                    class="px-5 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md">{{ __('Save Changes') }}</button>
            </div>
        </form>
    </div>

    <div id="change-password" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Change Password') }}</h3>

        @if (session('status') === 'password-updated')
            <div role="status" class="mb-4 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i> {{ __('Your password has been changed.') }}
            </div>
        @elseif ($passwordErrors->any())
            <div role="alert" class="mb-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i> {{ __('Your password was not changed. Check the fields below.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label for="settings-current-password" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Current Password') }}</label>
                <input id="settings-current-password" type="password" name="current_password" required autocomplete="current-password"
                    @if($passwordErrors->has('current_password')) aria-invalid="true" aria-describedby="settings-current-password-error" @endif
                    class="{{ $inputClass }} {{ $passwordErrors->has('current_password') ? 'border-red-400' : 'border-slate-300' }}">
                @if($passwordErrors->has('current_password'))
                    <p id="settings-current-password-error" class="mt-1.5 text-xs text-red-600">{{ $passwordErrors->first('current_password') }}</p>
                @endif
            </div>

            <div>
                <label for="settings-password" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('New Password') }}</label>
                <input id="settings-password" type="password" name="password" required autocomplete="new-password" minlength="8"
                    aria-describedby="settings-password-hint @if($passwordErrors->has('password')) settings-password-error @endif"
                    @if($passwordErrors->has('password')) aria-invalid="true" @endif
                    class="{{ $inputClass }} {{ $passwordErrors->has('password') ? 'border-red-400' : 'border-slate-300' }}">
                <p id="settings-password-hint" class="mt-1.5 text-xs text-slate-500">{{ __('Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.') }}</p>
                @if($passwordErrors->has('password'))
                    @foreach($passwordErrors->get('password') as $message)
                        <p @if($loop->first) id="settings-password-error" @endif class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @endforeach
                @endif
            </div>

            <div>
                <label for="settings-password-confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Confirm New Password') }}</label>
                <input id="settings-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    class="{{ $inputClass }} border-slate-300">
            </div>

            <div class="pt-2">
                <button type="submit"
                    class="px-5 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md">{{ __('Update Password') }}</button>
            </div>
        </form>
    </div>

</div>
@endsection
