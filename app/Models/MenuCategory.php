<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** kategori menu. Menu menyimpan nama kategorinya sebagai teks; baris ini membuat kategori bisa ada tanpa menu. */
class MenuCategory extends Model
{
    use BelongsToTenant;

    protected $table = 'menu_categories';

    protected $primaryKey = 'id_kategori';

    // Hanya nama yang diisi dari form.
    protected $fillable = [
        'nama',
    ];

    // Pastikan kategori ini punya baris untuk tenant itu (beda huruf besar kecil dianggap sama).
    // Dipanggil saat menu disimpan, jadi kategori dari form, impor, dan jalur lain selalu terdaftar.
    public static function daftarkan(int $idTenant, string $nama): void
    {
        $ada = static::withoutGlobalScopes()->where('id_tenant', $idTenant)
            ->whereRaw('lower(nama) = ?', [mb_strtolower($nama)])->exists();

        if (! $ada) {
            $baru = new static(['nama' => $nama]);
            $baru->id_tenant = $idTenant;
            $baru->save();
        }
    }
}
