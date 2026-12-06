@props(['activity'])

@php
    $status = $activity->registrationStatus();
    $color = match ($status) {
        'Open' => 'bg-emerald-100 text-emerald-800',
        'Full', 'Deadline Passed' => 'bg-amber-100 text-amber-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span class="inline-flex shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $color }}">{{ __($status) }}</span>
