@php
    $approvalTabs = [
        ['route' => 'coordinator.approvals', 'legacy' => 'admin.approvals', 'label' => 'Achievements'],
        ['route' => 'coordinator.participation-approvals.index', 'legacy' => 'admin.participation-approvals.index', 'label' => 'Participations'],
        ['route' => 'coordinator.approvals.awaiting-lecturer', 'legacy' => '', 'label' => 'Awaiting Lecturer'],
        ['route' => 'coordinator.achievements.history', 'legacy' => 'admin.achievements.history', 'label' => 'Achievement History'],
        ['route' => 'coordinator.participation-approvals.history', 'legacy' => 'admin.participation-approvals.history', 'label' => 'Participation History'],
    ];
@endphp

<nav aria-label="{{ __('Coordinator approvals') }}" class="flex gap-2 overflow-x-auto no-scrollbar border-b border-slate-200">
    @foreach($approvalTabs as $tab)
        @php $active = request()->routeIs($tab['route'], $tab['legacy']); @endphp
        <a href="{{ route($tab['route']) }}" @if($active) aria-current="page" @endif
            @class(['flex min-h-11 shrink-0 items-center gap-1.5 rounded-t-lg border-b-2 px-3 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600',
                'border-violet-600 bg-violet-50 text-violet-700' => $active,
                'border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-800' => !$active])>
            {{ __($tab['label']) }}
        </a>
    @endforeach
</nav>
