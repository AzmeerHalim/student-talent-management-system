@extends('layouts.talentsys')

@section('title', __('My Achievements'))

@section('content')
@php
    $statusTotal = ($statusCounts['pending'] ?? 0) + ($statusCounts['approved'] ?? 0) + ($statusCounts['rejected'] ?? 0);
    $approvedTotal = $statusCounts['approved'] ?? 0;
    $totalPoints = $achievements->where('status', 'approved')->sum('score');
@endphp
<div class="max-w-6xl mx-auto space-y-6">

    <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="trophy" class="w-6 h-6 text-violet-600"></i>
                {{ __('My Achievements') }}
            </h2>
            <p class="text-sm text-slate-500">{{ __('Your unified list of verified participations and self-submitted achievements.') }}</p>
        </div>
        <a href="{{ route('achievements.create') }}"
            class="inline-flex items-center gap-2 px-4 py-2.5 gradient-primary text-white font-medium rounded-lg hover:scale-[1.02] transition shadow-md text-sm">
            <i data-lucide="plus" class="w-4 h-4"></i> {{ __('Add Achievement') }}
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg gradient-primary flex items-center justify-center text-white shadow flex-shrink-0">
                <i data-lucide="trophy" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $totalPoints }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Total Points') }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4">
            <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Approved') }}</p>
            <p class="text-xl sm:text-2xl font-bold text-emerald-600">{{ $approvedTotal }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4">
            <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Pending') }}</p>
            <p class="text-xl sm:text-2xl font-bold text-amber-600">{{ $statusCounts['pending'] ?? 0 }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4">
            <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Rejected') }}</p>
            <p class="text-xl sm:text-2xl font-bold text-red-600">{{ $statusCounts['rejected'] ?? 0 }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                <i data-lucide="trophy" class="w-4 h-4 text-violet-600"></i> {{ __('All Achievements') }}
                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-violet-100 text-violet-700">{{ $achievements->count() }}</span>
            </h3>
        </div>

        <div class="px-4 sm:px-5 py-3 border-b border-slate-100 bg-slate-50 flex items-center gap-2 overflow-x-auto no-scrollbar flex-nowrap sm:flex-wrap">
            @php
                $statusTabs = [
                    'all' => 'All',
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ];
            @endphp
            @foreach($statusTabs as $key => $label)
                <a href="{{ route('achievements.index', array_filter(['status' => $key === 'all' ? null : $key, 'source' => $currentSource === 'all' ? null : $currentSource, 'search' => $search])) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition flex-shrink-0
                        {{ $currentStatus === $key ? 'gradient-primary text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                    {{ __($label) }}
                    <span class="px-1.5 rounded-full text-[10px] {{ $currentStatus === $key ? 'bg-white/20' : 'bg-slate-100' }}">{{ $key === 'all' ? $statusTotal : ($statusCounts[$key] ?? 0) }}</span>
                </a>
            @endforeach

            <span class="hidden md:inline text-slate-300">|</span>

            @php
                $sourceTabs = [
                    'all' => 'All sources',
                    'participation' => 'Participation',
                    'self' => 'Self-submitted',
                ];
            @endphp
            @foreach($sourceTabs as $key => $label)
                <a href="{{ route('achievements.index', array_filter(['status' => $currentStatus === 'all' ? null : $currentStatus, 'source' => $key === 'all' ? null : $key, 'search' => $search])) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition flex-shrink-0
                        {{ $currentSource === $key ? 'bg-violet-600 text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                    {{ __($label) }}
                    <span class="px-1.5 rounded-full text-[10px] {{ $currentSource === $key ? 'bg-white/20' : 'bg-slate-100' }}">{{ $key === 'all' ? $statusTotal : ($sourceCounts[$key] ?? 0) }}</span>
                </a>
            @endforeach

            <form method="GET" class="flex-1 min-w-[160px] flex-shrink-0 sm:flex-shrink">
                @if($currentStatus !== 'all')<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
                @if($currentSource !== 'all')<input type="hidden" name="source" value="{{ $currentSource }}">@endif
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Search title...') }}"
                        class="w-full pl-9 pr-4 py-1.5 rounded-lg border border-slate-300 text-xs focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none">
                </div>
            </form>
        </div>

        @if($achievements->count() > 0)
        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-400 border-b border-slate-100 bg-slate-50">
                        <th class="py-3 px-4 font-medium">{{ __('Achievement') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Category') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Date') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Source') }}</th>
                        <th class="py-3 px-4 font-medium">Status</th>
                        <th class="py-3 px-4 font-medium">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($achievements as $a)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3 px-4">
                            <p class="font-medium text-slate-800">{{ $a->title }}</p>
                            <p class="text-xs text-slate-400">{{ __(ucfirst($a->level ?? '—')) }}@if($a->event_name) · {{ $a->event_name }}@endif</p>
                        </td>
                        <td class="py-3 px-4">
                            @if($a->category)
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $a->category->displayName() }}</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-500">
                            {{ $a->date_achieved?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}
                            @if($a->status === 'approved')
                                <p class="text-xs font-bold text-emerald-600">+{{ $a->score }} {{ __('pts') }}</p>
                            @endif
                            @if($a->outcome)
                                <p class="text-xs font-medium text-slate-700">{{ $a->outcome->label() }}</p>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($a->participation_id)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                    <i data-lucide="clipboard-check" class="w-3 h-3"></i> {{ __('Participation') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-violet-100 text-violet-700">
                                    <i data-lucide="pencil" class="w-3 h-3"></i> {{ __('Self-submitted') }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <x-review-stage :stage="$a->reviewStage()" />
                        </td>
                        <td class="py-3 px-4">
                            <a href="{{ route('achievements.show', $a) }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">{{ __('View') }}</a>
                            @if($a->isSelfSubmitted() && $a->status !== 'approved')
                                <a href="{{ route('achievements.edit', $a) }}" class="ml-2 text-xs text-violet-600 hover:text-violet-700 font-medium">{{ $a->status === 'rejected' ? __('Resubmit') : ($a->hasEvidence() ? __('Edit') : __('Upload Proof')) }}</a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Card List View -->
        <div class="md:hidden divide-y divide-slate-100">
            @foreach($achievements as $a)
            <div class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-slate-800 text-sm leading-snug">{{ $a->title }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">{{ __(ucfirst($a->level ?? '—')) }}@if($a->event_name) · {{ $a->event_name }}@endif</p>
                    </div>
                    <x-review-stage :stage="$a->reviewStage()" class="shrink-0" />
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        @if($a->category)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-700">{{ $a->category->displayName() }}</span>
                        @endif
                        @if($a->participation_id)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700">{{ __('Participation') }}</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-violet-50 text-violet-700">{{ __('Self-submitted') }}</span>
                        @endif
                        <span>{{ $a->date_achieved?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</span>
                        @if($a->outcome)
                            <span class="font-medium text-slate-700">{{ $a->outcome->label() }}</span>
                        @endif
                    </div>

                    @if($a->status === 'approved' && $a->score)
                        <span class="font-bold text-emerald-600 text-xs flex-shrink-0">+{{ $a->score }} {{ __('pts') }}</span>
                    @endif
                </div>

                <div class="pt-1 flex items-center justify-end gap-3 text-xs font-medium">
                    @if($a->isSelfSubmitted() && $a->status !== 'approved')
                        <a href="{{ route('achievements.edit', $a) }}" class="text-violet-600 hover:text-violet-700">{{ $a->status === 'rejected' ? __('Resubmit') : ($a->hasEvidence() ? __('Edit') : __('Upload Proof')) }}</a>
                    @endif
                    <a href="{{ route('achievements.show', $a) }}" class="text-violet-600 hover:text-violet-700">{{ __('View Details →') }}</a>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="text-center py-16 text-slate-400">
            <i data-lucide="trophy" class="w-12 h-12 mx-auto mb-3"></i>
            <p class="font-medium text-slate-600">{{ __('No achievements to show') }}</p>
            <p class="text-sm mt-1">
                @if($search)
                    {{ __('No results for "') }}<span class="font-semibold text-slate-600">{{ $search }}</span>".
                @elseif($currentStatus !== 'all' || $currentSource !== 'all')
                    {{ __('No achievements match the current filters.') }}
                @else
                    {{ __('Join an activity or submit your own achievement to get started.') }}
                @endif
            </p>
            <a href="{{ route('achievements.create') }}"
                class="inline-flex items-center gap-2 mt-4 px-4 py-2 gradient-primary text-white font-medium rounded-lg text-sm hover:scale-[1.02] transition shadow-md">
                <i data-lucide="plus" class="w-4 h-4"></i> {{ __('Add Achievement') }}
            </a>
        </div>
        @endif
    </div>

</div>
@endsection
