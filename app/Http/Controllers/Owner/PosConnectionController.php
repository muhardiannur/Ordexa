<?php

namespace App\Http\Controllers\Owner;

use App\Enums\PosConnectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StorePosCredentialsRequest;
use App\Http\Requests\Owner\StorePosSettingsRequest;
use App\Models\Menu;
use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Models\Tenant;
use App\Services\Billing\SubscriptionBilling;
use App\Services\Pawoon\PawoonAuthService;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonOutletService;
use App\Services\Pawoon\PawoonPaymentMethodService;
use App\Services\Pawoon\PawoonProductService;
use App\Services\Pawoon\PawoonSalesTypeService;
use App\Support\PemberitahuanHarga;
use App\Support\SetupAwal;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * T-04 Pengaturan POS Kasir: Koneksi.
 *
 * Kredensial baru diverifikasi dulu dan ditahan terenkripsi di sesi; baru disimpan ke database
 * setelah outlet, tipe penjualan, dan metode bayar dipilih. Jadi koneksi yang sedang jalan tidak
 * putus di tengah Ganti Kredensial, dan kredensial salah tidak mengubah status tersimpan. TBD: KT-107.
 */
class PosConnectionController extends Controller
{
    /** Kunci sesi dan umur (menit) kredensial yang sudah diverifikasi tetapi belum disimpan. */
    private const SESI = 'pos_verifikasi';

    private const BERLAKU_MENIT = 30;

    private const RAHASIA = ['application_id_terenkripsi', 'secret_key_terenkripsi', 'access_token_terenkripsi'];

    // Pengurus token dan tiga daftar pilihan dari Pawoon.
    public function __construct(
        private readonly PawoonAuthService $auth,
        private readonly PawoonOutletService $outlet,
        private readonly PawoonSalesTypeService $tipePenjualan,
        private readonly PawoonPaymentMethodService $metodeBayar,
        private readonly PawoonProductService $produk,
        private readonly SubscriptionBilling $billing,
    ) {}

