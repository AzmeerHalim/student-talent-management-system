@props(['section'])

@php
    [$label, $tabs] = match ($section) {
        'activities' => ['Activities', [
            'student.activities.index' => 'Browse Activities',
            'student.participations.index' => 'My Participations',
        ]],
        'updates' => ['Notifications and announcements', [
            'student.notifications.index' => 'Notifications',
            'student.announcements.index' => 'Announcements',
        ]],
    };
@endphp

<nav aria-label="{{ $label }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
    @foreach($tabs as $routeName => $tabLabel)
        @php($active = request()->routeIs($routeName))
        <a href="{{ route($routeName) }}"
            @if($active) aria-current="page" @endif
            @class([
                'inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600',
                'bg-violet-50 text-violet-700' => $active,
                'text-slate-600 hover:bg-slate-100 hover:text-slate-800' => !$active,
            ])>{{ $tabLabel }}</a>
    @endforeach
</nav>
