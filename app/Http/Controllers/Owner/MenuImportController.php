<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ImportMenuRequest;
use App\Models\PosIntegration;
use App\Services\Menu\MenuImporter;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonProductService;
use App\Support\Format;
use App\Support\KuotaPaket;
use App\Support\PemberitahuanHarga;
use App\Support\SetupAwal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Modal Impor Menu dari Pawoon (MNU-7). Di balik middleware "pos.connected". */
class MenuImportController extends Controller
{
    // Pembaru cache produk dan pembuat menu.
    public function __construct(
        private readonly PawoonProductService $produk,
        private readonly MenuImporter $importer,
    ) {}

    // Perbarui cache produk, lalu kirim daftarnya ke modal di T-05.
    public function products(Request $request): JsonResponse|RedirectResponse
    {
        // Dibuka langsung di browser: tampilkan T-05 dengan modalnya.
        if (! $request->expectsJson()) {
            return redirect()->to(SetupAwal::tujuan($request, 'menu.index', ['impor' => 1]));
        }

        $galat = null;
        $ditolak = false;

        try {
            PemberitahuanHarga::catat($this->produk->sinkron(PosIntegration::query()->firstOrFail())['harga']);
        } catch (PawoonException $e) {
            $galat = $e->pesanPengguna();
            $ditolak = $e->kredensialDitolak();
        }

        return response()->json([
            'produk' => $galat === null ? $this->importer->daftar() : [],
            'namaPaket' => KuotaPaket::paket()?->nama_paket,
            'sisaKuota' => KuotaPaket::sisaMenu(),
            'galat' => $galat,
            // Kredensial ditolak: modal menawarkan tautan ke T-04.
            'tautanPos' => $ditolak ? route('pos.index') : null,
        ], $galat === null ? 200 : 502);
    }

    // "Impor n Menu".
    public function store(ImportMenuRequest $request): RedirectResponse
    {
        try {
            $jumlah = $this->importer->impor($request->validated('produk'));
        } catch (ValidationException $e) {
            // Galat dari pemeriksaan produk juga membuka modal impor lagi.
            throw $e->redirectTo(SetupAwal::tujuan($request, 'menu.index', ['impor' => 1]));
        }

        return redirect()->to(SetupAwal::tujuan($request, 'menu.index'))
            ->with('setup_impor', true)
            ->with('toast', ['variant' => 'success', 'message' => Format::angka($jumlah).' menu diimpor dari Pawoon']);
    }
}
