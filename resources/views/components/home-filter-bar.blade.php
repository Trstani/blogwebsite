@props(['categories'])

<div class="mx-auto max-w-7xl px-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

        {{-- Search --}}
        <form method="GET" action="{{ route('explore') }}" class="relative w-full md:max-w-sm">
            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/>
            </svg>
            <input
                type="search"
                name="search"
                placeholder="Search stories..."
                aria-label="Search stories"
                class="w-full rounded-full border border-zinc-200 bg-zinc-50 py-2.5 pl-11 pr-4 text-sm text-zinc-700 outline-none transition-colors placeholder:text-zinc-400 focus:border-cyan-400 focus:bg-white"
            />
        </form>

        {{-- Category chips --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('explore') }}"
               class="rounded-full bg-cyan-400 px-4 py-1.5 text-sm font-medium text-black">All</a>

            @foreach($categories as $cat)
                <a href="{{ route('explore', ['category' => $cat->slug]) }}"
                   class="rounded-full border border-zinc-200 px-4 py-1.5 text-sm font-medium text-zinc-500 transition-colors hover:border-cyan-400 hover:text-cyan-600">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

    </div>
</div>
