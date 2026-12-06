@props(['stage'])

@php
    [$colors, $icon] = match ($stage) {
        'Approved' => ['bg-emerald-100 text-emerald-700', 'check'],
        'Needs Correction' => ['bg-red-100 text-red-700', 'circle-alert'],
        default => ['bg-amber-100 text-amber-700', 'clock'],
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium', $colors]) }}>
    <i data-lucide="{{ $icon }}" class="w-3 h-3" aria-hidden="true"></i> {{ __($stage) }}
</span>
