@props(['href' => '#', 'active' => false, 'icon' => 'circle', 'label' => '', 'collapsible' => false])

<a href="{{ $href }}"
    @if ($collapsible)
        aria-label="{{ $label }}"
        :title="desktop && studentSidebarCollapsed ? @js($label) : null"
    @endif
    @class([
        'flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition',
        'group-data-[collapsed=true]/sidebar:min-h-11 group-data-[collapsed=true]/sidebar:justify-center group-data-[collapsed=true]/sidebar:px-0 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-violet-600' => $collapsible,
        'bg-violet-50 text-violet-700 border-r-2 border-violet-600' => $active,
        'text-slate-600 hover:bg-violet-50 hover:text-violet-700' => !$active,
    ])>
    <i data-lucide="{{ $icon }}" class="w-5 h-5 shrink-0" aria-hidden="true"></i>
    <span @class(['group-data-[collapsed=true]/sidebar:hidden' => $collapsible])>{{ $label }}</span>
</a>
