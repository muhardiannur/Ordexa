<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * S-01 Ringkasan Penggunaan. Lintas tenant, jadi semua query memakai withoutGlobalScopes secara eksplisit.
 * Tidak ada data integrasi POS (PLT-6 dihapus). Daftar dibatasi 4 baris (limit(4)).
 */
class DashboardController extends Controller
{
    private const BARIS = 4;

    /** Tenant "akan berakhir" bila langganan Aktif berakhir dalam sekian hari [Usulan]. */
    private const AKAN_BERAKHIR_HARI = 30;

    public function __invoke(Request $request): View
    {
        // Periode = satu bulan kalender (Figma: "Oktober 2026"); isian tidak valid atau masa depan jatuh ke bulan ini.
        $bulan = $request->query('bulan');
        $awal = is_string($bulan) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1
            ? Carbon::createFromFormat('!Y-m', $bulan)
            : now()->startOfMonth();
        $awal = $awal->gt(now()) ? now()->startOfMonth() : $awal;

        // Bulan ini dan bulan sebelumnya, untuk perbandingan ("dari September").
        $dari = $awal->copy()->startOfMonth();
        $sampai = $awal->copy()->endOfMonth();
        $dariLalu = $dari->copy()->subMonthNoOverflow()->startOfMonth();
        $sampaiLalu = $dari->copy()->subSecond();

        $terdaftar = Tenant::query()->count();
        $perHari = $this->pesananPerHari($dari, $sampai);
        $pesanan = array_sum($perHari);
        $pesananLalu = $this->pesananLunas($dariLalu, $sampaiLalu)->count();
        $baru = Tenant::query()->whereBetween('created_at', [$dari, $sampai])->count();
        $baruLalu = Tenant::query()->whereBetween('created_at', [$dariLalu, $sampaiLalu])->count();

        return view('super-admin.dashboard', [
            'bulan' => $dari->format('Y-m'),
            'namaBulan' => $dari->copy()->locale('id')->isoFormat('MMMM YYYY'),
            'namaBulanLalu' => $dariLalu->copy()->locale('id')->isoFormat('MMMM'),
            'bulanIni' => now()->format('Y-m'),
            'kosong' => $terdaftar === 0,
            'kpi' => [
                'tenant_aktif' => Tenant::query()->where('status', TenantStatus::Aktif)->count(),
                'terdaftar' => $terdaftar,
                'tenant_baru' => $baru,
                'tenant_baru_lalu' => $baruLalu,
                'pendapatan_langganan_lalu' => (int) Payment::query()->withoutGlobalScope('tenant')
                    ->where('jenis_pembayaran', PaymentType::Langganan)->where('status_pembayaran', PaymentStatus::Dibayar)
                    ->whereBetween('waktu_bayar', [$dariLalu, $sampaiLalu])->sum('jumlah'),
                'pendapatan_langganan' => (int) Payment::query()->withoutGlobalScope('tenant')
                    ->where('jenis_pembayaran', PaymentType::Langganan)->where('status_pembayaran', PaymentStatus::Dibayar)
                    ->whereBetween('waktu_bayar', [$dari, $sampai])->sum('jumlah'),
                'pesanan' => $pesanan,
                'pesanan_lalu' => $pesananLalu,
            ],
            'pesananPerHari' => $perHari,
            'perluPerhatian' => $this->perluPerhatian(),
            'terbaru' => Tenant::query()->with('paket:id_paket,nama_paket')->latest('created_at')->latest('id_tenant')->limit(self::BARIS)
                ->get(['id_tenant', 'nama_usaha', 'id_paket', 'status', 'created_at'])
                ->map(fn (Tenant $t): array => [
                    'id_tenant' => $t->id_tenant, 'nama' => $t->nama_usaha, 'paket' => $t->paket?->nama_paket,
                    'status' => $t->status, 'terdaftar' => $t->created_at,
                ])->all(),
        ]);
    }

    // Pesanan lunas semua tenant dalam rentang waktu.
    private function pesananLunas(Carbon $dari, Carbon $sampai)
    {
        return Order::query()->withoutGlobalScopes()
            ->whereIn('status_pesanan', [OrderStatus::PesananDiterima, OrderStatus::Selesai])
            ->whereBetween('waktu_dibuat', [$dari, $sampai]);
    }

    // Jumlah pesanan lunas per hari; hari tanpa pesanan tampil nol supaya grafik tidak bolong.
    /** @return array<string, int> */
    private function pesananPerHari(Carbon $dari, Carbon $sampai): array
    {
        $hasil = [];

        for ($h = $dari->copy(); $h->lte($sampai); $h->addDay()) {
            $hasil[$h->toDateString()] = 0;
        }

        foreach ($this->pesananLunas($dari, $sampai)->get(['waktu_dibuat']) as $o) {
            $hasil[$o->waktu_dibuat->toDateString()]++;
        }

        return $hasil;
    }

    // Tenant yang butuh tindakan: Ditangguhkan, Masa Tenggang, atau akan berakhir dalam 30 hari. Paling mendesak dulu, maksimal 4.
    /** @return list<array{id_tenant: int, nama: string, alasan: string, tanggal: ?Carbon}> */
    private function perluPerhatian(): array
    {
        $daftar = [];

        foreach (Tenant::query()->where('status', TenantStatus::Ditangguhkan)->get(['id_tenant', 'nama_usaha']) as $t) {
            $daftar[] = ['urutan' => 1, 'id_tenant' => $t->id_tenant, 'nama' => $t->nama_usaha, 'alasan' => 'ditangguhkan', 'tanggal' => null];
        }

        $langganan = Subscription::query()->withoutGlobalScopes()
            ->whereIn('status', [SubscriptionStatus::Aktif, SubscriptionStatus::MasaTenggang])
            // Masa coba selalu di bawah 30 hari, jadi tidak ikut supaya daftar ini tidak penuh.
            ->where('masa_coba', false)
            ->where('tanggal_berakhir', '<=', today()->addDays(self::AKAN_BERAKHIR_HARI))
            ->whereHas('tenant', fn ($q) => $q->where('status', TenantStatus::Aktif))
            ->with('tenant:id_tenant,nama_usaha')->orderBy('tanggal_berakhir')->get();

        foreach ($langganan as $l) {
            $daftar[] = [
                'urutan' => $l->status === SubscriptionStatus::MasaTenggang ? 2 : 3,
                'id_tenant' => $l->id_tenant, 'nama' => $l->tenant->nama_usaha,
                'alasan' => $l->status === SubscriptionStatus::MasaTenggang ? 'masa_tenggang' : 'akan_berakhir',
                'tanggal' => $l->tanggal_berakhir,
            ];
        }

        usort($daftar, fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan']);

        return array_map(fn (array $d): array => array_diff_key($d, ['urutan' => 1]), array_slice($daftar, 0, self::BARIS));
    }
}
