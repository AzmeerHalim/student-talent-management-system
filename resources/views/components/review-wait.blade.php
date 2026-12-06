@props(['since'])

@if($since)
    <span class="text-xs text-slate-500">
        {{ __('Last updated') }} <time datetime="{{ $since->toIso8601String() }}">{{ $since->locale(app()->getLocale())->diffForHumans() }}</time>
    </span>
@endif
