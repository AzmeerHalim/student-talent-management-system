@props(['mobile' => false, 'achievementPending' => 0, 'participationPending' => 0])

@php
    $sections = [
        ['approvals', 'Approvals', 'check-circle', [
            [['coordinator.approvals', 'admin.approvals'], 'Achievements', 'trophy', $achievementPending],
            [['coordinator.participation-approvals.index', 'coordinator.participation-approvals.show', 'admin.participation-approvals.index', 'admin.participation-approvals.show'], 'Participations', 'clipboard-check', $participationPending],
            [['coordinator.approvals.awaiting-lecturer'], 'Awaiting Lecturer', 'clock'],
            [['coordinator.achievements.history', 'admin.achievements.history'], 'Self-Submission History', 'history'],
            [['coordinator.participation-approvals.history', 'admin.participation-approvals.history'], 'Participation History', 'history'],
        ]],
        ['management', 'Management', 'folder-cog', [
            [['coordinator.users.index', 'coordinator.users.*'], 'Users', 'user-cog'],
            [['coordinator.categories', 'admin.categories'], 'Categories', 'folder-tree'],
            [['coordinator.awards.index', 'coordinator.awards.*'], 'Awards', 'award'],
            [['coordinator.announcements.index', 'coordinator.announcements.*'], 'Announcements', 'megaphone'],
        ]],
        ['reports', 'Reports & Rankings', 'bar-chart-3', [
            [['leaderboard'], 'Leaderboard', 'medal'],
            [['coordinator.reports', 'admin.reports'], 'Reports & Exports', 'file-text'],
        ]],
    ];
@endphp

@unless($mobile)
    <x-nav-link-talentsys :href="route('coordinator.dashboard')" :active="request()->routeIs('coordinator.dashboard', 'admin.dashboard')" icon="layout-dashboard" :label="__('Dashboard')" />
@endunless

@foreach($sections as [$key, $label, $icon, $links])
    @php($active = collect($links)->contains(fn ($link) => request()->routeIs(...$link[0])))
    <details data-coordinator-menu="{{ $key }}" @if($active) open @endif class="group">
        <summary @class([
            'flex min-h-11 cursor-pointer list-none items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-medium transition focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-violet-600 [&::-webkit-details-marker]:hidden',
            'bg-violet-50 text-violet-700' => $active,
            'text-slate-600 hover:bg-violet-50 hover:text-violet-700' => ! $active,
        ])>
            <i data-lucide="{{ $icon }}" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
            <span class="min-w-0 flex-1">{{ __($label) }}</span>
            <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true"></i>
        </summary>
        <ul class="ml-5 mt-1 space-y-0.5 border-l border-slate-200 pl-2">
            @foreach($links as $link)
                @php([$routes, $linkLabel, $linkIcon] = $link)
                <li>
                    <x-nav-link-talentsys :href="route($routes[0])" :active="request()->routeIs(...$routes)" :icon="$linkIcon"
                        :label="__($linkLabel)" :badge="$link[3] ?? 0" :nested="true" />
                </li>
            @endforeach
        </ul>
    </details>
@endforeach

<x-nav-link-talentsys :href="route('coordinator.settings')" :active="request()->routeIs('coordinator.settings', 'admin.settings')" icon="settings" :label="__('Account Settings')" />
