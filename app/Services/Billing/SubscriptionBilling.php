<?php

namespace App\Services\Billing;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Mail\ActivationMail;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\QrisTagihan;
use App\Services\QrCode\QrisQrRenderer;
use App\Support\MasaLangganan;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Pembelian langganan lewat QRIS (P-03 dan T-13) dan akibat pembayarannya.
 * Alurnya: baris langganan "menunggu" -> baris pembayaran per percobaan -> charge Midtrans ->
 * webhook sukses -> activate(). Masa coba gratis aktif lewat startTrial(), tanpa tagihan.
 */
class SubscriptionBilling
{
    // Pembuat tagihan QRIS, pengatur tenant aktif, dan pembuat gambar QR.
    public function __construct(
        private readonly QrisTagihan $tagihan,
        private readonly TenantContext $konteks,
        private readonly QrisQrRenderer $qr,
    ) {}

    /**
     * Pembayaran QRIS yang siap ditampilkan. Yang masih menunggu untuk paket yang sama dipakai
     * ulang; selain itu dibuat percobaan baru dengan order ID baru.
     *
     * @throws MidtransException
     */
    public function startPayment(Tenant $tenant, SubscriptionPlan $paket): Payment
    {
        // Dikunci supaya klik ganda tidak membuat dua tagihan.
        return Cache::lock("bayar-langganan:{$tenant->getKey()}", 60)->block(15, fn (): Payment => $this->konteks->run($tenant, function () use ($paket): Payment {
            // QR lama yang masih berlaku untuk paket yang sama dipakai lagi.
            $lama = Payment::query()
                ->where('jenis_pembayaran', PaymentType::Langganan)
                ->where('status_pembayaran', PaymentStatus::Menunggu)
                ->where('jumlah', $paket->harga)
                ->where('waktu_kedaluwarsa', '>', now()->addSeconds(QrisTagihan::SISA_MINIMAL))
                ->whereIn('id_pesanan_atau_langganan', Subscription::query()
                    ->where('id_paket', $paket->id_paket)->where('status', SubscriptionStatus::Menunggu)->select('id_langganan'))
                ->latest('id_pembayaran')
                ->first();

            if ($lama !== null && $this->qrString($lama) !== null) {
                return $lama;
            }

            // Pakai baris langganan yang masih menunggu, atau buat baru.
            $langganan = Subscription::query()
                ->where('id_paket', $paket->id_paket)->where('status', SubscriptionStatus::Menunggu)
                ->latest('id_langganan')->first()
                ?? Subscription::query()->create(['id_paket' => $paket->id_paket, 'status' => SubscriptionStatus::Menunggu]);

            return $this->tagihan->buat(PaymentType::Langganan, $langganan->getKey(), $paket->harga);
        }));
    }

    /** qr_string pembayaran yang masih berlaku (disimpan di cache, tidak ada kolomnya). */
    public function qrString(Payment $payment): ?string
    {
        return $this->tagihan->qrString($payment);
    }

    /** URL gambar QR milik Midtrans, hanya untuk alat uji sandbox (Midtrans QRIS Simulator). */
    public function qrUrl(Payment $payment): ?string
    {
        return $this->tagihan->qrUrl($payment);
    }

    /**
     * Data modal QRIS untuk P-03 dan T-13 (docs/struktur-kode.md 10.6).
     *
     * @return array<string, mixed>
     */
    public function checkoutData(Tenant $tenant, Payment $payment): array
    {
        return $this->konteks->run($tenant, function () use ($tenant, $payment): array {
            $paket = $payment->langganan->paket;
            $qr = $this->qrString($payment);

            return [
                'id_paket' => $paket->id_paket,
                'nama_paket' => $paket->nama_paket,
                'nama_usaha' => $tenant->nama_usaha,
                'total' => $payment->jumlah,
                'referensi' => $payment->referensi_gateway,
                'sisa_detik' => $payment->sisaDetik(),
                'status' => $payment->statusTampil()->value,
                'status_url' => route('payment.status', ['payment' => $payment->getKey()], absolute: false),
                'qr_svg' => $qr === null ? null : $this->qr->svg($qr),
                // Alat uji sandbox: alamat gambar QR untuk Midtrans QRIS Simulator. Tidak pernah dikirim di Midtrans asli.
                'qr_url' => config('midtrans.is_production') ? null : $this->qrUrl($payment),
            ];
        });
    }

