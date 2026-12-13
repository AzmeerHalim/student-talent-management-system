@extends('layouts.talentsys')

@section('title', __('Edit User'))

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <div class="mb-4 flex items-center gap-3">
            <x-profile-avatar :name="$user->name" :student="$user->isStudent() ? $profile : null" class="h-12 w-12 rounded-full text-lg" />
            <h2 class="min-w-0 break-words text-lg font-bold text-slate-800">{{ __('Edit User —') }} {{ $user->name }}</h2>
        </div>
        <form method="POST" action="{{ route('coordinator.users.update', $user) }}" class="space-y-4" x-data="{ role: @js(old('role', $selectedRole->value)) }">
            @csrf @method('PUT')
            @if($errors->any())
                <ul class="list-disc rounded-lg bg-red-50 py-3 pl-8 pr-3 text-sm text-red-700" role="alert">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Full Name') }} <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Username') }} <span class="text-red-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" required
                        class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Email') }} <span class="text-red-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('New Password (leave blank to keep)') }}</label>
                <input type="password" name="password"
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Role') }} <span class="text-red-500">*</span></label>
                <select name="role" x-model="role" required class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
                    @foreach($roles as $r)
                        <option value="{{ $r->value }}" {{ old('role', $user->role->value) === $r->value ? __('selected') : '' }}>{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
            @include('coordinator.users._student-fields')
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('coordinator.users.index', ['role' => $selectedRole->value]) }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">{{ __('Cancel') }}</a>
                <button type="submit" class="px-5 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md">{{ __('Save Changes') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
