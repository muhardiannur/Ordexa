<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\PrintTablesRequest;
use App\Http\Requests\Owner\StoreTablesRequest;
use App\Http\Requests\Owner\UpdateTableRequest;
use App\Models\Table;
use App\Models\Tenant;
use App\Services\QrCode\TableQrGenerator;
use App\Support\Format;
use App\Support\KuotaPaket;
use App\Support\SetupAwal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** T-07 Manajemen Meja & QR dan T-08 Cetak Kode QR. */
class TableController extends Controller
{
    private const PER_HALAMAN = 12;

    /** Batas sekali tambah pada paket tanpa batas meja. TBD: KT-27. */
    private const MAKS_SEKALI = 50;

    /** Sesi penanda badge "Baru" dan lamanya (menit), supaya tetap ada saat pindah halaman. */
    private const SESI_BARU = 'meja_baru';

    private const BARU_MENIT = 10;

    // Pembuat kode, gambar, dan PDF QR.
    public function __construct(private readonly TableQrGenerator $qr) {}

    // Grid kartu meja, urut pembuatan, dengan pencarian sebelum dipaginasi.
    public function index(Request $request): View|RedirectResponse
    {
        $tenant = $this->tenant($request);
        $q = is_string($isian = $request->query('q')) ? trim($isian) : '';
        $cari = '%'.mb_strtolower(strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_'])).'%';

        $meja = Table::query()
            ->when($q !== '', fn (Builder $b) => $b->whereRaw("lower(nomor_meja) like ? escape '!'", [$cari]))
            ->orderBy('id_meja')
            ->paginate(self::PER_HALAMAN)->withQueryString();

        if ($meja->isEmpty() && $meja->total() > 0) {
            return redirect()->to($meja->url($meja->lastPage()));
        }

        $baru = $this->mejaBaru($request);

        $meja->through(function (Table $m) use ($tenant, $baru): array {
            $alamat = $this->qr->alamat($tenant, $m);

            return [
                'id_meja' => $m->id_meja,
                'nama' => $m->nomor_meja,
                'kode' => $m->kode_qr,
                'dibuat' => $m->created_at,
                'baru' => in_array($m->id_meja, $baru, true),
                'alamat' => $alamat,
                'qr' => $this->qr->svg($alamat),
            ];
        });

        $paket = KuotaPaket::paket();
        $sisa = KuotaPaket::sisaMeja();

        return view('owner.tables.index', [
            'meja' => $meja,
            'q' => $q,
            'totalMeja' => Table::query()->count(),
            'namaPaket' => $paket?->nama_paket,
            'namaUsaha' => $tenant->nama_usaha,
            'sisaKuota' => $sisa,
            'maksSekali' => $sisa ?? self::MAKS_SEKALI,
            // Untuk pratinjau nama di modal Tambah Meja.
            'namaBerikutnya' => Table::namaBerikutnya(1)[0],
            // Untuk "Pilih meja tertentu" di modal cetak.
            'semuaMeja' => Table::query()->orderBy('id_meja')->pluck('nomor_meja', 'id_meja')->all(),
            'banners' => [SetupAwal::banner($request, [5])],
        ]);
    }

    // Tambah sejumlah meja sekaligus dalam satu transaksi.
    public function store(StoreTablesRequest $request): RedirectResponse
    {
        $jumlah = (int) $request->validated('jumlah');

        [$meja, $pertama] = DB::transaction(function () use ($jumlah): array {
            KuotaPaket::kunci();
            $sisa = KuotaPaket::sisaMeja();

            if ($sisa !== null && $jumlah > $sisa) {
                throw ValidationException::withMessages(['jumlah' => 'Melebihi sisa kuota paket ('.Format::angka($sisa).' meja)']);
            }

            if ($sisa === null && $jumlah > self::MAKS_SEKALI) {
                // teks sendiri: tidak ada di Figma
                throw ValidationException::withMessages(['jumlah' => 'Maksimal '.self::MAKS_SEKALI.' meja sekali tambah.']);
            }

            $pertama = ! Table::query()->exists();
            $meja = collect(Table::namaBerikutnya($jumlah))
                ->map(fn (string $nama): Table => Table::query()->create(['nomor_meja' => $nama, 'kode_qr' => $this->qr->kodeBaru()]));

            return [$meja, $pertama];
        });

        $request->session()->put(self::SESI_BARU, [
            'id' => $meja->map->getKey()->all(),
            'sampai' => now()->addMinutes(self::BARU_MENIT)->getTimestamp(),
        ]);

        return redirect()->to(SetupAwal::tujuan($request, 'tables.index'))
            ->with('toast', ['variant' => 'success', 'message' => $this->pesanTambah($meja->pluck('nomor_meja')->all(), $pertama)]);
    }

    // Ganti nama satu meja; QR yang sudah ditempel tetap berlaku.
    public function update(UpdateTableRequest $request, Table $meja): RedirectResponse
    {
        $lama = $meja->nomor_meja;
        $meja->update(['nomor_meja' => $request->validated('nomor_meja')]);

        return redirect()->back(fallback: route('tables.index'))
            ->with('toast', ['variant' => 'success', 'message' => "{$lama} diubah menjadi {$meja->nomor_meja}"]);
    }

    // Hapus meja; kode QR lamanya tidak dikenali lagi, riwayat pesanan tetap.
    public function destroy(Table $meja): RedirectResponse
    {
        $meja->delete();

        return redirect()->back(fallback: route('tables.index'))
            ->with('toast', ['variant' => 'success', 'message' => "{$meja->nomor_meja} dihapus"]);
    }

    // Unduh QR satu meja.
    public function qr(Request $request, Table $meja): Response
    {
        $nama = 'qr-'.(Str::slug($meja->nomor_meja) ?: $meja->kode_qr).'.png';

        return response($this->qr->png($this->qr->alamat($this->tenant($request), $meja)), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => "attachment; filename=\"{$nama}\"",
        ]);
    }

