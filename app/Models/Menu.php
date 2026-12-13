<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

/** menu. Kategori disimpan sebagai teks; daftar kategorinya ada di MenuCategory. */
class Menu extends Model
{
    use BelongsToTenant;

    protected $table = 'menus';

    protected $primaryKey = 'id_menu';

    // Kolom yang boleh diisi dari form.
    protected $fillable = [
        'nama_menu',
        'deskripsi',
        'kategori',
        'harga',
        'foto',
        'tersedia',
    ];

    // Kategori yang dipakai menu otomatis terdaftar di daftar kategori tenant.
    protected static function booted(): void
    {
        static::saved(function (Menu $menu): void {
            if ($menu->wasRecentlyCreated || $menu->wasChanged('kategori')) {
                MenuCategory::daftarkan((int) $menu->id_tenant, $menu->kategori);
            }
        });
    }

    // Harga dibaca sebagai angka dan status tersedia sebagai ya atau tidak.
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'tersedia' => 'boolean',
        ];
    }

    // Kelompok pilihan, misalnya Ukuran atau Topping.
    public function grupOpsi(): HasMany
    {
        return $this->hasMany(MenuOptionGroup::class, 'id_menu', 'id_menu');
    }

    // Semua pilihan milik menu ini, lintas kelompok.
    public function opsi(): HasMany
    {
        return $this->hasMany(MenuOption::class, 'id_menu', 'id_menu');
    }

    // Produk Pawoon yang dipasangkan dengan menu ini.
    public function pemetaan(): HasOne
    {
        return $this->hasOne(MenuPosMapping::class, 'id_menu', 'id_menu');
    }

    // Stok produk POS menutup penjualan menu ini (KT-117). Hanya menu tanpa varian; muat dulu pemetaan.produk.
    public function stokHabis(): bool
    {
        $produk = $this->pemetaan?->produk;

        return $produk !== null && $produk->hilang_sejak === null && $produk->stok_membatasi
            && $produk->stok !== null && $produk->stok <= 0 && ! $this->punyaVarian();
    }

    // Sisa stok yang boleh dipesan, atau null bila stok tidak membatasi penjualan.
    public function sisaStok(): ?int
    {
        $produk = $this->pemetaan?->produk;

        if ($produk === null || ! $produk->stok_membatasi || $produk->stok === null || $this->punyaVarian()) {
            return null;
        }

        return max(0, $produk->stok);
    }

    // Menu dengan grup varian mengikuti stok variannya, yang belum dibaca di tahap ini.
    private function punyaVarian(): bool
    {
        return $this->grupOpsi->contains('dari_varian', true);
    }

    // Menu yang stoknya habis di POS: dipakai filter dan hitungan "habis" di dasbor.
    public function scopeStokHabis(Builder $query): void
    {
        $query->whereHas('pemetaan', fn (Builder $q) => $q->whereHas('produk', fn (Builder $p) => $p
            ->whereNull('hilang_sejak')->where('stok_membatasi', true)->whereNotNull('stok')->where('stok', '<=', 0)))
            ->whereDoesntHave('grupOpsi', fn (Builder $g) => $g->where('dari_varian', true));
    }

    // Habis menurut saklar Owner atau stok POS.
    public function scopeHabis(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('tersedia', false)->orWhere(fn (Builder $s) => $s->stokHabis()));
    }

    // Satu-satunya arti "terpetakan": punya pasangan yang produknya masih ada di Pawoon.
    // Dipakai T-05, T-14, P-06, dan menu Customer (MNU-6).
    public function scopeTerpetakan(Builder $query): void
    {
        $query->whereHas('pemetaan', fn (Builder $q) => $q->whereHas('produk', fn (Builder $p) => $p->whereNull('hilang_sejak')))
            // Menu bervarian butuh minimal satu varian yang masih ada.
            ->where(fn (Builder $q) => $q->whereDoesntHave('grupOpsi', fn (Builder $g) => $g->where('dari_varian', true))
                ->orWhereHas('grupOpsi', fn (Builder $g) => $g->where('dari_varian', true)
                    ->whereHas('opsi', fn (Builder $o) => $o->whereHas('produkVarian', fn (Builder $p) => $p->whereNull('hilang_sejak')))));
    }

    // Kebalikannya: menu yang belum tampil ke pelanggan.
    public function scopeBelumTerpetakan(Builder $query): void
    {
        $query->whereNot(fn (Builder $q) => $q->terpetakan());
    }

    // Harga menu menurut Pawoon, atau null bila menu bebas mengatur harganya (tidak terpetakan atau Rp0).
    public function hargaPos(): ?int
    {
        if (! $this->sudahTerpetakan()) {
            return null;
        }

        if ($this->grupOpsi->contains('dari_varian', true)) {
            return $this->opsiVarianBerharga()->min(fn (MenuOption $o): int => $o->produkVarian->harga);
        }

        $harga = (int) $this->pemetaan->produk->harga;

        return $harga > 0 ? $harga : null;
    }

    // Pilihan varian yang produknya masih ada dan berharga.
    /** @return Collection<int, MenuOption> */
    public function opsiVarianBerharga(): Collection
    {
        return $this->grupOpsi->where('dari_varian', true)->flatMap->opsi
            ->filter(fn (MenuOption $o): bool => ! $o->variannyaHilang() && (int) $o->produkVarian?->harga > 0)->values();
    }

    // Versi per baris dari scope di atas; muat dulu pemetaan.produk dan grupOpsi.opsi.produkVarian supaya hemat query.
    public function sudahTerpetakan(): bool
    {
        $produk = $this->pemetaan?->produk;

        if ($produk === null || $produk->hilang_sejak !== null) {
            return false;
        }

        $varian = $this->grupOpsi->firstWhere('dari_varian', true);

        return $varian === null || $varian->opsi->contains(fn (MenuOption $o): bool => ! $o->variannyaHilang());
    }
}
