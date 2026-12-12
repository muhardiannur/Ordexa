<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Format tampilan, satu tempat untuk semua view. Tidak ada format manual di Blade.
 */
final class Format
{
    /** Rp22.000 */
    public static function rupiah(int|float|string $jumlah): string
    {
        $bulat = (int) round((float) $jumlah);

        return ($bulat < 0 ? '-' : '').'Rp'.number_format(abs($bulat), 0, ',', '.');
    }

    /** Rp500 rb, Rp1,5 jt (label sumbu grafik) */
    public static function rupiahRingkas(int|float $jumlah): string
    {
        foreach ([1_000_000_000 => 'M', 1_000_000 => 'jt', 1_000 => 'rb'] as $batas => $satuan) {
            if (abs($jumlah) >= $batas) {
                $nilai = rtrim(rtrim(number_format($jumlah / $batas, 2, ',', '.'), '0'), ',');

                return "Rp{$nilai} {$satuan}";
            }
        }

        return $jumlah == 0 ? '0' : self::rupiah($jumlah);
    }

    /** 1.240 */
    public static function angka(int|float|string $jumlah): string
    {
        return number_format((float) $jumlah, 0, ',', '.');
    }

    /** 10.42 */
    public static function jam(DateTimeInterface|string $waktu): string
    {
        return self::waktu($waktu)->format('H.i');
    }

    /** Baru saja, 5 menit lalu, 2 jam lalu, 3 hari lalu (dihitung saat halaman dibuat). */
    public static function selisihLalu(DateTimeInterface|string $waktu): string
    {
        $menit = (int) max(0, self::waktu($waktu)->diffInMinutes(now(), false));

        return match (true) {
            $menit < 1 => 'Baru saja',
            $menit < 60 => "{$menit} menit lalu",
            $menit < 1440 => intdiv($menit, 60).' jam lalu',
            default => intdiv($menit, 1440).' hari lalu',
        };
    }

    /** 6 Nov 2026 */
    public static function tanggal(DateTimeInterface|string $waktu): string
    {
        return self::waktu($waktu)->locale('id')->translatedFormat('j M Y');
    }

    /** 1 - 30 Nov 2026, 6 Nov - 5 Des 2026, 5 Des 2026 - 4 Jan 2027 */
    public static function periode(DateTimeInterface|string $mulai, DateTimeInterface|string $selesai): string
    {
        $awal = self::waktu($mulai);
        $akhir = self::waktu($selesai);

        $pola = match (true) {
            $awal->format('Y-m') === $akhir->format('Y-m') => 'j',
            $awal->year === $akhir->year => 'j M',
            default => 'j M Y',
        };

        return $awal->locale('id')->translatedFormat($pola).' - '.self::tanggal($akhir);
    }

    /** Hitung mundur pembayaran: 14:52 (menit boleh lebih dari 59). */
    public static function hitungMundur(int $detik): string
    {
        $detik = max(0, $detik);

        return sprintf('%02d:%02d', intdiv($detik, 60), $detik % 60);
    }

    /** Nilai ditampilkan dalam zona waktu aplikasi (config app.timezone). */
    private static function waktu(DateTimeInterface|string $waktu): Carbon
    {
        $zona = config('app.timezone');

        $carbon = $waktu instanceof DateTimeInterface
            ? Carbon::instance($waktu)
            : Carbon::parse($waktu, $zona);

        return $carbon->setTimezone($zona);
    }
}
