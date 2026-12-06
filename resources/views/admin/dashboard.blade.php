@extends('layouts.talentsys')

@section('title', __('Coordinator Dashboard'))

@section('content')
@php
    $metrics = [
        ['Students', $totalStudents, 'users', 'bg-blue-100 text-blue-700'],
        ['Achievements', $totalAchievements, 'award', 'bg-emerald-100 text-emerald-700'],
        ['Ready for approval', $readyAchievements + $readyParticipations, 'clipboard-check', 'bg-amber-100 text-amber-800'],
        ['Merit Points', $totalScore, 'trending-up', 'bg-violet-100 text-violet-700'],
    ];
    $approvalLinks = [
        ['Achievement Approvals', 'coordinator.approvals', 'award', $readyAchievements],
        ['Participation Approvals', 'coordinator.participation-approvals.index', 'clipboard-check', $readyParticipations],
        ['Awaiting Lecturer', 'coordinator.approvals.awaiting-lecturer', 'clock', null],
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-5 sm:space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-3 rounded-2xl border border-violet-100 bg-gradient-to-r from-violet-50 to-white p-4 sm:p-6">
        <div class="min-w-0">
            <h2 class="break-words text-xl font-bold text-slate-900 sm:text-2xl">{{ __('Coordinator Dashboard') }}</h2>
            <p class="mt-1 break-words text-sm text-slate-600">{{ __('Welcome back,') }} {{ auth()->user()->name }}</p>
        </div>
        <p class="inline-flex items-center gap-2 text-xs text-slate-600 sm:text-sm">
            <i data-lucide="calendar" class="h-4 w-4 shrink-0 text-violet-600" aria-hidden="true"></i>
            {{ now(\App\Models\Activity::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y') }}
        </p>
    </header>

    <!-- Stats Cards -->
    <dl class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
        @foreach($metrics as [$label, $value, $icon, $colour])
            <div class="flex min-w-0 flex-col gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center sm:gap-3 sm:p-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg sm:h-10 sm:w-10 {{ $colour }}">
                    <i data-lucide="{{ $icon }}" class="h-4 w-4 sm:h-5 sm:w-5" aria-hidden="true"></i>
                </span>
                <div class="flex min-w-0 flex-col">
                    <dt class="mt-0.5 text-xs font-medium text-slate-600">{{ __($label) }}</dt>
                    <dd class="order-first break-words text-xl font-bold tabular-nums text-slate-900 sm:text-2xl">{{ number_format($value) }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
        <section aria-labelledby="dashboard-approvals" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h3 id="dashboard-approvals" class="mb-3 text-base font-semibold text-slate-900">{{ __('Approvals') }}</h3>
            <div class="space-y-2">
                @foreach($approvalLinks as [$label, $routeName, $icon, $count])
                    <a href="{{ route($routeName) }}"
                        class="flex min-h-11 items-center gap-2 rounded-lg border border-violet-100 bg-violet-50 px-3 py-2 text-sm font-medium text-violet-800 hover:border-violet-200 hover:bg-violet-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">
                        <i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        <span class="min-w-0 flex-1">{{ __($label) }}</span>
                        @if($count !== null)
                            <span class="rounded-md bg-white px-2 py-0.5 text-xs font-semibold tabular-nums">{{ number_format($count) }}</span>
                        @endif
                        <i data-lucide="chevron-right" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </section>

        <!-- Recent Pending -->
        <section aria-labelledby="dashboard-pending" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                <h3 id="dashboard-pending" class="text-base font-semibold text-slate-900">{{ __('Achievements Ready for Approval') }}</h3>
                <a href="{{ route('coordinator.approvals') }}" class="inline-flex min-h-9 items-center text-xs font-semibold text-violet-700 hover:underline">{{ __('View All') }}</a>
            </div>
            <ul role="list" class="divide-y divide-slate-100">
                @forelse($recentPending as $achievement)
                    <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-3">
                        <div class="min-w-0 flex-1 basis-40">
                            <p class="break-words text-sm font-medium text-slate-800">{{ $achievement->title }}</p>
                            <p class="mt-0.5 break-words text-xs text-slate-600">
                                {{ $achievement->student->user->name }}
                                @if($achievement->lecturer_reviewed_at)
                                    · <time datetime="{{ $achievement->lecturer_reviewed_at->toDateString() }}">{{ $achievement->lecturer_reviewed_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</time>
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="text-xs font-semibold tabular-nums text-slate-600">{{ $achievement->approvalScore() }} {{ __('pts') }}</span>
                            <a href="{{ route('coordinator.approvals', ['search' => $achievement->title]) }}"
                                class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-2.5 text-xs font-semibold text-violet-700 hover:bg-violet-50">
                                {{ __('Review') }}
                            </a>
                        </div>
                    </li>
                @empty
                    <li class="rounded-lg bg-slate-50 px-3 py-5 text-sm text-slate-600">{{ __('No achievements ready for approval.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-2">
        <section aria-labelledby="dashboard-programme-merit" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 id="dashboard-programme-merit" class="mb-4 flex items-center gap-2 text-sm font-semibold text-slate-800">
                <i data-lucide="bar-chart-3" class="h-4 w-4 shrink-0 text-violet-600" aria-hidden="true"></i>
                {{ __('Merit Points by Programme') }}
            </h3>
            @if($totalScore > 0)
                <div class="h-56 sm:h-64" hidden>
                    <canvas id="programmeChart" role="img" aria-labelledby="dashboard-programme-merit"></canvas>
                </div>
                <details class="group mt-3 border-t border-slate-100 pt-2">
                    <summary class="flex min-h-9 cursor-pointer items-center gap-2 text-sm font-medium text-violet-700 [&::-webkit-details-marker]:hidden">
                        <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 group-open:rotate-90" aria-hidden="true"></i>
                        {{ __('Programme breakdown') }}
                    </summary>
                    <dl class="divide-y divide-slate-100">
                        @foreach($programmeStats as $programme)
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2 py-2 text-xs sm:text-sm">
                                <dt class="min-w-0 break-words text-slate-600">
                                    @if($programme['code'] === $programme['label'])
                                        <span class="mr-1 font-semibold text-slate-800">{{ $programme['label'] }}</span>
                                    @endif
                                    {{ $programme['programme'] }}
                                </dt>
                                <dd class="font-semibold tabular-nums text-slate-800">{{ number_format($programme['score']) }} {{ __('pts') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            @else
                <div class="flex min-h-56 flex-col items-center justify-center gap-3 text-center text-slate-500 sm:min-h-64">
                    <i data-lucide="bar-chart-3" class="h-8 w-8 text-slate-300" aria-hidden="true"></i>
                    <p class="text-sm">{{ __('No merit points have been awarded yet.') }}</p>
                </div>
            @endif
        </section>
        <x-dashboard-category-chart :title="__('Category Distribution')" :has-data="$categoryStats->isNotEmpty()"
            :empty-message="__('No achievements in current categories yet.')" icon="pie-chart" />
    </div>

    <!-- Top 3 Performers -->
    <section aria-labelledby="dashboard-performers" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h3 id="dashboard-performers" class="mb-3 text-base font-semibold text-slate-900">{{ __('Top Performers by Merit') }}</h3>
        <ol role="list" class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
            @forelse($topStudents as $index => $student)
                <li class="flex min-w-0 items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                    <span @class([
                        'rounded-md px-1.5 py-0.5 text-xs font-bold tabular-nums',
                        'bg-amber-100 text-amber-800' => $index === 0,
                        'bg-slate-200 text-slate-700' => $index === 1,
                        'bg-orange-100 text-orange-800' => $index === 2,
                    ])>#{{ $index + 1 }}</span>
                    <x-profile-avatar :name="$student->user->name" :photo-url="$student->leaderboardPhotoUrl()" :lazy="true"
                        class="h-8 w-8 rounded-full text-xs" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-800" title="{{ $student->user->name }}">{{ $student->user->name }}</p>
                        @if($student->programme)
                            <p class="hidden truncate text-xs text-slate-600 sm:block" title="{{ $student->programme }}">{{ $student->programme }}</p>
                        @endif
                        <p class="text-xs font-semibold tabular-nums text-violet-700">{{ number_format($student->approved_points) }} {{ __('pts') }}</p>
                    </div>
                </li>
            @empty
                <li class="rounded-lg bg-slate-50 px-3 py-5 text-sm text-slate-600 sm:col-span-3">{{ __('No merit points have been awarded yet.') }}</li>
            @endforelse
        </ol>
    </section>
</div>

<script data-page-charts>
(() => {
    if (typeof Chart === 'undefined') return;
    const chartColor = window.talentSysChartColor;
    const grid = { color: chartColor(Chart.defaults.borderColor, 'grid') };

    const programmeCanvas = document.getElementById('programmeChart');
    if (programmeCanvas) {
        const programmeNames = @js($programmeStats->pluck('programme')->all());
        programmeCanvas.parentElement.hidden = false;

        new Chart(programmeCanvas, {
            type: 'bar',
            data: {
                labels: @js($programmeStats->pluck('label')->all()),
                datasets: [{
                    label: @js(__('Points')),
                    data: @js($programmeStats->pluck('score')->all()),
                    backgroundColor: chartColor('#7c3aed', 'accent'),
                    hoverBackgroundColor: chartColor('#5b21b6', 'accent-hover'),
                    borderRadius: 6,
                    maxBarThickness: 48,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        displayColors: false,
                        callbacks: { title: ([item]) => programmeNames[item.dataIndex].split(/ (?=\()/) },
                    },
                },
                scales: {
                    y: { beginAtZero: true, grid, border: grid, ticks: { precision: 0, color: chartColor('#64748b', 'label') } },
                    x: { grid: { display: false }, border: grid, ticks: { maxRotation: 0, autoSkip: false, color: chartColor('#475569', 'label'), font: { size: 10 } } },
                },
            },
        });
    }

    const catCtx = document.querySelector('#categoryChart[data-has-values="true"]')?.getContext('2d');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'pie',
            data: {
                labels: @json($categoryStats->pluck('name'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                datasets: [{
                    data: @json($categoryStats->pluck('count'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                    backgroundColor: ['#8b5cf6', '#3b82f6', '#22c55e', '#f97316', '#ec4899'],
                    borderColor: chartColor('#fff', 'surface'),
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true, color: chartColor(Chart.defaults.color, 'label') } } }
            }
        });
    }
})();
</script>
@endsection
