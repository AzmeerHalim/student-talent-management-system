@props(['level' => 'faculty', 'outcome' => null, 'selectLevel' => true])

@php
    $levels = config('achievements.scores');
    $bonuses = config('achievements.outcome_bonuses');
    $selectedLevel = $selectLevel ? old('level', $level) : $level;
    $selectedOutcome = old('outcome', $outcome?->value);
    $selectedLevel = is_string($selectedLevel) && isset($levels[$selectedLevel]) ? $selectedLevel : '';
    $selectedOutcome = is_string($selectedOutcome) && isset($bonuses[$selectedOutcome]) ? $selectedOutcome : '';
@endphp

<div class="space-y-2" x-data="{ level: @js($selectedLevel), outcome: @js($selectedOutcome), levels: @js($levels), bonuses: @js($bonuses) }">
    <div @class(['grid gap-4', 'md:grid-cols-2' => $selectLevel])>
        @if($selectLevel)
            <div>
                <label for="award-level" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Level') }}</label>
                <select id="award-level" name="level" required x-model="level"
                    @error('level') aria-invalid="true" aria-describedby="award-level-error" @enderror
                    class="w-full rounded-lg border-slate-300 text-sm text-slate-800 focus:border-violet-500 focus:ring-violet-500">
                    <option value="">{{ __('Select a level') }}</option>
                    @foreach($levels as $key => $base)
                        <option value="{{ $key }}" @selected($selectedLevel === $key)>{{ __(ucfirst($key)) }}</option>
                    @endforeach
                </select>
                @error('level') <p id="award-level-error" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
        @endif
        <div>
            <label for="award-result" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Result') }}</label>
            <select id="award-result" name="outcome" required x-model="outcome"
                @error('outcome') aria-invalid="true" aria-describedby="award-result-error" @enderror
                class="w-full rounded-lg border-slate-300 text-sm text-slate-800 focus:border-violet-500 focus:ring-violet-500">
                <option value="">{{ __('Select a result') }}</option>
                @foreach(\App\Enums\AchievementOutcome::cases() as $option)
                    <option value="{{ $option->value }}" @selected($selectedOutcome === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
            @error('outcome') <p id="award-result-error" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
        </div>
    </div>
    <p x-show="level && outcome" x-cloak role="status" class="text-sm font-medium text-violet-700">
        <span x-text="(levels[level] ?? 0) + (bonuses[outcome] ?? 0)"></span> {{ __('points on approval') }}
    </p>
    <p x-show="outcome && outcome !== 'participation'" x-cloak class="text-xs text-slate-600">{{ __('Provide evidence that shows which medal you received.') }}</p>
</div>
