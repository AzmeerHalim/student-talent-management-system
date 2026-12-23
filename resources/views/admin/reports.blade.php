@extends('layouts.talentsys')

@section('title', __('Reports'))

@section('content')
@php
    $exports = [
        ['title' => 'Approved Achievements', 'route' => 'management.reports.achievements', 'filters' => ['status' => 'approved']],
        ['title' => 'Students', 'route' => 'management.reports.students', 'filters' => []],
    ];
    $formats = ['csv' => 'CSV', 'pdf' => 'PDF', 'xlsx' => 'Excel'];
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    <div>
        <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
            <i data-lucide="bar-chart-3" class="w-6 h-6 text-violet-600"></i>
            {{ __('Reports') }}
        </h2>
        <p class="text-sm text-slate-500">{{ __('Overview of achievement data and statistics') }}</p>
    </div>

    <form method="GET" action="{{ route('coordinator.reports') }}" class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div>
                <label for="programme" class="mb-1 block text-sm font-medium text-slate-700">{{ __('Programme') }}</label>
                <select id="programme" name="programme" class="w-full rounded-lg border-slate-300 text-sm focus:ring-violet-500">
                    <option value="">{{ __('All programmes') }}</option>
                    @foreach($programmes as $programme)
                        <option value="{{ $programme }}" @selected(($filters['programme'] ?? '') === $programme)>{{ $programme }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="date_from" class="mb-1 block text-sm font-medium text-slate-700">{{ __('From Date') }}</label>
                <input id="date_from" name="date_from" type="date" value="{{ old('date_from', $filters['date_from'] ?? '') }}"
                    class="w-full rounded-lg border-slate-300 text-sm focus:ring-violet-500">
            </div>
            <div>
                <label for="date_to" class="mb-1 block text-sm font-medium text-slate-700">{{ __('To Date') }}</label>
                <input id="date_to" name="date_to" type="date" value="{{ old('date_to', $filters['date_to'] ?? '') }}"
                    class="w-full rounded-lg border-slate-300 text-sm focus:ring-violet-500">
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button class="min-h-11 rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">{{ __('Apply Filters') }}</button>
                @if($filters)
                    <a href="{{ route('coordinator.reports') }}" class="text-sm font-medium text-violet-700 hover:underline">{{ __('Clear') }}</a>
                @endif
            </div>
        </div>
        @foreach($errors->all() as $error)
            <p class="text-sm text-red-600" role="alert">{{ $error }}</p>
        @endforeach
        <p class="text-xs text-slate-500">{{ __('Dates refer to achievement submission or student profile creation.') }}</p>
    </form>

    <section aria-labelledby="report-downloads" class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 shadow-sm">
        <h3 id="report-downloads" class="mb-4 text-base font-semibold text-slate-800">{{ __('Report Downloads') }}</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach($exports as $export)
                <div>
                    <h4 class="mb-2 text-sm font-medium text-slate-700">{{ __($export['title']) }}</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach($formats as $format => $formatLabel)
                            <a href="{{ route($export['route'], array_merge($filters, $export['filters'], ['format' => $format])) }}"
                                aria-label="Download {{ $export['title'] }} report as {{ $formatLabel }}"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-violet-50 px-3 py-2 text-sm font-semibold text-violet-700 transition hover:bg-violet-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
                                <i data-lucide="download" class="h-4 w-4" aria-hidden="true"></i> {{ $formatLabel }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Approved Points by Programme') }}</h3>
            @if($programmeStats->isNotEmpty())
                <div class="hidden h-72"><canvas id="reportsProgrammeChart" aria-hidden="true"></canvas></div>
                <dl id="reportsProgrammeData" class="divide-y divide-slate-100 text-sm">
                    @foreach($programmeStats as $row)
                        <div class="flex justify-between gap-4 py-2">
                            <dt class="text-slate-600">{{ $row['programme'] }}</dt>
                            <dd class="shrink-0 font-semibold text-slate-800">{{ number_format($row['score']) }} {{ __('pts') }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="text-sm text-slate-500">{{ __('No approved points match these filters.') }}</p>
            @endif
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ $hasDateFilter ? __('Monthly Points in Selected Dates') : __('Monthly Points Trend (12 Months)') }}</h3>
            @if($monthlyData->contains('score', '>', 0))
                <div class="hidden h-72"><canvas id="reportsMonthlyChart" aria-hidden="true"></canvas></div>
                <dl id="reportsMonthlyData" class="divide-y divide-slate-100 text-sm">
                    @foreach($monthlyData as $row)
                        <div class="flex justify-between gap-4 py-2">
                            <dt class="text-slate-600">{{ $row['label'] }}</dt>
                            <dd class="shrink-0 font-semibold text-slate-800">{{ number_format($row['score']) }} {{ __('pts') }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="text-sm text-slate-500">{{ __('No approved points in this period.') }}</p>
            @endif
        </div>
    </div>

</div>

<script data-page-charts>
(() => {
    if (typeof Chart === 'undefined') return;
    const chartColor = window.talentSysChartColor;
    const grid = { color: chartColor(Chart.defaults.borderColor, 'grid') };
    const axis = { grid, border: grid, ticks: { color: chartColor('#94a3b8', 'label') } };

    const programmeCtx = document.getElementById('reportsProgrammeChart')?.getContext('2d');
    if (programmeCtx) {
        programmeCtx.canvas.parentElement.classList.remove('hidden');
        const programmeNames = @js($programmeStats->pluck('programme')->all());
        new Chart(programmeCtx, {
            type: 'bar',
            data: {
                labels: @json($programmeStats->pluck('label')),
                datasets: [{
                    label: @js(__('Points')),
                    data: @json($programmeStats->pluck('score')),
                    backgroundColor: ['#8b5cf6', '#3b82f6', '#22c55e', '#f97316', '#ec4899'],
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        displayColors: false,
                        callbacks: { title: ([item]) => programmeNames[item.dataIndex].split(/ (?=\()/) },
                    },
                },
                scales: {
                    y: { ...axis, beginAtZero: true },
                    x: { ...axis, ticks: { ...axis.ticks, maxRotation: 0, autoSkip: false } },
                },
            }
        });
        document.getElementById('reportsProgrammeData').classList.add('sr-only');
    }

    const monthlyCtx = document.getElementById('reportsMonthlyChart')?.getContext('2d');
    if (monthlyCtx) {
        monthlyCtx.canvas.parentElement.classList.remove('hidden');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: @json($monthlyData->pluck('label')),
                datasets: [{
                    label: @js(__('Points')),
                    data: @json($monthlyData->pluck('score')),
                    borderColor: chartColor('#8b5cf6', 'accent'),
                    backgroundColor: chartColor('rgba(139, 92, 246, 0.1)', 'accent-fill'),
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: chartColor('#8b5cf6', 'accent'),
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { ...axis, beginAtZero: true }, x: { ...axis, ticks: { ...axis.ticks, maxTicksLimit: 8 } } }
            }
        });
        document.getElementById('reportsMonthlyData').classList.add('sr-only');
    }
})();
</script>
@endsection
