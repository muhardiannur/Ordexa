<?php

namespace App\Console\Commands;

use App\Logging\SaringRahasia;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/** Memeriksa konfigurasi email dengan mengirim satu pesan percobaan. */
class UjiEmail extends Command
{
    protected $signature = 'ordexa:uji-email {tujuan : Alamat email penerima}';

    protected $description = 'Kirim email percobaan memakai konfigurasi MAIL_* saat ini';

    public function handle(): int
    {
        $tujuan = (string) $this->argument('tujuan');

        if (Validator::make(['email' => $tujuan], ['email' => 'required|email'])->fails()) {
            $this->error('Alamat email tujuan tidak valid.');

            return self::INVALID;
        }

        $mailer = (string) config('mail.default');
        $this->line('Mailer   : '.$mailer);
        if ($mailer === 'smtp') {
            $this->line('Server   : '.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port'));
            $this->line('Pengguna : '.(config('mail.mailers.smtp.username') ?: '(tanpa autentikasi)'));
        }
        $this->line('Pengirim : '.config('mail.from.name').' <'.config('mail.from.address').'>');

        try {
            Mail::raw(
                'Email percobaan dari Ordexa. Bila pesan ini sampai, pengaturan email sudah benar.',
                fn (Message $pesan) => $pesan->to($tujuan)->subject('Uji email Ordexa'),
            );
        } catch (Throwable $e) {
            // Pesan server bisa memuat kredensial: disaring sebelum ditampilkan.
            $this->error('Gagal mengirim: '.app(SaringRahasia::class)->teks($e->getMessage()));

            return self::FAILURE;
        }

        $this->info($mailer === 'log'
            ? 'Mailer "log": email TIDAK dikirim, hanya dicatat di storage/logs. Isi MAIL_MAILER=smtp untuk mengirim.'
            : 'Terkirim ke server email. Periksa kotak masuk (dan folder spam) '.$tujuan.'.');

        return self::SUCCESS;
    }
}
