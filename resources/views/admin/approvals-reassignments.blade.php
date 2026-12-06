@if($reassignments->isNotEmpty())
    <details class="mt-2 text-xs text-slate-600">
        <summary class="min-h-8 cursor-pointer font-semibold text-violet-700">{{ __('Lecturer assignment history') }}</summary>
        <ol class="space-y-2 border-l border-slate-200 pl-3">
            @foreach($reassignments as $reassignment)
                <li>
                    <p class="font-semibold text-slate-800">{{ $reassignment->previous_lecturer_name ?? __('Unassigned') }} → {{ $reassignment->new_lecturer_name }}</p>
                    <p>{{ $reassignment->coordinator_name }} · {{ $reassignment->created_at->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</p>
                    <p class="whitespace-pre-line break-words">{{ $reassignment->reason }}</p>
                </li>
            @endforeach
        </ol>
    </details>
@endif
