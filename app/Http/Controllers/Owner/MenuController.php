<?php

namespace App\Http\Controllers\Owner;

use App\Enums\PosConnectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveMenuRequest;
use App\Models\Menu;
use App\Models\MenuOptionGroup;
use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Services\Menu\HargaMenu;
use App\Services\Menu\KategoriMenu;
use App\Services\Menu\PelengkapMenu;
use App\Services\Menu\PemetaanMenu;
use App\Services\Menu\PratinjauMenu;
use App\Services\Pawoon\PawoonException;
use App\Support\KuotaPaket;
use App\Support\PemberitahuanHarga;
use App\Support\SetupAwal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** T-05 Manajemen Menu dan T-06 Form Item Menu. */
class MenuController extends Controller
{
    private const PER_HALAMAN = 7;

    // Pemasang pasangan produk POS (dipakai bersama T-14) serta penyama data dan harga dari Pawoon.
    public function __construct(
        private readonly PemetaanMenu $pemetaan,
        private readonly HargaMenu $harga,
        private readonly PelengkapMenu $pelengkap,
        private readonly PratinjauMenu $pratinjau,
        private readonly KategoriMenu $kategori,
    ) {}

    // T-05: daftar per kategori lalu nama, dengan pencarian dan filter sebelum dipaginasi.
    public function index(Request $request): View|RedirectResponse
    {
        $data = $this->dataDaftar($request);
        $menu = $data['menu'];

        // Halaman yang sudah kosong (misalnya sesudah hapus) dialihkan ke halaman terakhir.
        if ($menu->isEmpty() && $menu->total() > 0) {
            return redirect()->to($menu->url($menu->lastPage()));
        }

        $data['banners'][] = PemberitahuanHarga::banner();

        return view('owner.menu.index', $data);
    }

    // Isi daftar T-05, juga dipakai sebagai latar drawer T-06.
    /** @return array<string, mixed> */
    private function dataDaftar(Request $request): array
    {
        // Parameter yang dikirim sebagai daftar diabaikan, bukan membuat halaman galat.
        $teks = fn (string $nama): string => is_string($nilai = $request->query($nama)) ? trim($nilai) : '';
        $filter = [
            'q' => $teks('q'),
            'kategori' => $teks('kategori'),
            'status' => in_array($request->query('status'), ['tersedia', 'habis'], true) ? $request->query('status') : '',
        ];

        // Tanda % dan _ dari pencarian dianggap huruf biasa.
        $cari = '%'.mb_strtolower(strtr($filter['q'], ['!' => '!!', '%' => '!%', '_' => '!_'])).'%';
        $disaring = Menu::query()
            ->when($filter['q'] !== '', fn (Builder $q) => $q->whereRaw("lower(nama_menu) like ? escape '!'", [$cari]))
            ->when($filter['kategori'] !== '', fn (Builder $q) => $q->where('kategori', $filter['kategori']))
            // Habis berarti saklar mati atau stok di POS habis (KT-117); tersedia adalah kebalikannya.
            ->when($filter['status'] === 'habis', fn (Builder $q) => $q->habis())
            ->when($filter['status'] === 'tersedia', fn (Builder $q) => $q->where('tersedia', true)->whereNot(fn (Builder $s) => $s->stokHabis()));

        $menu = (clone $disaring)->with(['pemetaan.produk', 'grupOpsi.opsi.produkVarian'])
            ->orderBy('kategori')->orderBy('nama_menu')->orderBy('id_menu')
            ->paginate(self::PER_HALAMAN)->withQueryString()
            // Dari drawer pun tautan halaman tetap menuju daftar.
            ->withPath(route('menu.index'));

        $paket = KuotaPaket::paket();
        $belum = Menu::query()->belumTerpetakan()->count();

        return [
            'menu' => $menu,
            'filter' => $filter,
            'daftarKategori' => $this->daftarKategori(),
            'kategoriMenu' => $this->kategori->daftar(),
            'jumlahPerKategori' => (clone $disaring)->selectRaw('kategori, count(*) as jumlah')->groupBy('kategori')->pluck('jumlah', 'kategori')->all(),
            'totalMenu' => Menu::query()->count(),
            'totalHabis' => Menu::query()->habis()->count(),
            'posTerhubung' => PosIntegration::query()->where('status_koneksi', PosConnectionStatus::Terhubung)->exists(),
            'namaPaket' => $paket?->nama_paket,
            'sisaKuota' => KuotaPaket::sisaMenu(),
            'banners' => [
                SetupAwal::banner($request, [3], (bool) $request->session()->get('setup_impor')),
                // B-04. Menu yang produknya hilang ikut dihitung. TBD: KT-22.
                $belum > 0 ? [
                    'jenis' => 'warning',
                    'message' => "{$belum} menu belum terhubung ke produk POS. Menu ini belum tampil ke pelanggan sampai terhubung.",
                    'actionLabel' => 'Petakan di Pengaturan POS',
                    'actionHref' => route('pos.mapping'),
                ] : null,
            ],
        ];
    }

