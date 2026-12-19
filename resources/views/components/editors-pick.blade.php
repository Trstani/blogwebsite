@props(['article' => null])

@if($article)
<div class="mx-auto mt-4 max-w-7xl px-6">
    <a href="{{ route('article.read', $article->slug) }}"
       class="group flex items-center gap-4 rounded-xl border border-zinc-200 bg-zinc-50 p-3 transition-colors hover:border-cyan-400/60">

        @if($article->cover_image)
            <img src="{{ imageUrl($article->cover_image) }}"
                 alt="{{ $article->title }}"
                 loading="lazy"
                 class="hidden h-14 w-24 shrink-0 rounded-lg object-cover sm:block"
                 style="object-position: {{ coverObjectPosition($article) }};"
                 onerror="this.style.display='none'">
        @endif

        <div class="min-w-0 flex-1">
            <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-cyan-500">Editor's Pick</span>
            <h3 class="truncate text-base font-semibold text-zinc-900 sm:text-lg">{{ $article->title }}</h3>
            @if($article->description)
                <p class="hidden truncate text-sm text-zinc-500 sm:block">{{ $article->description }}</p>
            @endif
        </div>

        <span class="hidden shrink-0 items-center gap-2 rounded-full bg-zinc-900 px-5 py-2.5 text-sm font-medium text-white transition-colors group-hover:bg-cyan-400 group-hover:text-black sm:inline-flex">
            Read story <span>→</span>
        </span>
    </a>
</div>
@endif
