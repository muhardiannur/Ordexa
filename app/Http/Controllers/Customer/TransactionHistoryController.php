<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\HistoryAccessMail;
use App\Models\Order;
use App\Support\PelacakPesanan;
use App\Support\StrukPesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

/** C-11 Riwayat Transaksi dan C-12 Akses Riwayat lewat tautan email. Hanya tenant yang dibuka (KT-38). */
class TransactionHistoryController extends CustomerController
{
    /** Umur tautan akses, menit. */
    private const BERLAKU_MENIT = 15;

    /** Jeda sebelum boleh meminta tautan lagi, detik (KT-104). */
    private const JEDA_DETIK = 45;

    /** Batas tautan per email per jam, supaya kotak masuk orang lain tidak bisa dibanjiri. */
    private const MAKS_PER_JAM = 5;

    /** Pilihan rentang cepat di bottom sheet filter => jumlah hari termasuk hari ini. */
    private const PERIODE = ['hari_ini' => 1, '7' => 7, '30' => 30];

    // C-11. Alamat bertanda tangan dari email juga mendarat di sini.
    public function index(Request $request, string $tenant): View|RedirectResponse
    {
        if ($request->query('signature') !== null) {
            return $this->bukaTautan($request, $tenant);
        }

        $sesi = $this->sesi($request);
        $email = $sesi->emailRiwayat();
        $sendiri = $sesi->pesanan();

        if ($email === null && $sendiri === []) {
            return redirect()->route('customer.history.access', $tenant);
        }

        $filter = $this->filter($request);

        // Tanpa email terbukti, yang tampil hanya pesanan dari perangkat ini. TBD: KT-121.
        $transaksi = Order::query()
            ->where(fn (Builder $q) => $q->whereKey($sendiri)
                ->when($email !== null, fn (Builder $atau) => $atau->orWhere('email_customer', $email)))
            ->whereIn('status_pesanan', match ($filter['status']) {
                'lunas' => [OrderStatus::PesananDiterima, OrderStatus::Selesai],
                'dibatalkan' => [OrderStatus::Dibatalkan],
                default => [OrderStatus::PesananDiterima, OrderStatus::Selesai, OrderStatus::Dibatalkan],
            })
            ->when($filter['dari'], fn (Builder $q, Carbon $dari) => $q->where('waktu_dibuat', '>=', $dari->startOfDay()))
            ->when($filter['sampai'], fn (Builder $q, Carbon $sampai) => $q->where('waktu_dibuat', '<=', $sampai->endOfDay()))
            ->with('pembayaran')
            ->latest('waktu_dibuat')->latest('id_pesanan')
            ->get()
            ->map(fn (Order $p): array => $this->baris($p, $tenant, $this->asalRiwayat($request)));

        $asal = $this->asalRiwayat($request);

        return view('customer.history.index', [
            'tenant' => $this->tenant($request),
            'transaksi' => $transaksi,
            'email' => $email,
            'filter' => $filter,
            // Dibuka dari C-07: kembali ke sana, selain itu ke menu.
            'urlKembali' => $asal === [] ? $this->alamatMenu($request) : route('customer.order.status', [$tenant, $asal['asal']]),
            'asal' => $asal['asal'] ?? null,
            'urlReset' => route('customer.history', [$tenant] + $asal),
            'urlAkses' => route('customer.history.access', $tenant),
        ]);
    }

    // C-12: isi email, tautan terkirim, atau tautan sudah tidak berlaku.
    public function access(Request $request): View
    {
        return view('customer.history.access', [
            'tenant' => $this->tenant($request),
            'state' => $request->session()->get('akses', 'awal'),
            'email' => $request->session()->get('akses_email', $this->sesi($request)->email()),
            'jeda' => (int) $request->session()->get('akses_jeda', 0),
            'urlMenu' => $this->alamatMenu($request),
        ]);
    }

    // "Kirim Tautan Akses". Jawabannya sama untuk email yang punya transaksi maupun tidak.
    public function send(Request $request, string $tenant): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        $email = $request->validate(['email' => ['required', 'string', 'email:rfc,filter', 'max:255']])['email'];
        $toko = $this->tenant($request);
        $kunci = $toko->getKey().':'.sha1($email);

        if (! RateLimiter::tooManyAttempts("tautan:{$kunci}", 1)) {
            RateLimiter::hit("tautan:{$kunci}", self::JEDA_DETIK);

            // Email tanpa transaksi di sini tidak dikirimi apa pun.
            if (! RateLimiter::tooManyAttempts("tautan-jam:{$kunci}", self::MAKS_PER_JAM)
                && Order::query()->where('email_customer', $email)->exists()) {
                RateLimiter::hit("tautan-jam:{$kunci}", 3600);

                // Alamat dari APP_URL, bukan dari header Host permintaan.
                $path = URL::temporarySignedRoute('customer.history', now()->addMinutes(self::BERLAKU_MENIT), ['tenant' => $tenant, 'email' => $email], absolute: false);
                Mail::to($email)->queue(new HistoryAccessMail($toko->nama_usaha, rtrim((string) config('app.url'), '/').$path));
            }
        }

        return redirect()->route('customer.history.access', $tenant)->with([
            'akses' => 'terkirim',
            'akses_email' => $email,
            'akses_jeda' => RateLimiter::availableIn("tautan:{$kunci}"),
        ]);
    }

    // Tautan yang sah membuktikan pemilik email; alamatnya lalu dibersihkan dari URL.
    private function bukaTautan(Request $request, string $tenant): RedirectResponse
    {
        $email = $request->query('email');

        if (! $request->hasValidRelativeSignature() || ! is_string($email)) {
            return redirect()->route('customer.history.access', $tenant)->with('akses', 'kedaluwarsa');
        }

        $request->session()->regenerate();
        $this->sesi($request)->bukaRiwayat($email);

        return redirect()->route('customer.history', $tenant);
    }

    // Isian filter yang tidak dikenali diabaikan.
    /** @return array{status: ?string, periode: ?string, dari: ?Carbon, sampai: ?Carbon} */
    private function filter(Request $request): array
    {
        $status = $request->query('status');
        $periode = $request->query('periode');
        $periode = is_string($periode) && isset(self::PERIODE[$periode]) ? $periode : null;
        $tanggal = fn (string $nama): ?Carbon => is_string($v = $request->query($nama)) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)
            ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $v), null, false) : null;

        return [
            'status' => in_array($status, ['lunas', 'dibatalkan'], true) ? $status : null,
            'periode' => $periode,
            'dari' => $periode ? today()->subDays(self::PERIODE[$periode] - 1) : $tanggal('dari'),
            'sampai' => $periode ? today() : $tanggal('sampai'),
        ];
    }

    // Satu baris C-11: badge hanya Lunas atau Dibatalkan.
    /**
     * @param  array<string, string>  $asal
     * @return array<string, mixed>
     */
    private function baris(Order $p, string $tenant, array $asal): array
    {
        $bayar = $p->pembayaran->sortByDesc('id_pembayaran');
        $metode = ($bayar->firstWhere('status_pembayaran', PaymentStatus::Dibayar) ?? $bayar->first())?->metode;

        return [
            'kode_pesanan' => $p->kode_pesanan,
            'waktu' => $p->waktu_dibuat,
            'total' => $p->total_harga,
            'metode' => $metode === null ? 'QRIS' : StrukPesanan::metode($metode),
            'status' => PelacakPesanan::lunas($p) ? 'lunas' : 'dibatalkan',
            'url' => route('customer.receipt', [$tenant, $p->kode_pesanan] + $asal),
        ];
    }
}
