@php
    $languages = ['en' => ['EN', 'English'], 'ms' => ['BM', 'Bahasa Melayu']];
@endphp

<form method="POST" class="inline-flex shrink-0 items-center rounded-lg border border-slate-200 bg-white p-0.5"
    role="group" aria-label="{{ __('Website language') }}">
    @csrf
    <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
    @foreach ($languages as $locale => [$abbreviation, $name])
        @php($selected = app()->isLocale($locale))
        <button type="submit" formaction="{{ route('locale.update', $locale) }}" lang="{{ $locale }}"
            aria-label="{{ $name }}" title="{{ $name }}" aria-pressed="{{ $selected ? 'true' : 'false' }}"
            @class([
                'min-h-8 min-w-8 rounded-md px-1.5 text-[11px] font-bold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600',
                'bg-violet-100 text-violet-800' => $selected,
                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $selected,
            ])>{{ $abbreviation }}</button>
    @endforeach
</form>
