@extends('layouts.talentsys')

@section('title', __('Leaderboard'))

@section('content')
@php
    $allStudents = $students;
    $currentStudentId = auth()->user()->studentProfile?->id;
    $places = [
        1 => ['1st Place', 'crown', 'order-2'],
        2 => ['2nd Place', 'medal', 'order-1'],
        3 => ['3rd Place', 'medal', 'order-3'],
    ];
@endphp

<div class="max-w-6xl mx-auto space-y-6">

    <!-- HEADER -->
    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700" aria-hidden="true">
                <i data-lucide="trophy" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-xl font-bold text-slate-900 sm:text-2xl">{{ __('Leaderboard') }}</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">{{ $currentStudentId ? __('See how you rank among your peers') : __('Faculty rankings by approved merit') }}</p>
            </div>
        </div>
        <form method="GET" action="{{ route('leaderboard') }}" class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:max-w-md">
            <label class="min-w-0">
                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Category') }}</span>
                <select name="category_id" onchange="this.form.submit()"
                    class="w-full min-w-0 truncate rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-9 text-sm text-slate-700 focus:border-violet-500 focus:ring-2 focus:ring-violet-500">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->displayName() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="min-w-0">
                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Course') }}</span>
                <select name="programme" onchange="this.form.submit()"
                    class="w-full min-w-0 truncate rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-9 text-sm text-slate-700 focus:border-violet-500 focus:ring-2 focus:ring-violet-500">
                    <option value="">{{ __('All Courses') }}</option>
                    @foreach($programmes as $course)
                        <option value="{{ $course }}" @selected($programme === $course)>{{ $course }}</option>
                    @endforeach
                </select>
            </label>
            <noscript>
                <button type="submit" class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Apply Filters') }}</button>
            </noscript>
        </form>
    </div>

    <!-- TOP 3 PODIUM -->
    @if($allStudents->isNotEmpty())
        <div class="leaderboard-stage overflow-hidden rounded-2xl px-2.5 py-4 shadow-sm sm:px-6 sm:py-8">
            <ol role="list" class="mx-auto grid max-w-4xl grid-cols-3 items-end gap-2 sm:gap-4 lg:gap-5">
                @foreach($places as $rank => [$label, $icon, $order])
                    @php
                        $student = $allStudents->get($rank - 1);
                        $ranked = $student && $student->total_score > 0;
                    @endphp
                    <li data-rank="{{ $rank }}" @if(! $ranked) data-empty @endif @class([
                        $order,
                        'leaderboard-podium-card flex min-w-0 flex-col items-center rounded-xl border px-1.5 pb-3 text-center text-white sm:px-4 sm:pb-5',
                        'pt-5 sm:pt-7' => $rank === 1,
                        'pt-3 sm:pt-5' => $rank !== 1,
                    ])>
                        <span class="leaderboard-medal inline-flex min-h-8 max-w-full items-center justify-center gap-1 rounded-full px-1 text-[10px] font-semibold leading-tight sm:px-3 sm:text-xs">
                            <i data-lucide="{{ $icon }}" class="hidden h-3.5 w-3.5 shrink-0 sm:block" aria-hidden="true"></i>
                            {{ __($label) }}
                        </span>
                        <x-profile-avatar :name="$ranked ? $student->user->name : '—'" :photo-url="$ranked ? $student->leaderboardPhotoUrl() : null" @class([
                            'leaderboard-podium-avatar mt-2 rounded-full sm:mt-4',
                            'h-16 w-16 text-lg sm:h-24 sm:w-24 sm:text-3xl' => $rank === 1,
                            'h-14 w-14 text-base sm:h-20 sm:w-20 sm:text-2xl' => $rank !== 1,
                            'opacity-60' => ! $ranked,
                        ]) />
                        <p class="mt-2 line-clamp-2 min-h-8 w-full break-words text-xs font-semibold leading-4 sm:mt-3 sm:min-h-10 sm:text-base sm:leading-5"
                            @if($ranked) title="{{ $student->user->name }}" @endif>{{ $ranked ? $student->user->name : __('No ranked student') }}</p>
                        <p @class(['hidden w-full truncate text-xs text-violet-200 sm:block', 'invisible' => ! $ranked])
                            title="{{ $ranked ? $student->programme : '' }}">{{ $ranked ? ($student->programme ?? '—') : '—' }}</p>
                        <p @class(['leaderboard-podium-score mt-2 max-w-full break-words font-bold tabular-nums sm:mt-3', 'invisible' => ! $ranked])>
                            <span @class(['text-lg sm:text-3xl' => $rank === 1, 'text-base sm:text-2xl' => $rank !== 1])>{{ $ranked ? $student->total_score : '—' }}</span>
                            @if($ranked) <span class="text-[10px] font-medium sm:text-xs">{{ __('pts') }}</span> @endif
                        </p>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    <!-- FULL RANKINGS TABLE -->
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <h3 class="px-3 py-3.5 text-sm font-semibold text-slate-800 sm:px-6 sm:py-4 sm:text-base">{{ __('Complete Rankings') }}</h3>
        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-sm">
                <thead>
                    <tr class="border-y border-slate-100 bg-slate-50 text-left text-xs font-medium text-slate-600">
                        <th scope="col" class="w-12 py-2.5 text-center font-medium sm:w-20">
                            <span class="sr-only sm:not-sr-only">{{ __('Rank') }}</span>
                            <span class="sm:hidden" aria-hidden="true">#</span>
                        </th>
                        <th scope="col" class="py-2.5 font-medium">{{ __('Student') }}</th>
                        <th scope="col" class="hidden w-1/3 px-3 py-2.5 font-medium md:table-cell">{{ __('Programme') }}</th>
                        <th scope="col" class="w-20 py-2.5 pr-3 text-right font-medium sm:w-28 sm:pr-6">{{ __('Points') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($allStudents as $index => $s)
                    @php($hasRank = $s->total_score > 0)
                    <tr class="{{ $s->id === $currentStudentId ? 'bg-violet-50' : 'hover:bg-slate-50' }}">
                        <td class="py-2.5 text-center sm:py-3">
                            <span @class([
                                'inline-flex max-w-full items-center rounded-md px-1 py-0.5 text-xs font-semibold tabular-nums sm:px-2',
                                'bg-amber-100 text-amber-800' => $hasRank && $index === 0,
                                'bg-slate-200 text-slate-700' => $hasRank && $index === 1,
                                'bg-orange-100 text-orange-800' => $hasRank && $index === 2,
                                'text-slate-600' => ! $hasRank || $index > 2,
                            ])>{{ $hasRank ? '#'.($index + 1) : '—' }}</span>
                        </td>
                        <td class="py-2.5 sm:py-3">
                            <div class="flex items-center gap-2">
                                <x-profile-avatar :name="$s->user->name" :photo-url="$s->leaderboardPhotoUrl()" :lazy="true"
                                        class="h-8 w-8 rounded-full text-xs sm:h-9 sm:w-9" />
                                <div class="min-w-0">
                                    <p class="break-words text-xs font-semibold leading-tight text-slate-900 sm:text-sm">
                                        {{ $s->user->name }}
                                        @if($s->id === $currentStudentId)
                                            <span class="inline-block rounded bg-violet-100 px-1.5 text-[10px] font-semibold text-violet-700">{{ __('You') }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 line-clamp-2 break-words text-[11px] leading-tight text-slate-500 md:hidden">{{ $s->programme }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="hidden break-words px-3 py-2.5 text-xs text-slate-600 md:table-cell lg:text-sm">{{ $s->programme }}</td>
                        <td class="py-2.5 pr-3 text-right text-xs font-bold tabular-nums text-violet-700 sm:pr-6 sm:text-sm">
                            {{ $s->total_score }} <span class="font-medium text-slate-500">{{ __('pts') }}</span>
                        </td>
                    </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-sm text-slate-500">{{ __('No students found matching your criteria.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
