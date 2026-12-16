<?php

namespace App\Http\Controllers;

use App\Mail\SubscriptionConfirmation;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SubscriberController extends Controller
{
    /**
     * Simpan email dan kirim email konfirmasi (double opt-in).
     * Respons selalu netral agar tidak membocorkan email yang sudah terdaftar.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'max:255',
                'email:rfc',
                // `email:rfc` menganggap "a@b" valid. Wajib ada titik di domain dan TLD minimal 2 karakter
                // supaya email konfirmasi tidak diantrekan ke alamat yang pasti tidak bisa dikirimi.
                'regex:/^[^@\s]+@([\p{L}\p{N}-]+\.)+[\p{L}\p{N}-]{2,}$/u',
            ],
        ], [
            'email.regex' => 'The email field must be a valid email address.',
        ]);

        $email = strtolower(trim($validated['email']));
        $subscriber = Subscriber::where('email', $email)->first();

        if (! $subscriber) {
            $subscriber = Subscriber::create([
                'email' => $email,
                'token' => Subscriber::newToken(),
            ]);
        } elseif ($subscriber->unsubscribed_at) {
            // Daftar ulang setelah berhenti: wajib konfirmasi lagi.
            $subscriber->update([
                'unsubscribed_at' => null,
                'confirmed_at' => null,
            ]);
        }

        if (! $subscriber->isActive()) {
            Mail::to($subscriber->email)->send(new SubscriptionConfirmation($subscriber));
        }

        return response()->json([
            'success' => true,
            'message' => 'Check your inbox to confirm your subscription.',
        ]);
    }

    public function confirm(string $token)
    {
        $subscriber = Subscriber::where('token', $token)->firstOrFail();

        if (! $subscriber->confirmed_at || $subscriber->unsubscribed_at) {
            $subscriber->update(['confirmed_at' => now(), 'unsubscribed_at' => null]);
        }

        return view('MainPage.subscribe-status', [
            'title' => 'Subscription confirmed',
            'message' => 'Thank you! You will now receive the Create Eve weekly digest.',
        ]);
    }

    public function unsubscribe(string $token)
    {
        $subscriber = Subscriber::where('token', $token)->firstOrFail();

        if (! $subscriber->unsubscribed_at) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }

        return view('MainPage.subscribe-status', [
            'title' => 'You have been unsubscribed',
            'message' => 'You will no longer receive the weekly digest. You can subscribe again anytime.',
        ]);
    }
}
