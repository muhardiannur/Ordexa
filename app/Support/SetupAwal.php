<?php

namespace App\Support;

use App\Enums\PosConnectionStatus;
use App\Models\Menu;
use App\Models\PosIntegration;
use App\Models\Table;
use App\Models\Tenant;
use Illuminate\Http\Request;

/**
 * P-06: status lima langkah setup dan header setup B-01/B-02 di halaman tiap langkah. Butuh tenant aktif.
 * Status dihitung tiap request sampai setup tuntas, lalu dikunci di tenants.setup_selesai_pada
 * (KT-101). Kriteria tiap langkah: onboarding-profil 3.1. TBD: KT-30.
 *
 * Header tampil selama setup belum tuntas, dari mana pun halamannya dibuka. Parameter URL ?setup=n
 * masih dibawa saat form di halaman itu dikirim (lihat tujuan()).
 */
final class SetupAwal
{
    public const PARAMETER = 'setup';

    /** nomor => [judul, keterangan, label tombol, nama rute]. */
    public const LANGKAH = [
        1 => ['Lengkapi profil usaha', 'Nama, logo, alamat, dan jam operasional yang tampil di halaman pemesanan.', 'Lengkapi', 'profile.edit'],
        2 => ['Hubungkan POS Kasir', 'Masukkan Application ID dan Secret Key Pawoon, lalu pilih outlet.', 'Hubungkan', 'pos.index'],
        3 => ['Tambah menu beserta kategorinya', 'Impor produk dari Pawoon atau tambah menu sendiri.', 'Tambah Menu', 'menu.index'],
        4 => ['Petakan menu ke produk POS', 'Menu hasil impor otomatis terhubung. Petakan menu yang kamu tambah sendiri.', 'Petakan', 'pos.mapping'],
        5 => ['Atur meja dan unduh kode QR', 'Buat daftar meja, lalu cetak QR untuk ditempel di setiap meja.', 'Atur Meja', 'tables.index'],
    ];

    /** nomor => nama pendek di deretan langkah header. */
    private const NAMA_PENDEK = [1 => 'Profil Usaha', 2 => 'POS Kasir', 3 => 'Menu', 4 => 'Pemetaan', 5 => 'Meja & QR'];

    // Status selesai atau belum untuk kelima langkah.
    /** @return array<int, bool> */
    public static function status(Tenant $tenant): array
    {
        $pos = PosIntegration::query()->first();
        $adaMenu = Menu::query()->exists();

        return [
            1 => $tenant->profilLengkap(),
            2 => $pos?->status_koneksi === PosConnectionStatus::Terhubung && $pos->pengaturanLengkap(),
            3 => $adaMenu,
            4 => $adaMenu && ! Menu::query()->belumTerpetakan()->exists(),
            5 => Table::query()->exists(),
        ];
    }

    // Catat waktu setup tuntas saat kelima langkah pertama kali selesai; hanya sekali.
    /** @param  array<int, bool>  $status */
    public static function catatBilaTuntas(Tenant $tenant, array $status): bool
    {
        if ($tenant->setup_selesai_pada !== null || in_array(false, $status, true)) {
            return false;
        }

        $waktu = now();
        Tenant::query()->whereKey($tenant->getKey())->whereNull('setup_selesai_pada')->update(['setup_selesai_pada' => $waktu]);
        $tenant->forceFill(['setup_selesai_pada' => $waktu])->syncOriginalAttribute('setup_selesai_pada');

        return true;
    }

    // Alamat halaman sebuah langkah, lengkap dengan penanda datang dari panduan.
    public static function alamat(int $langkah): string
    {
        return route(self::LANGKAH[$langkah][3], [self::PARAMETER => $langkah]);
    }

    // Parameter yang perlu dibawa saat berpindah di dalam alur setup (kosong bila bukan dari panduan).
    /** @return array<string, int> */
    public static function parameter(Request $request): array
    {
        $langkah = self::langkahDari($request);

        return $langkah === null ? [] : [self::PARAMETER => $langkah];
    }

    // Rute tujuan sesudah form dikirim, tetap membawa penanda setup.
    /** @param  array<string, mixed>  $isi */
    public static function tujuan(Request $request, string $rute, array $isi = []): string
    {
        return route($rute, $isi + self::parameter($request));
    }

    /**
     * Header setup untuk halaman sebuah langkah: B-01 selama langkah itu belum selesai, B-02 sesudahnya.
     *
     * @param  list<int>  $milikHalaman  langkah yang dilayani halaman ini
     * @param  bool  $baruImpor  true sesaat sesudah impor menu berhasil
     * @return array<string, mixed>|null
     */
    public static function banner(Request $request, array $milikHalaman, bool $baruImpor = false): ?array
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        if ($tenant->setup_selesai_pada !== null) {
            return null;
        }

        $status = self::status($tenant);
        $baruTuntas = self::catatBilaTuntas($tenant, $status);
        // Langkah halaman ini: yang disebut di URL bila memang milik halaman, selain itu miliknya yang pertama.
        $diminta = self::langkahDari($request);
        $langkah = in_array($diminta, $milikHalaman, true) ? $diminta : $milikHalaman[0];

        $dasar = ['jenis' => 'setup', 'step' => $langkah, 'guideHref' => route('dashboard'), 'steps' => self::deretan($status)];

        if (! $status[$langkah]) {
            return $dasar + ['stage' => 'progress', 'stepName' => self::LANGKAH[$langkah][0]];
        }

        if ($baruTuntas) {
            return ['guideHref' => route('dashboard', ['panduan' => 1])] + $dasar + ['stage' => 'all-done', 'actionHref' => route('dashboard')];
        }

        // Langkah berikutnya yang belum selesai, dicari ke depan lalu memutar dari awal.
        $berikut = collect([...range($langkah, 5), ...range(1, $langkah)])->first(fn (int $n) => ! $status[$n]);

        if ($berikut === null) {
            return null;
        }

        $gabung = $langkah === 3 && $baruImpor && $status[4] && $berikut === 5;

        return $dasar + [
            'stage' => $gabung ? 'done-import' : 'done',
            'nextStep' => $berikut,
            'nextStepName' => self::LANGKAH[$berikut][0],
            'actionHref' => self::alamat($berikut),
        ];
    }

    // Kelima langkah untuk deretan di header, masing-masing dengan tautan halamannya.
    /**
     * @param  array<int, bool>  $status
     * @return array<int, array{label: string, selesai: bool, href: string}>
     */
    private static function deretan(array $status): array
    {
        return collect(self::NAMA_PENDEK)->map(fn (string $nama, int $n): array => [
            'label' => $nama, 'selesai' => $status[$n], 'href' => self::alamat($n),
        ])->all();
    }

    // Nomor langkah dari URL, hanya 1 sampai 5.
    private static function langkahDari(Request $request): ?int
    {
        $nilai = $request->query(self::PARAMETER);

        return is_string($nilai) && preg_match('/^[1-5]$/', $nilai) ? (int) $nilai : null;
    }
}
