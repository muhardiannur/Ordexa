<?php

namespace App\Services\Menu;

use App\Jobs\LengkapiFotoMenu;
use App\Models\Menu;
use App\Models\PosIntegration;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonProductService;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengisi deskripsi, foto, dan grup opsi menu yang masih kosong dari produk Pawoon pasangannya,
 * dan menyamakan harga opsi asal Pawoon. Dipakai setelah impor, pemetaan baru, dan Perbarui Produk.
 * Isian Owner selain harga tidak pernah ditimpa.
 * Butuh tenant aktif.
 */
class PelengkapMenu
{
    // Batas ukuran foto, sama dengan unggahan di T-06. TBD: KT-72.
    private const MAKS_BYTE = 2 * 1024 * 1024;

    // Detik untuk satu foto, dan banyaknya foto yang diunduh bersamaan.
    private const WAKTU_PER_FOTO = 8;

    private const SEKALIGUS = 10;

    // Batas grup dan opsi yang sama dengan form T-06. TBD: KT-112.
    private const MAKS_GRUP = 10;

    private const MAKS_OPSI = 30;

    private const MAKS_HARGA = 100000000;

    // Pembaca opsi dari Pawoon.
    public function __construct(private readonly PawoonProductService $produk) {}

    // Lengkapi semua menu terpetakan, atau hanya menu yang nomornya disebut; kembalikan nama menu yang harga opsinya berubah.
    /**
     * @param  list<int>|null  $idMenu
     * @param  bool  $isiKosong  false bila form T-06 sudah menampilkan deskripsi dan opsinya, supaya yang dibuang Owner tidak kembali
     * @return list<string>
     */
    public function lengkapi(?array $idMenu = null, bool $isiKosong = true): array
    {
        $berubah = [];
        $menu = Menu::query()->terpetakan()->with('pemetaan.produk')
            ->withExists(['grupOpsi as punya_opsi_menu' => fn ($q) => $q->where('dari_varian', false)])
            ->when($idMenu !== null, fn ($q) => $q->whereIn('id_menu', $idMenu))
            ->where(fn ($q) => $q->whereNull('foto')->orWhereNull('deskripsi')->orWhere('deskripsi', '')->orWhereDoesntHave('grupOpsi', fn ($g) => $g->where('dari_varian', false))
                ->orWhereHas('grupOpsi', fn ($g) => $g->where('dari_varian', false)->whereNotNull('id_grup_pos')))
            // Diacak supaya yang tidak kebagian waktu mendapat giliran di pembaruan berikutnya.
            ->get()->shuffle();
        // Batas waktu dalam satu permintaan supaya halaman tidak macet.
        $batas = microtime(true) + (float) config('pawoon.batas_lengkapi_detik');
        $perluFoto = [];
        $integrasi = PosIntegration::query()->first();
        // Sekali Pawoon gagal, opsi menu berikutnya menyusul di pembaruan lain.
        $bacaOpsi = $integrasi !== null;

        foreach ($menu as $m) {
            $produk = $m->pemetaan->produk;

            if ($isiKosong && blank($m->deskripsi) && filled($produk->deskripsi)) {
                $m->update(['deskripsi' => $produk->deskripsi]);
            }

            if ($m->foto === null && $produk->url_foto !== null) {
                $perluFoto[] = $m;
            }

            // Opsi yang belum terbaca menyusul di pembaruan berikutnya.
            if (microtime(true) >= $batas) {
                continue;
            }

            $dariPos = $m->grupOpsi()->where('dari_varian', false)->whereNotNull('id_grup_pos')->exists();

            if ($bacaOpsi && $produk->punya_opsi && ($dariPos || ($isiKosong && ! $m->punya_opsi_menu))) {
                try {
                    $daftar = $this->produk->grupOpsi($integrasi, $produk->id_produk_pos);

                    if (! $dariPos) {
                        $this->pasangOpsi($m, $daftar);
                    } elseif ($this->samakanHargaOpsi($m, $daftar)) {
                        $berubah[] = $m->nama_menu;
                    }
                } catch (PawoonException $e) {
                    $bacaOpsi = false;
                    Log::warning('pawoon.opsi_gagal', ['menu' => $m->getKey(), 'status' => $e->getCode()]);
                }
            }
        }

        // Foto yang tidak kebagian waktu diteruskan di latar, jadi Owner tidak perlu menekan Perbarui Produk lagi.
        $sisa = $this->pasangFoto($perluFoto, $batas);

        if ($sisa !== []) {
            rescue(fn () => LengkapiFotoMenu::dispatch((int) $perluFoto[0]->id_tenant, $sisa));
        }

        return $berubah;
    }