    // Dipanggil setelah Midtrans memastikan pembayaran lunas.
    /**
     * Catat pembayaran lunas dan aktifkan langganan. Idempoten: false bila sudah pernah diproses.
     */
    public function activate(Payment $payment, Carbon $waktuBayar): bool
    {
        $aktivasi = DB::transaction(function () use ($payment, $waktuBayar): array|false {
            // Kunci baris pembayaran supaya notifikasi ganda tidak diproses dua kali.
            $baris = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($baris->status_pembayaran === PaymentStatus::Dibayar) {
                return false;
            }

            $langganan = Subscription::query()->lockForUpdate()->findOrFail($baris->id_pesanan_atau_langganan);
            // Baris tenant dikunci supaya dua pembayaran bersamaan tidak saling menimpa.
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($langganan->id_tenant);
            $paket = $langganan->paket;

            $baris->update(['status_pembayaran' => PaymentStatus::Dibayar, 'waktu_bayar' => $waktuBayar]);

            // Pembelian ini sudah aktif lalu dibayar lagi: periodenya ditambah.
            if ($langganan->status !== SubscriptionStatus::Menunggu) {
                // TBD: KT-91 dua pembayaran lunas untuk satu pembelian menambah satu periode lagi.
                Log::warning('langganan.dibayar_lagi', ['referensi' => $baris->referensi_gateway, 'id_langganan' => $langganan->getKey()]);
                $dasar = $langganan->tanggal_berakhir->copy()->addDay()->max(today());
                $langganan->update([
                    'status' => SubscriptionStatus::Aktif,
                    'tanggal_berakhir' => $this->akhirPeriode($dasar, $paket),
                ]);
                $this->akhiriSelain($langganan);

                return [];
            }

            // Aktifkan pembelian baru dan tutup langganan sebelumnya.
            $berjalan = Subscription::query()
                ->whereKeyNot($langganan->getKey())
                ->whereIn('status', [SubscriptionStatus::Aktif, SubscriptionStatus::MasaTenggang])
                ->latest('tanggal_berakhir')->first();

            // Perpanjangan paket yang sama menyambung dari akhir periode berjalan.
            // TBD: KT-09 ganti paket memulai periode baru hari ini, tanpa prorata.
            // Sesudah masa coba, paket apa pun mulai hari ini dan sisa harinya ditambahkan di akhir.
            $coba = (bool) $berjalan?->masa_coba;
            $mulai = $berjalan !== null && ! $coba && $berjalan->id_paket === $langganan->id_paket
                ? $berjalan->tanggal_berakhir->copy()->addDay()->max(today())
                : today();

            $akhir = $this->akhirPeriode($mulai, $paket)->addDays($coba ? MasaLangganan::sisaCoba($berjalan) : 0);

            return $this->berlakukan($tenant, $langganan, $paket, $mulai, $akhir) ? ['tenant' => $tenant] : [];
        });

        if ($aktivasi === false) {
            return false;
        }

        // Sesudah tersimpan: buang QR dan kirim email aktivasi untuk tenant baru.
        $this->tagihan->lupakan($payment);

        if (isset($aktivasi['tenant'])) {
            $this->kirimAktivasi($aktivasi['tenant']);
        }

        return true;
    }

