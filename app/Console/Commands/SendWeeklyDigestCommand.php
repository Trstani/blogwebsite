<?php

namespace App\Console\Commands;

use App\Mail\WeeklyDigest;
use App\Models\Subscriber;
use App\Services\WeeklyDigest as DigestBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendWeeklyDigestCommand extends Command
{
    protected $signature = 'digest:send-weekly
                            {--dry-run : Tampilkan artikel dan jumlah penerima tanpa mengirim apa pun}
                            {--force : Kirim juga ke pelanggan yang sudah menerima digest minggu ini}
                            {--delay=2 : Jeda (detik) antar email agar tidak melewati batas kirim hosting}';

    protected $description = 'Queue the weekly digest email for all active subscribers';

    public function handle(DigestBuilder $digest): int
    {
        $articles = $digest->articles();

        if ($articles->isEmpty()) {
            $this->info('No articles were published in the last ' . DigestBuilder::WINDOW_DAYS . ' days. Digest skipped.');

            return self::SUCCESS;
        }

        $recipients = $digest->recipients((bool) $this->option('force'));
        $total = (clone $recipients)->count();

        if ($this->option('dry-run')) {
            $this->info("Dry run: {$total} recipient(s) would receive the digest with these articles:");
            foreach ($articles as $article) {
                $this->line(" - {$article->title} ({$article->views} views)");
            }

            return self::SUCCESS;
        }

        $delay = max(0, (int) $this->option('delay'));
        $queued = 0;

        $recipients->chunkById(200, function ($chunk) use ($articles, $delay, &$queued) {
            /** @var Subscriber $subscriber */
            foreach ($chunk as $subscriber) {
                Mail::to($subscriber->email)->later(
                    now()->addSeconds($queued * $delay),
                    new WeeklyDigest($subscriber, $articles)
                );

                // Ditandai saat diantrekan: jalan ulang di minggu yang sama tidak mengirim ganda.
                $subscriber->forceFill(['last_digest_at' => now()])->save();
                $queued++;
            }
        });

        $this->info("Weekly digest queued for {$queued} subscriber(s) with {$articles->count()} article(s).");

        return self::SUCCESS;
    }
}
