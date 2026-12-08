<?php

namespace App\Mail;

use App\Services\Report\ReceiptPdf;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Struk digital pesanan (PAY-6). Dikirim dari job ResendDigitalReceipt, yang mengurus ulangannya. */
class ReceiptMail extends Mailable
{
    /**
     * @param  array<string, mixed>  $struk  hasil App\Support\StrukPesanan::data
     * @param  string  $url  alamat C-09
     */
    public function __construct(public array $struk, public string $url) {}

    // Teks sendiri: tidak ada di Figma.
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Struk pesanan {$this->struk['kode_pesanan']} di {$this->struk['nama_usaha']}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.receipt');
    }

    // Struk diunduh pelanggan dari lampiran ini.
    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => (new ReceiptPdf)->struk($this->struk), "struk-{$this->struk['kode_pesanan']}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
