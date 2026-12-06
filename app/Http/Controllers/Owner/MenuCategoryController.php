<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Services\Menu\KategoriMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** T-05 Menu: modal Kelola Kategori (tambah, ubah nama, hapus). Kategori hanya milik tenant aktif lewat BelongsToTenant. */
class MenuCategoryController extends Controller
{
    // Layanan daftar kategori.
    public function __construct(private readonly KategoriMenu $kategori) {}

    // Tambah kategori baru.
    public function store(Request $request): RedirectResponse
    {
        $baru = $this->kategori->tambah((string) $request->input('nama'));

        return $this->kembali()->with('toast', ['variant' => 'success', 'message' => "Kategori {$baru->nama} ditambahkan."]);
    }

    // Ubah nama; nama yang sudah dipakai kategori lain ditolak.
    public function update(Request $request, MenuCategory $kategori): RedirectResponse
    {
        $pindah = $this->kategori->ubahNama($kategori, (string) $request->input('nama'));

        return $this->kembali()->with('toast', [
            'variant' => 'success',
            'message' => $pindah > 0 ? "Kategori diubah. {$pindah} menu dipindahkan." : 'Kategori diubah.',
        ]);
    }

    // Hapus kategori yang tidak punya menu.
    public function destroy(MenuCategory $kategori): RedirectResponse
    {
        $this->kategori->hapus($kategori);

        return $this->kembali()->with('toast', ['variant' => 'success', 'message' => "Kategori {$kategori->nama} dihapus."]);
    }

    // Kembali ke daftar menu tanpa filter, supaya filter kategori yang baru diubah tidak membuat daftar kosong.
    private function kembali(): RedirectResponse
    {
        return redirect()->route('menu.index');
    }
}
