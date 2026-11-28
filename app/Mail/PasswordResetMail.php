<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use SensitiveParameter;

/**
 * Email tautan reset (AKN-5). Lewat antrean supaya P-05 tidak menunggu server email;
 * isi antrean dienkripsi karena memuat token.
 */
class PasswordResetMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(#[SensitiveParameter] public string $url, public int $expiresInMinutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Atur ulang kata sandi Ordexa');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.password-reset');
    }
}
