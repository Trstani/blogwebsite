@props(['writer' => null])

@if($writer)
@php
    $user = $writer->user;
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
@endphp

<div class="mx-auto max-w-7xl px-6">
    <div class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-4 md:flex-row md:items-center md:justify-between">

        <div class="flex items-center gap-4">
            @if($user->avatar)
                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="h-14 w-14 shrink-0 rounded-full object-cover">
            @else
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-cyan-300 text-lg font-semibold text-zinc-900">
                    {{ $initials }}
                </div>
            @endif

            <div>
                <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-cyan-500">Writer of the Week</span>
                <span class="block text-xl font-semibold text-zinc-900">{{ $user->name }}</span>
                <span class="block text-xs text-zinc-500">
                    {{ $writer->month_count }} {{ \Illuminate\Support\Str::plural('story', $writer->month_count) }} this month
                </span>
            </div>
        </div>

        @if($writer->latest_title)
            <a href="{{ route('article.read', $writer->latest_slug) }}"
               class="min-w-0 truncate text-sm text-zinc-500 hover:text-cyan-600 md:max-w-md">
                Latest: {{ $writer->latest_title }}
            </a>
        @endif

        <a href="{{ route('profile', $user->slug) }}"
           class="inline-flex shrink-0 items-center justify-center rounded-full border border-zinc-900 px-5 py-2 text-sm font-medium text-zinc-900 transition-colors hover:bg-zinc-900 hover:text-white">
            View profile
        </a>
    </div>
</div>
@endif
