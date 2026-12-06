@extends('layouts.talentsys')

@section('title', __('Programme Reports'))

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header>
        <h2 class="text-xl font-bold text-slate-800">{{ __('Programme Reports') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('Review completed programmes, attendance and submission progress.') }}</p>
    </header>
    <nav aria-label="{{ __('Report status') }}" class="flex flex-wrap gap-2">
        @foreach (['' => 'All', 'draft' => 'Draft', 'finalised' => 'Finalised'] as $value => $label)
            <a href="{{ route('coordinator.programme-reports.index', $value ? ['status' => $value] : []) }}"
                @if (($status ?? '') === $value) aria-current="page" @endif
                @class([
                    'inline-flex min-h-11 items-center rounded-lg border px-3 text-sm font-semibold',
                    'border-violet-200 bg-violet-50 text-violet-800' => ($status ?? '') === $value,
                    'border-slate-200 bg-white text-slate-700 hover:bg-slate-100' => ($status ?? '') !== $value,
                ])>{{ __($label) }}</a>
        @endforeach
    </nav>
    <ul class="space-y-3">
        @forelse ($activities as $activity)
            <li>
                <a href="{{ route('coordinator.programme-reports.show', $activity) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:border-violet-300">
                    <span class="min-w-0">
                        <span class="block break-words font-semibold text-slate-800">{{ $activity->activity_name }}</span>
                        <span class="mt-1 block text-sm text-slate-500">{{ ($activity->activity_end_date ?? $activity->activity_date)->locale(app()->getLocale())->translatedFormat('j M Y') }} · {{ $activity->organizer }}</span>
                    </span>
                    <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-800">{{ __($activity->programmeReport?->status() ?? 'Draft') }}</span>
                </a>
            </li>
        @empty
            <li class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">{{ __('No programme reports match this view.') }}</li>
        @endforelse
    </ul>
    {{ $activities->links() }}
</div>
@endsection
