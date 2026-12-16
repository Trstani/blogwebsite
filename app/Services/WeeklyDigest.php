<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Menentukan isi dan penerima digest mingguan.
 */
class WeeklyDigest
{
    /** Hanya artikel yang terbit dalam rentang ini yang dimasukkan. */
    public const WINDOW_DAYS = 7;

    /** Jumlah maksimum artikel dalam satu email. */
    public const MAX_ARTICLES = 5;

    /** Pelanggan yang sudah menerima digest dalam rentang ini dilewati (kecuali --force). */
    public const MIN_DAYS_BETWEEN = 6;

    /**
     * Artikel published dalam 7 hari terakhir, yang paling banyak dibaca lebih dulu.
     *
     * @return Collection<int, Article>
     */
    public function articles(): Collection
    {
        return Article::query()
            ->where('status', 'published')
            ->where('published_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->with('category', 'author')
            ->orderByDesc('views')
            ->orderByDesc('published_at')
            ->take(self::MAX_ARTICLES)
            ->get();
    }

    /**
     * Pelanggan aktif yang belum menerima digest minggu ini.
     *
     * @return Builder<Subscriber>
     */
    public function recipients(bool $force = false): Builder
    {
        return Subscriber::query()
            ->active()
            ->when(! $force, fn (Builder $q) => $q->where(function (Builder $w) {
                $w->whereNull('last_digest_at')
                    ->orWhere('last_digest_at', '<=', now()->subDays(self::MIN_DAYS_BETWEEN));
            }))
            ->orderBy('id');
    }
}
