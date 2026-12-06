@extends('layouts.talentsys')

@section('title', __('Edit Student'))

@section('content')
<div class="max-w-2xl mx-auto">

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600">
                <i data-lucide="user" class="w-5 h-5"></i>
            </div>
            <div>
                <h2 class="text-lg font-bold text-slate-800">{{ __('Edit Student') }}</h2>
                <p class="text-xs text-slate-500">{{ $student->user->name }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('coordinator.students.update', $student->id) }}" class="space-y-4">
            @csrf

            @php
                $programmes = \App\Models\StudentProfile::PROGRAMMES;
                $currentProgramme = old('programme', $student->programme);
                $currentProgramme = $programmes[$currentProgramme] ?? $currentProgramme;
            @endphp
            <div>
                <label for="programme" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Programme') }}</label>
                <select id="programme" name="programme" required
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition">
                    <option value="">{{ __('Select programme') }}</option>
                    @if($currentProgramme && ! in_array($currentProgramme, $programmes, true))
                        <option value="{{ $currentProgramme }}" selected>{{ $currentProgramme }}</option>
                    @endif
                    @foreach($programmes as $code => $programme)
                        <option value="{{ $programme }}" @selected($currentProgramme === $programme)>{{ $programme }} ({{ $code }})</option>
                    @endforeach
                </select>
                @error('programme') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="year" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Year') }}</label>
                <input type="number" id="year" name="year" value="{{ old('year', $student->year) }}" required min="1" max="4"
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition">
                @error('year') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="talent" class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Talent') }}</label>
                <input type="text" id="talent" name="talent" value="{{ old('talent', $student->talent) }}" maxlength="255"
                    class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition">
                @error('talent') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('coordinator.students') }}"
                    class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">{{ __('Cancel') }}</a>
                <button type="submit"
                    class="px-5 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md">{{ __('Update') }}</button>
            </div>
        </form>
    </div>

</div>
@endsection
