@props(['url'])

@if ($url)
    <section {{ $attributes->class('flex flex-wrap items-center justify-between gap-3 rounded-xl border border-violet-200 bg-violet-50 p-4') }}>
        <div>
            <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                <i data-lucide="messages-square" class="h-4 w-4 text-violet-600" aria-hidden="true"></i>
                {{ __('Activity group') }}
            </h3>
            <p class="mt-1 text-sm text-slate-600">{{ __('Join the group for updates from the organiser.') }}</p>
        </div>
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
            class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
            {{ __('Join group') }} <i data-lucide="external-link" class="h-4 w-4" aria-hidden="true"></i>
        </a>
    </section>
@endif
