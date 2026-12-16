<x-layouts.app :title="$title">
    <section class="mx-auto max-w-xl px-6 py-24 text-center">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900">{{ $title }}</h1>
        <p class="mt-4 text-zinc-500">{{ $message }}</p>
        <a href="{{ route('home') }}"
           class="mt-8 inline-flex items-center gap-2 rounded-full bg-zinc-900 px-5 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-cyan-400 hover:text-black">
            Back to home →
        </a>
    </section>
</x-layouts.app>
