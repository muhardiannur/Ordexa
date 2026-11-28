<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenantThrough;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** item_pesanan. nama_menu, harga_satuan, dan opsi_terpilih adalah salinan saat dipesan. */
class OrderItem extends Model
{
    use BelongsToTenantThrough;

    protected $table = 'order_items';

    protected $primaryKey = 'id_item_pesanan';

    protected $fillable = [
        'id_pesanan',
        'id_menu',
        'nama_menu',
        'jumlah',
        'harga_satuan',
        'opsi_terpilih',
        'catatan_item',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'integer',
            'opsi_terpilih' => 'array',
        ];
    }

    public static function tenantParent(): array
    {
        return [Order::class, 'id_pesanan'];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'id_pesanan', 'id_pesanan');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}
