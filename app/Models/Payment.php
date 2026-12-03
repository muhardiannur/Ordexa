<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** pembayaran: satu baris per percobaan bayar; referensi_gateway = order ID Midtrans. */
class Payment extends Model
{
    protected $table = 'payments';

    protected $primaryKey = 'id_pembayaran';

    // Kolom pembayaran yang boleh diisi lewat kode.
    protected $fillable = [
        'id_pesanan_atau_langganan',
        'jenis_pembayaran',
        'metode',
        'status_pembayaran',
        'jumlah',
        'referensi_gateway',
        'waktu_kedaluwarsa',
        'waktu_bayar',
    ];

    // Jenis, metode, dan status dibaca sebagai enum; waktu sebagai tanggal.
    protected function casts(): array
    {
        return [
            'jenis_pembayaran' => PaymentType::class,
            'metode' => PaymentMethod::class,
            'status_pembayaran' => PaymentStatus::class,
            'jumlah' => 'integer',
            'waktu_kedaluwarsa' => 'datetime',
            'waktu_bayar' => 'datetime',
        ];
    }

    /**
     * Isolasi tenant mengikuti pesanan atau langganan yang dirujuk. Webhook mencari baris ini
     * dengan withoutGlobalScope('tenant'), lalu memasang tenant dari data yang dirujuk.
     */
    protected static function booted(): void
    {
        // Hanya pembayaran milik pesanan atau langganan tenant aktif.
        static::addGlobalScope('tenant', function (Builder $query): void {
            $column = $query->getModel()->qualifyColumn('id_pesanan_atau_langganan');
            $type = $query->getModel()->qualifyColumn('jenis_pembayaran');

            $query->where(fn (Builder $any) => $any
                ->where(fn (Builder $q) => $q->where($type, PaymentType::Pesanan)
                    ->whereIn($column, Order::query()->select('orders.id_pesanan')))
                ->orWhere(fn (Builder $q) => $q->where($type, PaymentType::Langganan)
                    ->whereIn($column, Subscription::query()->select('subscriptions.id_langganan'))));
        });

        // Cegah pembayaran menunjuk data tenant lain.
        static::saving(function (self $payment): void {
            if (app(TenantContext::class)->id() !== null && $payment->rujukan() === null) {
                throw new LogicException('Pembayaran merujuk data tenant lain.');
            }
        });
    }

    /** Status untuk ditampilkan: yang masih menunggu tetapi waktunya habis dianggap kedaluwarsa. */
    public function statusTampil(): PaymentStatus
    {
        return $this->status_pembayaran === PaymentStatus::Menunggu && $this->waktu_kedaluwarsa?->isPast()
            ? PaymentStatus::Kedaluwarsa
            : $this->status_pembayaran;
    }

    // Sisa waktu untuk hitung mundur di modal QRIS.
    public function sisaDetik(): int
    {
        return $this->waktu_kedaluwarsa === null ? 0 : max(0, (int) now()->diffInSeconds($this->waktu_kedaluwarsa, false));
    }

    /** Hanya bermakna untuk jenis_pembayaran "langganan". */
    public function langganan(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'id_pesanan_atau_langganan', 'id_langganan');
    }

    /** Pesanan atau langganan yang dibayar (mengikuti scope tenant aktif). */
    public function rujukan(): Order|Subscription|null
    {
        return $this->jenis_pembayaran === PaymentType::Pesanan
            ? Order::query()->find($this->id_pesanan_atau_langganan)
            : Subscription::query()->find($this->id_pesanan_atau_langganan);
    }
}
