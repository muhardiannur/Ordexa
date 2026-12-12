<?php

namespace App\Services\Report;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Ekspor daftar pesanan lunas ke CSV atau Excel (T-09). Excel ditulis langsung sebagai berkas
 * .xlsx tanpa pustaka tambahan; laporan T-09 berisi lembar Ringkasan (KPI, peringkat, chart), Pesanan, dan Per kategori. TBD: ringkasan-laporan 5, pustaka Excel dan kolom ekspor.
 */
final class SalesReportExporter
{
    public const FORMAT = ['csv', 'xlsx'];

    // Nomor gaya sel di styles.xml (urutan cellXfs).
    private const G_HEADER = 1;

    private const G_JUDUL = 2;

    private const G_REDUP = 3;

    private const G_BAGIAN = 4;

    private const G_TEKS = 5;

    private const G_RUPIAH = 6;

    private const G_ANGKA = 7;

    private const G_PERSEN = 8;

    private const G_TOTAL_TEKS = 9;

    private const G_TOTAL_ANGKA = 10;

    private const G_TOTAL_RUPIAH = 11;

    private const KOLOM = ['Kode Pesanan', 'Tanggal', 'Jam', 'Meja', 'Metode Bayar', 'Item', 'Jumlah Item', 'Total (Rp)'];

    // Unduhan seluruh hasil query (tanpa paginasi), terbaru di atas.
    // $laporan (ringkasan, label periode, jenis periode) hanya diisi T-09 agar Excel memuat lembar Ringkasan dan chart.
    /** @param  ?array{ringkasan: array<string, mixed>, label: string, periode: string}  $laporan */
    public function unduh(Builder $pesanan, string $format, string $nama, ?array $laporan = null): StreamedResponse
    {
        $baris = $this->baris($pesanan);

        return $format === 'xlsx'
            ? $this->xlsx($baris, "{$nama}.xlsx", $laporan)
            : $this->csv($baris, "{$nama}.csv");
    }

    // Baris data; angka tetap angka supaya bisa dijumlah di Excel.
    /** @return list<list<string|int>> */
    public function baris(Builder $pesanan): array
    {
        $hasil = [];

        // Satu periode laporan muat di memori; ditulis lewat kueri berurut per 500 baris.
        /** @var Order $p */
        foreach ($pesanan->with('item', 'pembayaran')->latest('waktu_dibuat')->latest('id_pesanan')->lazy(500) as $p) {
            $metode = $p->pembayaran->firstWhere('status_pembayaran', PaymentStatus::Dibayar)?->metode ?? PaymentMethod::Tunai;
            $hasil[] = [
                $p->kode_pesanan,
                $p->waktu_dibuat->format('Y-m-d'),
                $p->waktu_dibuat->format('H:i'),
                $p->nomor_meja,
                $metode->label(),
                $p->item->map(fn ($i): string => "{$i->jumlah}x {$i->nama_menu}")->implode(', '),
                (int) $p->item->sum('jumlah'),
                (int) $p->total_harga,
            ];
        }

        return $hasil;
    }

