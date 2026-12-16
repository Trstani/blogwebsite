@props(['collections'])

@if($collections->isNotEmpty())
<div class="mx-auto max-w-7xl px-6">
    <div class="mb-4 flex items-center gap-3">
        <span class="h-px w-8 bg-cyan-400"></span>
        <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-cyan-500">Collections</span>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach($collections as $c)
            <a href="{{ route('explore', ['tag' => $c->slug]) }}"
               class="group flex items-center justify-between rounded-xl border border-zinc-200 bg-white px-4 py-3 transition-colors hover:border-cyan-400/60">
                <div class="border-l-4 border-cyan-400 pl-3">
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-cyan-500">Collection</span>
                    <span class="block text-lg font-semibold text-zinc-900">{{ $c->name }}</span>
                    <span class="block text-xs text-zinc-500">{{ $c->count }} {{ \Illuminate\Support\Str::plural('story', $c->count) }}</span>
                </div>
                <span class="text-zinc-400 transition-transform group-hover:translate-x-1">→</span>
            </a>
        @endforeach
    </div>
</div>
@endif
