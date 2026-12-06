@props(['title', 'hasData', 'emptyMessage', 'labels' => [], 'icon' => null])

<section class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
    <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-slate-800">
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="h-4 w-4 text-violet-600" aria-hidden="true"></i>
        @endif
        {{ $title }}
    </h3>
    <div class="h-56 sm:h-64" @if (! $hasData) hidden @endif>
        <canvas id="categoryChart" data-has-values="{{ $hasData ? 'true' : 'false' }}" role="img" aria-label="{{ $title }}"></canvas>
    </div>
    @unless ($hasData)
        <div class="flex min-h-56 flex-col items-center justify-center gap-3 py-3 sm:min-h-64">
            <div class="h-28 w-28 shrink-0 rounded-full border-[18px] border-slate-200" aria-hidden="true"></div>
            <p class="text-center text-sm text-slate-500">{{ $emptyMessage }}</p>
            @if (count($labels) > 0)
                <ul class="flex flex-wrap justify-center gap-x-3 gap-y-1 text-xs text-slate-600">
                    @foreach ($labels as $label)
                        <li class="max-w-full break-words">{{ $label }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endunless
</section>
