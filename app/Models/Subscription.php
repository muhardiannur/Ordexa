<?php

namespace App\Models;

use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** langganan: satu baris per pembelian (menunggu sampai dibayar), atau satu baris masa coba gratis. */
class Subscription extends Model
{
    use BelongsToTenant;

    protected $table = 'subscriptions';

    protected $primaryKey = 'id_langganan';

    // Paket yang dibeli, periode, dan statusnya.
    protected $fillable = [
        'id_paket',
        'tanggal_mulai',
        'tanggal_berakhir',
        'status',
        'masa_coba',
        'outlet_coba',
    ];

    // Tanggal dibaca sebagai objek tanggal, status sebagai enum.
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
            'status' => SubscriptionStatus::class,
            'masa_coba' => 'boolean',
        ];
    }

    /**
     * Langganan yang ditampilkan sebagai "paket saat ini" tenant aktif: yang masih berjalan,
     * kalau tidak ada yang terakhir berakhir. Pembelian yang belum dibayar tidak dihitung.
     */
    public static function terkini(): ?self
    {
        return static::query()->with('paket')
            ->whereIn('status', [SubscriptionStatus::Aktif, SubscriptionStatus::MasaTenggang])
            ->orderByDesc('tanggal_berakhir')->orderByDesc('id_langganan')->first()
            ?? static::query()->with('paket')
                ->where('status', SubscriptionStatus::Berakhir)
                ->orderByDesc('tanggal_berakhir')->orderByDesc('id_langganan')->first();
    }

    // Paket yang dibeli.
    public function paket(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'id_paket', 'id_paket');
    }

    // Percobaan bayar langganan ini.
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Payment::class, 'id_pesanan_atau_langganan', 'id_langganan')
            ->where('jenis_pembayaran', PaymentType::Langganan);
    }
}
