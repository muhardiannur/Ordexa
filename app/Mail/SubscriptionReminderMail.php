<?php

namespace App\Mail;

use App\Notifications\SubscriptionReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** AKN-6: pengingat langganan akan berakhir atau sudah masuk Masa Tenggang, dengan tombol ke T-13. */
class SubscriptionReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    // Tanggal sudah berupa teks ("30 Nov 2026"); url memakai APP_URL, bukan header Host.
    public function __construct(
        public string $ownerName,
        public string $tahap,
        public string $berakhir,
        public string $akhirTenggang,
        public string $url,
        public bool $masaCoba = false,
    ) {}

    public function envelope(): Envelope
    {
        // teks sendiri: tidak ada di Figma
        $apa = $this->masaCoba ? 'Masa coba' : 'Langganan';

        return new Envelope(subject: match ($this->tahap) {
            SubscriptionReminderNotification::MASA_TENGGANG => $apa.' Ordexa kamu masuk Masa Tenggang',
            SubscriptionReminderNotification::COBA_BERAKHIR => $apa.' Ordexa kamu sudah berakhir',
            default => $apa.' Ordexa kamu akan berakhir',
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.subscription-reminder');
    }
}
