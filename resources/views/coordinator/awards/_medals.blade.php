<dl class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
    @foreach(\App\Services\CategoryAwardRanking::LEVELS as $level => $label)
        <div class="min-w-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
            <dt class="text-xs font-semibold text-slate-700">{{ __($label) }}</dt>
            <dd class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-600">
                @foreach(\App\Services\CategoryAwardRanking::MEDALS as $medal => $medalLabel)
                    <span>{{ __($medalLabel) }} <strong class="text-slate-800">{{ $medals[$level][$medal] }}</strong></span>
                @endforeach
            </dd>
        </div>
    @endforeach
</dl>
