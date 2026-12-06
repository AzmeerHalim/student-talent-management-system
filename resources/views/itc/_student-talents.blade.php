<div class="flex flex-wrap gap-1.5 text-xs">
    @if ($student->talent)
        <span class="rounded-full bg-violet-100 px-2 py-0.5 font-medium text-violet-800">{{ $student->talent }}</span>
    @endif
    @foreach (array_slice($student->skills ?? [], 0, 3) as $skill)
        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-700">{{ $skill }}</span>
    @endforeach
    @if (count($student->skills ?? []) > 3)
        <span class="self-center text-slate-600">+{{ count($student->skills) - 3 }} {{ __('more') }}</span>
    @elseif (! $student->talent && empty($student->skills))
        <span class="text-slate-500">—</span>
    @endif
</div>
