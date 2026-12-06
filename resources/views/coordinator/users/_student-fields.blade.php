@php
    $profile = $profile ?? null;
    $studentRole = \App\Enums\UserRole::Student->value;
    $isStudentRole = old('role', $selectedRole->value) === $studentRole;
    $programmes = \App\Models\StudentProfile::PROGRAMMES;
    $currentProgramme = old('programme', $profile?->programme);
    $currentProgramme = is_string($currentProgramme) ? ($programmes[$currentProgramme] ?? $currentProgramme) : null;
    $matric = old('matric_no');
    $year = old('year', $profile?->year);
@endphp
<fieldset x-show="role === @js($studentRole)" :disabled="role !== @js($studentRole)" @disabled(! $isStudentRole)
    class="space-y-4 rounded-xl border border-slate-200 p-4" @style(['display: none' => ! $isStudentRole])>
    <legend class="px-1 text-sm font-semibold text-slate-700">{{ __('Student Profile') }}</legend>
    <div>
        <label for="matric_no" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Matric Number') }}</label>
        @if($profile)
            <input id="matric_no" value="{{ $profile->matric_no }}" readonly
                class="w-full rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-600">
        @else
            <input id="matric_no" name="matric_no" value="{{ is_string($matric) ? $matric : '' }}" maxlength="50" required
                class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-violet-500">
        @endif
    </div>
    <div>
        <label for="programme" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Programme') }}</label>
        <select id="programme" name="programme" required
            class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-violet-500">
            <option value="">{{ __('Select programme') }}</option>
            @if($profile && filled($currentProgramme) && ! in_array($currentProgramme, $programmes, true))
                <option value="{{ $currentProgramme }}" selected>{{ $currentProgramme }}</option>
            @endif
            @foreach($programmes as $code => $programme)
                <option value="{{ $programme }}" @selected($currentProgramme === $programme)>{{ $programme }} ({{ $code }})</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="year" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Year') }}</label>
        <input id="year" name="year" type="number" value="{{ is_scalar($year) ? $year : '' }}" min="1" max="4" required
            class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-violet-500">
    </div>
    @isset($user)
        @foreach(['skills' => 'Skills', 'interests' => 'Interests'] as $field => $label)
            @php($tags = old($field, implode(', ', $profile?->{$field} ?? [])))
            <div>
                <label for="{{ $field }}" class="mb-1.5 block text-sm font-medium text-slate-700">
                    {{ __($label) }} <span class="text-xs font-normal text-slate-500">{{ __('(comma-separated)') }}</span>
                </label>
                <input id="{{ $field }}" name="{{ $field }}" value="{{ is_string($tags) ? $tags : '' }}" maxlength="1000"
                    class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-violet-500">
            </div>
        @endforeach
    @endisset
</fieldset>