    // CSV UTF-8 dengan BOM supaya Excel membaca huruf dengan benar; sel yang diawali rumus dinetralkan.
    /** @param  list<list<string|int>>  $baris */
    public function csv(array $baris, string $berkas): StreamedResponse
    {
        return response()->streamDownload(function () use ($baris): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::KOLOM, ',', '"', '');

            foreach ($baris as $b) {
                fputcsv($out, array_map([self::class, 'aman'], $b), ',', '"', '');
            }

            fclose($out);
        }, $berkas, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    // XLSX ditulis manual: lembar dengan gaya, dan untuk laporan T-09 ditambah lembar Ringkasan beserta chart.
    /**
     * @param  list<list<string|int>>  $baris
     * @param  ?array{ringkasan: array<string, mixed>, label: string, periode: string}  $laporan
     */
    public function xlsx(array $baris, string $berkas, ?array $laporan = null): StreamedResponse
    {
        $isi = $this->bangunXlsx($baris, $laporan);

        return response()->streamDownload(function () use ($isi): void {
            echo $isi;
        }, $berkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }

    // Satu sel: nilai, nomor gaya (lihat gayaXml), dan rumus bila ada.
    /** @return array{v: string|int|float|null, s: int, f: ?string} */
    private function sel(string|int|float|null $nilai, int $gaya = 0, ?string $rumus = null): array
    {
        return ['v' => $nilai, 's' => $gaya, 'f' => $rumus];
    }

    // Lembar "Pesanan": tabel pesanan dengan header berwarna, filter, dan baris total.
    /** @param  list<list<string|int>>  $baris */
    private function lembarPesanan(array $baris): string
    {
        $r = [array_map(fn (string $k): array => $this->sel($k, self::G_HEADER), self::KOLOM)];

        foreach ($baris as $b) {
            $r[] = array_map(fn ($nilai, int $i): array => $this->sel(self::aman($nilai), match ($i) {
                6 => self::G_ANGKA,
                7 => self::G_RUPIAH,
                default => self::G_TEKS,
            }), $b, array_keys($b));
        }

        $akhir = count($r);

        if ($akhir > 1) {
            $jumlah = (int) array_sum(array_column($baris, 6));
            $total = (int) array_sum(array_column($baris, 7));
            $r[] = [
                $this->sel('Total', self::G_TOTAL_TEKS), ...array_fill(0, 5, $this->sel(null, self::G_TOTAL_TEKS)),
                $this->sel($jumlah, self::G_TOTAL_ANGKA, "SUM(G2:G{$akhir})"),
                $this->sel($total, self::G_TOTAL_RUPIAH, "SUM(H2:H{$akhir})"),
            ];
        }

        return $this->lembarXml($r, [16, 13, 8, 9, 16, 50, 13, 16], beku: true, filter: 'A1:H'.$akhir);
    }

    // Lembar "Per kategori": seluruh kategori beserta porsinya dari total pendapatan.
    /** @param  array<string, mixed>  $ringkasan */
    private function lembarKategori(array $ringkasan): string
    {
        $r = [array_map(fn (string $k): array => $this->sel($k, self::G_HEADER), ['Kategori', 'Terjual', 'Pendapatan (Rp)', 'Porsi'])];

        foreach ($ringkasan['kategori'] as $k) {
            $r[] = [
                $this->sel(self::aman($k['nama']), self::G_TEKS),
                $this->sel($k['jumlah'], self::G_ANGKA),
                $this->sel($k['pendapatan'], self::G_RUPIAH),
                $this->sel($k['persen'] / 100, self::G_PERSEN),
            ];
        }

        $akhir = count($r);

        if ($akhir > 1) {
            $r[] = [
                $this->sel('Total', self::G_TOTAL_TEKS),
                $this->sel(array_sum(array_column($ringkasan['kategori'], 'jumlah')), self::G_TOTAL_ANGKA, "SUM(B2:B{$akhir})"),
                $this->sel(array_sum(array_column($ringkasan['kategori'], 'pendapatan')), self::G_TOTAL_RUPIAH, "SUM(C2:C{$akhir})"),
                $this->sel(null, self::G_TOTAL_TEKS),
            ];
        }

        return $this->lembarXml($r, [28, 12, 20, 10], beku: true);
    }

    // Lembar "Ringkasan": KPI, menu terlaris, 5 kategori teratas, dan data chart pendapatan.
    /**
     * @param  array<string, mixed>  $ringkasan
     * @return array{0: string, 1: string} lembar dan rentang data chart (kategori, nilai)
     */
    private function lembarRingkasan(array $ringkasan, string $label, string $periode): array
    {
        $judulHari = $periode === 'harian' ? 'Pendapatan per jam' : 'Pendapatan per hari';
        $r = [
            [$this->sel('Laporan Penjualan', self::G_JUDUL)],
            [$this->sel($label, self::G_REDUP)],
            [],
            [$this->sel('Ringkasan periode', self::G_BAGIAN)],
            [$this->sel('Ukuran', self::G_HEADER), $this->sel('Nilai', self::G_HEADER)],
        ];

        foreach ([
            ['Pendapatan (Rp)', $ringkasan['pendapatan'], self::G_RUPIAH],
            ['Jumlah pesanan', $ringkasan['pesanan'], self::G_ANGKA],
            ['Dibayar QRIS', $ringkasan['qris'], self::G_ANGKA],
            ['Dibayar tunai', $ringkasan['tunai'], self::G_ANGKA],
            ['Rata-rata per pesanan (Rp)', $ringkasan['rata_rata'], self::G_RUPIAH],
            ['Item terjual', $ringkasan['item_terjual'], self::G_ANGKA],
        ] as [$nama, $nilai, $gaya]) {
            $r[] = [$this->sel($nama, self::G_TEKS), $this->sel($nilai, $gaya)];
        }

        // Tabel peringkat (menu terlaris dan kategori teratas), kosong diganti satu baris keterangan.
        $peringkat = function (string $judul, string $kolom, array $data) use (&$r): void {
            $r[] = [];
            $r[] = [$this->sel($judul, self::G_BAGIAN)];
            $r[] = [$this->sel($kolom, self::G_HEADER), $this->sel('Terjual', self::G_HEADER), $this->sel('Pendapatan (Rp)', self::G_HEADER)];

            foreach (array_slice($data, 0, 5) as $d) {
                $r[] = [$this->sel(self::aman($d['nama']), self::G_TEKS), $this->sel($d['jumlah'], self::G_ANGKA), $this->sel($d['pendapatan'], self::G_RUPIAH)];
            }

            if ($data === []) {
                $r[] = [$this->sel('Belum ada penjualan', self::G_TEKS), $this->sel(null, self::G_TEKS), $this->sel(null, self::G_TEKS)];
            }
        };
        $peringkat('Menu terlaris', 'Menu', $ringkasan['menu_terlaris']);
        $peringkat('Penjualan per kategori (5 teratas)', 'Kategori', $ringkasan['kategori']);

        // Data chart: per jam untuk laporan harian, per hari untuk periode lain.
        $r[] = [];
        $r[] = [$this->sel($judulHari, self::G_BAGIAN)];
        $r[] = [$this->sel($periode === 'harian' ? 'Jam' : 'Tanggal', self::G_HEADER), $this->sel('Pendapatan (Rp)', self::G_HEADER)];
        $awal = count($r) + 1;

        if ($periode === 'harian') {
            foreach ($ringkasan['per_jam'] as $jam => $nilai) {
                $r[] = [$this->sel(sprintf('%02d.00', $jam), self::G_TEKS), $this->sel($nilai, self::G_RUPIAH)];
            }
        } else {
            foreach ($ringkasan['per_hari'] as $hari => $nilai) {
                $r[] = [$this->sel(Carbon::parse($hari)->locale('id')->isoFormat('D MMM'), self::G_TEKS), $this->sel($nilai, self::G_RUPIAH)];
            }
        }

        $akhir = count($r);

        return [
            $this->lembarXml($r, [30, 16, 18, 3], gambar: true),
            "Ringkasan!\$A\${$awal}:\$A\${$akhir}|Ringkasan!\$B\${$awal}:\$B\${$akhir}|{$judulHari}",
        ];
    }

    // XML satu lembar dari baris-baris sel.
    /** @param  list<list<array{v: string|int|float|null, s: int, f: ?string}>>  $baris */
    private function lembarXml(array $baris, array $lebar, bool $beku = false, ?string $filter = null, bool $gambar = false): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $x .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            .($beku ? '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>' : '').'</sheetView></sheetViews>';
        $x .= '<cols>';

        foreach ($lebar as $i => $w) {
            $x .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>';
        }

        $x .= '</cols><sheetData>';

        foreach ($baris as $n => $sel) {
            if ($sel === []) {
                continue;
            }

            $x .= '<row r="'.($n + 1).'">';

            foreach (array_values($sel) as $c => $s) {
                $ref = chr(65 + $c).($n + 1);
                $v = $s['v'];

                if ($s['f'] !== null) {
                    $x .= "<c r=\"{$ref}\" s=\"{$s['s']}\"><f>{$s['f']}</f><v>{$v}</v></c>";
                } elseif ($v === null) {
                    $x .= "<c r=\"{$ref}\" s=\"{$s['s']}\"/>";
                } elseif (is_int($v) || is_float($v)) {
                    $x .= "<c r=\"{$ref}\" s=\"{$s['s']}\"><v>{$v}</v></c>";
                } else {
                    $x .= "<c r=\"{$ref}\" s=\"{$s['s']}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">".htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
                }
            }

            $x .= '</row>';
        }

        $x .= '</sheetData>';
        $x .= $filter ? "<autoFilter ref=\"{$filter}\"/>" : '';
        $x .= '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>';
        $x .= $gambar ? '<drawing r:id="rId1"/>' : '';

        return $x.'</worksheet>';
    }

