<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\PlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\PlanRequest;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * S-04 Paket Langganan: buat, ubah, nonaktifkan, dan aktifkan kembali paket. Tidak ada hapus (pengganti: Nonaktifkan).
 * Perubahan harga berlaku pada pembayaran berikutnya, batas fitur dibaca langsung. TBD: KT-08.
 */
class SubscriptionPlanController extends Controller
{
    private const PER_HALAMAN = 7;

    // Daftar paket dengan jumlah tenant pemakai; dipaginasi hanya bila lebih dari 7.
    public function index(): View
    {
        $paket = SubscriptionPlan::query()->orderBy('harga')->orderBy('id_paket')->paginate(self::PER_HALAMAN);
        $pemakai = Tenant::query()->whereIn('id_paket', $paket->getCollection()->modelKeys())
            ->selectRaw('id_paket, count(*) as jumlah')->groupBy('id_paket')->pluck('jumlah', 'id_paket');

        return view('super-admin.plans.index', [
            'paket' => $paket->through(fn (SubscriptionPlan $p): array => [
                'id_paket' => $p->id_paket,
                'nama' => $p->nama_paket,
                'deskripsi' => $p->deskripsi,
                'harga' => $p->harga,
                'durasi' => $p->durasi,
                'maks_menu' => $p->maksMenu(),
                'maks_meja' => $p->maksMeja(),
                'laporan_penjualan' => $p->punyaFitur('laporan_penjualan'),
                'ekspor' => $p->punyaFitur('ekspor'),
                'populer' => $p->populer,
                'status' => $p->status_paket,
                'tenant' => (int) ($pemakai[$p->id_paket] ?? 0),
            ]),
        ]);
    }

    // Paket baru selalu berstatus Aktif.
    public function store(PlanRequest $request): RedirectResponse
    {
        $paket = new SubscriptionPlan($request->paket());
        $paket->status_paket = PlanStatus::Aktif;
        $paket->save();

        return redirect()->route('admin.plans.index')->with('toast', ['variant' => 'success', 'message' => 'Paket dibuat']);
    }

    // Menurunkan batas di bawah pemakaian tenant tidak menghapus data; tenant hanya tidak bisa menambah.
    public function update(PlanRequest $request, int $paket): RedirectResponse
    {
        SubscriptionPlan::query()->findOrFail($paket)->update($request->paket());

        return redirect()->route('admin.plans.index')->with('toast', ['variant' => 'success', 'message' => 'Paket diubah']);
    }

    // Nonaktifkan atau aktifkan kembali. Tanpa dialog karena tidak merusak data; tenant pemakai tetap berjalan.
    public function toggleStatus(int $paket): RedirectResponse
    {
        $p = SubscriptionPlan::query()->findOrFail($paket);
        $aktif = $p->status_paket === PlanStatus::Aktif;
        $p->forceFill(['status_paket' => $aktif ? PlanStatus::Nonaktif : PlanStatus::Aktif])->save();

        // teks sendiri: tidak ada di Figma
        return redirect()->route('admin.plans.index')->with('toast', ['variant' => 'success', 'message' => $aktif ? 'Paket dinonaktifkan' : 'Paket diaktifkan kembali']);
    }
}
