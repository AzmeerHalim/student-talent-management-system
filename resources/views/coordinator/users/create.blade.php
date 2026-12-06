@extends('layouts.talentsys')

@section('title', __('Add User'))

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-800 mb-4">{{ __('Add New User') }}</h2>
        <form method="POST" action="{{ route('coordinator.users.store') }}" class="space-y-4" x-data="{ role: @js(old('role', \App\Enums\UserRole::Student->value)) }">
            @csrf
            @if($errors->any())
                <ul class="list-disc rounded-lg bg-red-50 py-3 pl-8 pr-3 text-sm text-red-700" role="alert">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Full Name') }} <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Username') }} <span class="text-red-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username') }}" required
                        class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Email') }} <span class="text-red-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                        class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Password') }} <span class="text-red-500">*</span></label>
                <input type="password" name="password" required
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Role') }} <span class="text-red-500">*</span></label>
                <select name="role" x-model="role" required class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-violet-500 outline-none">
                    @foreach($roles as $r)
                        <option value="{{ $r->value }}" {{ old('role', \App\Enums\UserRole::Student->value) === $r->value ? __('selected') : '' }}>{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
            @include('coordinator.users._student-fields')
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('coordinator.users.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">{{ __('Cancel') }}</a>
                <button type="submit" class="px-5 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md">{{ __('Create User') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