    // Gaya sel; nomor urut sama dengan konstanta G_*.
    private function gayaXml(): string
    {
        $merek = 'FFD4450C';
        $garis = '<border><left/><right/><top/><bottom style="thin"><color rgb="FFE5E7EB"/></bottom><diagonal/></border>';
        $atas = '<border><left/><right/><top style="medium"><color rgb="'.$merek.'"/></top><bottom/><diagonal/></border>';
        $xf = fn (int $fmt, int $font, int $fill, int $border, string $sejajar = '') => '<xf numFmtId="'.$fmt.'" fontId="'.$font.'" fillId="'.$fill.'" borderId="'.$border.'" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"'.($sejajar ? ' applyAlignment="1">'.$sejajar.'</xf>' : '/>');
        $atasTengah = '<alignment vertical="top" wrapText="1"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;Rp&quot;#,##0"/></numFmts>'
            .'<fonts count="6">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="16"/><name val="Calibri"/></font>'
            .'<font><sz val="11"/><color rgb="FF6B7280"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="12"/><color rgb="'.$merek.'"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="'.$merek.'"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFF3ED"/></patternFill></fill></fills>'
            .'<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>'.$garis.$atas.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="13">'
            .$xf(0, 0, 0, 0)
            .$xf(0, 1, 2, 0, '<alignment horizontal="center" vertical="center" wrapText="1"/>')
            .$xf(0, 2, 0, 0)
            .$xf(0, 3, 0, 0)
            .$xf(0, 5, 0, 0)
            .$xf(0, 0, 0, 1, $atasTengah)
            .$xf(164, 0, 0, 1, '<alignment vertical="top"/>')
            .$xf(3, 0, 0, 1, '<alignment vertical="top"/>')
            .$xf(9, 0, 0, 1, '<alignment vertical="top"/>')
            .$xf(0, 4, 3, 2)
            .$xf(3, 4, 3, 2)
            .$xf(164, 4, 3, 2)
            .$xf(0, 0, 0, 0)
            .'</cellXfs></styleSheet>';
    }

