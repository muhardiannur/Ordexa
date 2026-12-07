<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** T-16: tautan konfirmasi ke email BARU; email masuk baru berlaku setelah tautan dibuka. */
class NewEmailVerificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    // Tautan sudah bertanda tangan dan berbatas waktu saat dibuat di controller.
    public function __construct(
        public string $ownerName,
        public string $newEmail,
        public string $url,
        public int $expiresInMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Konfirmasi email masuk Ordexa');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.new-email-verification');
    }
}
