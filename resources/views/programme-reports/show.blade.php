@extends('layouts.talentsys')

@section('title', __('Programme Report'))

@section('content')
@php
    $editable = ! $report->finalised_at;
    $details = $report->snapshot['details'] ?? $report->details ?? [];
    $reportActivity = $report->snapshot['activity'] ?? [];
    $categoryLabel = isset($reportActivity['category'])
        ? \App\Models\Category::displayNameFor($reportActivity['category_code'] ?? null, $reportActivity['category'])
        : ($activity->category?->reportingCoreArea() ?? $activity->category)?->displayName();
    $panel = 'min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6';
    $field = 'mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500 disabled:bg-slate-50 disabled:text-slate-700';
    $primary = 'inline-flex min-h-11 items-center justify-center rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700 disabled:opacity-50';
    $secondary = 'inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50';
@endphp
<div class="mx-auto max-w-5xl space-y-5">
    <a href="{{ route('coordinator.programme-reports.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-violet-700 hover:underline">
        <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>{{ __('Back to Programme Reports') }}
    </a>
    <header class="{{ $panel }}">
        <span class="inline-block rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-800">{{ __($report->status()) }}</span>
        <h2 class="mt-2 break-words text-xl font-bold text-slate-800">{{ $report->snapshot['activity']['name'] ?? $activity->activity_name }}</h2>
        <p class="mt-1 text-sm text-slate-600">
            {{ $report->snapshot['activity']['starts_on'] ?? $activity->activity_date->toDateString() }}
            @if ($activity->activity_end_date)
                · {{ $report->snapshot['activity']['ends_on'] ?? $activity->activity_end_date->toDateString() }}
            @endif
            · {{ $report->snapshot['activity']['location'] ?? $activity->location ?? '—' }}
        </p>
        <p class="mt-1 text-sm text-slate-600">{{ $categoryLabel ?? '—' }} · {{ $reportActivity['gritt'] ?? $activity->gritt_outcome ?? '—' }}</p>
        <div class="mt-2 flex flex-wrap items-center gap-4">
            @include('programme-reports.paperwork-link', ['programmeActivity' => $activity])
        </div>
    </header>

    @if ($errors->any())
        <ul role="alert" class="list-inside list-disc rounded-xl border border-red-100 bg-red-50 p-4 text-sm text-red-800">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($report->review_notes)
        <section class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <h3 class="font-semibold">{{ __('Earlier review notes') }}</h3>
            <p class="mt-1 whitespace-pre-line break-words">{{ $report->review_notes }}</p>
        </section>
    @endif

    @if ($report->finalised_at)
        @include('programme-reports.packages')
    @else
        @include('programme-reports.attendance')
    @endif

    @include('programme-reports.details')

    @if ($editable)
        <section class="{{ $panel }}">
            <h3 class="font-semibold text-slate-800">{{ __('Finalise report') }}</h3>
            @if ($blockers !== [])
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-amber-800">
                    @foreach ($blockers as $blocker)
                        <li>{{ $blocker }}</li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('coordinator.programme-reports.finalise', $activity) }}" class="mt-4">
                @csrf
                <p class="text-sm text-slate-600">{{ __('Finalising saves the report and roster for both submission packages.') }}</p>
                <button class="{{ $primary }} mt-2" @disabled($blockers !== [])>{{ __('Finalise report') }}</button>
            </form>
        </section>
    @endif
</div>
@endsection