    // T-06 tambah.
    public function create(Request $request): View
    {
        return $this->formulir($request, null);
    }

    // T-06 ubah. Menu tenant lain tidak ditemukan (404).
    public function edit(Request $request, Menu $menu): View
    {
        return $this->formulir($request, $menu);
    }

    // T-06: data terbaru satu produk Pawoon beserta Opsi Tambahannya, dimuat saat produknya dipilih di form.
    public function posProduct(string $idProduk): JsonResponse
    {
        $produk = PosProduct::query()->tersedia()->utama()->where('id_produk_pos', $idProduk)->firstOrFail();

        try {
            $hasil = $this->pratinjau->segarkan($produk);
        } catch (PawoonException $e) {
            Log::warning('pawoon.produk_gagal', ['produk' => $produk->id_produk_pos, 'status' => $e->getCode()]);

            return response()->json(['grup' => []], 503);
        }

        PemberitahuanHarga::catat($hasil['harga']);
        // Disimpan di sesi supaya nomor, batas pilihan, dan harga saat Simpan tidak diambil dari browser.
        session()->put("pratinjau_opsi.{$produk->id_produk_pos}", $hasil['grup']);

        return response()->json(['info' => $hasil['info'], 'grup' => $hasil['grup']]);
    }

    // Menu baru beserta grup opsi dan pemetaannya, berhasil semua atau tidak sama sekali.
    public function store(SaveMenuRequest $request): RedirectResponse
    {
        $menu = $this->simpan($request, new Menu(['tersedia' => true]));

        return redirect()->to(SetupAwal::tujuan($request, 'menu.index', $this->saringan($request)))
            ->with('toast', ['variant' => 'success', 'message' => "{$menu->nama_menu} berhasil ditambahkan"]);
    }

    // Simpan Perubahan.
    public function update(SaveMenuRequest $request, Menu $menu): RedirectResponse
    {
        $this->simpan($request, $menu);

        return redirect()->to(SetupAwal::tujuan($request, 'menu.index', $this->saringan($request)))
            ->with('toast', ['variant' => 'success', 'message' => "Perubahan {$menu->nama_menu} disimpan"]);
    }

    // Saklar Tersedia di tabel. Nilai tujuan dikirim jelas, jadi klik ganda tidak membalik lagi.
    public function availability(Request $request, Menu $menu): RedirectResponse
    {
        $tersedia = $request->validate(['tersedia' => ['required', 'boolean']])['tersedia'];

        // Stok habis di POS mengunci saklar; nilai pilihan Owner tidak diubah (KT-117). Teks sendiri: tidak ada di Figma.
        if ($tersedia && $menu->load('pemetaan.produk', 'grupOpsi')->stokHabis()) {
            return redirect()->back(fallback: route('menu.index'))
                ->with('toast', ['variant' => 'error', 'message' => "Stok {$menu->nama_menu} habis di Pawoon. Tambah stok di Pawoon dulu."]);
        }

        $menu->update(['tersedia' => (bool) $tersedia]);

        // teks sendiri: tidak ada di Figma untuk "tersedia lagi" (hanya varian habis yang digambar)
        $pesan = $menu->tersedia ? "{$menu->nama_menu} tersedia lagi" : "{$menu->nama_menu} ditandai habis";

        return redirect()->back(fallback: route('menu.index'))->with('toast', ['variant' => 'success', 'message' => $pesan]);
    }

    // Hapus menu; pemetaan dan opsinya ikut terhapus, riwayat pesanan tetap.
    public function destroy(Menu $menu): RedirectResponse
    {
        $foto = $menu->foto;
        $menu->delete();

        if ($foto !== null) {
            Storage::disk('public')->delete($foto);
        }

        return redirect()->back(fallback: route('menu.index'))
            ->with('toast', ['variant' => 'success', 'message' => "{$menu->nama_menu} dihapus dari menu"]);
    }

