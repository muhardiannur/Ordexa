<?php

namespace App\Models;

use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/** tenant: usaha F&B. status dan nomor pesanan sengaja tidak mass assignable. */
class Tenant extends Model
{
    protected $table = 'tenants';

    protected $primaryKey = 'id_tenant';

    // Profil usaha yang boleh diubah dari form.
    protected $fillable = [
        'nama_usaha',
        'slug',
        'logo',
        'alamat',
        'jam_operasional',
        'catatan',
    ];

    // Jam operasional disimpan sebagai JSON.
    protected function casts(): array
    {
        return [
            'jam_operasional' => 'array',
            'status' => TenantStatus::class,
            'setup_selesai_pada' => 'datetime',
            'nomor_pesanan_terakhir' => 'integer',
        ];
    }

    // Untuk membuat data tenant di test.
    use HasFactory;

    /**
     * Kode pesanan berikutnya, berurutan per tenant (ODX-0001). Baris tenant dikunci
     * supaya dua checkout bersamaan tidak mendapat nomor yang sama.
     */
    public function kodePesananBerikutnya(): string
    {
        $nomor = DB::transaction(function (): int {
            $tenant = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $tenant->forceFill(['nomor_pesanan_terakhir' => $tenant->nomor_pesanan_terakhir + 1])->save();

            return $tenant->nomor_pesanan_terakhir;
        });
        $this->setAttribute('nomor_pesanan_terakhir', $nomor)->syncOriginalAttribute('nomor_pesanan_terakhir');

        return 'ODX-'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
    }

    // Profil dianggap lengkap bila alamat dan jam operasional sudah diisi (langkah 1 setup). TBD: KT-30.
    public function profilLengkap(): bool
    {
        return filled($this->alamat) && filled($this->jam_operasional);
    }

    // Alamat halaman menu pelanggan, dasar semua QR meja. Diambil dari APP_URL, bukan dari header
    // permintaan, supaya QR yang dicetak tidak bisa dibelokkan.
    public function alamatMenu(): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$this->slug;
    }

    // Paket yang sedang dipakai.
    public function paket(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'id_paket', 'id_paket');
    }

    // Akun milik tenant.
    public function pengguna(): HasMany
    {
        return $this->hasMany(User::class, 'id_tenant', 'id_tenant');
    }

    // Riwayat pembelian langganan.
    public function langganan(): HasMany
    {
        return $this->hasMany(Subscription::class, 'id_tenant', 'id_tenant');
    }

    // Menu usaha ini.
    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class, 'id_tenant', 'id_tenant');
    }

    // Meja usaha ini.
    public function meja(): HasMany
    {
        return $this->hasMany(Table::class, 'id_tenant', 'id_tenant');
    }

    // Pesanan yang masuk.
    public function pesanan(): HasMany
    {
        return $this->hasMany(Order::class, 'id_tenant', 'id_tenant');
    }

    // Koneksi Pawoon, satu per tenant.
    public function integrasiPos(): HasOne
    {
        return $this->hasOne(PosIntegration::class, 'id_tenant', 'id_tenant');
    }
}
