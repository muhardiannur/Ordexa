# Modul Owner: Ringkasan dan Laporan (T-01, T-09)

T-01 adalah halaman pertama Owner setelah setup selesai: apa yang perlu ditindak, bagaimana penjualan hari ini, dan apakah sistem sehat. T-09 berisi laporan penjualan detail per periode dengan ekspor.

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| T-01 | Dashboard Owner (Ringkasan) | Halaman penuh | Desktop | Owner | `/dashboard` (berbagi dengan P-06) |
| T-09 | Laporan Penjualan | Halaman penuh | Desktop | Owner | `/dashboard/laporan` |

Sprint: 4 (menu terlaris dan ekspor Penting, boleh digeser). Kode: `Owner\DashboardController`, `Owner\ReportController`, `Services\Report\SalesReportExporter`; view `owner/dashboard`, `owner/reports/index`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| LAP-1 | Owner melihat ringkasan penjualan harian, mingguan, dan bulanan (jumlah pesanan dan total pendapatan) dari pesanan yang masuk lewat platform | Wajib |
| LAP-2 | Owner melihat daftar menu terlaris pada periode tertentu | Penting |
| LAP-4 | Owner mengekspor laporan penjualan ke CSV atau Excel | Penting |
| PSN-1 (ringkasan) | Daftar pesanan terbaru di T-01 | Wajib |

LAP-3 (riwayat pesanan) ada di [pesanan.md](pesanan.md).

---

## 2. T-01 Ringkasan

T-01 menjawab tiga hal: (1) apa yang perlu ditindak sekarang, (2) bagaimana penjualan hari ini, (3) apakah sistem (POS dan langganan) sehat.

### 2.1 Susunan dari atas

| Blok | Isi | Aturan |
| --- | --- | --- |
| Perlu tindakan | Maksimal 3 hal yang butuh keputusan Owner, masing-masing dengan tautan aksi | Lihat 2.2. Bila tidak ada: blok tetap tampil dengan varian Kosong "Semua beres. Tidak ada yang perlu ditindak." Saat setup belum selesai, diganti kartu progres (P-06) |
| Empat KPI | Pendapatan hari ini (dibanding kemarin), Pesanan hari ini ("Hanya pesanan lunas"), Rata-rata per pesanan, Terkirim ke POS (misalnya 41/42) | Hanya pesanan lunas. Tanpa rincian status dapur |
| Pesanan terbaru | 5 pesanan lunas terakhir: kode, meja, total, metode, jam, badge status pesanan | Badge status pesanan sama dengan kolom Status di T-02: "Pesanan Diterima" (info) atau "Selesai" (netral). Tidak ada status dapur dan tidak ada badge Terkirim ke POS (gagal kirim sudah muncul di blok Perlu tindakan dan tab Gagal Terkirim T-02). Tautan Lihat semua pesanan ke T-02. Tanpa header kolom, jadi badge berteks lengkap |
| Menu terlaris hari ini | 5 menu teratas + jumlah terjual | Catatan "n menu sedang habis" dengan tautan Kelola menu ke T-05 |
| Grafik pendapatan | Grafik batang yang **mengikuti filter periode** di kanan atas: Hari ini dan Kemarin per jam (jam 08 sampai 20, melebar bila ada penjualan di luar jam itu, label tiap 2 jam), 7 hari terakhir per hari (label nama hari), 30 hari terakhir per hari (label tanggal tiap 5 batang). Jam atau hari berjalan disorot (primary-500); Kemarin tanpa sorotan | Judul: "Pendapatan per jam hari ini", "Pendapatan per jam kemarin", "Pendapatan 7 hari terakhir", "Pendapatan 30 hari terakhir". Kosong: "Belum ada pendapatan hari ini" (kemarin, dalam 7 atau 30 hari terakhir). Angka total grafik sama dengan KPI Pendapatan |
| Status sistem | POS Pawoon (status koneksi, sinkron terakhir, terkirim hari ini) dan Langganan (paket, status, tanggal berakhir, pemakaian menu dan meja) | Tautan Pengaturan ke T-04 dan Kelola ke T-13 |

### 2.2 Isi blok Perlu tindakan (urut prioritas, maksimal 3)

| Kondisi | Teks | Tautan |
| --- | --- | --- |
| Ada pesanan Gagal Terkirim | "n pesanan gagal terkirim ke POS. Kirim ulang atau input manual di kasir agar tidak terlewat dapur." | Lihat pesanan: T-02 filter Gagal Terkirim |
| POS belum terhubung atau terputus | "POS Pawoon belum terhubung. Pesanan yang masuk tidak bisa diteruskan ke kasir." | Hubungkan POS: T-04 |
| Ada menu Ordexa tanpa produk POS | "n menu Ordexa belum punya produk POS. Menu ini belum tampil ke pelanggan sampai terhubung." | Petakan menu: T-14 |
| Langganan akan berakhir atau Masa Tenggang | Pengingat tanggal berakhir | Perpanjang: T-13 |

