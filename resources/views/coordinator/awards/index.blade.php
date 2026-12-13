@extends('layouts.talentsys')

@section('title', __('Awards'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold text-slate-800">{{ __('Awards & Recommendations') }}</h2>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('coordinator.awards.categories.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-violet-200 bg-violet-50 px-4 py-2 text-sm font-medium text-violet-700 hover:underline">
                <i data-lucide="medal" class="h-4 w-4" aria-hidden="true"></i> {{ __('Category Awards') }}
            </a>
            <a href="{{ route('coordinator.awards.top') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                <i data-lucide="star" class="w-4 h-4"></i> {{ __('Top Performers') }}
            </a>
            <a href="{{ route('coordinator.awards.create') }}" class="inline-flex items-center gap-2 px-4 py-2 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md">
                <i data-lucide="plus" class="w-4 h-4"></i> {{ __('Record Award') }}
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-400 border-b border-slate-100 bg-slate-50">
                    <th class="py-3 px-4 font-medium">{{ __('Student') }}</th>
                    <th class="py-3 px-4 font-medium">{{ __('Award') }}</th>
                    <th class="py-3 px-4 font-medium">{{ __('Category') }}</th>
                    <th class="py-3 px-4 font-medium">{{ __('Date') }}</th>
                    <th class="py-3 px-4 font-medium">{{ __('Recommended By') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($awards as $a)
                <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4 font-medium text-slate-800">{{ $a->student->user->name ?? '—' }}</td>
                    <td class="py-3 px-4">{{ $a->displayTitle() }}</td>
                    <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full text-xs font-medium bg-violet-100 text-violet-700">{{ $a->displayCategory() ?? '—' }}</span></td>
                    <td class="py-3 px-4 text-slate-500">{{ $a->award_date->locale(app()->getLocale())->translatedFormat('d M Y') }}</td>
                    <td class="py-3 px-4 text-slate-500">{{ $a->recommender->name ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="py-12 text-center text-slate-400">{{ __('No awards recorded yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $awards->links() }}</div>
</div>
@endsection
