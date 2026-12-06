@php($isStudentRole = old('role', isset($user) ? $user->role->value : \App\Enums\UserRole::Student->value) === \App\Enums\UserRole::Student->value)
<fieldset x-show="role === 'student'" :disabled="role !== 'student'" @disabled(! $isStudentRole)
    class="space-y-4 rounded-xl border border-slate-200 p-4" @style(['display: none' => ! $isStudentRole])>
    <legend class="px-1 text-sm font-semibold text-slate-700">{{ __('Student Profile') }}</legend>
    <div>
        <label for="matric_no" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Matric Number') }}</label>
        <input id="matric_no" name="matric_no" value="{{ old('matric_no') }}" maxlength="50" required
            class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-violet-500">
    </div>
    <div>
        <label for="programme" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Programme') }}</label>
        <select id="programme" name="programme" required
            class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-violet-500">
            <option value="">{{ __('Select programme') }}</option>
            @foreach(\App\Models\StudentProfile::PROGRAMMES as $code => $programme)
                <option value="{{ $programme }}" @selected(old('programme') === $programme)>{{ $programme }} ({{ $code }})</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="year" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Year') }}</label>
        <input id="year" name="year" type="number" value="{{ old('year') }}" min="1" max="4" required
            class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-violet-500">
    </div>
</fieldset>
