<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Email aktivasi akun (AKN-1), diantrekan setelah pembayaran pertama lunas. */
class ActivationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public string $ownerName,
        public string $businessName,
        public string $email,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Akun Ordexa kamu sudah aktif');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.activation');
    }
}
