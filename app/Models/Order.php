<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentType;
use App\Enums\PosSyncStatus;
use App\Enums\ReceiptStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** pesanan Customer. nomor_meja disalin saat dibuat. */
class Order extends Model
{
    use BelongsToTenant;

    protected $table = 'orders';

    protected $primaryKey = 'id_pesanan';

    // Kolom pesanan yang boleh diisi lewat kode.
    protected $fillable = [
        'id_meja',
        'nomor_meja',
        'kode_pesanan',
        'status_pesanan',
        'status_sinkron_pos',
        'id_pesanan_pos',
        'status_struk',
        'email_customer',
        'total_harga',
        'catatan',
        'waktu_dibuat',
    ];

    // Status dibaca sebagai enum supaya nilainya tidak bisa salah ketik.
    protected function casts(): array
    {
        return [
            'status_pesanan' => OrderStatus::class,
            'status_sinkron_pos' => PosSyncStatus::class,
            'status_struk' => ReceiptStatus::class,
            'total_harga' => 'integer',
            'waktu_dibuat' => 'datetime',
        ];
    }

    // Meja asal pesanan.
    public function meja(): BelongsTo
    {
        return $this->belongsTo(Table::class, 'id_meja', 'id_meja');
    }

    // Daftar menu yang dipesan.
    public function item(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'id_pesanan', 'id_pesanan');
    }

    // Catatan percobaan kirim ke POS.
    public function logSinkron(): HasMany
    {
        return $this->hasMany(SyncLog::class, 'id_pesanan', 'id_pesanan');
    }

    // Percobaan bayar pesanan ini.
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Payment::class, 'id_pesanan_atau_langganan', 'id_pesanan')
            ->where('jenis_pembayaran', PaymentType::Pesanan);
    }
}
