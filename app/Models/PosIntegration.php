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
        'nama_tipe_penjualan_pos',
        'id_metode_bayar_qris_pos',
        'nama_metode_bayar_qris_pos',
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

    // Status Terhubung hanya sah bila outlet, tipe penjualan, dan metode bayar sudah dipilih.
    public function pengaturanLengkap(): bool
    {
        return filled($this->id_outlet_pos) && filled($this->id_tipe_penjualan_pos) && filled($this->id_metode_bayar_qris_pos);
    }

    // Kosongkan kolom rahasia langsung di database, jadi tetap jalan walau isi lama tidak bisa didekripsi.
    /** @param  list<string>  $kolom */
    public function kosongkanKolomRahasia(array $kolom): void
    {
        $kosong = array_fill_keys(array_intersect($kolom, $this->hidden), null);
        static::query()->whereKey($this->getKey())->update($kosong);

        foreach ($kosong as $nama => $nilai) {
            $this->attributes[$nama] = $nilai;
            $this->syncOriginalAttribute($nama);
        }
    }

    /**
     * Ujung kredensial untuk T-04 (x-form.secret-input): paling banyak 4 karakter dan tidak lebih
     * dari separuh panjangnya, supaya Application ID yang pendek tidak tampil utuh. TBD: KT-109.
     * Nilai utuh tidak pernah dikirim ke view.
     */
    public function empatTerakhir(string $kolom): ?string
    {
        if (! in_array($kolom, ['application_id_terenkripsi', 'secret_key_terenkripsi'], true)) {
            throw new InvalidArgumentException('Kolom ini tidak boleh ditampilkan.');
        }

        $nilai = $this->getAttribute($kolom);

        if ($nilai === null) {
            return null;
        }

        $tampil = min(4, intdiv(mb_strlen($nilai), 2));

        return $tampil === 0 ? '' : mb_substr($nilai, -$tampil);
    }
}