    // T-08: PDF semua atau sebagian meja. "Unduh PDF" mengunduh, "Cetak" membuka di browser.
    public function print(PrintTablesRequest $request): Response|RedirectResponse
    {
        $tenant = $this->tenant($request);
        $pilih = $request->validated('cakupan') === 'pilih';
        $id = array_map('intval', $pilih ? $request->validated('meja') : []);

        $meja = Table::query()->when($pilih, fn (Builder $q) => $q->whereKey($id))->orderBy('id_meja')->get();

        if ($meja->isEmpty() || ($pilih && $meja->count() !== count($id))) {
            // teks sendiri: tidak ada di Figma
            return redirect()->route('tables.index')->with('toast', ['variant' => 'error', 'message' => 'Meja yang dipilih tidak ditemukan. Muat ulang halaman.']);
        }

        $kartu = $meja->map(fn (Table $m): array => ['nama' => $m->nomor_meja, 'alamat' => $this->qr->alamat($tenant, $m)])->all();
        $cara = $request->boolean('unduh', true) ? 'attachment' : 'inline';

        return response($this->qr->pdf($kartu, $tenant->nama_usaha, $request->isiKartu()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$cara}; filename=\"qr-meja-{$tenant->slug}.pdf\"",
        ]);
    }

    // Teks toast mengikuti Figma: meja pertama, atau jumlah beserta rentang namanya.
    /** @param  list<string>  $nama */
    private function pesanTambah(array $nama, bool $pertama): string
    {
        if (count($nama) === 1) {
            // teks sendiri: tidak ada di Figma untuk satu meja yang bukan pertama
            return $pertama ? "{$nama[0]} ditambahkan, QR siap diunduh" : "{$nama[0]} ditambahkan";
        }

        $akhir = preg_replace('/^Meja\s+/', '', $nama[count($nama) - 1]);

        return count($nama)." meja ditambahkan ({$nama[0]}-{$akhir})";
    }

    // Nomor meja yang masih bertanda baru.
    /** @return list<int> */
    private function mejaBaru(Request $request): array
    {
        $isi = $request->session()->get(self::SESI_BARU);

        return is_array($isi) && $isi['sampai'] >= now()->getTimestamp() ? $isi['id'] : [];
    }

    // Tenant milik Owner yang sedang masuk.
    private function tenant(Request $request): Tenant
    {
        return $request->attributes->get('tenant');
    }
}
