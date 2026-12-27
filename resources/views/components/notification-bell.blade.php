@props(['href', 'count' => 0])

<a href="{{ $href }}"
   class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition tap-highlight-transparent focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600"
   title="{{ __('Notifications') }}" aria-label="{{ __('Notifications') }}">
    <i data-lucide="bell" class="w-5 h-5" aria-hidden="true"></i>
    @if($count > 0)
    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm animate-pulse">
        {{ $count }}
    </span>
    @endif
</a>
