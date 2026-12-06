@extends('layouts.talentsys')

@section('title', __('Leaderboard'))

@section('content')
@php
    $allStudents = $students;
    $currentStudentId = auth()->user()->student?->id;
    $currentRank = $allStudents->search(function($s) use ($currentStudentId) {
        return $s->id === $currentStudentId;
    });
    $currentRank = $currentRank === false ? null : $currentRank + 1;
    $nextRankScore = ($currentRank && $currentRank > 1) ? $allStudents->get($currentRank - 2)?->total_score : null;
    $currentScore = $currentRank ? $allStudents->get($currentRank - 1)?->total_score ?? 0 : 0;
    $gapToNext = $nextRankScore ? $nextRankScore - $currentScore : 0;
@endphp

<div class="max-w-6xl mx-auto space-y-6">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="trophy" class="w-6 h-6 text-amber-500"></i>
                {{ __('Leaderboard') }}
            </h2>
            <p class="text-xs sm:text-sm text-slate-500">{{ __('See how you rank among your peers') }}</p>
        </div>
        <form method="GET" class="w-full sm:w-auto">
            <select name="category_id" onchange="this.form.submit()"
                class="w-full sm:w-auto px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs sm:text-sm text-slate-700 focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none">
                <option value="">{{ __('All Categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- TOP 3 PODIUM -->
    @if($allStudents->count() >= 3)
    <div class="grid grid-cols-3 gap-2 sm:gap-4 items-end">
        <!-- 2nd -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-2.5 sm:p-6 text-center order-1">
            <div class="w-7 h-7 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-slate-300 to-slate-400 flex items-center justify-center text-white mx-auto mb-1.5 sm:mb-3">
                <i data-lucide="medal" class="w-4 h-4 sm:w-6 sm:h-6"></i>
            </div>
            <div class="w-10 h-10 sm:w-16 sm:h-16 rounded-full bg-slate-200 flex items-center justify-center text-xs sm:text-xl font-bold text-slate-600 mx-auto mb-1 sm:mb-2">
                {{ strtoupper(substr($allStudents[1]->user->name, 0, 1)) }}
            </div>
            <p class="font-semibold text-slate-800 text-xs sm:text-base truncate">{{ $allStudents[1]->user->name }}</p>
            <p class="text-[10px] sm:text-xs text-slate-400 truncate hidden sm:block">{{ $allStudents[1]->programme }}</p>
            <p class="text-xs sm:text-lg font-bold text-slate-700 mt-0.5 sm:mt-2">{{ $allStudents[1]->total_score }} <span class="text-[10px] sm:text-xs font-normal">{{ __('pts') }}</span></p>
            <p class="text-[10px] sm:text-xs text-slate-400 mt-0.5">{{ __('2nd Place') }}</p>
        </div>

        <!-- 1st -->
        <div class="bg-white rounded-xl shadow-sm border-2 border-amber-400 p-3 sm:p-6 text-center order-2 scale-[1.02] sm:scale-105 relative bg-amber-50/20">
            <div class="absolute -top-3 left-1/2 -translate-x-1/2">
                <span class="text-xl sm:text-2xl"></span>
            </div>
            <div class="w-8 h-8 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-amber-300 to-amber-500 flex items-center justify-center text-white mx-auto mb-1.5 sm:mb-3 mt-1 sm:mt-2">
                <i data-lucide="crown" class="w-4 h-4 sm:w-6 sm:h-6"></i>
            </div>
            <div class="w-12 h-12 sm:w-20 sm:h-20 rounded-full gradient-primary flex items-center justify-center text-sm sm:text-2xl font-bold text-white mx-auto mb-1 sm:mb-2 shadow-lg">
                {{ strtoupper(substr($allStudents[0]->user->name, 0, 1)) }}
            </div>
            <p class="font-bold text-slate-800 text-xs sm:text-lg truncate">{{ $allStudents[0]->user->name }}</p>
            <p class="text-[10px] sm:text-xs text-slate-400 truncate hidden sm:block">{{ $allStudents[0]->programme }}</p>
            <p class="text-sm sm:text-xl font-bold text-amber-600 mt-0.5 sm:mt-2">{{ $allStudents[0]->total_score }} <span class="text-[10px] sm:text-xs font-normal">{{ __('pts') }}</span></p>
            <p class="text-[10px] sm:text-xs text-amber-500 font-medium mt-0.5">{{ __('1st Place') }}</p>
        </div>

        <!-- 3rd -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-2.5 sm:p-6 text-center order-3">
            <div class="w-7 h-7 sm:w-12 sm:h-12 rounded-full bg-gradient-to-br from-orange-300 to-orange-400 flex items-center justify-center text-white mx-auto mb-1.5 sm:mb-3">
                <i data-lucide="medal" class="w-4 h-4 sm:w-6 sm:h-6"></i>
            </div>
            <div class="w-10 h-10 sm:w-16 sm:h-16 rounded-full bg-slate-200 flex items-center justify-center text-xs sm:text-xl font-bold text-slate-600 mx-auto mb-1 sm:mb-2">
                {{ strtoupper(substr($allStudents[2]->user->name, 0, 1)) }}
            </div>
            <p class="font-semibold text-slate-800 text-xs sm:text-base truncate">{{ $allStudents[2]->user->name }}</p>
            <p class="text-[10px] sm:text-xs text-slate-400 truncate hidden sm:block">{{ $allStudents[2]->programme }}</p>
            <p class="text-xs sm:text-lg font-bold text-slate-700 mt-0.5 sm:mt-2">{{ $allStudents[2]->total_score }} <span class="text-[10px] sm:text-xs font-normal">{{ __('pts') }}</span></p>
            <p class="text-[10px] sm:text-xs text-slate-400 mt-0.5">{{ __('3rd Place') }}</p>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- YOUR STATS CARD (Prioritized on mobile) -->
        @if($currentRank)
        <div class="order-1 lg:order-2 bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-3 sm:mb-4">{{ __('Your Position') }}</h3>
            <div class="flex sm:flex-col items-center justify-around sm:justify-center gap-4 mb-3 sm:mb-4">
                <div class="text-center">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-full gradient-primary flex items-center justify-center text-white text-lg sm:text-2xl font-bold mx-auto shadow-md">
                        #{{ $currentRank }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1">{{ __('Current Rank') }}</p>
                </div>
                <div class="text-center">
                    <p class="text-2xl sm:text-3xl font-bold text-violet-600">{{ $currentScore }}</p>
                    <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Total Points') }}</p>
                </div>
            </div>
            @if($gapToNext > 0)
            <div class="mb-3 sm:mb-4">
                <div class="flex justify-between text-xs mb-1">
                    <span class="text-slate-500">{{ __('Progress to #') }}{{ $currentRank - 1 }}</span>
                    <span class="text-slate-600 font-medium">{{ $currentScore }} / {{ $nextRankScore }} {{ __('pts') }}</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2">
                    <div class="gradient-primary h-2 rounded-full" style="width: {{ min(($currentScore / max($nextRankScore, 1)) * 100, 100) }}%"></div>
                </div>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 text-center">
                <span class="font-medium text-amber-600">{{ $gapToNext }}</span> {{ __('points needed to reach #') }}{{ $currentRank - 1 }}
            </p>
            @elseif($currentRank === 1)
            <p class="text-xs sm:text-sm text-emerald-600 font-medium text-center">{{ __('You\'re at the top! 🎉') }}</p>
            @endif
        </div>
        @endif

        <!-- FULL RANKINGS TABLE -->
        <div class="order-2 lg:order-1 lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Complete Rankings') }}</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-slate-400 border-b border-slate-100">
                            <th class="pb-3 font-medium w-10 sm:w-12">{{ __('Rank') }}</th>
                            <th class="pb-3 font-medium">{{ __('Student') }}</th>
                            <th class="pb-3 font-medium hidden sm:table-cell">{{ __('Programme') }}</th>
                            <th class="pb-3 font-medium text-right">{{ __('Points') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($allStudents as $index => $s)
                        <tr class="{{ $s->id === $currentStudentId ? 'bg-violet-50 font-semibold' : 'hover:bg-slate-50' }}">
                            <td class="py-2.5 sm:py-3">
                                @if($index === 0)
                                    <span class="text-base sm:text-lg">🥇</span>
                                @elseif($index === 1)
                                    <span class="text-base sm:text-lg">🥈</span>
                                @elseif($index === 2)
                                    <span class="text-base sm:text-lg">🥉</span>
                                @else
                                    <span class="text-xs sm:text-sm font-bold text-slate-400">#{{ $index + 1 }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 sm:py-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-slate-200 flex items-center justify-center text-[10px] sm:text-xs font-semibold text-slate-600 flex-shrink-0">
                                        {{ strtoupper(substr($s->user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-medium text-slate-800 truncate">{{ $s->user->name }}</p>
                                        <p class="text-[10px] text-slate-400 sm:hidden truncate">{{ $s->programme }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2.5 sm:py-3 text-slate-600 text-xs sm:text-sm hidden sm:table-cell">{{ $s->programme }}</td>
                            <td class="py-2.5 sm:py-3 text-right font-semibold text-violet-600 text-xs sm:text-sm whitespace-nowrap">{{ $s->total_score }} {{ __('pts') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
