<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** T-16: pemberitahuan bahwa kata sandi diganti, dengan jalan pintas ke Lupa Sandi bila bukan pemiliknya. */
class PasswordChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    // resetUrl memakai APP_URL, bukan header Host dari permintaan.
    public function __construct(
        public string $ownerName,
        public string $changedAt,
        public string $resetUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kata sandi Ordexa kamu diganti');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.password-changed');
    }
}
