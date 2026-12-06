<?php

namespace App\Http\Controllers\Owner;

use App\Enums\PosConnectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveMappingRequest;
use App\Models\Menu;
use App\Models\MenuPosMapping;
use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Services\Menu\HargaMenu;
use App\Services\Menu\PelengkapMenu;
use App\Services\Menu\PemetaanMenu;
use App\Services\Menu\PencocokMenu;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonProductService;
use App\Support\Format;
use App\Support\PemberitahuanHarga;
use App\Support\SetupAwal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** T-14 Pengaturan POS Kasir: Pemetaan Menu. Baris = produk Pawoon, pilihan = menu Ordexa. */
class PosMappingController extends Controller
{
    private const PER_HALAMAN = 7;

    /** Jumlah nama yang disebut di banner dan toast; lebih dari itu cukup angkanya. */
    private const SEBUT_NAMA = 3;

    // Pembaru produk, pencocok nama, dan penyimpan pemetaan.
    public function __construct(
        private readonly PawoonProductService $produk,
        private readonly PencocokMenu $pencocok,
        private readonly PemetaanMenu $pemetaan,
        private readonly PelengkapMenu $pelengkap,
        private readonly HargaMenu $harga,
    ) {}

    // Daftar produk, yang belum terhubung di atas, beserta ringkasan dari seluruh data.
    public function index(Request $request): View|RedirectResponse
    {
        // Hasil "Cocokkan Otomatis" tanpa JavaScript: belum disimpan, hanya terpilih di form.
        $usulan = (array) $request->session()->get('usulan', []);

        // Produk yang tampil: yang masih ada, ditambah yang hilang tetapi masih berpasangan.
        $daftar = PosProduct::query()->utama()
            ->withCount(['varian' => fn (Builder $q) => $q->whereNull('hilang_sejak')])
            ->where(fn (Builder $q) => $q->whereNull('hilang_sejak')->orWhereHas('pemetaan'))
            ->with('pemetaan')
            // Terhubung berarti produknya masih ada dan punya pasangan.
            ->orderByRaw('case when pos_products.hilang_sejak is null and exists (select 1 from menu_pos_mappings m where m.id_tenant = pos_products.id_tenant and m.id_produk_pos = pos_products.id_produk_pos) then 1 else 0 end')
            ->orderByDesc('produk_baru')->orderBy('nama')->orderBy('id')
            ->paginate(self::PER_HALAMAN)->withQueryString();

        if ($daftar->isEmpty() && $daftar->total() > 0) {
            return redirect()->to($daftar->url($daftar->lastPage()));
        }

        $daftar->through(function (PosProduct $p) use ($usulan): array {
            // Yang tampil bisa berbeda dari yang tersimpan selama usulan belum disimpan.
            $idMenu = array_key_exists($p->id_produk_pos, $usulan) ? $usulan[$p->id_produk_pos] : $p->pemetaan?->id_menu;

            return [
                'id_produk_pos' => $p->id_produk_pos,
                'nama' => $p->nama,
                'sku' => $p->kodeTampil(),
                'kategori' => $p->nama_kategori,
                'harga' => $p->harga,
                'id_menu' => $p->pemetaan?->id_menu,
                'id_menu_tampil' => $idMenu,
                // Produk hilang ditandai, bukan dibuang. TBD: KT-22.
                'status' => $p->hilang_sejak !== null ? 'tidak_ditemukan' : ($idMenu !== null ? 'terhubung' : 'tidak_dihubungkan'),
                'baru' => $p->produk_baru,
            ];
        });

        $menu = Menu::query()->with(['pemetaan.produk', 'grupOpsi.opsi.produkVarian'])->orderBy('nama_menu')->orderBy('id_menu')->get();
        $belum = $menu->reject->sudahTerpetakan();

        return view('owner.pos.mapping', [
            'produk' => $daftar,
            // "Sudah terpakai" hanya untuk pasangan yang masih berlaku.
            'daftarMenu' => $menu->map(fn (Menu $m): array => [
                'id_menu' => $m->id_menu,
                'nama' => $m->nama_menu,
                'dipakai_oleh' => $m->pemetaan?->produk !== null && $m->pemetaan->produk->hilang_sejak === null ? $m->pemetaan->id_produk_pos : null,
            ])->all(),
            'usulan' => $usulan,
            'pasanganTersimpan' => MenuPosMapping::query()->pluck('id_menu', 'id_produk_pos')->all(),
            'adaProduk' => PosProduct::query()->exists(),
            'adaMenu' => $menu->isNotEmpty(),
            'totalProduk' => PosProduct::query()->tersedia()->utama()->count(),
            'totalMenu' => $menu->count(),
            'menuTerhubung' => $menu->count() - $belum->count(),
            'terakhirSinkron' => PosProduct::query()->latest('waktu_impor')->first()?->waktu_impor,
            'posTerhubung' => PosIntegration::query()->where('status_koneksi', PosConnectionStatus::Terhubung)->exists(),
            // Sesaat sesudah impor pertama, dan sesudah simpan supaya pilihan sementara di browser dibuang.
            'baruDiimpor' => (bool) $request->session()->get('baru_diimpor', false),
            'tersimpan' => (bool) $request->session()->get('pemetaan_tersimpan', false),
            'banners' => [
                SetupAwal::banner($request, [4]),
                $this->bannerBelum($belum->reject(fn (Menu $m): bool => in_array($m->id_menu, $usulan, true))->pluck('nama_menu')->all()),
                $usulan === [] ? null : ['jenis' => 'success', 'message' => Format::angka(count(array_filter($usulan))).' menu Ordexa dicocokkan otomatis berdasarkan kemiripan nama. Periksa kembali, lalu simpan pemetaan.'],
                $this->bannerBaru((array) $request->session()->get('produk_baru', [])),
                PemberitahuanHarga::banner(),
            ],
        ]);
    }

