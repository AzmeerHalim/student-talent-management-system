@props(['since'])

@if($since)
    <span class="text-xs text-slate-500">
        Last updated <time datetime="{{ $since->toIso8601String() }}">{{ $since->diffForHumans() }}</time>
    </span>
@endif
