@props(['href' => '#', 'active' => false, 'icon' => 'circle', 'label' => '', 'collapsible' => false, 'nested' => false, 'badge' => 0])

<a href="{{ $href }}"
    @if($active) aria-current="page" @endif
    @if ($collapsible)
        aria-label="{{ $label }}"
        :title="desktop && studentSidebarCollapsed ? @js($label) : null"
    @endif
    @class([
        'flex items-center rounded-lg text-sm font-medium transition',
        'gap-3 px-4 py-2.5' => ! $nested,
        'min-h-11 gap-2 px-3 py-2 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-violet-600' => $nested,
        'group-data-[collapsed=true]/sidebar:min-h-11 group-data-[collapsed=true]/sidebar:justify-center group-data-[collapsed=true]/sidebar:px-0 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-violet-600' => $collapsible,
        'bg-violet-50 text-violet-700 border-r-2 border-violet-600' => $active,
        'text-slate-600 hover:bg-violet-50 hover:text-violet-700' => !$active,
    ])>
    <i data-lucide="{{ $icon }}" @class(['shrink-0', 'h-4 w-4' => $nested, 'h-5 w-5' => ! $nested]) aria-hidden="true"></i>
    <span @class(['min-w-0 flex-1' => $nested, 'group-data-[collapsed=true]/sidebar:hidden' => $collapsible])>{{ $label }}</span>
    @if($badge > 0)
        <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-xs tabular-nums text-amber-800">{{ $badge }}</span>
    @endif
</a>