    // Chart batang pendapatan, bersumber dari tabel di lembar Ringkasan.
    private function chartXml(string $kategori, string $nilai, string $judul): string
    {
        $j = htmlspecialchars($judul, ENT_XML1);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<c:chartSpace xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><c:roundedCorners val="0"/><c:chart>'
            ."<c:title><c:tx><c:rich><a:bodyPr/><a:p><a:pPr><a:defRPr sz=\"1200\" b=\"1\"/></a:pPr><a:r><a:rPr lang=\"id-ID\" sz=\"1200\" b=\"1\"/><a:t>{$j}</a:t></a:r></a:p></c:rich></c:tx><c:overlay val=\"0\"/></c:title>"
            .'<c:autoTitleDeleted val="0"/><c:plotArea><c:layout/><c:barChart><c:barDir val="col"/><c:grouping val="clustered"/><c:varyColors val="0"/>'
            .'<c:ser><c:idx val="0"/><c:order val="0"/><c:tx><c:v>Pendapatan (Rp)</c:v></c:tx><c:spPr><a:solidFill><a:srgbClr val="D4450C"/></a:solidFill></c:spPr><c:invertIfNegative val="0"/>'
            ."<c:cat><c:strRef><c:f>{$kategori}</c:f></c:strRef></c:cat><c:val><c:numRef><c:f>{$nilai}</c:f></c:numRef></c:val></c:ser>"
            .'<c:gapWidth val="60"/><c:axId val="111"/><c:axId val="222"/></c:barChart>'
            .'<c:catAx><c:axId val="111"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="b"/><c:numFmt formatCode="General" sourceLinked="0"/><c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/><c:crossAx val="222"/><c:crosses val="autoZero"/><c:auto val="1"/><c:lblAlgn val="ctr"/><c:lblOffset val="100"/><c:noMultiLvlLbl val="0"/></c:catAx>'
            .'<c:valAx><c:axId val="222"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="l"/><c:majorGridlines><c:spPr><a:ln w="6350"><a:solidFill><a:srgbClr val="E5E7EB"/></a:solidFill></a:ln></c:spPr></c:majorGridlines><c:numFmt formatCode="&quot;Rp&quot;#,##0" sourceLinked="0"/><c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/><c:crossAx val="111"/><c:crosses val="autoZero"/><c:crossBetween val="between"/></c:valAx>'
            .'</c:plotArea><c:plotVisOnly val="1"/><c:dispBlanksAs val="gap"/></c:chart></c:chartSpace>';
    }