    // "Impor Produk dari POS" dan "Perbarui Produk dari POS". Pemetaan lama tidak diubah.
    public function refresh(Request $request): RedirectResponse
    {
        $sudahAda = PosProduct::query()->exists();

        try {
            $hasil = $this->produk->sinkron(PosIntegration::query()->firstOrFail());
        } catch (PawoonException $e) {
            return redirect()->to(SetupAwal::tujuan($request, 'pos.mapping'))
                ->with('toast', ['variant' => 'error', 'message' => $e->pesanPengguna()]);
        }

        // Menu terpetakan yang masih kosong ikut diisi, dan harga opsinya disamakan.
        PemberitahuanHarga::catat([...$hasil['harga'], ...$this->pelengkap->lengkapi()]);

        $balik = redirect()->to(SetupAwal::tujuan($request, 'pos.mapping'))
            ->with('produk_baru', PosProduct::query()->where('produk_baru', true)->orderBy('nama')->pluck('nama')->all());

        // Impor pertama tidak memakai toast; hasilnya terlihat dari tabel.
        return $sudahAda
            ? $balik->with('toast', ['variant' => 'success', 'message' => 'Daftar produk Pawoon diperbarui'])
            : $balik->with('baru_diimpor', true);
    }

    // "Cocokkan Otomatis": hanya mengembalikan perubahan untuk semua halaman, tidak menyimpan.
    public function match(Request $request): JsonResponse|RedirectResponse
    {
        // Pilihan yang belum disimpan ikut dikirim, kosong berarti sedang dilepas.
        $data = $request->validate([
            'pemetaan' => ['sometimes', 'array', 'max:2000'],
            'pemetaan.*' => ['nullable', 'integer'],
        ]);
        $pilihan = $data['pemetaan'] ?? [];

        $produk = PosProduct::query()->tersedia()->utama()->with('pemetaan')->orderBy('nama')->get();
        $menu = Menu::query()->orderBy('nama_menu')->pluck('nama_menu', 'id_menu')->all();

        // Keadaan di layar: pasangan tersimpan yang ditimpa pilihan belum disimpan.
        $kini = $produk->mapWithKeys(function (PosProduct $p) use ($pilihan): array {
            $id = array_key_exists($p->id_produk_pos, $pilihan) ? $pilihan[$p->id_produk_pos] : $p->pemetaan?->id_menu;

            return [$p->id_produk_pos => $id === null ? null : (int) $id];
        })->all();

        $hasil = $this->pencocok->selaraskan($produk->pluck('nama', 'id_produk_pos')->all(), $menu, $kini);
        // Hanya produk yang pasangannya berubah; null berarti dilepas.
        $usulan = array_filter($hasil, fn (?int $id, string|int $p): bool => $id !== $kini[$p], ARRAY_FILTER_USE_BOTH);

        if ($request->expectsJson()) {
            return response()->json(['usulan' => (object) $usulan]);
        }

        $balik = redirect()->to(SetupAwal::tujuan($request, 'pos.mapping'));

        // Hasil yang berubah sudah diumumkan banner hijau, jadi tanpa toast.
        if ($usulan !== []) {
            return $balik->with('usulan', $usulan);
        }

        return $balik->with('toast', $this->toastTanpaPerubahan($produk->pluck('nama', 'id_produk_pos')->all(), $hasil, count($menu)));
    }

