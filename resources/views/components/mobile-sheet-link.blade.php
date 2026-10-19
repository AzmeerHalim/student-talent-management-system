@props(['href' => '#', 'active' => false, 'icon' => 'circle', 'label' => '', 'badge' => null, 'badgeColor' => 'bg-slate-100 text-slate-700'])

<a href="{{ $href }}"
    @class([
        'flex items-center justify-between px-4 py-3 rounded-xl transition tap-highlight-transparent active:scale-[0.99]',
        'bg-violet-50/80 text-violet-700 font-medium' => $active,
        'hover:bg-slate-50 text-slate-700' => !$active,
    ])>
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $active ? 'bg-violet-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600' }}">
            <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
        </div>
        <span class="text-sm font-medium truncate">{{ $label }}</span>
    </div>
    <div class="flex items-center gap-2 shrink-0">
        @if($badge !== null)
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $badgeColor }}">
                {{ $badge }}
            </span>
        @endif
        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
    </div>
</a>
