@extends('layouts.talentsys')

@section('title', __('Pending Achievement Verifications'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{
    selected: [],
    allSelected: false,
    previewOpen: false,
    previewTitle: '',
    previewUrl: '',
    isPdf: false,
    bulkVerifyModal: false,
    bulkRejectModal: false,
    bulkNotes: '',
    bulkReason: '',
    toggleAll(ids) {
        if (this.allSelected) {
            this.selected = [];
            this.allSelected = false;
        } else {
            this.selected = [...ids];
            this.allSelected = true;
        }
    },
    openPreview(title, url) {
        this.previewTitle = title;
        this.previewUrl = url;
        this.isPdf = url.toLowerCase().endsWith('.pdf');
        this.previewOpen = true;
    }
}">

    <!-- HEADER & NAVIGATION TABS -->
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="trophy" class="w-6 h-6 text-violet-600"></i>
                {{ __('Self-Submitted Achievements') }}
            </h2>
            <p class="text-xs sm:text-sm text-slate-500">{{ __('Stage 1 of 2 — review student external awards before coordinator scoring.') }}</p>
        </div>

        <!-- TABS -->
        <div class="flex items-center gap-2 bg-slate-100 p-1 rounded-xl text-xs font-medium">
            <a href="{{ route('lecturer.verifications.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5">
                <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                {{ __('Activities') }}
            </a>
            <a href="{{ route('lecturer.achievement-verifications.index') }}" class="px-3 py-1.5 rounded-lg bg-white shadow-sm text-violet-700 font-semibold flex items-center gap-1.5">
                <i data-lucide="trophy" class="w-3.5 h-3.5"></i>
                {{ __('Self-Achievements') }}
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-violet-100 text-violet-800 font-bold">{{ $pending->total() }}</span>
            </a>
            <a href="{{ route('lecturer.achievement-verifications.history') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5">
                <i data-lucide="history" class="w-3.5 h-3.5"></i>
                {{ __('History') }}
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if($pending->count() > 0)
    @php
        $pendingIds = $pending->pluck('id')->toArray();
    @endphp

    <!-- BATCH ACTION FLOATING TOOLBAR -->
    <div x-show="selected.length > 0" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="sticky top-20 z-20 bg-gradient-to-r from-violet-600 to-indigo-700 text-white rounded-xl shadow-lg p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center font-bold text-xs" x-text="selected.length"></span>
            <span class="text-sm font-medium">{{ __('Achievements selected') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="bulkVerifyModal = true" class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-semibold shadow transition flex items-center gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                {{ __('Verify Selected (') }}<span x-text="selected.length"></span>)
            </button>
            <button type="button" @click="bulkRejectModal = true" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-red-500/80 text-white text-xs font-semibold transition flex items-center gap-1.5">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                {{ __('Reject Selected') }}
            </button>
            <button type="button" @click="selected = []; allSelected = false" class="px-2.5 py-1.5 rounded-lg text-white/70 hover:text-white text-xs transition">
                {{ __('Clear') }}
            </button>
        </div>
    </div>

    <!-- SELECT ALL BAR -->
    <div class="flex items-center justify-between bg-white px-4 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-600">
        <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" 
                   :checked="allSelected" 
                   @change="toggleAll({{ json_encode($pendingIds) }})"
                   class="rounded text-violet-600 focus:ring-violet-500 border-slate-300 w-4 h-4">
            <span class="font-medium">{{ __('Select All on Page (') }}{{ $pending->count() }})</span>
        </label>
        <span class="text-slate-400">{{ __('Total awaiting your review:') }} {{ $pending->total() }}</span>
    </div>

    <!-- LIST OF ACHIEVEMENTS -->
    <div class="grid grid-cols-1 gap-3">
        @foreach($pending as $a)
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 hover:shadow-md transition relative group"
             :class="{ 'ring-2 ring-violet-500 bg-violet-50/20': selected.includes({{ $a->id }}) }">
            <div class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-3 sm:flex">
                <!-- Checkbox -->
                <div class="pt-1">
                    <input type="checkbox" 
                           :value="{{ $a->id }}" 
                           x-model="selected"
                           class="rounded text-violet-600 focus:ring-violet-500 border-slate-300 w-4 h-4">
                </div>

                <!-- Info -->
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                            {{ __('Stage 1: Awaiting Lecturer') }}
                        </span>
                        @if($a->category)
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-violet-100 text-violet-700">{{ $a->category->displayName() }}</span>
                        @endif
                        <x-review-wait :since="$a->updated_at ?? $a->created_at" />
                    </div>

                    <h3 class="text-base font-semibold text-slate-800 leading-snug">{{ $a->title }}</h3>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 mt-1.5">
                        <span class="flex items-center gap-1 font-medium text-slate-700">
                            <i data-lucide="user" class="w-3.5 h-3.5 text-violet-500"></i>
                            {{ $a->student->user->name }}
                            <span class="text-slate-400 font-normal">({{ $a->student->matric_no }})</span>
                        </span>
                        <span class="capitalize px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">{{ __('Level:') }} {{ $a->level }}</span>
                        <span>{{ $a->outcome?->label() ?? __('Participation') }} · {{ $a->approvalScore() }} {{ __('points on approval') }}</span>
                        @if($a->date_achieved)
                            <span>{{ $a->date_achieved->locale(app()->getLocale())->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>

                    @if($a->description)
                        <p class="text-xs text-slate-600 mt-2 line-clamp-2 bg-slate-50 p-2 rounded-lg border border-slate-100">{{ Str::limit($a->description, 160) }}</p>
                    @endif

                    <!-- PROOF DOCUMENTS & INLINE PREVIEW BUTTONS -->
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if($a->certificate)
                            <button type="button" 
                                    @click="openPreview('Certificate — {{ addslashes($a->title) }}', '{{ asset('storage/'.$a->certificate) }}')"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-violet-50 text-violet-700 hover:bg-violet-100 transition">
                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                {{ __('View Certificate') }}
                            </button>
                        @endif

                        @if($a->event_photo_path)
                            <button type="button" 
                                    @click="openPreview('Event Photo — {{ addslashes($a->title) }}', '{{ asset('storage/'.$a->event_photo_path) }}')"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
                                <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                {{ __('View Event Photo') }}
                            </button>
                        @endif

                        @if(!$a->certificate && !$a->event_photo_path)
                            <span class="text-xs text-slate-400 italic">{{ __('No files attached') }}</span>
                        @endif
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="col-start-2 flex flex-wrap items-center gap-2 sm:shrink-0">
                    <form method="POST" action="{{ route('lecturer.achievement-verifications.verify', $a) }}" class="inline">
                        @csrf
                        <button type="submit" class="flex min-h-11 items-center gap-1 rounded-lg bg-emerald-500 px-3 text-xs font-medium text-white transition hover:bg-emerald-600">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            <span>{{ __('Verify') }}</span>
                        </button>
                    </form>
                    <a href="{{ route('lecturer.achievement-verifications.show', $a) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50">
                        {{ __('Details') }}
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div>{{ $pending->links() }}</div>

    @else
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center text-slate-400">
        <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="check-circle" class="w-8 h-8"></i>
        </div>
        <p class="font-bold text-slate-700 text-base">{{ __('All Caught Up!') }}</p>
        <p class="text-sm mt-1">{{ __('No pending self-submitted achievements requiring your review.') }}</p>
        <a href="{{ route('lecturer.achievement-verifications.history') }}" class="inline-flex items-center gap-1.5 text-xs text-violet-600 hover:text-violet-700 font-semibold mt-4">
            <i data-lucide="history" class="w-3.5 h-3.5"></i> {{ __('View Verification History') }}
        </a>
    </div>
    @endif

    <!-- INLINE PREVIEW MODAL -->
    <div x-show="previewOpen" 
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         @keydown.escape.window="previewOpen = false">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="previewOpen = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800" x-text="previewTitle"></h3>
                    <div class="flex items-center gap-2">
                        <a :href="previewUrl" target="_blank" class="text-xs text-violet-600 hover:text-violet-700 font-medium flex items-center gap-1">
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i> {{ __('Open in New Tab') }}
                        </a>
                        <button type="button" @click="previewOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <div class="p-4 sm:p-6 bg-slate-900/5 flex items-center justify-center min-h-[300px] max-h-[75vh] overflow-auto">
                    <template x-if="!isPdf">
                        <img :src="previewUrl" alt="{{ __('Proof Document') }}" class="max-w-full max-h-[70vh] rounded-lg shadow-sm object-contain">
                    </template>
                    <template x-if="isPdf">
                        <iframe :src="previewUrl" class="w-full h-[65vh] rounded-lg border border-slate-200" frameborder="0"></iframe>
                    </template>
                </div>

                <div class="bg-slate-50 px-5 py-3 border-t border-slate-200 flex justify-end">
                    <button type="button" @click="previewOpen = false" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-300 transition">
                        {{ __('Close Preview') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- BATCH VERIFY MODAL -->
    <div x-show="bulkVerifyModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         @keydown.escape.window="bulkVerifyModal = false">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="bulkVerifyModal = false"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-check" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-800">{{ __('Verify Selected Achievements') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('You are verifying') }} <strong class="text-slate-800" x-text="selected.length"></strong> {{ __('achievement(s). They will be forwarded to the Coordinator for final Stage-2 approval and scoring.') }}
                    </p>
                </div>
                <form method="POST" action="{{ route('lecturer.achievement-verifications.bulk-verify') }}">
                    @csrf
                    <template x-for="id in selected" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <div class="mb-4">
                        <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Verification Notes (optional)') }}</label>
                        <textarea name="verification_notes" x-model="bulkNotes" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none resize-none" placeholder="{{ __('e.g. Verified certificate authenticity.') }}"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="bulkVerifyModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">{{ __('Cancel') }}</button>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow">{{ __('Confirm & Verify All') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- BATCH REJECT MODAL -->
    <div x-show="bulkRejectModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         @keydown.escape.window="bulkRejectModal = false">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="bulkRejectModal = false"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-800">{{ __('Reject Selected Achievements') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('You are rejecting') }} <strong class="text-slate-800" x-text="selected.length"></strong> {{ __('achievement(s). Students will be notified and given your reason.') }}
                    </p>
                </div>
                <form method="POST" action="{{ route('lecturer.achievement-verifications.bulk-reject') }}">
                    @csrf
                    <template x-for="id in selected" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <div class="mb-4">
                        <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Rejection Reason') }} <span class="text-red-500">*</span></label>
                        <textarea name="rejection_reason" x-model="bulkReason" required rows="3" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-red-500 outline-none resize-none" placeholder="{{ __('Explain what is missing or incorrect...') }}"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="bulkRejectModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">{{ __('Cancel') }}</button>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-red-500 hover:bg-red-600 rounded-lg shadow">{{ __('Reject Selected') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
