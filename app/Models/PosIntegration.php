<?php

namespace App\Models;

use App\Enums\PosConnectionStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** integrasi_pos. Kredensial dan token terenkripsi (APP_KEY) dan tidak pernah ikut array atau JSON. */
class PosIntegration extends Model
{
    use BelongsToTenant;

    protected $table = 'pos_integrations';

    protected $primaryKey = 'id_integrasi';

    // Pengaturan koneksi Pawoon milik tenant.
    protected $fillable = [
        'penyedia_pos',
        'application_id_terenkripsi',
        'secret_key_terenkripsi',
        'access_token_terenkripsi',
        'token_kedaluwarsa',
        'id_outlet_pos',
        'nama_outlet_pos',
        'id_tipe_penjualan_pos',
        'id_metode_bayar_qris_pos',
        'status_koneksi',
        'terakhir_sinkron',
    ];

    // Kredensial dan token dibuang saat model diubah ke array atau JSON.
    protected $hidden = [
        'application_id_terenkripsi',
        'secret_key_terenkripsi',
        'access_token_terenkripsi',
    ];

    // Kredensial dienkripsi otomatis saat disimpan.
    protected function casts(): array
    {
        return [
            'application_id_terenkripsi' => 'encrypted',
            'secret_key_terenkripsi' => 'encrypted',
            'access_token_terenkripsi' => 'encrypted',
            'token_kedaluwarsa' => 'datetime',
            'status_koneksi' => PosConnectionStatus::class,
            'terakhir_sinkron' => 'datetime',
        ];
    }

    /** Empat karakter terakhir untuk T-04 (x-form.secret-input). Nilai utuh tidak pernah dikirim ke view. */
    public function empatTerakhir(string $kolom): ?string
    {
        if (! in_array($kolom, ['application_id_terenkripsi', 'secret_key_terenkripsi'], true)) {
            throw new InvalidArgumentException('Kolom ini tidak boleh ditampilkan.');
        }

        $nilai = $this->getAttribute($kolom);

        return $nilai === null ? null : mb_substr($nilai, -4);
    }
}
