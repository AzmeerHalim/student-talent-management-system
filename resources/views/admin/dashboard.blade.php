@extends('layouts.talentsys')

@section('title', __('Coordinator Dashboard'))

@section('content')


<div class="max-w-7xl mx-auto space-y-6">

    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-800">{{ __('Coordinator Dashboard') }}</h2>
            <p class="text-xs sm:text-sm text-slate-500">{{ __('Welcome back,') }} {{ auth()->user()->name }}</p>
        </div>
        <p class="text-xs sm:text-sm text-slate-400 hidden sm:block">{{ now()->format('l, j F Y') }}</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600 flex-shrink-0">
                <i data-lucide="users" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $totalStudents }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Students') }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600 flex-shrink-0">
                <i data-lucide="award" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $totalAchievements }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Achievements') }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-amber-100 flex items-center justify-center text-amber-600 flex-shrink-0">
                <i data-lucide="clock" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $readyAchievements + $readyParticipations }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Ready for approval') }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-violet-100 flex items-center justify-center text-violet-600 flex-shrink-0">
                <i data-lucide="trending-up" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $totalScore }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Merit Points') }}</p>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('coordinator.approvals') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-violet-600 px-3 text-xs font-semibold text-white hover:bg-violet-700">
            {{ __('Achievement approvals') }} <span>{{ $readyAchievements }}</span>
        </a>
        <a href="{{ route('coordinator.participation-approvals.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            {{ __('Participation approvals') }} <span>{{ $readyParticipations }}</span>
        </a>
        <a href="{{ route('coordinator.approvals.awaiting-lecturer') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            {{ __('Awaiting Lecturer') }}
        </a>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Merit Points by Programme') }}</h3>
            <div class="h-56 sm:h-64"><canvas id="programmeChart"></canvas></div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Category Distribution') }}</h3>
            <div class="h-56 sm:h-64"><canvas id="categoryChart"></canvas></div>
        </div>
    </div>

    <!-- Top 3 Podium -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Top Performers by Merit') }}</h3>
        <div class="grid grid-cols-3 gap-2 sm:gap-4">
            @forelse($topStudents as $index => $s)
            <div class="text-center p-2.5 sm:p-4 rounded-xl border {{ $index === 0 ? 'border-amber-400 bg-amber-50/50' : ($index === 1 ? 'border-slate-300 bg-slate-50' : 'border-orange-300 bg-orange-50/50') }}">
                <span class="text-lg sm:text-2xl">{{ $index === 0 ? '🥇' : ($index === 1 ? '🥈' : '🥉') }}</span>
                <div class="w-10 h-10 sm:w-16 sm:h-16 rounded-full bg-slate-200 flex items-center justify-center text-xs sm:text-lg font-bold text-slate-600 mx-auto mt-1 sm:mt-2">
                    {{ strtoupper(substr($s->user->name, 0, 1)) }}
                </div>
                <p class="font-semibold text-slate-800 text-xs sm:text-sm mt-1 sm:mt-2 truncate">{{ $s->user->name }}</p>
                <p class="text-[10px] sm:text-xs text-slate-500 truncate hidden sm:block">{{ $s->programme }}</p>
                <p class="text-xs sm:text-base font-bold text-violet-600 mt-0.5 sm:mt-1">{{ (int) $s->approved_points }} <span class="text-[10px] sm:text-xs font-normal">{{ __('pts') }}</span></p>
            </div>
            @empty
                <p class="col-span-3 py-3 text-sm text-slate-500">{{ __('No merit points have been awarded yet.') }}</p>
            @endforelse
        </div>
    </div>

    <!-- Recent Pending -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-sm font-semibold text-slate-800">{{ __('Achievements Ready for Approval') }}</h3>
            <a href="{{ route('coordinator.approvals') }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">{{ __('View All') }}</a>
        </div>
        <!-- Desktop Table -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-400 border-b border-slate-100">
                        <th class="pb-3 font-medium">{{ __('Student') }}</th>
                        <th class="pb-3 font-medium">{{ __('Achievement') }}</th>
                        <th class="pb-3 font-medium">{{ __('Points') }}</th>
                        <th class="pb-3 font-medium">{{ __('Verified on') }}</th>
                        <th class="pb-3 font-medium">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentPending as $a)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3">{{ $a->student->user->name }}</td>
                        <td class="py-3 font-medium text-slate-800">{{ $a->title }}</td>
                        <td class="py-3">{{ $a->approvalScore() }}</td>
                        <td class="py-3 text-slate-500">{{ $a->lecturer_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="py-3">
                            <a href="{{ route('coordinator.approvals', ['search' => $a->title]) }}" class="text-xs text-violet-600 font-medium hover:text-violet-700">{{ __('Review') }}</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <!-- Mobile Feed -->
        <div class="sm:hidden divide-y divide-slate-100">
            @foreach($recentPending as $a)
            <div class="py-3 first:pt-0 last:pb-0 space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-slate-800 text-xs">{{ $a->student->user->name }}</p>
                        <p class="text-xs text-slate-600 line-clamp-1">{{ $a->title }}</p>
                    </div>
                    <a href="{{ route('coordinator.approvals', ['search' => $a->title]) }}" class="px-2.5 py-1 rounded-lg text-xs font-medium bg-violet-50 text-violet-700 flex-shrink-0">{{ __('Review') }}</a>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ $a->lecturer_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</span>
                    <span class="font-medium text-slate-600">{{ $a->approvalScore() }} {{ __('pts') }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const programmeCtx = document.getElementById('programmeChart')?.getContext('2d');
    if (programmeCtx) {
        new Chart(programmeCtx, {
            type: 'bar',
            data: {
                labels: @json($programmeStats->pluck('programme'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                datasets: [{
                    label: @js(__('Points')),
                    data: @json($programmeStats->pluck('score'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                    backgroundColor: ['#8b5cf6', '#3b82f6', '#22c55e', '#f97316', '#ec4899'],
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { color: '#94a3b8' } }, x: { ticks: { color: '#94a3b8' } } }
            }
        });
    }

    const catCtx = document.getElementById('categoryChart')?.getContext('2d');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'pie',
            data: {
                labels: @json($categoryStats->pluck('name'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                datasets: [{
                    data: @json($categoryStats->pluck('count'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                    backgroundColor: ['#8b5cf6', '#3b82f6', '#22c55e', '#f97316', '#ec4899'],
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true } } }
            }
        });
    }
});
</script>
@endsection