    // Toast saat tidak ada yang berubah: hijau bila semuanya terhubung, biru bila masih ada menu atau produk tersisa.
    /**
     * @param  array<string|int, string>  $produk  id_produk_pos => nama, urut nama
     * @param  array<string|int, ?int>  $hasil  id_produk_pos => id_menu yang sedang tampil
     * @return array{variant: string, message: string}
     */
    private function toastTanpaPerubahan(array $produk, array $hasil, int $jumlahMenu): array
    {
        if (count(array_filter($hasil)) < $jumlahMenu) {
            return ['variant' => 'info', 'message' => 'Tidak ada pasangan baru. Pilih sisanya secara manual.'];
        }

        $sisa = array_values(array_intersect_key($produk, array_filter($hasil, 'is_null')));

        if ($sisa === []) {
            return ['variant' => 'success', 'message' => 'Semua menu sudah terhubung'];
        }

        $sebut = count($sisa) <= self::SEBUT_NAMA ? ': '.implode(', ', $sisa) : '';

        return ['variant' => 'info', 'message' => 'Semua menu Ordexa sudah terhubung. '.Format::angka(count($sisa))." produk Pawoon belum ada di menu{$sebut}."];
    }

    // "Simpan Pemetaan".
    public function save(SaveMappingRequest $request): RedirectResponse
    {
        $baru = $this->pemetaan->simpan($request->pemetaan());
        // Harga langsung mengikuti Pawoon; menu yang baru dipasangkan juga dilengkapi.
        PemberitahuanHarga::catat([...$this->harga->selaraskan(), ...$this->pelengkap->lengkapi($baru)]);

        return redirect()->to(SetupAwal::tujuan($request, 'pos.mapping'))
            ->with('toast', ['variant' => 'success', 'message' => 'Pemetaan menu berhasil disimpan'])
            ->with('pemetaan_tersimpan', true);
    }

    // B-05 peringatan: hanya menu tanpa produk POS.
    /** @param  list<string>  $nama */
    private function bannerBelum(array $nama): ?array
    {
        if ($nama === [] || ! PosProduct::query()->exists()) {
            return null;
        }

        $sebut = count($nama) <= self::SEBUT_NAMA ? ': '.implode(', ', $nama) : '';

        return [
            'jenis' => 'warning',
            'message' => Format::angka(count($nama))." menu Ordexa belum punya produk POS{$sebut}. Menu ini belum tampil ke pelanggan sampai terhubung.",
        ];
    }

    // B-05 info sesaat sesudah Perbarui Produk menemukan yang baru.
    /** @param  list<string>  $nama */
    private function bannerBaru(array $nama): ?array
    {
        if ($nama === []) {
            return null;
        }

        $sebut = implode(', ', array_slice($nama, 0, self::SEBUT_NAMA)).(count($nama) > self::SEBUT_NAMA ? ', dan lainnya' : '');

        return ['jenis' => 'info', 'message' => Format::angka(count($nama))." produk baru ditemukan di Pawoon: {$sebut}. Hubungkan ke menu Ordexa jika ingin dijual lewat Ordexa."];
    }
}
