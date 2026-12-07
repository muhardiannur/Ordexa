<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** T-16: pemberitahuan ke email lama bahwa email masuk sudah diganti, supaya pemilik tahu bila bukan dia yang mengganti. */
class AccountEmailChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    // Waktu ganti dicatat saat diantrekan, bukan saat email terkirim.
    public function __construct(
        public string $ownerName,
        public string $oldEmail,
        public string $newEmail,
        public string $changedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Email masuk Ordexa kamu diganti');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.account-email-changed');
    }
}
