<?php

namespace App\Jobs;

use App\Enums\ReceiptStatus;
use App\Jobs\Middleware\UseTenant;
use App\Mail\ReceiptMail;
use App\Models\Order;
use App\Models\Tenant;
use App\Support\PelacakPesanan;
use App\Support\StrukPesanan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kirim struk ke email pesanan (PAY-6, PAY-7): kiriman pertama, ulangan otomatis, dan permintaan
 * pelanggan dari C-09. Butuh queue worker berjalan.
 */
class ResendDigitalReceipt implements ShouldQueue
{
    use Queueable;

    // Satu kiriman dan tiga ulangan. TBD: KT-39.
    public int $tries = 4;

    // paksa: diminta pelanggan, jadi dikirim lagi walau sudah pernah terkirim.
    public function __construct(
        public readonly int $idTenant,
        public readonly int $idPesanan,
        public readonly bool $paksa = false,
    ) {}

    // Jeda antar ulangan dalam detik.
    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new UseTenant($this->idTenant)];
    }

    public function handle(): void
    {
        $pesanan = Order::query()->find($this->idPesanan);

        // Struk hanya untuk yang sudah dibayar, dan tidak dikirim dua kali tanpa diminta.
        if ($pesanan === null || ! PelacakPesanan::lunas($pesanan)
            || (! $this->paksa && $pesanan->status_struk === ReceiptStatus::Terkirim)) {
            return;
        }

        try {
            $tenant = Tenant::query()->findOrFail($this->idTenant);
            // Alamat dari APP_URL, bukan dari header Host permintaan yang sedang berjalan.
            $url = rtrim((string) config('app.url'), '/')
                .route('customer.receipt', [$tenant->slug, $pesanan->kode_pesanan, 'dari' => 'email'], absolute: false);

            Mail::to($pesanan->email_customer)->send(new ReceiptMail(StrukPesanan::data($pesanan, $tenant), $url));
        } catch (Throwable $e) {
            // Kiriman ulang yang gagal tidak menghapus fakta bahwa struk pernah sampai.
            if ($pesanan->status_struk !== ReceiptStatus::Terkirim) {
                $pesanan->update(['status_struk' => ReceiptStatus::Gagal]);
            }

            throw $e;
        }

        $pesanan->update(['status_struk' => ReceiptStatus::Terkirim]);
    }
}
