<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tautan akses riwayat transaksi (C-12, RIW-4). */
class HistoryAccessMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public string $businessName, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Tautan akses riwayat transaksi {$this->businessName}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.history-access');
    }
}
