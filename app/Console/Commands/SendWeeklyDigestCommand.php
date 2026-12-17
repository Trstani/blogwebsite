<?php

namespace App\Console\Commands;

use App\Mail\WeeklyDigest;
use App\Models\Subscriber;
use App\Services\WeeklyDigest as DigestBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class SendWeeklyDigestCommand extends Command
{
    protected $signature = 'digest:send-weekly
                            {--dry-run : Tampilkan artikel dan jumlah penerima tanpa mengirim apa pun}
                            {--force : Kirim juga ke pelanggan yang sudah menerima digest minggu ini}
                            {--delay=2 : Jeda (detik) antar email agar tidak melewati batas kirim hosting}
                            {--to= : Kirim satu email uji ke alamat ini saja (tanpa mengantre ke pelanggan lain dan tanpa menandai last_digest_at)}';

    protected $description = 'Queue the weekly digest email for all active subscribers';

    public function handle(DigestBuilder $digest): int
    {
        $to = $this->option('to');

        if ($to !== null && $to !== '') {
            $validator = Validator::make(['email' => $to], ['email' => ['required', 'email:rfc', 'max:255']]);

            if ($validator->fails()) {
                $this->error("Invalid email address for --to: {$to}");

                return self::FAILURE;
            }
        }

        $articles = $digest->articles();

        if ($articles->isEmpty()) {
            $this->info('No articles were published in the last ' . DigestBuilder::WINDOW_DAYS . ' days. Digest skipped.');

            return self::SUCCESS;
        }

        if ($to !== null && $to !== '') {
            return $this->sendTest(strtolower(trim($to)), $articles);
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

    /**
     * Mengirim satu email uji langsung (sinkron, supaya kegagalan SMTP terlihat di terminal).
     * Tidak mengantre ke pelanggan lain, tidak mengubah last_digest_at, dan tidak membuat pelanggan baru.
     */
    private function sendTest(string $email, $articles): int
    {
        $subscriber = Subscriber::where('email', $email)->first();
        $isSubscriber = $subscriber !== null;

        // Bukan pelanggan: pakai objek sementara (tidak disimpan); tautan unsubscribe-nya tidak akan berfungsi.
        $subscriber ??= new Subscriber(['email' => $email, 'token' => Subscriber::newToken()]);

        if ($this->option('dry-run')) {
            $this->info("Dry run: a test digest with {$articles->count()} article(s) would be sent to {$email}.");

            return self::SUCCESS;
        }

        Mail::to($email)->sendNow(new WeeklyDigest($subscriber, $articles));

        $this->info("Test digest sent to {$email} with {$articles->count()} article(s). No subscriber was marked.");

        if (! $isSubscriber) {
            $this->warn('This address is not a subscriber, so its unsubscribe link will not work.');
        }

        return self::SUCCESS;
    }
}