    // Data form T-06.
    private function formulir(Request $request, ?Menu $menu): View
    {
        $menu?->load(['pemetaan.produk', 'grupOpsi.opsi.produkVarian']);
        $terpilih = $menu?->pemetaan?->id_produk_pos;

        // Produk bebas ditambah pasangan menu ini sendiri, termasuk yang sedang hilang.
        $produk = PosProduct::query()->utama()
            ->where(fn (Builder $q) => $q->where(fn (Builder $b) => $b->whereNull('hilang_sejak')->whereDoesntHave('pemetaan'))
                ->when($terpilih !== null, fn (Builder $b) => $b->orWhere('id_produk_pos', $terpilih)))
            ->orderBy('nama')->get();

        return view('owner.menu.form', [
            'item' => $menu,
            'saringan' => $this->saringan($request),
            'pilihanProduk' => $produk->mapWithKeys(fn (PosProduct $p): array => [
                // teks sendiri: tidak ada di Figma untuk produk yang hilang
                $p->id_produk_pos => $p->nama.($p->sku ? " ({$p->sku})" : '').($p->hilang_sejak ? ' - tidak ada di POS' : ''),
            ])->all(),
            'produkTerpilih' => $terpilih,
            // Harga Pawoon tiap pilihan; memilih salah satunya mengunci isian harga.
            'hargaProduk' => $this->hargaProduk($produk, $menu),
            // Data Pawoon tiap produk, untuk mengisi form saat pemetaannya dipilih.
            'isiProduk' => $this->pratinjau->produk($produk),
            'adaProduk' => PosProduct::query()->exists(),
        ] + $this->dataDaftar($request));
    }

    // id_produk_pos => harga yang akan dipakai menu; produk tanpa harga atau hilang tidak disebut.
    /**
     * @param  Collection<int, PosProduct>  $produk
     * @return array<string, int>
     */
    private function hargaProduk(Collection $produk, ?Menu $menu): array
    {
        $hasil = $produk->filter(fn (PosProduct $p): bool => $p->hilang_sejak === null && $p->harga > 0)
            ->mapWithKeys(fn (PosProduct $p): array => [$p->id_produk_pos => (int) $p->harga])->all();
        $terpilih = $menu?->pemetaan?->id_produk_pos;

        // Pasangan tersimpan mengikuti keadaan menunya, misalnya semua variannya sudah hilang.
        if ($terpilih !== null) {
            unset($hasil[$terpilih]);

            if (($harga = $menu->hargaPos()) !== null) {
                $hasil[$terpilih] = $harga;
            }
        }

        return $hasil;
    }

    // Pencarian, filter, dan halaman daftar yang sedang dibuka, supaya tidak hilang dari drawer.
    /** @return array<string, string> */
    private function saringan(Request $request): array
    {
        return array_filter(
            array_intersect_key($request->query(), array_flip(['q', 'kategori', 'status', 'page'])),
            fn (mixed $nilai): bool => is_string($nilai) && $nilai !== '',
        );
    }

    // Simpan menu, foto, opsi, dan pemetaan dalam satu transaksi.
    private function simpan(SaveMenuRequest $request, Menu $menu): Menu
    {
        $data = $request->validated();
        $baru = ! $menu->exists;
        $fotoLama = $menu->foto;
        $fotoBaru = null;

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('menu', 'public');

            if ($fotoBaru === false) {
                // teks sendiri: tidak ada di Figma
                throw ValidationException::withMessages(['foto' => 'Foto gagal disimpan. Coba unggah lagi.']);
            }
        }

        $dipasangkan = false;
        $berubah = [];

        try {
            DB::transaction(function () use ($request, $menu, $data, $baru, $fotoBaru, &$dipasangkan, &$berubah): void {
                if ($baru) {
                    KuotaPaket::kunci();
                    $this->pastikanAdaKuota();
                }

                $menu->fill([
                    'nama_menu' => $data['nama_menu'],
                    'kategori' => $this->ejaanKategori($data['kategori']),
                    'harga' => (int) $data['harga'],
                ]);

                // Isian yang tidak dikirim dibiarkan seperti semula.
                foreach (['deskripsi', 'tersedia'] as $isian) {
                    if (array_key_exists($isian, $data)) {
                        $menu->{$isian} = $data[$isian];
                    }
                }

                if ($fotoBaru !== null) {
                    $menu->foto = $fotoBaru;
                }

                $menu->save();

                if ($request->has('grup')) {
                    // Null berarti pemetaan tidak ikut dikirim; teks kosong berarti dilepas.
                    $this->simpanOpsi($menu, $data['grup'] ?? [], $request->has('id_produk_pos') ? (string) ($data['id_produk_pos'] ?? '') : null);
                }

                if ($request->has('id_produk_pos')) {
                    $dipasangkan = $this->pemetaan->pasang($menu, $data['id_produk_pos'] ?? null);
                }

                $this->namaiVarian($menu, $data['grup'] ?? []);

                // Menu terpetakan memakai harga Pawoon, apa pun yang terkirim dari form.
                $berubah = $this->harga->selaraskan([(int) $menu->getKey()]);
            });
        } catch (Throwable $e) {
            if ($fotoBaru !== null) {
                Storage::disk('public')->delete($fotoBaru);
            }

            throw $e;
        }

