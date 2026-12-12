<?php

namespace App\Notifications;

use App\Mail\SubscriptionReminderMail;
use App\Support\Format;
use Illuminate\Support\Carbon;

/**
 * T-15 dan email: langganan akan berakhir (7 hari sebelumnya, KT-12) dan saat masuk Masa Tenggang,
 * atau saat masa coba berakhir.
 * Tujuan: T-13. Kunci mencegah pengingat yang sama terkirim dua kali untuk satu langganan.
 */
class SubscriptionReminderNotification extends NotifikasiDasbor
{
    public const JENIS = 'pengingat_langganan';

    public const AKAN_BERAKHIR = 'akan_berakhir';

    public const MASA_TENGGANG = 'masa_tenggang';

    // Khusus masa coba, yang tidak punya masa tenggang.
    public const COBA_BERAKHIR = 'coba_berakhir';

    public function __construct(
        private readonly string $tahap,
        private readonly int $idLangganan,
        private readonly Carbon $tanggalBerakhir,
        private readonly Carbon $akhirTenggang,
        private readonly ?string $namaPaket = null,
        private readonly bool $masaCoba = false,
    ) {}

    // Kunci satu pengingat: langganan dan tahapnya.
    public static function kunci(int $idLangganan, string $tahap): string
    {
        return "langganan-{$idLangganan}-{$tahap}";
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): SubscriptionReminderMail
    {
        return (new SubscriptionReminderMail(
            (string) $notifiable->nama,
            $this->tahap,
            Format::tanggal($this->tanggalBerakhir),
            Format::tanggal($this->akhirTenggang),
            rtrim((string) config('app.url'), '/').route('subscription.index', absolute: false),
            $this->masaCoba,
        ))->to($notifiable->email);
    }

    protected function isi(): array
    {
        $tenggang = $this->tahap === self::MASA_TENGGANG;

        // Teks mengikuti frame Figma (Notif/Langganan): "Paket X berakhir tanggal".
        $paket = $this->masaCoba ? 'Masa coba gratis' : ($this->namaPaket ? "Paket {$this->namaPaket}" : 'Langgananmu');
        // Masa coba tidak diperpanjang, melainkan dilanjutkan dengan memilih paket. teks sendiri: tidak ada di Figma
        $ajakan = $this->masaCoba ? 'Pilih paket' : 'Perpanjang';

        return [
            'judul' => match (true) {
                $tenggang => "{$paket} masuk Masa Tenggang sampai ".Format::tanggal($this->akhirTenggang),
                $this->tahap === self::COBA_BERAKHIR => 'Masa coba gratis sudah berakhir',
                default => "{$paket} berakhir ".Format::tanggal($this->tanggalBerakhir),
            },
            'keterangan' => match (true) {
                $tenggang => $ajakan.' supaya akses dasbor tidak dibatasi',
                $this->tahap === self::COBA_BERAKHIR => 'Pilih paket untuk memakai Ordexa lagi',
                default => $ajakan.' supaya pemesanan tetap aktif',
            },
            'url' => route('subscription.index', absolute: false),
            'kunci' => self::kunci($this->idLangganan, $this->tahap),
        ];
    }
}
