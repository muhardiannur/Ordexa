<?php

namespace App\Http\Controllers\Customer;

use App\Http\Requests\Customer\AddCartItemRequest;
use App\Http\Requests\Customer\UpdateCartItemRequest;
use App\Services\Order\Keranjang;
use App\Services\Order\PenandaHalaman;
use App\Support\StatusToko;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** C-03 Keranjang (dan penambahan dari C-02). */
class CartController extends CustomerController
{
    public function __construct(
        private readonly Keranjang $keranjang,
        private readonly PenandaHalaman $penanda,
    ) {}

    public function index(Request $request): View
    {
        $sesi = $this->sesi($request);
        $isi = $this->keranjang->isi($sesi);
        // Harga yang tampil sekarang menjadi patokan saat Bayar.
        $this->keranjang->tandaiDilihat($sesi, $isi);

        return view('customer.cart', [
            'tenant' => $this->tenant($request),
            'items' => $isi,
            'kendala' => StatusToko::pesanKendala($this->tenant($request)),
            'versi' => $this->penanda->keranjang($this->tenant($request), $isi),
            'urlVersi' => route('customer.menu.version', [$this->tenant($request)->slug, 'untuk' => 'keranjang'], false),
            'ringkasan' => $this->keranjang->ringkasan($sesi, $isi),
            'namaMeja' => $this->namaMeja($request),
            'urlMenu' => $this->alamatMenu($request),
        ]);
    }

    // C-02 "Tambah ke Keranjang", kembali ke menu.
    public function store(AddCartItemRequest $request): RedirectResponse
    {
        $sesi = $this->sesi($request);

        // Teks sendiri: tidak ada di Figma.
        if ($sesi->meja() === null || StatusToko::kendala($this->tenant($request)) !== null) {
            throw ValidationException::withMessages(['keranjang' => 'Pemesanan belum bisa dilakukan. Pindai ulang QR di mejamu.']);
        }

        $data = $request->validated();
        $this->keranjang->tambah($sesi, (int) $data['id_menu'], $data['opsi'] ?? [], (int) $data['jumlah'], $data['catatan'] ?? null);

        return redirect()->to($this->alamatMenu($request));
    }

    public function update(UpdateCartItemRequest $request, string $tenant, string $baris): RedirectResponse
    {
        $data = $request->validated();

        if (isset($data['jumlah'])) {
            $data['jumlah'] = (int) $data['jumlah'];
        }

        $this->keranjang->ubah($this->sesi($request), $baris, $data);

        return $this->kembali($request, $tenant);
    }

    public function destroy(Request $request, string $tenant, string $baris): RedirectResponse
    {
        $this->keranjang->hapus($this->sesi($request), $baris);

        return $this->kembali($request, $tenant);
    }

    // Stepper di baris menu (C-01) kembali ke menu; selain itu ke keranjang.
    private function kembali(Request $request, string $tenant): RedirectResponse
    {
        return $request->input('dari') === 'menu'
            ? redirect()->to($this->alamatMenu($request))
            : redirect()->route('customer.cart', $tenant);
    }
}
