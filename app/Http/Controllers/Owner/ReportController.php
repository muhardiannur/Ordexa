<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Report\SalesReport;
use App\Services\Report\SalesReportExporter;
use App\Support\FiturPaket;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * T-09 Laporan Penjualan. Rute dipasang di balik "fitur:laporan_penjualan"; ekspor di balik "fitur:ekspor".
 * Hanya pesanan lunas yang dihitung.
 */
class ReportController extends Controller
{
    // Periode dan tanggal dari URL; isian yang tidak valid jatuh ke Bulanan dan hari ini.
    /** @return array{0: string, 1: Carbon} */
    private function saringan(Request $request): array
    {
        $periode = $request->query('periode');
        $periode = is_string($periode) && in_array($periode, SalesReport::PERIODE, true) ? $periode : 'bulanan';

        $tanggal = $request->query('tanggal');
        // Isian minggu (YYYY-Www) dari pemilih minggu dibaca sebagai Senin minggu itu.
        if (is_string($tanggal) && preg_match('/^(\d{4})-W(\d{2})$/', $tanggal, $m) === 1) {
            $tanggal = rescue(fn (): Carbon => Carbon::now()->setISODate((int) $m[1], (int) $m[2], 1)->startOfDay(), now(), false)->toDateString();
        }
        // Isian bulan (Y-m) dari pemilih bulan dibaca sebagai tanggal 1.
        $tanggal = is_string($tanggal) && preg_match('/^\d{4}-\d{2}(-\d{2})?$/', $tanggal) === 1
            ? rescue(fn (): Carbon => Carbon::createFromFormat('!Y-m-d', strlen($tanggal) === 7 ? $tanggal.'-01' : $tanggal), now(), false)
            : now();

        // Laporan tidak melihat ke masa depan.
        return [$periode, $tanggal->gt(now()) ? now() : $tanggal];
    }

    // T-09: ringkasan periode yang dipilih.
    public function index(Request $request): View
    {
        [$periode, $tanggal] = $this->saringan($request);
        [$dari, $sampai] = SalesReport::rentang($periode, $tanggal);
        $ringkasan = SalesReport::ringkasan($dari, $sampai);

        // Periode sebelumnya untuk perbandingan pendapatan ("Naik 6% dari September").
        [$dariLalu, $sampaiLalu] = SalesReport::rentang($periode, $dari->copy()->subDay());
        $pendapatanLalu = SalesReport::ringkasan($dariLalu, $sampaiLalu)['pendapatan'];
        $label = $this->labelPeriode($periode, $tanggal, $dari, $sampai);

        return view('owner.reports.index', [
            'label' => $label,
            'labelLalu' => match ($periode) {
                'harian' => 'kemarin',
                'mingguan' => 'minggu lalu',
                default => $dariLalu->copy()->locale('id')->isoFormat('MMMM'),
            },
            // Persen terhadap periode sebelumnya; null bila periode itu tanpa penjualan.
            'banding' => $pendapatanLalu > 0 ? (int) round(($ringkasan['pendapatan'] - $pendapatanLalu) / $pendapatanLalu * 100) : null,
            'grafik' => $this->grafik($periode, $ringkasan),
            'hariIni' => $periode === 'harian' && $tanggal->isToday(),
            'periode' => $periode,
            'tanggal' => $tanggal->toDateString(),
            'dari' => $dari,
            'sampai' => $sampai,
            'ringkasan' => $ringkasan,
            'adaData' => $ringkasan['pesanan'] > 0,
            'bisaEkspor' => FiturPaket::punya('ekspor'),
        ]);
    }

    // Nama periode untuk judul kartu, pemilih, dan toast: "Jumat, 6 Nov 2026", "2 - 8 Nov 2026", "Oktober 2026".
    private function labelPeriode(string $periode, Carbon $tanggal, Carbon $dari, Carbon $sampai): string
    {
        return match ($periode) {
            'harian' => $tanggal->copy()->locale('id')->isoFormat('dddd, D MMM YYYY'),
            'mingguan' => Format::periode($dari, $sampai),
            default => $tanggal->copy()->locale('id')->isoFormat('MMMM YYYY'),
        };
    }

    // Judul dan batang grafik: per jam untuk harian, per hari untuk mingguan dan bulanan.
    /** @param array<string, mixed> $ringkasan
     * @return array{judul: string, items: list<array{label: string, value: int, current: bool}>, tiap: int} */
    private function grafik(string $periode, array $ringkasan): array
    {
        if ($periode === 'harian') {
            // Jam buka umum 08-20; jam di luar itu ikut tampil bila ada penjualan.
            $ada = array_keys(array_filter($ringkasan['per_jam']));
            $awal = min([8, ...$ada]);
            $akhir = max([20, ...$ada]);
            $items = [];

            for ($jam = $awal; $jam <= $akhir; $jam++) {
                $items[] = ['label' => sprintf('%02d', $jam), 'value' => $ringkasan['per_jam'][$jam], 'current' => false, 'detail' => sprintf('Pukul %02d.00 - %02d.59', $jam, $jam)];
            }

            return ['judul' => 'Pendapatan per jam', 'items' => $items, 'tiap' => 2];
        }

        $items = collect($ringkasan['per_hari'])->map(fn (int $nilai, string $hari): array => [
            'label' => $periode === 'mingguan'
                ? Carbon::parse($hari)->locale('id')->isoFormat('ddd')
                : (string) Carbon::parse($hari)->day,
            'value' => $nilai,
            'current' => false,
            // Tooltip memuat hari dan tanggal lengkap, karena label sumbu hanya nama hari atau tanggal.
            'detail' => Carbon::parse($hari)->locale('id')->isoFormat('dddd, ').Format::tanggal(Carbon::parse($hari)),
        ])->values()->all();

        return ['judul' => 'Pendapatan per hari', 'items' => $items, 'tiap' => $periode === 'mingguan' ? 1 : 7];
    }

    // Unduh pesanan lunas pada periode yang dipilih sebagai CSV atau Excel.
    public function export(Request $request, SalesReportExporter $pengekspor): StreamedResponse
    {
        [$periode, $tanggal] = $this->saringan($request);
        [$dari, $sampai] = SalesReport::rentang($periode, $tanggal);
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        return $pengekspor->unduh(
            SalesReport::pesanan($dari, $sampai),
            $format,
            Str::slug('laporan-penjualan-'.$periode.'-'.$dari->toDateString().($periode === 'harian' ? '' : '-sd-'.$sampai->toDateString())),
            // Excel T-09 memuat lembar Ringkasan dan chart, jadi butuh ringkasan periode.
            $format === 'xlsx' ? [
                'ringkasan' => SalesReport::ringkasan($dari, $sampai),
                'label' => $periode === 'harian' ? Format::tanggal($dari) : Format::tanggal($dari).' - '.Format::tanggal($sampai),
                'periode' => $periode,
            ] : null,
        );
    }
}
