<?php

namespace App\Http\Controllers\Owner;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Table;
use App\Models\Tenant;
use App\Services\Billing\SubscriptionBilling;
use App\Services\Midtrans\MidtransException;
use App\Services\Report\InvoicePdf;
use App\Support\Format;
use App\Support\MasaLangganan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** T-13 Langganan & Tagihan. Seluruh query sudah dibatasi ke tenant aktif oleh global scope. */
class SubscriptionController extends Controller
{
    /** Kuota dianggap hampir penuh mulai persentase ini. TBD: KT-93. */
    private const AMBANG_KUOTA = 0.8;

    // Layanan penagihan langganan.
    public function __construct(private readonly SubscriptionBilling $billing) {}

    // Halaman utama T-13: paket aktif, pemakaian kuota, riwayat tagihan, dan modal.
    public function index(Request $request): View
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $langganan = Subscription::terkini();

        if ($langganan === null) {
            // Tidak terjadi lewat alur normal: tenant aktif selalu punya langganan.
            return view('placeholder', ['title' => 'Langganan & Tagihan']);
        }

        $pemakaian = $this->pemakaian();

        // Semua data halaman disusun di sini.
        return view('owner.subscription', [
            'businessName' => $tenant->nama_usaha,
            'reminderDays' => (int) config('ordexa.langganan.pengingat_hari'),
            'subscription' => [
                'status' => $langganan->status->value,
                'masa_coba' => $langganan->masa_coba,
                'nama_paket' => $langganan->paket->nama_paket,
                'harga' => $langganan->paket->harga,
                'tanggal_berakhir' => $langganan->tanggal_berakhir,
                'sisa_hari' => ($sisa = MasaLangganan::sisaHari($langganan)) === null ? null : max(0, $sisa),
                // Hari terakhir masa tenggang (KT-11); hanya tampil saat status Masa Tenggang.
                'akhir_tenggang' => $langganan->status === SubscriptionStatus::MasaTenggang ? MasaLangganan::akhirTenggang($langganan) : null,
            ],
            'usage' => [
                ['label' => 'Menu aktif', 'used' => $pemakaian['menu'], 'max' => $langganan->paket->maksMenu(), 'unit' => 'menu'],
                ['label' => 'Meja aktif', 'used' => $pemakaian['meja'], 'max' => $langganan->paket->maksMeja(), 'unit' => 'meja'],
            ],
            'usageNote' => $this->catatanKuota($langganan->paket, $pemakaian) ?? $this->catatanGantiPaket($langganan),
            // Catatan kuota hampir penuh berwarna kuning, yang sudah penuh merah; catatan lain tetap abu-abu.
            'usageNoteTone' => $this->catatanKuota($langganan->paket, $pemakaian) === null ? 'default'
                : ($this->kuotaPenuh($langganan->paket, $pemakaian) ? 'danger' : 'warning'),
            'invoices' => $this->tagihan($request),
            'plans' => $this->pilihanPaket($langganan->paket, $pemakaian, $langganan->masa_coba),
            'payment' => $this->pembayaranBerjalan($request, $tenant),
            'success' => $this->berhasil($request),
        ]);
    }

    /** Perpanjang, Ubah Paket, dan Coba Lagi: hanya QRIS. */
    public function payWithQris(Request $request): RedirectResponse
    {
        // Aksi hanya perpanjang atau ganti paket.
        $data = $request->validate([
            'aksi' => ['required', Rule::in(['perpanjang', 'ganti'])],
            'id_paket' => ['required_if:aksi,ganti', 'nullable', 'integer'],
        ], ['id_paket.required_if' => 'Pilih paket yang berbeda dari paket saat ini.']);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $langganan = Subscription::terkini();
        $sekarang = $langganan?->paket;
        abort_if($sekarang === null, 404);

        // Perpanjang memakai paket sekarang; ganti memakai paket pilihan yang sudah diperiksa.
        $paket = $data['aksi'] === 'perpanjang' ? $sekarang : $this->paketBaru((int) $data['id_paket'], $langganan->masa_coba ? null : $sekarang);

        // Buat tagihan QRIS, lalu kembali ke T-13 untuk menampilkan modalnya.
        try {
            $payment = $this->billing->startPayment($tenant, $paket);
        } catch (MidtransException $e) {
            report($e);

            // teks sendiri: tidak ada di Figma
            return redirect()->route('subscription.index')
                ->withErrors(['payment' => 'Layanan pembayaran sedang tidak bisa dihubungi. Coba lagi beberapa saat.']);
        }

        return redirect()->route('subscription.index')
            ->with('bayar', $payment->getKey())
            ->with('aksi', $data['aksi']);
    }

    /** Unduh bukti pembayaran (toast "Bukti diunduh" ditampilkan di sisi tampilan). */
    public function receipt(Request $request, int $payment, InvoicePdf $pdf): Response
    {
        // Pembayaran tenant lain tidak ditemukan karena global scope.
        $bayar = $this->lunas()->findOrFail($payment);
        $langganan = $bayar->langganan;

        // Susun isi PDF lalu kirim sebagai unduhan.
        // teks sendiri: tidak ada di Figma (isi berkas bukti)
        $isi = $pdf->buat('Bukti Pembayaran Langganan', [
            'Kode referensi' => $bayar->referensi_gateway,
            'Nama usaha' => $request->attributes->get('tenant')->nama_usaha,
            'Paket' => $langganan->paket->nama_paket,
            'Periode' => Format::periode($langganan->tanggal_mulai, $langganan->tanggal_berakhir),
            'Nominal' => Format::rupiah($bayar->jumlah),
            'Metode' => $bayar->metode->label(),
            'Dibayar pada' => Format::tanggal($bayar->waktu_bayar).', '.Format::jam($bayar->waktu_bayar),
            'Status' => 'Lunas',
        ], 'Dokumen ini dibuat otomatis oleh Ordexa dan sah tanpa tanda tangan.');

        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="bukti-'.$bayar->referensi_gateway.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Pembayaran langganan yang lunas milik tenant aktif. */
    private function lunas(): Builder
    {
        return Payment::query()->with('langganan.paket')
            ->where('jenis_pembayaran', PaymentType::Langganan)
            ->where('status_pembayaran', PaymentStatus::Dibayar);
    }

    // Riwayat tagihan, 7 baris per halaman.
    private function tagihan(Request $request)
    {
        // TBD: KT-94 riwayat hanya memuat pembayaran yang lunas.
        return $this->lunas()
            ->orderByDesc('waktu_bayar')->orderByDesc('id_pembayaran')
            ->paginate(7)
            // "lunas" tidak ikut, supaya dialog berhasil tidak muncul lagi saat pindah halaman.
            ->appends($request->except(['page', 'lunas', 'pilih']))
            ->through(fn (Payment $bayar): array => [
                'tanggal_bayar' => $bayar->waktu_bayar,
                'periode_mulai' => $bayar->langganan->tanggal_mulai,
                'periode_selesai' => $bayar->langganan->tanggal_berakhir,
                'nama_paket' => $bayar->langganan->paket->nama_paket,
                'nominal' => $bayar->jumlah,
                'metode' => $bayar->metode->label(),
                'status_label' => 'Lunas',
                'status_color' => $bayar->status_pembayaran->color(),
                'unduh_url' => route('subscription.receipt', ['payment' => $bayar->getKey()], absolute: false),
            ]);
    }

    // Jumlah menu dan meja yang sudah dipakai.
    /** @return array{menu: int, meja: int} */
    private function pemakaian(): array
    {
        // TBD: KT-93 menu bertanda habis tetap memakai kuota.
        return ['menu' => Menu::query()->count(), 'meja' => Table::query()->count()];
    }

    // Benar bila meja atau menu sudah mencapai batas paket.
    /** @param  array{menu: int, meja: int}  $pemakaian */
    private function kuotaPenuh(SubscriptionPlan $sekarang, array $pemakaian): bool
    {
        foreach (['meja' => $sekarang->maksMeja(), 'menu' => $sekarang->maksMenu()] as $unit => $maks) {
            if ($maks !== null && $pemakaian[$unit] >= $maks) {
                return true;
            }
        }

        return false;
    }

    /**
     * Teks kuota meja mengikuti frame T-13; varian menu dan tanpa paket lebih tinggi: teks sendiri.
     *
     * @param  array{menu: int, meja: int}  $pemakaian
     */
    private function catatanKuota(SubscriptionPlan $sekarang, array $pemakaian): ?string
    {
        // Cek meja lalu menu; yang hampir penuh pertama yang diberi catatan.
        foreach (['meja' => $sekarang->maksMeja(), 'menu' => $sekarang->maksMenu()] as $unit => $maks) {
            if ($maks === null || $pemakaian[$unit] < $maks * self::AMBANG_KUOTA) {
                continue;
            }

            // Sudah mencapai batas disebut "penuh", baru mendekati batas disebut "hampir penuh". teks sendiri: tidak ada di Figma.
            $keadaan = $pemakaian[$unit] >= $maks ? 'penuh' : 'hampir penuh';

            $batas = fn (SubscriptionPlan $paket): ?int => $unit === 'meja' ? $paket->maksMeja() : $paket->maksMenu();
            $lebih = SubscriptionPlan::query()->aktif()->orderBy('harga')->get()
                ->first(fn (SubscriptionPlan $paket) => $batas($paket) === null || $batas($paket) > $maks);

            if ($lebih === null) {
                return "Kuota {$unit} {$keadaan}.";
            }

            $daya = $batas($lebih) === null ? "{$unit} tanpa batas" : 'hingga '.Format::angka($batas($lebih))." {$unit}";

            return "Kuota {$unit} {$keadaan}. Paket {$lebih->nama_paket} mendukung {$daya}.";
        }

        return null;
    }

    /** Periode yang berasal dari ganti paket (frame "T-13 (paket Pro)"). TBD: KT-93. */
    private function catatanGantiPaket(Subscription $langganan): ?string
    {
        $terakhir = $this->lunas()->orderByDesc('waktu_bayar')->orderByDesc('id_pembayaran')->limit(2)->get();

        if ($terakhir->count() < 2 || $terakhir[1]->langganan->id_paket === $terakhir[0]->langganan->id_paket
            || $terakhir[0]->id_pesanan_atau_langganan !== $langganan->getKey()) {
            return null;
        }

        return "Semua batas paket {$langganan->paket->nama_paket} berlaku sampai ".Format::tanggal($langganan->tanggal_berakhir).'.';
    }

    /**
     * Paket Aktif, ditambah paket saat ini walaupun sudah Nonaktif. Selama masa coba belum ada paket yang dibeli,
     * jadi semuanya bisa dipilih.
     *
     * @param  array{menu: int, meja: int}  $pemakaian
     * @return list<array<string, mixed>>
     */
    private function pilihanPaket(SubscriptionPlan $sekarang, array $pemakaian, bool $coba): array
    {
        return SubscriptionPlan::query()
            ->where(fn (Builder $q) => $q->where('status_paket', PlanStatus::Aktif)->orWhere('id_paket', $sekarang->id_paket))
            ->orderBy('harga')->orderBy('id_paket')->get()
            ->map(fn (SubscriptionPlan $paket): array => [
                'id_paket' => $paket->id_paket,
                'nama_paket' => $paket->nama_paket,
                'harga' => $paket->harga,
                'ringkasan' => $paket->ringkasan('integrasi POS Pawoon'),
                'saat_ini' => ! $coba && $paket->id_paket === $sekarang->id_paket,
                'alasan_nonaktif' => ! $coba && $paket->id_paket === $sekarang->id_paket ? null : $this->alasanTolak($paket, $pemakaian),
            ])->all();
    }

    /**
     * TBD: KT-09 pindah ke paket yang batasnya di bawah pemakaian saat ini ditolak.
     * Teks meja mengikuti frame "T-13 · Ubah Paket"; varian menu: teks sendiri.
     */
    private function alasanTolak(SubscriptionPlan $paket, array $pemakaian): ?string
    {
        return Collection::make(['meja' => [$paket->maksMeja(), 'meja aktif'], 'menu' => [$paket->maksMenu(), 'menu']])
            ->filter(fn (array $batas, string $unit) => $batas[0] !== null && $pemakaian[$unit] > $batas[0])
            ->map(fn (array $batas, string $unit) => 'Tidak bisa dipilih: ada '.Format::angka($pemakaian[$unit])." {$batas[1]}, {$paket->nama_paket} maks. ".Format::angka($batas[0])." {$unit}.")
            ->first();
    }

    // Paket tujuan ganti paket ($sekarang null selama masa coba), ditolak bila sama, tidak dijual, atau kuotanya kurang.
    private function paketBaru(int $id, ?SubscriptionPlan $sekarang): SubscriptionPlan
    {
        $paket = SubscriptionPlan::query()->aktif()->find($id);

        // teks sendiri: tidak ada di Figma
        $galat = match (true) {
            $id === $sekarang?->id_paket => 'Pilih paket yang berbeda dari paket saat ini.',
            $paket === null => 'Paket ini sudah tidak tersedia. Pilih paket lain.',
            default => $this->alasanTolak($paket, $this->pemakaian()),
        };

        if ($galat !== null) {
            throw ValidationException::withMessages(['id_paket' => $galat]);
        }

        return $paket;
    }

    /** Modal QRIS, sekali sesudah tombol bayar. */
    private function pembayaranBerjalan(Request $request, Tenant $tenant): ?array
    {
        $payment = ($id = $request->session()->get('bayar')) ? Payment::query()->find($id) : null;

        if ($payment === null) {
            return null;
        }

        $data = $this->billing->checkoutData($tenant, $payment);
        $aksi = $request->session()->get('aksi') === 'ganti' ? 'ganti' : 'perpanjang';

        return $data + [
            'judul' => ($aksi === 'ganti' ? 'Ganti ke ' : 'Perpanjang ').$data['nama_paket'],
            'aksi' => $aksi,
            'success_url' => route('subscription.index', ['lunas' => $payment->getKey()], absolute: false),
        ];
    }

    /** Dialog berhasil (?lunas=), hanya untuk pembayaran lunas milik tenant ini yang masih baru. */
    private function berhasil(Request $request): ?array
    {
        $bayar = $request->filled('lunas')
            ? $this->lunas()->where('updated_at', '>=', now()->subHour())->find($request->integer('lunas'))
            : null;

        if ($bayar === null) {
            return null;
        }

        $langganan = $bayar->langganan;
        $paket = $langganan->paket;

        // Bandingkan dengan langganan yang baru ditutup untuk tahu ini perpanjangan, ganti paket, atau pembelian sesudah masa coba.
        $ditutup = Subscription::query()->with('paket')->whereKeyNot($langganan->getKey())
            ->where('status', SubscriptionStatus::Berakhir)
            ->orderByDesc('updated_at')->orderByDesc('id_langganan')->first();
        $sebelumnya = $ditutup?->masa_coba ? null : $ditutup?->paket;
        $ganti = $sebelumnya !== null && $sebelumnya->id_paket !== $paket->id_paket;

        return [
            'judul' => $ganti || $ditutup?->masa_coba ? "Paket {$paket->nama_paket} sudah aktif" : 'Langganan diperpanjang',
            'keterangan' => $ganti
                ? $this->perubahanBatas($sebelumnya, $paket)
                : "Paket {$paket->nama_paket} aktif sampai ".Format::tanggal($langganan->tanggal_berakhir).'.',
            'nama_paket' => $paket->nama_paket,
            'periode_mulai' => $langganan->tanggal_mulai,
            'periode_selesai' => $langganan->tanggal_berakhir,
            'nominal' => $bayar->jumlah,
            'dibayar_pada' => $bayar->waktu_bayar,
        ];
    }

    /** Kalimat kenaikan ke Pro mengikuti frame Figma; arah turun dan batas lain: teks sendiri. */
    private function perubahanBatas(SubscriptionPlan $lama, SubscriptionPlan $baru): string
    {
        $meja = $baru->maksMeja();
        $arah = $meja === null || ($lama->maksMeja() !== null && $meja > $lama->maksMeja()) ? 'naik' : 'turun';
        $kalimatMeja = $meja === null ? 'Meja kini tanpa batas' : "Batas meja {$arah} menjadi ".Format::angka($meja);
        $kalimatMenu = $baru->maksMenu() === null ? 'menu tanpa batas' : 'menu maksimal '.Format::angka($baru->maksMenu());

        return "{$kalimatMeja} dan {$kalimatMenu}.";
    }
}