        if ($fotoBaru !== null && $fotoLama !== null) {
            Storage::disk('public')->delete($fotoLama);
        }

        // Hanya saat pasangannya baru, supaya foto atau opsi yang sengaja dikosongkan tidak terisi lagi.
        if ($dipasangkan) {
            // Bila form sudah menampilkan data produk ini, deskripsi dan opsi mengikuti isian form.
            $sudahTampil = ($data['pratinjau_produk'] ?? null) === $data['id_produk_pos'];
            $berubah = [...$berubah, ...$this->pelengkap->lengkapi([(int) $menu->getKey()], ! $sudahTampil)];
        }

        PemberitahuanHarga::catat($berubah);

        return $menu;
    }

    // Kuota paket penuh: tambah ditolak di server. TBD: KT-26.
    private function pastikanAdaKuota(): void
    {
        if (KuotaPaket::sisaMenu() === 0) {
            // teks sendiri: tidak ada di Figma
            throw ValidationException::withMessages(['kuota' => 'Kuota menu paketmu sudah penuh. Ubah paket di halaman Langganan untuk menambah menu.']);
        }
    }

    // Grup dan opsi disamakan dengan isi form; baris lama dipertahankan nomornya.
    // Aturan pilihan mengikuti Figma: wajib berarti pilih 1, opsional boleh lebih dari 1. TBD: KT-112.
    /** @param  list<array<string, mixed>>  $daftar */
    private function simpanOpsi(Menu $menu, array $daftar, ?string $idProduk): void
    {
        $grupLama = $menu->grupOpsi()->get()->keyBy('id_grup');
        $produkPos = $menu->pemetaan()->with('produk')->first()?->produk;
        // Harga lama hanya terkunci selama pasangannya tidak diganti.
        $berharga = $produkPos !== null && $produkPos->hilang_sejak === null && $produkPos->punya_opsi
            && ($idProduk === null || $idProduk === $produkPos->id_produk_pos);
        $pratinjau = collect($idProduk === null ? [] : session("pratinjau_opsi.{$idProduk}", []))->keyBy('id_grup_pos');
        $grupDipakai = [];

        foreach ($daftar as $isi) {
            // Pratinjau grup Varian dilewati; grup aslinya dibuat saat pasangan disimpan.
            if (($isi['asal'] ?? null) === 'varian' && empty($isi['id_grup'])) {
                continue;
            }

            // Nomor yang bukan milik menu ini dianggap grup baru.
            $grup = $grupLama->get($isi['id_grup'] ?? 0) ?? $menu->grupOpsi()->make();
            // Grup baru dari pratinjau Pawoon dicocokkan dengan data yang disimpan di sesi.
            $dariPawoon = ! $grup->exists && ($isi['asal'] ?? null) === 'pawoon' ? $pratinjau->get($isi['id_grup_pos'] ?? '') : null;
            $opsiPawoon = collect($dariPawoon['opsi'] ?? [])->keyBy('id_opsi_pos');

            if ($grup->dari_varian) {
                $this->simpanVarian($grup, $isi);
                $grupDipakai[] = $grup->getKey();

                continue;
            }

            $wajib = (bool) $isi['wajib'];
            $aturan = ['min_pilih' => $wajib ? 1 : 0, 'maks_pilih' => $wajib ? 1 : count($isi['opsi'])];

            // Grup asal Pawoon mempertahankan batas pilihannya selama Wajib atau Opsional tidak diubah.
            if ($grup->id_grup_pos !== null && $grup->wajib === $wajib) {
                $lamaPenuh = $grup->maks_pilih >= $grup->opsi()->count();
                $aturan = [
                    'min_pilih' => min($grup->min_pilih, count($isi['opsi'])),
                    'maks_pilih' => $lamaPenuh && $grup->maks_pilih > 1 ? count($isi['opsi']) : min($grup->maks_pilih, count($isi['opsi'])),
                ];
            }

            if ($dariPawoon !== null) {
                $grup->id_grup_pos = $dariPawoon['id_grup_pos'];

                if ($dariPawoon['wajib'] === $wajib) {
                    $aturan = [
                        'min_pilih' => min($dariPawoon['min_pilih'], count($isi['opsi'])),
                        'maks_pilih' => min($dariPawoon['maks_pilih'], count($isi['opsi'])),
                    ];
                }
            }

            $grup->fill(['nama_grup' => $isi['nama_grup'], 'wajib' => $wajib] + $aturan)->save();
            $grupDipakai[] = $grup->getKey();

            $opsiLama = $grup->opsi()->get()->keyBy('id_opsi');
            $opsiDipakai = [];

            foreach ($isi['opsi'] as $baris) {
                $opsi = $opsiLama->get($baris['id_opsi'] ?? 0) ?? $grup->opsi()->make();
                // Harga opsi asal Pawoon pada menu terpetakan tidak bisa diubah dari form.
                $terkunci = $berharga && $opsi->exists && $opsi->id_opsi_pos !== null;
                $harga = $terkunci ? $opsi->tambahan_harga : (int) $baris['tambahan_harga'];
                $asli = $opsi->exists ? null : $opsiPawoon->pull($baris['id_opsi_pos'] ?? '');

                if ($asli !== null) {
                    $opsi->id_opsi_pos = $asli['id_opsi_pos'];
                    $harga = $asli['tambahan_harga'];
                }

                $opsi->fill(['nama_opsi' => $baris['nama_opsi'], 'tambahan_harga' => $harga])->save();
                $opsiDipakai[] = $opsi->getKey();
            }

            $opsiLama->except($opsiDipakai)->each->delete();
        }

        // Grup varian diatur dari Pawoon, jadi tidak bisa dihapus lewat form.
        $grupLama->except($grupDipakai)->reject->dari_varian->each->delete();
    }

    // Nama yang diubah Owner di pratinjau grup Varian dipindahkan ke grup yang baru dibuat.
    /** @param  list<array<string, mixed>>  $daftar */
    private function namaiVarian(Menu $menu, array $daftar): void
    {
        $isi = collect($daftar)->first(fn (array $g): bool => ($g['asal'] ?? null) === 'varian' && empty($g['id_grup']));
        $grup = $isi === null ? null : $menu->grupOpsi()->where('dari_varian', true)->where('id_grup_pos', $isi['id_grup_pos'] ?? '')->first();

        if ($grup === null) {
            return;
        }

        $grup->update(['nama_grup' => $isi['nama_grup']]);

        foreach ($isi['opsi'] as $baris) {
            $grup->opsi()->where('id_produk_pos', $baris['id_produk_pos'] ?? '')->update(['nama_opsi' => $baris['nama_opsi']]);
        }
    }

    // Grup varian: hanya nama grup, nama pilihan, dan harga yang bisa diubah; jumlah pilihannya tetap.
    /** @param  array<string, mixed>  $isi */
    private function simpanVarian(MenuOptionGroup $grup, array $isi): void
    {
        $grup->update(['nama_grup' => $isi['nama_grup']]);
        $opsi = $grup->opsi()->get()->keyBy('id_opsi');

        foreach ($isi['opsi'] as $baris) {
            $opsi->get($baris['id_opsi'] ?? 0)?->update(['nama_opsi' => $baris['nama_opsi'], 'tambahan_harga' => (int) $baris['tambahan_harga']]);
        }
    }

    // Kategori yang sama dengan beda huruf besar memakai ejaan yang sudah ada di daftar kategori.
    private function ejaanKategori(string $kategori): string
    {
        $ada = collect($this->kategori->nama())->first(fn (string $k): bool => mb_strtolower($k) === mb_strtolower($kategori));

        // Kategori baru yang diketik di form ikut kena batas jumlah kategori.
        if ($ada === null) {
            $this->kategori->pastikanMuat('kategori');
        }

        return $ada ?? $kategori;
    }

    // Kategori tenant, untuk filter dan saran isian; yang belum punya menu ikut tampil.
    /** @return list<string> */
    private function daftarKategori(): array
    {
        return $this->kategori->nama();
    }
}