    // Samakan tambahan harga opsi asal Pawoon saja, tanpa mengisi apa pun; dipakai sinkron harga otomatis.
    /**
     * @return list<string> nama menu yang tambahan harganya berubah
     *
     * @throws PawoonException
     */
    public function samakanHargaTambahan(): array
    {
        $integrasi = PosIntegration::query()->first();

        if ($integrasi === null) {
            return [];
        }

        return Menu::query()->terpetakan()->with('pemetaan.produk')
            ->whereHas('grupOpsi', fn ($g) => $g->where('dari_varian', false)->whereNotNull('id_grup_pos'))->get()
            ->filter(fn (Menu $m): bool => $this->samakanHargaOpsi($m, $this->produk->grupOpsi($integrasi, $m->pemetaan->produk->id_produk_pos)))
            ->pluck('nama_menu')->values()->all();
    }

    // Lengkapi foto menu tertentu tanpa batas waktu, dipakai job latar.
    /** @param  list<int>  $idMenu */
    public function lengkapiFoto(array $idMenu): void
    {
        $menu = Menu::query()->terpetakan()->with('pemetaan.produk')->whereIn('id_menu', $idMenu)->whereNull('foto')->get()
            ->filter(fn (Menu $m): bool => $m->pemetaan->produk->url_foto !== null);

        $this->pasangFoto($menu->values()->all(), null);
    }

    // Tambahan harga opsi asal Pawoon mengikuti Pawoon; nama dan opsi buatan Owner dibiarkan.
    /** @param  list<array<string, mixed>>  $daftar  hasil PawoonProductService::grupOpsi */
    private function samakanHargaOpsi(Menu $menu, array $daftar): bool
    {
        $harga = collect($daftar)->flatMap(fn (array $g): array => $g['opsi'])->pluck('harga', 'id');
        $berubah = false;

        foreach ($menu->opsi()->whereNotNull('id_opsi_pos')->get() as $o) {
            $baru = $harga->get($o->id_opsi_pos);

            if ($baru !== null && $o->tambahan_harga !== min($baru, self::MAKS_HARGA)) {
                $o->update(['tambahan_harga' => min($baru, self::MAKS_HARGA)]);
                $berubah = true;
            }
        }

        return $berubah;
    }

    // Buat grup opsi sesuai Pawoon, berhasil semua atau tidak sama sekali.
    /** @param  list<array<string, mixed>>  $daftar  hasil PawoonProductService::grupOpsi */
    private function pasangOpsi(Menu $menu, array $daftar): void
    {
        DB::transaction(function () use ($menu, $daftar): void {
            // Baris menu dikunci supaya dua pembaruan bersamaan tidak membuat grup kembar.
            Menu::query()->lockForUpdate()->find($menu->getKey());

            if ($menu->grupOpsi()->where('dari_varian', false)->exists()) {
                return;
            }

            foreach (array_slice($this->susunGrup($daftar), 0, self::MAKS_GRUP - $menu->grupOpsi()->count()) as $isi) {
                $grup = $menu->grupOpsi()->create(array_diff_key($isi, ['opsi' => true]));

                foreach ($isi['opsi'] as $baris) {
                    $grup->opsi()->create($baris);
                }
            }
        });
    }

    // Grup Pawoon dirapikan ke bentuk tabel menu, dengan batas yang sama seperti form T-06.
    /**
     * @param  list<array<string, mixed>>  $daftar  hasil PawoonProductService::grupOpsi
     * @return list<array{id_grup_pos: string, nama_grup: string, wajib: bool, min_pilih: int, maks_pilih: int, opsi: list<array{id_opsi_pos: string, nama_opsi: string, tambahan_harga: int}>}>
     */
    public function susunGrup(array $daftar): array
    {
        return array_map(function (array $isi): array {
            $opsi = array_slice($isi['opsi'], 0, self::MAKS_OPSI);
            $jumlah = count($opsi);
            $minimal = min($isi['minimal'], $jumlah);
            $maksimal = $isi['satuSaja'] ? 1 : ($isi['maksimal'] > 0 ? min($isi['maksimal'], $jumlah) : $jumlah);

            return [
                'id_grup_pos' => $isi['id'],
                'nama_grup' => mb_substr($isi['nama'], 0, 100),
                'wajib' => $minimal > 0,
                'min_pilih' => $minimal,
                'maks_pilih' => max($minimal, $maksimal),
                'opsi' => array_map(fn (array $baris): array => [
                    'id_opsi_pos' => $baris['id'],
                    'nama_opsi' => mb_substr($baris['nama'], 0, 100),
                    'tambahan_harga' => min($baris['harga'], self::MAKS_HARGA),
                ], $opsi),
            ];
        }, array_slice($daftar, 0, self::MAKS_GRUP));
    }

