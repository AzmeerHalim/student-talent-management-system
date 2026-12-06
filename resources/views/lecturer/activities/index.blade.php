@extends('layouts.talentsys')

@section('title', __('My Activities'))

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div>
        <h2 class="text-xl font-bold text-slate-800">{{ __('My Activities') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Open an activity to view its participants and proof status.') }}</p>
    </div>

    <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white shadow-sm">
        @forelse($activities as $activity)
            <a href="{{ route('lecturer.activities.participants', $activity) }}"
                class="flex items-center justify-between gap-3 rounded-xl px-4 py-4 hover:bg-violet-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600 sm:px-5">
                <div class="min-w-0">
                    <h3 class="break-words text-sm font-semibold text-slate-800">{{ $activity->activity_name }}</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                        @if(! $activity->activity_date->isSameDay($activity->endDate()))
                            – {{ $activity->endDate()->locale(app()->getLocale())->translatedFormat('d M Y') }}
                        @endif
                    </p>
                </div>
                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-violet-700" aria-hidden="true"></i>
            </a>
        @empty
            <p class="p-8 text-center text-sm text-slate-500">{{ __('You have no assigned activities or participations.') }}</p>
        @endforelse
    </div>

    {{ $activities->links() }}
</div>
@endsection