    // Halaman T-04: form kredensial, pilih outlet, atau ringkasan koneksi.
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->query('langkah') === 'outlet') {
            return $this->langkahOutlet($request);
        }

        $integrasi = PosIntegration::query()->first();
        // Dibaca dulu: kredensial yang tidak bisa didekripsi mengubah status jadi Gagal.
        $terbaca = $integrasi !== null && $this->auth->kredensial($integrasi) !== null;
        $status = $integrasi?->status_koneksi ?? PosConnectionStatus::BelumTerhubung;
        $form = $status === PosConnectionStatus::BelumTerhubung || $request->boolean('ubah');

        $setup = SetupAwal::banner($request, [2]);
        $bannerStatus = $form ? [] : $this->banner($request, $integrasi, $status);

        // Selama banner setup tampil, banner "terhubung" disembunyikan karena ajakannya sama.
        if ($setup !== null) {
            $bannerStatus = array_filter($bannerStatus, fn (?array $banner): bool => ($banner['jenis'] ?? null) !== 'success');
        }

        return view('owner.pos.connection', $this->dataHalaman($request, $integrasi, $status, $form ? 'form' : 'ringkasan') + [
            // Hanya ujung kredensial yang dikirim ke tampilan.
            'applicationIdAkhir' => $terbaca ? $integrasi->empatTerakhir('application_id_terenkripsi') : null,
            'secretKeyAkhir' => $terbaca ? $integrasi->empatTerakhir('secret_key_terenkripsi') : null,
            'banners' => [$setup, ...$bannerStatus],
        ]);
    }

    // "Simpan dan Hubungkan": tukar kredensial jadi token; berhasil berarti lanjut pilih outlet.
    public function storeCredentials(StorePosCredentialsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $token = $this->auth->mintaToken($data['application_id'], $data['secret_key']);
        } catch (PawoonException $e) {
            $request->session()->forget(self::SESI);

            // Sengaja tanpa withInput: kredensial tidak boleh ikut tersimpan di sesi.
            return $this->keForm($e->pesanPengguna());
        }

        $request->session()->put(self::SESI, Crypt::encrypt([
            'id_tenant' => $this->tenant($request)->getKey(),
            'application_id' => $data['application_id'],
            'secret_key' => $data['secret_key'],
            'access_token' => $token['access_token'],
            'token_kedaluwarsa' => $token['token_kedaluwarsa']->getTimestamp(),
            'sampai' => now()->addMinutes(self::BERLAKU_MENIT)->getTimestamp(),
        ]));

        return redirect()->to(SetupAwal::tujuan($request, 'pos.index', ['langkah' => 'outlet']));
    }

    // "Simpan & Mulai Sinkron": simpan kredensial dan pilihan sekaligus, lalu status Terhubung.
    public function storeSettings(StorePosSettingsRequest $request): RedirectResponse
    {
        $verifikasi = $this->verifikasi($request);

        if ($verifikasi === null) {
            return $this->verifikasiBerakhir();
        }

        try {
            $pilihan = $this->pilihan($verifikasi['access_token']);
        } catch (PawoonException $e) {
            return redirect()->to(SetupAwal::tujuan($request, 'pos.index', ['langkah' => 'outlet']))->withErrors(['koneksi' => $e->pesanPengguna()]);
        }

        // Nama diambil dari Pawoon, bukan dari isian browser.
        $data = $request->validated();
        $outlet = $this->cocokkan($pilihan['outlet'], $data['id_outlet'], 'id_outlet');
        $tipe = $this->cocokkan($pilihan['tipe'], $data['id_tipe_penjualan'], 'id_tipe_penjualan');
        $metode = $this->cocokkan($pilihan['metode'], $data['id_metode_bayar'], 'id_metode_bayar');

        $sebelum = PosIntegration::query()->first();
        // Dicatat dulu: cache produk milik outlet atau akun lain tidak boleh dipercaya begitu saja.
        $tujuanBerubah = $sebelum !== null && ($sebelum->id_outlet_pos !== $outlet['id']
            || ($this->auth->kredensial($sebelum)['application_id'] ?? null) !== $verifikasi['application_id']);

        DB::transaction(function () use ($verifikasi, $outlet, $tipe, $metode): void {
            // Satu outlet hanya boleh memakai masa coba sekali.
            if (! $this->billing->catatOutletCoba($outlet['id'])) {
                // teks sendiri: tidak ada di Figma
                throw ValidationException::withMessages(['id_outlet' => 'Outlet ini sudah dipakai masa coba oleh akun lain. Pilih paket di menu Langganan untuk menghubungkannya.'])
                    ->redirectTo(route('pos.index', ['langkah' => 'outlet']));
            }

            $integrasi = PosIntegration::query()->firstOrCreate([]);
            // Isi lama dikosongkan dulu supaya yang tidak terbaca (APP_KEY berganti) bisa ditimpa.
            $integrasi->kosongkanKolomRahasia(self::RAHASIA);

            $integrasi->fill([
                'penyedia_pos' => 'pawoon',
                'application_id_terenkripsi' => $verifikasi['application_id'],
                'secret_key_terenkripsi' => $verifikasi['secret_key'],
                'access_token_terenkripsi' => $verifikasi['access_token'],
                'token_kedaluwarsa' => now()->setTimestamp($verifikasi['token_kedaluwarsa']),
                'id_outlet_pos' => $outlet['id'],
                'nama_outlet_pos' => $outlet['nama'],
                'id_tipe_penjualan_pos' => $tipe['id'],
                'nama_tipe_penjualan_pos' => $tipe['nama'],
                'id_metode_bayar_qris_pos' => $metode['id'],
                'nama_metode_bayar_qris_pos' => $metode['nama'],
                'status_koneksi' => PosConnectionStatus::Terhubung,
                'terakhir_sinkron' => now(),
            ])->save();
        });

        $request->session()->forget(self::SESI);
        $this->segarkanProduk($tujuanBerubah);

        return redirect()->to(SetupAwal::tujuan($request, 'pos.index'))
            ->with('pos_baru_terhubung', true)
            ->with('toast', ['variant' => 'success', 'message' => 'Pawoon berhasil terhubung']);
    }

    // "Putuskan Integrasi": kredensial dan token dihapus; outlet, produk, dan pemetaan tetap.
    public function destroy(Request $request): RedirectResponse
    {
        $integrasi = PosIntegration::query()->first();

        if (! in_array($integrasi?->status_koneksi, [PosConnectionStatus::Terhubung, PosConnectionStatus::Gagal], true)) {
            return redirect()->route('pos.index');
        }

        DB::transaction(function () use ($integrasi): void {
            $integrasi->kosongkanKolomRahasia(self::RAHASIA);
            $integrasi->update(['token_kedaluwarsa' => null, 'status_koneksi' => PosConnectionStatus::Nonaktif]);
        });

        $request->session()->forget(self::SESI);

        // Tanpa toast: banner peringatan dan status Nonaktif sudah memberi tahu.
        return redirect()->route('pos.index');
    }

    // Langkah 2: daftar outlet, tipe penjualan, dan metode bayar. Muat ulang daftar = buka lagi halaman ini.
    private function langkahOutlet(Request $request): View|RedirectResponse
    {
        $verifikasi = $this->verifikasi($request);

        if ($verifikasi === null) {
            return $this->verifikasiBerakhir();
        }

        $galat = null;

        try {
            $pilihan = $this->pilihan($verifikasi['access_token']);
        } catch (PawoonException $e) {
            if ($e->kredensialDitolak()) {
                $request->session()->forget(self::SESI);

                return $this->keForm($e->pesanPengguna());
            }

            $pilihan = ['outlet' => [], 'tipe' => [], 'metode' => []];
            $galat = $e->pesanPengguna();
        }

        $integrasi = PosIntegration::query()->first();
        $status = $integrasi?->status_koneksi ?? PosConnectionStatus::BelumTerhubung;

        return view('owner.pos.connection', $this->dataHalaman($request, $integrasi, $status, 'outlet') + [
            'pilihan' => $pilihan,
            'terpilih' => [
                'id_outlet' => $this->bawaan($pilihan['outlet'], $integrasi?->id_outlet_pos, count($pilihan['outlet']) === 1 ? $pilihan['outlet'][0]['id'] : null),
                'id_tipe_penjualan' => $this->bawaan($pilihan['tipe'], $integrasi?->id_tipe_penjualan_pos, collect($pilihan['tipe'])->firstWhere('nama', 'Open API')['id'] ?? null),
                'id_metode_bayar' => $this->bawaan($pilihan['metode'], $integrasi?->id_metode_bayar_qris_pos, null),
            ],
            'galatMuat' => $galat,
            // Daftar kosong: tampilan menyuruh membuat metode di Pawoon dan Simpan dinonaktifkan. TBD: KT-98.
            'metodeKosong' => $galat === null && $pilihan['metode'] === [],
            'banners' => [SetupAwal::banner($request, [2])],
        ]);
    }

    // Cache yang sudah ada langsung disamakan dengan Pawoon; bila gagal dan tujuannya berbeda,
    // semua produk lama ditandai hilang sampai Owner memperbaruinya. TBD: KT-114.
    private function segarkanProduk(bool $tujuanBerubah): void
    {
        if (! PosProduct::query()->exists()) {
            return;
        }

        try {
            PemberitahuanHarga::catat($this->produk->sinkron(PosIntegration::query()->firstOrFail())['harga']);
        } catch (PawoonException) {
            if ($tujuanBerubah) {
                PosProduct::query()->tersedia()->update(['hilang_sejak' => now()]);
            }
        }
    }

    // Data yang dipakai semua keadaan halaman. Tidak memanggil Pawoon.
    /** @return array<string, mixed> */
    private function dataHalaman(Request $request, ?PosIntegration $integrasi, PosConnectionStatus $status, string $mode): array
    {
        return [
            'mode' => $mode,
            'status' => $status->value,
            'namaUsaha' => $this->tenant($request)->nama_usaha,
            'namaOutlet' => $integrasi?->nama_outlet_pos,
            'namaTipePenjualan' => $integrasi?->nama_tipe_penjualan_pos,
            'namaMetodeBayar' => $integrasi?->nama_metode_bayar_qris_pos,
            'tokenSampai' => $status === PosConnectionStatus::Terhubung ? $integrasi?->token_kedaluwarsa : null,
            'nonaktifSejak' => $status === PosConnectionStatus::Nonaktif ? $integrasi?->updated_at : null,
        ];
    }

    // Banner B-07 saat nonaktif, dan B-06 sekali sesudah berhasil terhubung di luar onboarding.
    /** @return list<array<string, string>|null> */
    private function banner(Request $request, ?PosIntegration $integrasi, PosConnectionStatus $status): array
    {
        return [
            $status === PosConnectionStatus::Nonaktif ? [
                'jenis' => 'warning',
                'message' => 'Integrasi dinonaktifkan. Pesanan baru tidak dikirim ke POS sampai dihubungkan lagi.',
                'actionLabel' => 'Hubungkan Lagi',
                'actionHref' => route('pos.index', ['ubah' => 1]),
            ] : null,
            $status === PosConnectionStatus::Terhubung && $request->session()->get('pos_baru_terhubung')
                ? $this->bannerTerhubung($integrasi)
                : null,
        ];
    }

    // Ajakan B-06 mengikuti isi menu: impor bila kosong, petakan bila ada yang belum terhubung.
    // Bila semua sudah terhubung tidak ada langkah lanjutan, cukup toast supaya pesannya tidak dobel.
    /** @return array<string, string>|null */
    private function bannerTerhubung(PosIntegration $integrasi): ?array
    {
        $pesan = "Pawoon terhubung ke outlet {$integrasi->nama_outlet_pos}.";

        if (! Menu::query()->exists()) {
            return [
                'jenis' => 'success',
                'message' => "{$pesan} Lanjutkan dengan mengimpor produk Pawoon sebagai menu.",
                'actionLabel' => 'Impor Menu',
                'actionHref' => route('menu.index', ['impor' => 1]),
            ];
        }

        if (Menu::query()->belumTerpetakan()->exists()) {
            return [
                'jenis' => 'success',
                'message' => "{$pesan} Lanjutkan dengan memetakan menu ke produk Pawoon.",
                'actionLabel' => 'Petakan Menu',
                'actionHref' => route('pos.mapping'),
            ];
        }

        return null;
    }

    // Tiga daftar pilihan langsung dari Pawoon.
    /**
     * @return array{outlet: list<array<string, string>>, tipe: list<array<string, string>>, metode: list<array<string, string>>}
     *
     * @throws PawoonException
     */
    private function pilihan(string $token): array
    {
        return [
            'outlet' => $this->outlet->daftar($token),
            'tipe' => $this->tipePenjualan->daftar($token),
            'metode' => $this->metodeBayar->daftar($token),
        ];
    }

    // Pilihan harus ada di daftar milik akun Pawoon ini.
    /**
     * @param  list<array<string, string>>  $daftar
     * @return array<string, string>
     */
    private function cocokkan(array $daftar, string $id, string $isian): array
    {
        return collect($daftar)->firstWhere('id', $id)
            // teks sendiri: tidak ada di Figma
            ?? throw ValidationException::withMessages([$isian => 'Pilihan ini sudah tidak ada di Pawoon. Pilih lagi.'])
                ->redirectTo(route('pos.index', ['langkah' => 'outlet']));
    }

    // Pilihan tersimpan dipakai lagi bila masih ada; selain itu pakai bawaan.
    /** @param  list<array<string, string>>  $daftar */
    private function bawaan(array $daftar, ?string $tersimpan, ?string $cadangan): ?string
    {
        return collect($daftar)->contains('id', $tersimpan) ? $tersimpan : $cadangan;
    }

    // Kredensial yang ditahan di sesi, hanya milik tenant ini dan belum lewat batas waktu.
    /** @return array{application_id: string, secret_key: string, access_token: string, token_kedaluwarsa: int}|null */
    private function verifikasi(Request $request): ?array
    {
        $tersimpan = $request->session()->get(self::SESI);

        if (! is_string($tersimpan)) {
            return null;
        }

        try {
            $data = Crypt::decrypt($tersimpan);
        } catch (DecryptException) {
            $data = null;
        }

        if (! is_array($data) || $data['id_tenant'] !== $this->tenant($request)->getKey() || $data['sampai'] < now()->getTimestamp()) {
            $request->session()->forget(self::SESI);

            return null;
        }

        return $data;
    }

    // teks sendiri: tidak ada di Figma
    private function verifikasiBerakhir(): RedirectResponse
    {
        return $this->keForm('Verifikasi sudah berakhir. Masukkan Application ID dan Secret Key lagi.');
    }

    // Kembali ke form kredensial dengan pesan galat koneksi.
    private function keForm(string $pesan): RedirectResponse
    {
        return redirect()->to(SetupAwal::tujuan(request(), 'pos.index', ['ubah' => 1]))->withErrors(['koneksi' => $pesan]);
    }

    // Tenant milik Owner yang sedang masuk.
    private function tenant(Request $request): Tenant
    {
        return $request->attributes->get('tenant');
    }
}