    // Hanya foto https dari server gambar Pawoon yang boleh diunduh atau ditampilkan.
    public function fotoDiizinkan(?string $url): bool
    {
        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));

        return parse_url((string) $url, PHP_URL_SCHEME) === 'https' && collect((array) config('pawoon.image_hosts'))
            ->contains(fn (string $h): bool => $host === $h || str_ends_with($host, ".{$h}"));
    }

    // Unduh beberapa foto sekaligus; kembalikan nomor menu yang belum sempat diunduh sampai batas waktu.
    /**
     * @param  list<Menu>  $daftar  menu tanpa foto, produk pasangannya sudah dimuat
     * @return list<int>
     */
    private function pasangFoto(array $daftar, ?float $batas): array
    {
        $kelompok = array_chunk($daftar, self::SEKALIGUS);

        foreach ($kelompok as $i => $isi) {
            if ($batas !== null && microtime(true) >= $batas) {
                return array_map(fn (Menu $m): int => (int) $m->getKey(), array_merge(...array_slice($kelompok, $i)));
            }

            $berkas = $this->unduh(array_map(fn (Menu $m): string => (string) $m->pemetaan->produk->url_foto, $isi));

            foreach ($berkas as $n => $satu) {
                $this->simpanFoto($isi[$n], $satu);
            }
        }

        return [];
    }

    // Simpan salinan foto di server sendiri.
    /** @param  array{isi: string, akhiran: string}  $berkas */
    private function simpanFoto(Menu $menu, array $berkas): void
    {
        $path = 'menu/'.Str::random(40).'.'.$berkas['akhiran'];

        if (! Storage::disk('public')->put($path, $berkas['isi'])) {
            return;
        }

        // Hanya diisi bila masih kosong, kalau-kalau Owner mengunggah foto saat unduhan berjalan.
        if (Menu::query()->whereKey($menu->getKey())->whereNull('foto')->update(['foto' => $path]) === 0) {
            Storage::disk('public')->delete($path);
        }
    }

    // Tautan datang dari luar, jadi alamat, ukuran, dan jenis berkasnya diperiksa dulu.
    // Hasil memakai nomor urut yang sama dengan isian; yang ditolak atau gagal tidak ikut.
    /**
     * @param  list<string>  $urls
     * @return array<int, array{isi: string, akhiran: string}>
     */
    private function unduh(array $urls): array
    {
        $diizinkan = array_filter($urls, function (string $url): bool {
            if ($this->fotoDiizinkan($url)) {
                return true;
            }

            Log::warning('pawoon.foto_ditolak', ['host' => strtolower((string) parse_url($url, PHP_URL_HOST))]);

            return false;
        });

        if ($diizinkan === []) {
            return [];
        }

        $balasan = Http::pool(function (Pool $pool) use ($diizinkan): void {
            foreach ($diizinkan as $n => $url) {
                $pool->as((string) $n)->timeout(self::WAKTU_PER_FOTO)->withoutRedirecting()->get($url);
            }
        });

        $hasil = [];

        foreach ($diizinkan as $n => $url) {
            $satu = $balasan[(string) $n] ?? null;
            $isi = $satu instanceof Response && $satu->successful() ? $satu->body() : '';
            $info = $isi !== '' && strlen($isi) <= self::MAKS_BYTE ? @getimagesizefromstring($isi) : false;
            $akhiran = match ($info[2] ?? null) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                default => null,
            };

            if ($akhiran === null) {
                Log::warning('pawoon.foto_gagal', ['host' => strtolower((string) parse_url($url, PHP_URL_HOST)), 'byte' => strlen($isi)]);

                continue;
            }

            $hasil[$n] = ['isi' => $isi, 'akhiran' => $akhiran];
        }

        return $hasil;
    }
}
