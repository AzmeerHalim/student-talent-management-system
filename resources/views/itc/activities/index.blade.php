@extends('layouts.talentsys')

@section('title', __('Manage Activities'))

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold text-slate-800">{{ __('Manage Activities') }}</h2>
        <a href="{{ route('itc.activities.create') }}" class="gradient-primary inline-flex min-h-11 items-center gap-2 rounded-lg px-4 text-sm font-semibold text-white shadow-sm">
            <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i> {{ __('New Activity') }}
        </a>
    </div>

    <form method="GET" action="{{ route('itc.activities.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <label class="min-w-0 text-sm font-medium text-slate-700">
                {{ __('Search activities') }}
                <input name="q" type="search" maxlength="255" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Name or organiser') }}" class="mt-1 block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
            </label>
            @foreach ([
                'date' => ['Date', ['upcoming' => 'Upcoming', 'past' => 'Past']],
                'category' => ['Category', $categories->mapWithKeys(fn ($category) => [$category->id => $category->displayName()])],
                'level' => ['Level', ['faculty' => 'Faculty', 'university' => 'University', 'state' => 'State', 'national' => 'National', 'international' => 'International']],
                'registration' => ['Registration', ['open' => 'Open', 'closed' => 'Closed or unavailable']],
            ] as $name => [$label, $options])
                <label class="min-w-0 text-sm font-medium text-slate-700">
                    {{ __($label) }}
                    <select name="{{ $name }}" class="mt-1 block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($options as $value => $option)
                            <option value="{{ $value }}" @selected((string) ($filters[$name] ?? '') === (string) $value)>{{ $name === 'category' ? $option : __($option) }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" name="closing" value="1" @checked($filters['closing'] ?? false) class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                {{ __('Closing in the next 7 days') }}
            </label>
            <div class="flex items-center gap-2">
                <a href="{{ route('itc.activities.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('Clear filters') }}</a>
                <button class="min-h-11 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">{{ __('Apply filters') }}</button>
            </div>
        </div>
    </form>

    <p class="text-sm font-medium text-slate-600">{{ $activities->total() }} {{ Str::plural('activity', $activities->total()) }}</p>
    @if ($activities->isEmpty())
        <p class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">{{ __('No activities match these filters.') }}</p>
    @else
        <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm md:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        @foreach (['Activity', 'Date', 'Registration', 'Registered', 'Actions'] as $label)
                            <th scope="col" class="px-4 py-3 font-medium">{{ __($label) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($activities as $activity)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('itc.activities.show', $activity) }}" class="font-semibold text-violet-700 hover:underline">{{ $activity->activity_name }}</a>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $activity->activity_type }} · {{ __(ucfirst($activity->activity_level)) }}@if ($activity->category) · {{ $activity->category->displayName() }}@endif</p>
                                <p class="text-xs text-slate-500">{{ $activity->organizer }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                <p>{{ $activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                                @if ($activity->registration_deadline)
                                    <p class="mt-0.5 text-xs text-slate-500">{{ __('Deadline') }} {{ $activity->registration_deadline->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3"><x-activity-registration-status :activity="$activity" /></td>
                            <td class="px-4 py-3 text-slate-700">{{ $activity->participations_count }} / {{ $activity->max_participants ?? __('Unlimited') }}</td>
                            <td class="px-4 py-3">@include('itc.activities._actions', ['activity' => $activity])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 md:hidden">
            @foreach ($activities as $activity)
                <li class="space-y-2 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <a href="{{ route('itc.activities.show', $activity) }}" class="min-w-0 break-words text-sm font-semibold text-violet-700 hover:underline">{{ $activity->activity_name }}</a>
                        <x-activity-registration-status :activity="$activity" />
                    </div>
                    <p class="text-xs text-slate-600">{{ $activity->activity_type }} · {{ __(ucfirst($activity->activity_level)) }}@if ($activity->category) · {{ $activity->category->displayName() }}@endif</p>
                    <p class="break-words text-xs text-slate-600">{{ $activity->organizer }}</p>
                    <p class="text-xs text-slate-600">{{ $activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }} · {{ $activity->participations_count }} / {{ $activity->max_participants ?? __('Unlimited') }} {{ __('registered') }}</p>
                    @if ($activity->registration_deadline)
                        <p class="text-xs text-slate-600">{{ __('Registration deadline') }} {{ $activity->registration_deadline->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                    @endif
                    @include('itc.activities._actions', ['activity' => $activity])
                </li>
            @endforeach
        </ul>
        {{ $activities->links() }}
    @endif
</div>
@endsection
