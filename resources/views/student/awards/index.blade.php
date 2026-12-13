@extends('layouts.talentsys')

@section('title', __('My Awards'))

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <div>
        <a href="{{ route('profile') }}" class="mb-3 inline-flex min-h-11 items-center gap-2 text-sm font-medium text-violet-700 hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i> {{ __('My Profile') }}
        </a>
        <h2 class="flex items-center gap-2 text-xl font-bold text-slate-800">
            <i data-lucide="award" class="h-6 w-6 text-violet-600" aria-hidden="true"></i> {{ __('My Awards') }}
        </h2>
    </div>

    @forelse($awards as $award)
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h3 class="break-words text-base font-semibold text-slate-800">{{ $award->displayTitle() }}</h3>
                <time class="text-sm text-slate-500" datetime="{{ $award->award_date->toDateString() }}">
                    {{ $award->award_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                </time>
            </div>
            @if($award->award_category)
                <p class="mt-1 text-sm font-medium text-violet-700">{{ $award->displayCategory() }}</p>
            @endif
            @if($decision = $award->categoryAwardDecision)
                <p class="mt-2 text-sm text-slate-600">
                    {{ __('Award session') }}
                    {{ $decision->start_date->locale(app()->getLocale())->translatedFormat('d M Y') }} –
                    {{ $decision->end_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                    · {{ __(':count merit points', ['count' => $decision->points]) }}
                </p>
                @if($decision->recipient_count > 1)
                    <p class="mt-2 inline-block rounded-full bg-violet-50 px-2.5 py-1 text-xs font-medium text-violet-700">{{ __('Joint winner') }}</p>
                @endif
            @endif
            @if($award->description)
                <p class="mt-3 whitespace-pre-line break-words text-sm text-slate-600">{{ $award->description }}</p>
            @endif
        </article>
    @empty
        <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500 shadow-sm">{{ __('Your coordinator-issued awards will appear here.') }}</p>
    @endforelse

    {{ $awards->links() }}
</div>
@endsection
