@extends('layouts.talentsys')

@section('title', __('ITC Admin Dashboard'))

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-800">{{ __('ITC Admin Dashboard') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Welcome back,') }} {{ auth()->user()->name }}.</p>
        </div>
        <a href="{{ route('itc.activities.create') }}" class="gradient-primary inline-flex min-h-11 items-center gap-2 rounded-lg px-4 text-sm font-semibold text-white shadow-sm">
            <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i> {{ __('New Activity') }}
        </a>
    </div>

    <dl class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ([
            ['Activities', $totalActivities, 'calendar', 'bg-blue-100 text-blue-700'],
            ['Open for Registration', $openActivities, 'check-circle', 'bg-emerald-100 text-emerald-700'],
            ['Students with skills or interests', $studentsWithSkillsOrInterests, 'sparkles', 'bg-violet-100 text-violet-700'],
            ['Registrations', $totalParticipations, 'users', 'bg-amber-100 text-amber-700'],
        ] as [$label, $value, $icon, $color])
            <div class="flex min-w-0 items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:gap-3 sm:p-5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg sm:h-11 sm:w-11 {{ $color }}">
                    <i data-lucide="{{ $icon }}" class="h-5 w-5" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-slate-600">{{ __($label) }}</dt>
                    <dd class="text-xl font-bold text-slate-800">{{ $value }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
        <section aria-labelledby="itc-upcoming" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 lg:col-span-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 id="itc-upcoming" class="flex items-center gap-2 text-base font-semibold text-slate-800">
                    <i data-lucide="calendar-days" class="h-5 w-5 text-violet-700" aria-hidden="true"></i> {{ __('Upcoming Activities') }}
                </h3>
                <a href="{{ route('itc.activities.index', ['date' => 'upcoming']) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-violet-700 hover:underline">{{ __('View upcoming') }}</a>
            </div>
            <ul class="mt-1 divide-y divide-slate-100">
                @forelse ($upcomingActivities as $activity)
                    <li>
                        <a href="{{ route('itc.activities.show', $activity) }}" class="flex items-center gap-3 rounded-lg px-2 py-3 hover:bg-violet-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">
                            <time datetime="{{ $activity->activity_date->toDateString() }}" class="w-14 shrink-0 rounded-lg bg-slate-100 px-1 py-2 text-center text-xs font-semibold text-slate-700">{{ $activity->activity_date->locale(app()->getLocale())->translatedFormat('d M') }}</time>
                            <span class="min-w-0 flex-1">
                                <span class="block break-words text-sm font-semibold text-slate-800">{{ $activity->activity_name }}</span>
                                <span class="text-xs text-slate-600">{{ $activity->activity_type }} · {{ $activity->participations_count }} {{ __('registered') }}</span>
                            </span>
                            <x-activity-registration-status :activity="$activity" />
                        </a>
                    </li>
                @empty
                    <li class="py-7 text-center text-sm text-slate-500">{{ __('No upcoming activities.') }}</li>
                @endforelse
            </ul>
        </section>

        <section aria-labelledby="itc-closing" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 id="itc-closing" class="flex items-center gap-2 text-base font-semibold text-slate-800">
                    <i data-lucide="clock" class="h-5 w-5 text-amber-700" aria-hidden="true"></i> {{ __('Closing in the next 7 days') }}
                </h3>
                <a href="{{ route('itc.activities.index', ['closing' => 1]) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-violet-700 hover:underline">{{ __('View all deadlines') }}</a>
            </div>
            <ul class="mt-1 divide-y divide-slate-100">
                @forelse ($closingActivities as $activity)
                    <li>
                        <a href="{{ route('itc.activities.show', $activity) }}" class="block rounded-lg px-2 py-3 hover:bg-violet-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">
                            <span class="block break-words text-sm font-semibold text-slate-800">{{ $activity->activity_name }}</span>
                            <span class="mt-0.5 block text-xs text-slate-600">
                                {{ $activity->registration_deadline->toDateString() === today(\App\Models\Activity::TIMEZONE)->toDateString() ? __('Closes today') : __('Closes :date', ['date' => $activity->registration_deadline->locale(app()->getLocale())->translatedFormat('d M Y')]) }}
                                · {{ $activity->max_participants === null ? __('Unlimited places') : __(':count places remaining', ['count' => $activity->spotsRemaining()]) }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="py-7 text-center text-sm text-slate-500">{{ __('No open registrations close in the next 7 days.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