    /**
     * @param  list<list<string|int>>  $baris
     * @param  ?array{ringkasan: array<string, mixed>, label: string, periode: string}  $laporan
     */
    private function bangunXlsx(array $baris, ?array $laporan): string
    {
        $ns = 'xmlns="http://schemas.openxmlformats.org/package/2006/relationships"';
        $kepala = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $tipe = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        // Urutan lembar: laporan T-09 memakai Ringkasan, Pesanan, Per kategori.
        $lembar = [];
        $chart = null;

        if ($laporan !== null) {
            [$ringkas, $rentang] = $this->lembarRingkasan($laporan['ringkasan'], $laporan['label'], $laporan['periode']);
            [$kat, $nilai, $judul] = explode('|', $rentang);
            $chart = $this->chartXml($kat, $nilai, $judul);
            $lembar = ['Ringkasan' => $ringkas, 'Pesanan' => $this->lembarPesanan($baris), 'Per kategori' => $this->lembarKategori($laporan['ringkasan'])];
        } else {
            $lembar = ['Pesanan' => $this->lembarPesanan($baris)];
        }

        $berkasSementara = tempnam(sys_get_temp_dir(), 'ordexa-xlsx');
        $zip = new ZipArchive;

        if ($zip->open($berkasSementara, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas Excel tidak bisa dibuat.');
        }

        $override = '';
        $daftar = '';
        $relasi = '';
        $i = 0;

        foreach ($lembar as $nama => $xml) {
            $i++;
            $override .= "<Override PartName=\"/xl/worksheets/sheet{$i}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $daftar .= '<sheet name="'.htmlspecialchars($nama, ENT_XML1).'" sheetId="'.$i.'" r:id="rId'.$i.'"/>';
            $relasi .= "<Relationship Id=\"rId{$i}\" Type=\"{$tipe}/worksheet\" Target=\"worksheets/sheet{$i}.xml\"/>";
            $zip->addFromString("xl/worksheets/sheet{$i}.xml", $xml);
        }

        $relasi .= '<Relationship Id="rId'.($i + 1)."\" Type=\"{$tipe}/styles\" Target=\"styles.xml\"/>";

        if ($chart !== null) {
            $override .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/><Override PartName="/xl/charts/chart1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>';
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', "{$kepala}<Relationships {$ns}><Relationship Id=\"rId1\" Type=\"{$tipe}/drawing\" Target=\"../drawings/drawing1.xml\"/></Relationships>");
            // Chart ditempatkan di kanan tabel, kolom E sampai M.
            $zip->addFromString('xl/drawings/drawing1.xml', $kepala.'<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><xdr:twoCellAnchor><xdr:from><xdr:col>4</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>2</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:to><xdr:col>13</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>22</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to><xdr:graphicFrame macro=""><xdr:nvGraphicFramePr><xdr:cNvPr id="2" name="Chart pendapatan"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr><xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart"><c:chart xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:r="'.$tipe.'" r:id="rId1"/></a:graphicData></a:graphic></xdr:graphicFrame><xdr:clientData/></xdr:twoCellAnchor></xdr:wsDr>');
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', "{$kepala}<Relationships {$ns}><Relationship Id=\"rId1\" Type=\"{$tipe}/chart\" Target=\"../charts/chart1.xml\"/></Relationships>");
            $zip->addFromString('xl/charts/chart1.xml', $chart);
        }

        $zip->addFromString('[Content_Types].xml', $kepala.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$override.'</Types>');
        $zip->addFromString('_rels/.rels', "{$kepala}<Relationships {$ns}><Relationship Id=\"rId1\" Type=\"{$tipe}/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $zip->addFromString('xl/workbook.xml', $kepala."<workbook xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" xmlns:r=\"{$tipe}\"><sheets>{$daftar}</sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', "{$kepala}<Relationships {$ns}>{$relasi}</Relationships>");
        $zip->addFromString('xl/styles.xml', $this->gayaXml());
        $zip->close();

        $isi = (string) file_get_contents($berkasSementara);
        @unlink($berkasSementara);

        return $isi;
    }

    // Teks yang diawali = + - @ dibaca Excel sebagai rumus; diberi petik di depan. Angka tidak diubah.
    public static function aman(string|int $nilai): string|int
    {
        return is_string($nilai) && $nilai !== '' && str_contains("=+-@\t\r", $nilai[0]) && $nilai !== '-'
            ? "'".$nilai : $nilai;
    }
}
