@props(['href' => '#', 'active' => false, 'icon' => 'circle', 'label' => '', 'badge' => null])

<a href="{{ $href }}"
    {{ $attributes->only('aria-label') }}
    @class([
        'relative flex flex-col items-center justify-center flex-1 py-1.5 px-1 min-h-[54px] tap-highlight-transparent transition-all select-none',
        'text-violet-600 font-semibold' => $active,
        'text-slate-500 hover:text-slate-700 active:scale-95' => !$active,
    ])>
    <div class="relative flex items-center justify-center">
        <i data-lucide="{{ $icon }}" class="w-5 h-5 transition-transform duration-200 {{ $active ? 'scale-110 stroke-[2.3]' : 'stroke-[1.8]' }}"></i>
        @if($badge && $badge > 0)
            <span class="absolute -top-1 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center shadow-sm">
                {{ $badge > 99 ? '99+' : $badge }}
            </span>
        @endif
    </div>
    <span class="text-[10px] mt-0.5 tracking-tight truncate max-w-[64px] {{ $active ? 'font-semibold text-violet-600' : 'font-normal text-slate-500' }}">
        {{ $label }}
    </span>
    @if($active)
        <span class="absolute bottom-1 w-1 h-1 rounded-full bg-violet-600"></span>
    @endif
</a>
