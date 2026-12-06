<div class="flex flex-wrap gap-1 text-xs">
    @forelse ($tags ?? [] as $tag)
        <span class="max-w-full break-words rounded-md bg-violet-50 px-2 py-1 text-violet-700">{{ $tag }}</span>
    @empty
        <span class="text-slate-500">—</span>
    @endforelse
</div>