    /**
     * P-03: aktifkan masa coba gratis tanpa pembayaran, sekali per tenant (hanya sebelum pembelian pertama).
     * Masa 14 hari dihitung sejak hari ini.
     */
    public function startTrial(Tenant $tenant, SubscriptionPlan $paket): void
    {
        $baru = $this->konteks->run($tenant, fn (): bool => DB::transaction(function () use ($tenant, $paket): bool {
            // Baris tenant dikunci supaya klik ganda tidak membuat dua masa coba.
            $baris = Tenant::query()->lockForUpdate()->findOrFail($tenant->getKey());

            if ($baris->status !== TenantStatus::MenungguPembayaran) {
                return false;
            }

            $langganan = Subscription::query()->create(['id_paket' => $paket->id_paket, 'status' => SubscriptionStatus::Menunggu, 'masa_coba' => true]);

            return $this->berlakukan($baris, $langganan, $paket, today(), today()->addDays((int) config('ordexa.langganan.coba_hari')));
        }));

        if ($baru) {
            $this->kirimAktivasi($tenant);
        }
    }

    /**
     * Dipanggil saat POS terhubung: catat outlet yang dipakai mencoba.
     * Salah bila outlet Pawoon itu sudah pernah dipakai mencoba oleh akun lain. Butuh tenant aktif.
     */
    public function catatOutletCoba(string $idOutlet): bool
    {
        $langganan = Subscription::terkini();

        // Sudah berlangganan: outletnya tidak perlu dicatat.
        if ($langganan === null || ! $langganan->masa_coba) {
            return true;
        }

        // Outlet tiruan sama untuk semua akun, jadi tidak diperiksa di komputer pengembang.
        if (! config('pawoon.fake') && Subscription::query()->withoutGlobalScopes()
            ->where('outlet_coba', $idOutlet)->where('id_tenant', '!=', $langganan->id_tenant)->exists()) {
            return false;
        }

        // Outlet pertama saja yang dicatat.
        if ($langganan->outlet_coba === null) {
            $langganan->update(['outlet_coba' => $idOutlet]);
        }

        return true;
    }

    // Jadikan langganan ini paket yang berjalan; benar bila tenant baru pertama kali aktif.
    private function berlakukan(Tenant $tenant, Subscription $langganan, SubscriptionPlan $paket, Carbon $mulai, Carbon $akhir): bool
    {
        $langganan->update([
            'status' => SubscriptionStatus::Aktif,
            'tanggal_mulai' => $mulai,
            'tanggal_berakhir' => $akhir,
        ]);
        $this->akhiriSelain($langganan);

        // Status Ditangguhkan atau Nonaktif dari Super Admin tidak diubah oleh pembayaran.
        $baru = $tenant->status === TenantStatus::MenungguPembayaran;
        $tenant->forceFill([
            'id_paket' => $paket->id_paket,
            'status' => $baru ? TenantStatus::Aktif : $tenant->status,
        ])->save();

        return $baru;
    }

    // Tanggal terakhir satu periode paket.
    private function akhirPeriode(Carbon $mulai, SubscriptionPlan $paket): Carbon
    {
        // TBD: KT-89 satuan durasi paket = bulan.
        return $mulai->copy()->addMonthsNoOverflow(max(1, $paket->durasi))->subDay();
    }

    /** Hanya satu langganan yang berjalan per tenant. */
    private function akhiriSelain(Subscription $langganan): void
    {
        Subscription::query()
            ->whereKeyNot($langganan->getKey())
            ->whereIn('status', [SubscriptionStatus::Aktif, SubscriptionStatus::MasaTenggang])
            ->update(['status' => SubscriptionStatus::Berakhir]);
    }

    // Email aktivasi ke Owner, dikirim lewat antrean.
    private function kirimAktivasi(Tenant $tenant): void
    {
        $owner = User::query()->where('id_tenant', $tenant->getKey())->oldest('id_pengguna')->first();

        if ($owner === null) {
            return;
        }

        Mail::to($owner->email)->queue(new ActivationMail(
            $owner->nama,
            $tenant->nama_usaha,
            $owner->email,
            rtrim((string) config('app.url'), '/').route('dashboard', absolute: false),
        ));
    }
}
