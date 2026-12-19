@extends('layouts.talentsys')

@section('title', __('Users'))

@section('content')
@php
    $roleLabels = [
        \App\Enums\UserRole::Student->value => 'Students',
        \App\Enums\UserRole::Lecturer->value => 'Accompanying Lecturers',
        \App\Enums\UserRole::Coordinator->value => 'Coordinators',
        \App\Enums\UserRole::ItcAdmin->value => 'ITC Admins',
    ];
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold text-slate-800">{{ __('User Management') }}</h2>
        <a href="{{ route('coordinator.users.create', ['role' => $selectedRole->value]) }}"
            class="gradient-primary inline-flex min-h-11 items-center gap-2 rounded-lg px-4 text-sm font-semibold text-white shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">
            <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i> {{ __('Add User') }}
        </a>
    </header>

    <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
        <nav aria-label="{{ __('User Roles') }}" class="flex flex-wrap gap-1.5">
            @foreach($roleLabels as $value => $label)
                <a href="{{ route('coordinator.users.index', ['role' => $value]) }}"
                    @if($selectedRole->value === $value) aria-current="page" @endif
                    @class([
                        'inline-flex min-h-10 items-center rounded-lg px-3 text-xs font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600 sm:text-sm',
                        'bg-violet-100 text-violet-800' => $selectedRole->value === $value,
                        'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => $selectedRole->value !== $value,
                    ])>{{ __($label) }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('coordinator.users.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="role" value="{{ $selectedRole->value }}">
            <label for="user-search" class="sr-only">{{ __('Search Users') }}</label>
            <input id="user-search" type="search" name="search" value="{{ $search }}"
                placeholder="{{ $isStudentTab ? __('Search by name, email, username or matric number') : __('Search by name, email, username...') }}"
                class="min-h-10 min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
            <button class="min-h-10 shrink-0 rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Search') }}</button>
        </form>
    </div>

    <ul role="list" class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @forelse($users as $account)
            @php($student = $isStudentTab ? $account->studentProfile : null)
            <li @class([
                'grid gap-3 p-4 sm:p-5 md:items-center',
                'md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]' => $isStudentTab,
                'md:grid-cols-[minmax(0,1fr)_auto]' => ! $isStudentTab,
            ])>
                <div class="flex min-w-0 items-start gap-3">
                    <x-profile-avatar :name="$account->name" :student="$student" :lazy="true" class="h-9 w-9 rounded-full text-xs" />
                    <div class="min-w-0">
                        <p class="break-words text-sm font-semibold text-slate-800">{{ $account->name }}</p>
                        <p class="mt-0.5 break-words text-xs text-slate-600">{{ $account->email }}</p>
                        <p class="mt-0.5 break-words text-xs text-slate-500">{{ $account->username ?? '—' }}</p>
                    </div>
                </div>
                @if($isStudentTab)
                    <div class="min-w-0 space-y-0.5 text-xs text-slate-600">
                        @if($student)
                            <p class="break-words font-semibold text-slate-700">{{ $student->matric_no }}</p>
                            <p class="break-words">{{ \App\Models\StudentProfile::PROGRAMMES[$student->programme] ?? $student->programme ?? __('Programme unavailable') }}</p>
                            @if($student->year)
                                <p>{{ __('Year') }} {{ $student->year }}</p>
                            @endif
                        @else
                            <p>{{ __('No student profile found.') }}</p>
                        @endif
                    </div>
                @endif
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('coordinator.users.edit', $account) }}"
                        class="inline-flex min-h-9 items-center rounded-lg bg-violet-50 px-3 text-xs font-semibold text-violet-700 hover:bg-violet-100">{{ __('Edit') }}</a>
                    @if($student)
                        @if($student->student_status === 'archived')
                            <span class="inline-flex min-h-7 items-center rounded-full bg-slate-100 px-2.5 text-xs font-semibold text-slate-600">{{ __('Archived') }}</span>
                            <form method="POST" action="{{ route('coordinator.students.restore', $student) }}">
                                @csrf
                                <button class="min-h-9 rounded-lg px-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">{{ __('Restore') }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('coordinator.students.archive', $student) }}" onsubmit="return confirm(@js(__('Archive this student? Their achievements and merit are kept, and they no longer appear in ITC talent matching and invitations.')))">
                                @csrf
                                <button class="min-h-9 rounded-lg px-2 text-xs font-semibold text-amber-700 hover:bg-amber-50">{{ __('Archive') }}</button>
                            </form>
                        @endif
                    @endif
                    @if($account->id !== auth()->id() && ! ($student && \App\Http\Controllers\Coordinator\UserManagementController::hasStudentRecords($student)))
                        <form method="POST" action="{{ route('coordinator.users.destroy', $account) }}" onsubmit="return confirm(@js(__('Delete this user?')))">
                            @csrf @method('DELETE')
                            <button class="min-h-9 rounded-lg px-2 text-xs font-medium text-red-700 hover:bg-red-50">{{ __('Delete') }}</button>
                        </form>
                    @endif
                </div>
            </li>
        @empty
            <li class="p-8 text-center text-sm text-slate-500">{{ __('No users found.') }}</li>
        @endforelse
    </ul>

    {{ $users->links() }}
</div>
@endsection
