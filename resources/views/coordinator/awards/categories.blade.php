@extends('layouts.talentsys')

@section('title', __('Category Awards'))

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <div>
        <a href="{{ route('coordinator.awards.index') }}" class="mb-2 inline-flex min-h-11 items-center gap-2 text-sm font-medium text-violet-700 hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i> {{ __('Awards') }}
        </a>
        <h2 class="flex items-center gap-2 text-xl font-bold text-slate-800">
            <i data-lucide="medal" class="h-5 w-5 text-violet-600" aria-hidden="true"></i> {{ __('Category Awards') }}
        </h2>
    </div>

    <form action="{{ route('coordinator.awards.categories.index') }}" method="GET" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] lg:items-end">
            <div class="sm:col-span-2 lg:col-span-1">
                <label for="award-category" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Category') }}</label>
                <select id="award-category" name="category_id" required class="min-h-11 w-full rounded-lg border-slate-300 bg-white text-slate-800 focus:border-violet-500 focus:ring-violet-500">
                    <option value="">{{ __('Select category') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(($selection['category_id'] ?? old('category_id')) == $category->id)>{{ $category->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            @foreach(['start_date' => 'From Date', 'end_date' => 'To Date'] as $field => $label)
                <div class="min-w-0">
                    <label for="award-{{ $field }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __($label) }}</label>
                    <input id="award-{{ $field }}" type="date" name="{{ $field }}" value="{{ $selection[$field] ?? old($field) }}"
                        max="{{ today(\App\Models\Activity::TIMEZONE)->toDateString() }}" required
                        class="min-h-11 w-full rounded-lg border-slate-300 bg-white text-slate-800 focus:border-violet-500 focus:ring-violet-500">
                </div>
            @endforeach
            <button type="submit" class="min-h-11 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700 sm:col-span-2 lg:col-span-1">
                {{ __('Preview category results') }}
            </button>
        </div>
        <p class="mt-3 text-xs text-slate-500">{{ __('Both dates are included. Merit is based on the achievement date.') }}</p>
        @if($errors->any())
            <ul role="alert" class="mt-3 list-inside list-disc text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </form>

    @if($decision)
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-semibold text-slate-800">{{ __('Confirmed recipients') }}</h3>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">{{ __(':count merit points', ['count' => $decision->points]) }}</span>
            </div>
            @if($decision->recipient_count > 1)
                <p class="text-sm font-medium text-violet-700">{{ __('Joint winners') }}</p>
            @endif
            <ul class="space-y-1.5 text-sm text-slate-700">
                @foreach($decision->awards as $award)
                    <li><strong>{{ $award->student->user->name ?? $award->student->student_name ?? '—' }}</strong> · {{ $award->student->matric_no ?? '—' }}</li>
                @endforeach
            </ul>
            @include('coordinator.awards._medals', ['medals' => $decision->medals])
        </section>
    @elseif($preview !== null)
        @if($preview['undated_count'] > 0)
            <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                {{ __('Approved records without an achievement date were excluded (:count).', ['count' => $preview['undated_count']]) }}
            </p>
        @endif

        @if($preview['leaders'] === [])
            <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">{{ __('No eligible students earned merit in this category during the selected session.') }}</p>
        @else
            <section class="space-y-3">
                <div>
                    <h3 class="font-semibold text-slate-800">{{ __('Top candidates') }}</h3>
                    @if($tieBreaker = $preview['tie_breaker'])
                        <p class="mt-1 text-sm text-slate-600">
                            {{ __('The merit tie was broken by the :medal medal count at :level level.', ['medal' => __($tieBreaker['medal']), 'level' => __($tieBreaker['level'])]) }}
                        </p>
                    @elseif(count($preview['winner_ids']) === 1)
                        <p class="mt-1 text-sm text-slate-600">{{ __('The leading candidate earned the highest merit in this category.') }}</p>
                    @endif
                    @if(count($preview['winner_ids']) > 1)
                        <p class="mt-1 text-sm text-slate-600">{{ __('Candidates who share the highest merit and medal counts receive the award together.') }}</p>
                    @endif
                </div>

                @foreach($preview['leaders'] as $candidate)
                    @php
                        $student = $preview['students']->get($candidate['student_id']);
                        $isWinner = in_array($candidate['student_id'], $preview['winner_ids'], true);
                    @endphp
                    @continue(!$student)
                    <article @class(['space-y-3 rounded-xl border bg-white p-4 shadow-sm', 'border-violet-200' => $isWinner, 'border-slate-200' => !$isWinner])>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <h4 class="break-words font-semibold text-slate-800">{{ $student->user->name ?? $student->student_name }} <span class="text-sm font-normal text-slate-500">{{ $student->matric_no }}</span></h4>
                                @if($isWinner)
                                    <p class="text-xs font-medium text-violet-700">{{ count($preview['winner_ids']) > 1 ? __('Joint winner') : __('Proposed recipient') }}</p>
                                @endif
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ __(':count merit points', ['count' => $candidate['points']]) }}</span>
                        </div>
                        @include('coordinator.awards._medals', ['medals' => $candidate['medals']])
                    </article>
                @endforeach
            </section>

            <form method="POST" action="{{ route('coordinator.awards.categories.store') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                @csrf
                @foreach($selection as $field => $value)
                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                @endforeach
                <input type="hidden" name="preview_token" value="{{ $preview['token'] }}">
                <p class="text-sm text-slate-600">{{ __('Confirm to record the awards and notify the recipients.') }}</p>
                <button type="submit" class="min-h-11 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">{{ __('Confirm category awards') }}</button>
            </form>
        @endif
    @endif
</div>
@endsection
