<?php

namespace App\Models;

use App\Enums\PosSyncStatus;
use App\Enums\SyncAction;
use App\Models\Concerns\BelongsToTenantThrough;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** log_sinkronisasi (POS-8). pesan_galat tidak boleh memuat kredensial atau token. */
class SyncLog extends Model
{
    use BelongsToTenantThrough;

    protected $table = 'sync_logs';

    protected $primaryKey = 'id_log';

    // Satu catatan percobaan sinkron.
    protected $fillable = [
        'id_pesanan',
        'jenis_aksi',
        'status',
        'jumlah_percobaan',
        'pesan_galat',
        'waktu',
    ];

    // Jenis aksi dan status dibaca sebagai enum.
    protected function casts(): array
    {
        return [
            'jenis_aksi' => SyncAction::class,
            'status' => PosSyncStatus::class,
            'jumlah_percobaan' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    // Pemilik tenant catatan ditentukan lewat pesanannya.
    public static function tenantParent(): array
    {
        return [Order::class, 'id_pesanan'];
    }

    // Pesanan yang disinkronkan.
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'id_pesanan', 'id_pesanan');
    }
}
