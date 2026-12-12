<?php

namespace App\Models;

use App\Enums\PlanStatus;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** paket_langganan. Dikelola Super Admin; bukan data tenant. */
class SubscriptionPlan extends Model
{
    protected $table = 'subscription_plans';

    protected $primaryKey = 'id_paket';

    // Kolom paket yang diisi Super Admin.
    protected $fillable = [
        'nama_paket',
        'deskripsi',
        'harga',
        'batas_fitur',
        'durasi',
        'status_paket',
        'populer',
    ];

    // Batas fitur disimpan sebagai JSON dan dibaca sebagai array.
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'batas_fitur' => 'array',
            'durasi' => 'integer',
            'status_paket' => PlanStatus::class,
            'populer' => 'boolean',
        ];
    }

    // Untuk membuat data paket di test.
    use HasFactory;

    /** Paket yang boleh dipilih di P-01, P-03, dan Ubah Paket T-13. */
    public function scopeAktif(Builder $query): void
    {
        $query->where('status_paket', PlanStatus::Aktif);
    }

    // Paket yang fiturnya dipakai selama masa coba: yang direkomendasikan, kalau tidak ada yang termurah.
    public static function untukCoba(): ?self
    {
        return static::query()->aktif()->orderByDesc('populer')->orderBy('harga')->orderBy('id_paket')->first();
    }

    /** Batas jumlah menu; null = tanpa batas. */
    public function maksMenu(): ?int
    {
        return $this->batas_fitur['maks_menu'] ?? null;
    }

    /** Batas jumlah meja; null = tanpa batas. */
    public function maksMeja(): ?int
    {
        return $this->batas_fitur['maks_meja'] ?? null;
    }

    /**
     * Baris fitur kartu harga (P-01, S-04).
     *
     * @return list<array{label: string, tersedia: bool}>
     */
    public function daftarFitur(): array
    {
        return [
            ['label' => $this->maksMenu() === null ? 'Menu tanpa batas' : Format::angka($this->maksMenu()).' menu', 'tersedia' => true],
            ['label' => $this->maksMeja() === null ? 'Meja tanpa batas' : Format::angka($this->maksMeja()).' meja', 'tersedia' => true],
            ['label' => 'Integrasi POS Pawoon', 'tersedia' => $this->punyaFitur('integrasi_pos')],
            ['label' => 'Laporan penjualan', 'tersedia' => $this->punyaFitur('laporan_penjualan')],
            ['label' => 'Ekspor CSV/Excel', 'tersedia' => $this->punyaFitur('ekspor')],
        ];
    }

    /**
     * Satu baris di bawah nama paket pada pilihan paket (P-03 dan Ubah Paket T-13).
     * Nama integrasi berbeda di kedua frame, jadi dikirim pemanggil.
     */
    public function ringkasan(string $integrasi = 'integrasi POS'): string
    {
        $bagian = [
            $this->maksMenu() === null ? 'Menu tanpa batas' : Format::angka($this->maksMenu()).' menu',
            $this->maksMeja() === null ? 'Meja tanpa batas' : Format::angka($this->maksMeja()).' meja',
        ];

        if ($this->punyaFitur('ekspor') && $integrasi === 'integrasi POS') {
            $bagian[] = 'ekspor laporan';
        } elseif ($this->punyaFitur('integrasi_pos')) {
            $bagian[] = $integrasi;
        }

        return implode(' · ', $bagian);
    }

    // Cek apakah suatu fitur termasuk dalam paket.
    public function punyaFitur(string $fitur): bool
    {
        return (bool) ($this->batas_fitur[$fitur] ?? false);
    }

    // Semua pembelian paket ini.
    public function langganan(): HasMany
    {
        return $this->hasMany(Subscription::class, 'id_paket', 'id_paket');
    }
}
