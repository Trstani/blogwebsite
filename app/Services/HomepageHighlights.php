<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Data otomatis untuk bagian highlight di homepage:
 * Editor's Pick, Collections, dan Writer of the Week.
 * Hasil di-cache 1 jam supaya query tidak jalan di setiap request.
 */
class HomepageHighlights
{
    private const TTL = 3600;

    /**
     * Artikel dengan skor (views + 5 x diskusi) tertinggi dalam 7 hari terakhir.
     * Fallback: views tertinggi sepanjang waktu.
     */
    public function editorsPick(?int $excludeId = null): ?Article
    {
        $id = Cache::remember('home.editors_pick_id.' . ($excludeId ?? 0), self::TTL, function () use ($excludeId) {
            $base = fn () => Article::query()
                ->where('status', 'published')
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->withCount(['comments as discussion_count' => fn ($q) => $q->whereNull('parent_id')]);

            $recent = $base()
                ->where('published_at', '>=', now()->subDays(7))
                ->orderByRaw('(views + 5 * (select count(*) from comments where comments.article_id = articles.id and comments.parent_id is null)) desc')
                ->first();

            return ($recent ?? $base()->orderByDesc('views')->first())?->id;
        });

        return $id ? Article::with('category', 'author')->where('status', 'published')->find($id) : null;
    }

    /**
     * 3 tag teratas berdasarkan jumlah artikel published.
     */
    public function collections(int $limit = 3)
    {
        // Cache hanya array biasa: Laravel 13 menolak unserialize objek (cache.serializable_classes).
        $rows = Cache::remember('home.collections.' . $limit, self::TTL, function () use ($limit) {
            return Tag::whereHas('articles', fn ($q) => $q->where('status', 'published'))
                ->withCount(['articles' => fn ($q) => $q->where('status', 'published')])
                ->orderByDesc('articles_count')
                ->take($limit)
                ->get(['id', 'name', 'slug'])
                ->map(fn ($t) => [
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'count' => $t->articles_count,
                ])
                ->all();
        });

        return collect($rows)->map(fn ($r) => (object) $r);
    }

    /**
     * Penulis dengan artikel published terbanyak dalam 7 hari terakhir.
     * Fallback: 30 hari, lalu sepanjang waktu.
     */
    public function writerOfTheWeek(): ?object
    {
        $data = Cache::remember('home.writer_of_the_week', self::TTL, function () {
            foreach ([7, 30, null] as $days) {
                $row = Article::query()
                    ->where('status', 'published')
                    ->when($days, fn ($q) => $q->where('published_at', '>=', now()->subDays($days)))
                    ->selectRaw('author_id, count(*) as total')
                    ->groupBy('author_id')
                    ->orderByDesc('total')
                    ->orderBy('author_id')
                    ->first();

                if ($row) {
                    $latest = Article::where('status', 'published')
                        ->where('author_id', $row->author_id)
                        ->latest('published_at')
                        ->first(['title', 'slug']);

                    return [
                        'author_id' => $row->author_id,
                        'month_count' => Article::where('status', 'published')
                            ->where('author_id', $row->author_id)
                            ->where('published_at', '>=', now()->subDays(30))
                            ->count(),
                        'latest_title' => $latest?->title,
                        'latest_slug' => $latest?->slug,
                    ];
                }
            }

            return null;
        });

        if (! $data) {
            return null;
        }

        $user = User::find($data['author_id']);

        return $user ? (object) array_merge($data, ['user' => $user]) : null;
    }
}