- "Akan berakhir" = 7 hari atau kurang sebelum jatuh tempo (KT-12).
- Lebih dari 3 kondisi: 3 teratas sesuai urutan tabel.
- Bila tidak ada kondisi: blok **tetap tampil** memakai komponen Blok Perlu Tindakan Isi = Kosong: "Semua beres. Tidak ada yang perlu ditindak." (diputuskan 25 Nov 2026, I-10).
- Masa Tenggang masuk blok ini, **bukan** banner terpisah di T-01.
- Aksi pada item Perlu tindakan memakai warna tema status, bukan primary.

### 2.3 State

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada data | `T-01 · Ringkasan` | Setup selesai, sudah ada pesanan | Semua blok | Tautan tiap blok |
| Belum ada pesanan | `T-01 · Ringkasan (belum ada pesanan)` | Setup selesai, belum ada pesanan hari ini | KPI nol, empty state di Pesanan terbaru, Menu terlaris, grafik. Status sistem dan pemakaian paket mengikuti data. Perlu tindakan menampilkan "Semua beres" bila tidak ada kondisi | Tautan tiap blok |
| Setup belum selesai | `T-01 · Ringkasan (setup belum selesai)` | Lima langkah belum tuntas tetapi Owner membuka Ringkasan | Kartu progres menggantikan Perlu tindakan, blok lain kosong | Lanjutkan: langkah setup berikutnya |
| Ada pesanan dibatalkan kasir | `T-01 · Ringkasan (ditolak kasir)` | Pesanan lunas dibatalkan di POS (KT-46) | Sama seperti Ada data; baris itu berbadge "Dibatalkan" di Pesanan terbaru | Tautan tiap blok |

Aturan tambahan:
- Frame T-01 boleh lebih tinggi dari 960 (scroll).
- Bukan tabel penuh, tanpa pagination; tiap daftar maksimal 5 item (`limit(5)`).
- Pesanan baru atau pengiriman gagal memicu notifikasi suara atau visual (PSN-4).
- Ringkasan hanya menampilkan status Terkirim ke POS; tidak ada status Diproses / Siap Disajikan.
- Laporan detail ada di T-09; T-01 tidak menggantikannya.

---

## 3. T-09 Laporan Penjualan

Ringkasan penjualan dari **pesanan yang masuk lewat Ordexa**.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Bulanan | `T-09 · Laporan Penjualan` | Ada data, periode Bulanan | Pilihan periode (Harian, Mingguan, Bulanan), KPI (pendapatan, jumlah pesanan dengan rincian QRIS dan tunai, rata-rata per pesanan, item terjual), grafik pendapatan per hari, menu terlaris, penjualan per kategori | Ganti periode. Ekspor |
| Harian | `T-09 · Laporan Penjualan (harian)` | Memilih Harian | Data hari terpilih | |
| Dropdown ekspor | `T-09 · Pilihan Ekspor (dropdown)` | Menekan Ekspor | CSV atau Excel | Pilih: unduh, toast |
| Toast | `Toast · Laporan diunduh` | Setelah unduh | Pesan singkat | |
| Belum ada data | `T-09 · Laporan Penjualan (belum ada data)` | Belum ada penjualan | Empty state | |

Aturan:
- Hanya menghitung **pesanan lunas** yang tercatat di Ordexa. Pesanan dihapus kasir sebelum dibayar tidak masuk.
- Tidak dipaginasi. Menu terlaris maksimal 5 baris **[Usulan]**. Penjualan per kategori menampilkan 5 teratas; bila kategori lebih dari 5, tautan "Lihat semua" di pojok kanan atas kartu (teks dan ikon panah, seperti kartu lain) membuka panel samping berisi seluruh kategori **[Usulan]**.
- Ekspor Excel T-09 berisi tiga lembar (Ringkasan dengan KPI, peringkat, dan chart; Pesanan; Per kategori) dengan header berwarna dan format Rp. CSV tetap tabel polos satu lembar **[Usulan]**.
- Kartu "Pesanan dibatalkan" di wireframe sudah diganti "Item terjual" (inventaris 10 Nov 2026).
- Toolbar: periode segmented kiri, pemilih tanggal kanan sejajar tombol Ekspor.
- Mingguan tidak punya frame Figma sendiri.
- Fitur yang tidak termasuk paket tenant **disembunyikan**, bukan dikunci (KT-10, 2 Des 2026): tanpa `laporan_penjualan`, menu Laporan di sidebar tidak tampil dan `/dashboard/laporan` mengembalikan 404; tanpa `ekspor`, tombol Ekspor di T-09 tidak tampil dan rute ekspor mengembalikan 404.

---

## 4. Komponen UI

`dashboard.owner`, `kpi-card` (270x112), `card`, `bar-chart`, `subscription-status-chip`, `status-pill-pos` (blok Status sistem), `report`, dropdown ekspor, `empty-state`. Lihat [design.md](../../design.md) 8.8, 8.10, 8.11.

---

## 5. TBD modul ini

- Apakah pajak dan service charge perlu tampil dan diselaraskan dengan POS.
- Format Excel (library) dan kolom ekspor.
