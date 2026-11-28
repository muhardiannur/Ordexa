<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\LogRecord;
use Throwable;

/**
 * Jaring pengaman log: menyamarkan kredensial, token, dan header Authorization di pesan dan
 * konteks semua channel (docs/data-dan-status.md 1.1). Ini lapisan tambahan, bukan izin
 * mencatat rahasia; PawoonClient dan MidtransClient tetap menyaring sebelum mencatat.
 */
final class SaringRahasia
{
    private const SAMARAN = '[disamarkan]';

    /** Nama kunci yang nilainya tidak boleh tercatat. */
    private const KUNCI = '/authorization|secret|token|password|kata_sandi|client_id|application_id|server_key|api_key|signature_key|cookie/i';

    public function __invoke(Logger $logger): void
    {
        $logger->getLogger()->pushProcessor(fn (LogRecord $record): LogRecord => $record->with(
            message: $this->teks($record->message),
            context: $this->saring($record->context),
            extra: $this->saring($record->extra),
        ));
    }

    private function saring(mixed $nilai, int $kedalaman = 0): mixed
    {
        if ($kedalaman > 8) {
            return self::SAMARAN;
        }

        if (is_array($nilai)) {
            $bersih = [];
            foreach ($nilai as $kunci => $isi) {
                $bersih[$kunci] = is_string($kunci) && preg_match(self::KUNCI, $kunci)
                    ? self::SAMARAN
                    : $this->saring($isi, $kedalaman + 1);
            }

            return $bersih;
        }

        // Jejak exception bisa memuat argumen berisi rahasia: simpan ringkasannya saja.
        if ($nilai instanceof Throwable) {
            return [
                'kelas' => $nilai::class,
                'pesan' => $this->teks($nilai->getMessage()),
                'lokasi' => $nilai->getFile().':'.$nilai->getLine(),
                'jejak' => $this->teks(collect(explode("\n", $nilai->getTraceAsString()))->take(20)->implode("\n")),
            ];
        }

        if (is_object($nilai)) {
            return method_exists($nilai, 'toArray') ? $this->saring($nilai->toArray(), $kedalaman + 1) : $nilai::class;
        }

        return is_string($nilai) ? $this->teks($nilai) : $nilai;
    }

    /** Dipakai juga di luar log, mis. pesan galat yang ditampilkan di terminal. */
    public function teks(string $teks): string
    {
        $pola = [
            '/\b(Bearer|Basic)\s+[A-Za-z0-9._~+\/=-]{8,}/i' => '$1 '.self::SAMARAN,
            '/\b(SB-)?Mid-(server|client)-[A-Za-z0-9_-]+/' => self::SAMARAN,
            '/(["\']?(?:client_secret|client_id|access_token|secret_key|application_id|password|signature_key)["\']?\s*[:=]\s*["\']?)[^"\'&\s,}]+/i' => '$1'.self::SAMARAN,
        ];

        // Nilai kunci platform persis, apa pun bentuk pesannya.
        foreach (['midtrans.server_key', 'midtrans.client_key', 'app.key', 'database.connections.mariadb.password', 'mail.mailers.smtp.password'] as $kunci) {
            $rahasia = (string) config($kunci);
            if (strlen($rahasia) >= 6) {
                $teks = str_replace($rahasia, self::SAMARAN, $teks);
            }
        }

        return preg_replace(array_keys($pola), array_values($pola), $teks) ?? self::SAMARAN;
    }
}
