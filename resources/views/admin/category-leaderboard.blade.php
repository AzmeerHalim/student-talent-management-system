@extends('layouts.talentsys')

@section('title', $category->displayName() . ' ' . __('Leaderboard'))

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <div class="flex justify-between items-center">
        <h2 class="text-xl font-bold text-slate-800">{{ $category->displayName() }} {{ __('Leaderboard') }}</h2>
        <form method="GET">
            <select name="programme" onchange="this.form.submit()"
                class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-700 focus:ring-2 focus:ring-violet-500 outline-none">
                <option value="">{{ __('All Programmes') }}</option>
                @foreach($programmes as $p)
                    <option value="{{ $p }}" {{ $programme == $p ? __('selected') : '' }}>{{ $p }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-400 bg-slate-50 border-b border-slate-100">
                        <th class="py-3 px-4 font-medium">{{ __('Rank') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Student') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Programme') }}</th>
                        <th class="py-3 px-4 font-medium text-right">{{ __('Points') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($students as $index => $s)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3 px-4 font-bold text-slate-400">#{{ $index + 1 }}</td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-2">
                                <x-profile-avatar :name="$s->user->name" :photo-url="$s->leaderboardPhotoUrl()" :lazy="true"
                                    class="h-7 w-7 rounded-full text-xs" />
                                <span class="font-medium text-slate-800">{{ $s->user->name }}</span>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-slate-600">{{ $s->programme }}</td>
                        <td class="py-3 px-4 text-right font-semibold text-violet-600">{{ $s->score }} {{ __('pts') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
