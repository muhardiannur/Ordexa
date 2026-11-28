# ARSITEKTUR HALAMAN — Self-Service Food Ordering SaaS (Ordexa)

> Berdasarkan **PRD v0.7** (22 November 2026). Kode halaman identik dengan `STITCH_SCREEN_PROMPTS.md`, jadi kedua file bisa dibaca berdampingan.
> Dokumen disusun per **3 POV** sesuai peran PRD Bab 3 (Super Admin, Owner / Admin Tenant, Customer), ditambah satu bagian halaman bersama (login dan akun). Prefiks kode tidak berubah: P = Publik & Akun, T = dasbor tenant, S = Super Admin, C = Customer, sehingga halaman Owner tersebar di prefiks P dan T.
> Rute pada dokumen ini adalah **usulan** untuk implementasi Laravel. Format identitas tenant pada URL (path atau subdomain) masih TBD di PRD Bab 13, sehingga ditulis sebagai `{tenant}`.

---

## 1. Ringkasan

| POV | Kode halaman | Jumlah layar | Device |
| --- | --- | --- | --- |
| **Bersama** — Login & Akun (Owner dan Super Admin) | P-04, P-05, P-07 | 3 | Desktop |
| **POV 1 — Super Admin** | S-01 sampai S-04 | 4 | Desktop |
| **POV 2 — Owner / Admin Tenant** (calon tenant, onboarding, dasbor) | P-01, P-02, P-03, P-06, T-01 sampai T-15 (T-11 tidak dipakai) | 18 | Desktop / Tablet |
| **POV 3 — Customer** (tanpa akun) | C-01 sampai C-13 | 13 | Mobile (C-13 hanya menunjukkan tampilan di desktop) |
| **Total layar unik** | | **39** | |

Halaman bersama dipakai Owner dan Super Admin sekaligus, sehingga jumlah per POV bila dihitung dengan halaman bersama adalah Super Admin 7, Owner 22, Customer 13.

Prinsip arsitektur yang berlaku untuk semua halaman:

- **Customer tidak punya akun.** Identitas berasal dari kode QR meja (tenant dan nomor meja) dan email yang diinput saat checkout. Akses riwayat di perangkat lain memakai tautan akses sementara (temporary signed URL).
- **Tidak ada layar kasir, dapur, maupun akun staf.** Kasir dan dapur memakai POS tenant (Pawoon). Pesanan sah diteruskan platform ke POS lewat API, POS mencetak struk, dapur memproses dari struk itu.
- **Dua metode bayar untuk Customer:** QRIS (digital via Midtrans) dan Bayar di Kasir (tunai, dibayar di POS). **Satu metode bayar untuk langganan tenant** (registrasi, perpanjangan, ganti paket): QRIS via Midtrans — lihat P-03 dan T-13. Virtual Account tidak dipakai pada MVP.
- **Isolasi data tenant.** Semua halaman POV Customer dan Owner hanya membaca data milik satu tenant. POV Super Admin melihat lintas tenant tetapi tidak melihat kredensial POS.
- **Login dipakai bersama** oleh Owner dan Super Admin (P-04). Setelah login, pengguna diarahkan sesuai peran. **Lupa/Atur Ulang Kata Sandi (P-05, P-07) juga dipakai bersama** — prosesnya identik untuk Owner dan Super Admin, hanya email tujuan yang berbeda.

---

## 2. Daftar Halaman

Kolom **Tipe** menjelaskan bentuk tampilannya: halaman penuh, atau overlay yang membuka di atas halaman lain (bottom sheet, panel, drawer, modal), atau tab di dalam halaman.

| Kode | Halaman | Tipe | Device | Aktor | Rute (usulan) | Referensi PRD |
| --- | --- | --- | --- | --- | --- | --- |
| **Bagian Bersama — Login & Akun (Owner dan Super Admin)** | | | | | | |
| P-04 | Login | Halaman penuh | Desktop | Owner, Super Admin | `/masuk` | AKN-2, PLT-1 |
| P-05 | Lupa Kata Sandi | Halaman penuh (2 state) | Desktop | Owner, Super Admin | `/lupa-sandi` | AKN-5 |
| P-07 | Atur Kata Sandi Baru | Halaman penuh (3 state) | Desktop | Owner, Super Admin | `/reset-sandi/{token}` | AKN-5 |
| **POV 1 — Super Admin** | | | | | | |
| S-01 | Dashboard Platform | Halaman penuh | Desktop | Super Admin | `/admin` | PLT-1, PLT-5 |
| S-02 | Daftar Tenant | Halaman penuh + dialog konfirmasi | Desktop | Super Admin | `/admin/tenant` | PLT-2, PLT-3 |
| S-03 | Detail Tenant | Halaman penuh | Desktop | Super Admin | `/admin/tenant/{id}` | PLT-3 |
| S-04 | Paket Langganan | Halaman penuh + drawer ubah paket | Desktop | Super Admin | `/admin/paket` | PLT-4 |
| **POV 2 — Owner / Admin Tenant** | | | | | | |
| P-01 | Landing Page Platform | Halaman penuh | Desktop | Calon tenant | `/` | 7.4 |
| P-02 | Registrasi Tenant: Akun & Usaha | Halaman penuh (langkah 1 dari 2) | Desktop | Calon tenant | `/daftar` | AKN-1, 7.4 |
| P-03 | Registrasi Tenant: Paket & Pembayaran | Halaman penuh (langkah 2 dari 2) + modal QRIS | Desktop | Calon tenant | `/daftar/paket` | AKN-4, 7.4 |
| P-06 | Setup Awal Tenant (Onboarding) | Halaman penuh, state kosong dari Ringkasan | Desktop | Owner | `/dashboard` | 7.4, POS-1, MNU-6 |
| T-01 | Dashboard Owner | Halaman penuh | Desktop | Owner | `/dashboard` | LAP-1, LAP-2, PSN-1 |
| T-02 | Pesanan Masuk (Pemantauan) | Halaman penuh | Desktop / Tablet | Owner | `/dashboard/pesanan` | PSN-1, PSN-3, PSN-4, PSN-5, POS-9 |
| T-03 | Detail Pesanan | Panel samping di atas T-02 (hanya baca) | Desktop / Tablet | Owner | `/dashboard/pesanan/{id}` | PSN-2, POS-9 |
| T-04 | Pengaturan POS Kasir: Koneksi | Tab 1 dari 2 | Desktop | Owner | `/dashboard/pos` | POS-1, POS-2, POS-3, POS-4, POS-11 |
| T-05 | Manajemen Menu | Halaman penuh + modal Impor Menu dari Pawoon | Desktop | Owner | `/dashboard/menu` | MNU-1, MNU-3, MNU-5, MNU-6, MNU-7 |
| T-06 | Form Item Menu | Drawer di atas T-05 | Desktop | Owner | `/dashboard/menu/baru`, `/dashboard/menu/{id}/ubah` | MNU-1, MNU-2, MNU-4, MNU-6 |
| T-07 | Manajemen Meja & QR | Halaman penuh | Desktop | Owner | `/dashboard/meja` | MJA-1, MJA-2 |
| T-08 | Cetak Kode QR | Modal di atas T-07 | Desktop | Owner | tanpa rute sendiri | MJA-3 |
| T-09 | Laporan Penjualan | Halaman penuh | Desktop | Owner | `/dashboard/laporan` | LAP-1, LAP-2, LAP-4 |
| T-10 | Riwayat Pesanan | Halaman penuh (anak dari Pesanan) | Desktop | Owner | `/dashboard/pesanan/riwayat` | LAP-3 |
| T-12 | Profil Usaha | Halaman penuh | Desktop | Owner | `/dashboard/profil` | AKN-3 |
| T-13 | Langganan & Tagihan | Halaman penuh + modal QRIS | Desktop | Owner | `/dashboard/langganan` | AKN-4, AKN-6 |
| T-14 | Pengaturan POS Kasir: Pemetaan Menu | Tab 2 dari 2 | Desktop | Owner | `/dashboard/pos/pemetaan` | MNU-6, POS-5, POS-13 |
| T-15 | Panel Notifikasi | Overlay (panel dari lonceng top bar), 2 state (ada notifikasi / kosong) | Desktop | Owner | tanpa rute sendiri | PSN-4 |
| **POV 3 — Customer (Mobile)** | | | | | | |
| C-01 | Menu | Halaman penuh | Mobile | Customer | `/{tenant}/meja/{kode_meja}` (target QR) | ORD-1, ORD-2, MNU-5, RIW-1 |
| C-02 | Detail Item Menu | Bottom sheet di atas C-01 | Mobile | Customer | tanpa rute sendiri | ORD-3, ORD-4, MNU-4 |
| C-03 | Keranjang | Halaman penuh | Mobile | Customer | `/{tenant}/keranjang` | ORD-3, ORD-4, ORD-5 |
| C-04 | Checkout, Email & Metode Pembayaran | Halaman penuh | Mobile | Customer | `/{tenant}/checkout` | ORD-6, ORD-7, PAY-1, PAY-2 |
| C-05 | Pembayaran QRIS | Halaman penuh | Mobile | Customer | `/{tenant}/bayar/{kode_pesanan}/qris` | PAY-1, PAY-3 |
| C-06 | Instruksi Bayar di Kasir | Halaman penuh | Mobile | Customer | `/{tenant}/bayar/{kode_pesanan}/kasir` | PAY-2, 7.2 |
| C-07 | Status Pesanan | Halaman penuh | Mobile | Customer | `/{tenant}/pesanan/{kode_pesanan}` | ORD-7, ORD-8, ORD-9 |
| C-08 | Pembayaran Gagal / Kedaluwarsa | Halaman penuh (state dari pembayaran) | Mobile | Customer | `/{tenant}/bayar/{kode_pesanan}/gagal` | PAY-5, 7.3 |
| C-09 | Struk Digital & Detail Transaksi | Halaman penuh (2 state) | Mobile | Customer | `/{tenant}/riwayat/{kode_pesanan}` | PAY-4, PAY-6, PAY-7, RIW-3, RIW-5 |
| C-10 | Halaman Error (QR tidak valid / tenant tutup) | Halaman penuh (2 varian) | Mobile | Customer | respons error dari C-01 | ORD-1 |
| C-11 | Riwayat Transaksi | Halaman penuh | Mobile | Customer | `/{tenant}/riwayat` | RIW-1, RIW-2, RIW-6 |
| C-12 | Akses Riwayat lewat Tautan Email | Halaman penuh (3 state) | Mobile | Customer | `/{tenant}/riwayat/akses` | RIW-4, 7.7 |
| C-13 | Tampilan Desktop Customer (Frame Ponsel) | Varian tampilan C-01 | Desktop | Customer | sama dengan C-01 | ORD-1 |

Catatan penting:

- **P-06 dan T-01 berbagi rute `/dashboard`.** Selama lima langkah setup belum selesai, Owner melihat P-06. Setelah selesai, rute yang sama menampilkan T-01.
- **C-08 adalah state dari proses pembayaran**, bukan tujuan navigasi biasa. Sistem mengarahkan ke sana saat pembayaran QRIS gagal atau kedaluwarsa.
- **C-10 adalah respons error** saat QR tidak dikenali atau tenant sedang tutup (termasuk saat tenant berstatus nonaktif setelah masa tenggang habis), bukan halaman yang dituju dari menu mana pun.
- **C-13 bukan halaman tambahan.** Itu C-01 yang dibuka di peramban desktop dan tetap tampil sebagai satu kolom ponsel di tengah layar.
- **T-15 hanya ada di sisi Owner.** Dibuka dari ikon lonceng di top bar Owner; Super Admin tidak punya panel notifikasi. Baris notifikasi mengarah ke T-02 (pesanan baru / gagal terkirim), T-13 (langganan, termasuk saat masuk masa tenggang), atau T-14 (pemetaan menu).
- **Tombol Keluar ada di bagian bawah sidebar**, baik untuk Owner maupun Super Admin — bukan di dropdown avatar top bar. Top bar hanya menampilkan info akun (nama & avatar, tanpa dropdown), dan untuk Owner ditambah lonceng notifikasi.
- **Pembayaran langganan tenant (P-03, T-13) memakai modal QRIS yang sama**: menekan Bayar, Perpanjang, atau Lanjut ke Pembayaran langsung menampilkan kode QR, tanpa langkah pilih metode. Pembayaran pesanan Customer (C-04/C-05/C-06) memakai QRIS dan Bayar di Kasir.

---

## 3. Struktur Navigasi (Sitemap)

### 3.1 Bersama — Login dan akun

```text
/masuk (P-04 Login)
├── /lupa-sandi (P-05)
│   └── email → /reset-sandi/{token} (P-07) → kembali ke P-04
├── Owner       → /dashboard (P-06 atau T-01)
└── Super Admin → /admin (S-01)
```

### 3.2 POV 1 — Super Admin

```text
Sidebar Super Admin
├── Ringkasan Penggunaan ..... S-01
├── Tenant ................... S-02 → S-03 (+ dialog Tangguhkan / Nonaktifkan)
└── Paket Langganan .......... S-04 (+ drawer Ubah Paket)
Top bar: info akun (nama & avatar, tanpa dropdown)
Sidebar bawah: tombol Keluar
```

### 3.3 POV 2 — Owner / Admin Tenant

Sebelum login (calon tenant):

```text
/ (P-01 Landing)
├── /daftar (P-02 Akun & Usaha)
│   └── /daftar/paket (P-03 Paket & Pembayaran, modal QRIS)
│       └── /dashboard (P-06 Onboarding)
└── /masuk (P-04, lihat 3.1)
```

Setelah login:

```text
Sidebar standar Owner
├── Ringkasan ................ T-01 (atau P-06 saat onboarding)
├── Pesanan .................. T-02 → panel T-03
│   └── Riwayat Pesanan ...... T-10
├── Menu ..................... T-05 → drawer T-06, modal Impor Menu dari Pawoon
├── Meja & QR ................ T-07 → modal T-08
├── Laporan .................. T-09
├── Pengaturan POS Kasir ..... tab: T-04 Koneksi | T-14 Pemetaan Menu
├── Profil Usaha ............. T-12
└── Langganan ................ T-13 (+ modal QRIS)
Top bar: lonceng notifikasi → T-15 Panel Notifikasi (ke T-02, T-13, T-14); info akun (nama & avatar, tanpa dropdown)
Sidebar bawah: tombol Keluar
```

### 3.4 POV 3 — Customer (tanpa akun, mobile)

```text
QR meja → /{tenant}/meja/{kode_meja}
├── C-01 Menu
│   ├── C-02 Detail Item (bottom sheet)
│   ├── C-03 Keranjang
│   │   └── C-04 Checkout
│   │       ├── C-05 Pembayaran QRIS ──► C-07 Status Pesanan   (atau C-08 bila gagal)
│   │       └── C-06 Bayar di Kasir  ──► C-07 Status Pesanan
│   └── ikon riwayat → C-11 Riwayat Transaksi  (atau C-12 bila sesi tidak ada)
│        └── C-09 Struk & Detail Transaksi
├── C-07 Status Pesanan ──► C-09 Struk, C-01 (Tambah Pesanan)
└── C-10 Error (QR tidak dikenali / tenant tutup / langganan tenant nonaktif)
```

---

## 4. Titik Sentuh di Luar Halaman Web (Email)

Beberapa langkah alur berpindah ke email, sehingga perlu dirancang sebagai bagian dari arsitektur.

| Email | Pemicu | Penerima | Mengarah ke | Referensi PRD |
| --- | --- | --- | --- | --- |
| Pendaftaran / aktivasi akun | Setelah P-03 sukses | Owner | P-04 atau `/dashboard` | AKN-1 |
| Tautan reset kata sandi | Kirim di P-05 | Owner, Super Admin | P-07 | AKN-5 |
| Struk digital | Pembayaran tercatat berhasil | Customer | C-09 (struk tetap bisa dilihat di web) | PAY-6, PAY-7 |
| Tautan akses riwayat (sementara) | Kirim di C-12 | Customer | C-11 lewat signed URL | RIW-4 |
| Kirim ulang struk | Tombol di C-09 | Customer | C-09 | RIW-5 |
| Pengingat langganan akan berakhir / masuk masa tenggang | Beberapa hari sebelum jatuh tempo, dan saat masuk masa tenggang | Owner | T-13 | AKN-6, PSN-4 |

Struk memuat nama tenant, kode pesanan, nomor meja, rincian item beserta catatan, total, metode bayar, status bayar, dan waktu transaksi (PAY-6).

---

## 5. Alur Lengkap

Notasi: kotak persegi = halaman, bulat = peristiwa atau sistem, label panah = aksi pengguna atau kejadian sistem.

Urutan bagian: gambaran sistem, halaman bersama, lalu alur per POV (Super Admin, Owner, Customer).

### 5.1 Peta alur global

```mermaid
flowchart LR
  CT(["Calon tenant"]) --> P["POV Owner: daftar dan aktivasi"]
  P --> OW["POV Owner: atur menu, meja, POS"]
  OW --> QRM(["Kode QR di meja"])
  QRM --> CU["POV Customer: memesan dan membayar"]
  CU --> PLATFORM(["Platform"])
  PLATFORM -->|"bayar QRIS"| MID(["Midtrans"])
  MID -->|"webhook"| PLATFORM
  PLATFORM -->|"kirim pesanan dan pembayaran"| POS(["POS Pawoon"])
  POS -->|"cetak struk"| DAPUR(["Kasir dan dapur"])
  POS -->|"webhook atau polling status"| PLATFORM
  PLATFORM -->|"struk digital"| EM(["Email Customer"])
  PLATFORM --> OW
  SA["POV Super Admin: kelola tenant"] --> PLATFORM
```

### 5.2 Di balik layar: pesanan, pembayaran, POS, dan email

```mermaid
sequenceDiagram
  participant C as Customer
  participant P as Platform
  participant M as Midtrans
  participant S as POS Pawoon
  participant K as Kasir dan Dapur
  participant E as Email
  participant O as Owner
  C->>P: Checkout (email, metode QRIS)
  P-->>C: Pesanan Menunggu Pembayaran, tampil QRIS
  C->>M: Bayar QRIS
  M->>P: Webhook pembayaran sukses
  P-->>C: Status Pesanan Diterima
  P->>E: Kirim struk digital
  P->>S: Kirim pesanan dan pembayaran (cegah kirim ganda)
  alt Pengiriman berhasil
    S->>K: Cetak struk nota
    S-->>P: Data transaksi dari POS (polling atau webhook, TBD)
    P-->>C: Status diperbarui
  else Pengiriman gagal
    P->>S: Coba kirim ulang otomatis (jeda bertahap sampai batas waktu)
    P-->>O: Notifikasi di T-02 bila tetap gagal
    O->>P: Kirim Ulang atau input manual di POS
  end
```

**Alur Bersama**

### 5.3 Bersama: autentikasi (login, lupa kata sandi, logout)

```mermaid
flowchart TD
  P04["P-04 Login"] -->|"kredensial benar, peran Owner"| DASH["/dashboard: P-06 atau T-01"]
  P04 -->|"kredensial benar, peran Super Admin"| S01["S-01 Dashboard Platform"]
  P04 -->|"kredensial salah"| P04E["P-04 dengan alert galat"]
  P04 -->|"Lupa kata sandi?"| P05["P-05 Lupa Kata Sandi"]
  P05 -->|"Kirim Tautan Reset"| P05S["P-05 state sukses"]
  P05S -->|"buka tautan di email"| P07["P-07 Atur Kata Sandi Baru"]
  P07 -->|"Simpan Kata Sandi"| P07S["P-07 state sukses"]
  P07 -->|"tautan kedaluwarsa"| P07E["P-07 state tautan tidak valid"]
  P07E -->|"Minta Tautan Baru"| P05
  P07S -->|"Masuk"| P04
  DASH -->|"tombol Keluar di sidebar"| P04
  S01 -->|"tombol Keluar di sidebar"| P04
```

Catatan: alur ini berlaku sama persis untuk Owner dan Super Admin — P-05 dan P-07 tidak punya varian terpisah per peran, hanya email tujuan yang berbeda sesuai akun yang login di P-04.

**Alur POV 1 — Super Admin**

### 5.4 Super Admin: kelola tenant dan paket langganan

```mermaid
flowchart TD
  P04["P-04 Login"] --> S01["S-01 Dashboard Platform"]
  S01 -->|"item di kartu Daftar tenant"| S03["S-03 Detail Tenant"]
  S01 -->|"Lihat semua (Daftar tenant atau Pendaftaran terbaru)"| S02["S-02 Daftar Tenant"]
  S02 -->|"Lihat detail"| S03
  S02 -->|"Tangguhkan atau Nonaktifkan"| DLG["Dialog konfirmasi dan alasan"]
  DLG -->|"Ya"| S02
  S03 -->|"Tangguhkan atau Nonaktifkan"| DLG
  S01 -->|"menu samping, Paket Langganan"| S04["S-04 Paket Langganan"]
  S04 -->|"+ Buat Paket atau Ubah"| DRW["Drawer Ubah Paket"]
  DRW -->|"Simpan Paket"| S04
```

Super Admin **tidak melihat status integrasi POS** tenant di halaman mana pun (PLT-6 dihapus, 12 November 2026): kendala POS adalah urusan Owner. Kredensial POS juga tidak pernah ditampilkan (Bab 9 PRD). Status langganan tenant (Aktif, Masa Tenggang, Berakhir) tampil baca saja di S-02 dan S-03 (lihat 6.2). S-03 tidak punya tombol Ubah Paket: Super Admin tidak mengganti paket tenant, karena ganti paket selalu disertai pembayaran QRIS oleh Owner di T-13. S-04 mengelola katalog paket untuk semua tenant.

**Alur POV 2 — Owner / Admin Tenant**

### 5.5 Owner: registrasi tenant sampai siap menerima pesanan (PRD 7.4)

```mermaid
flowchart TD
  P01["P-01 Landing"] -->|"Mulai Sekarang / Daftar"| P02["P-02 Akun dan Usaha"]
  P02 -->|"Lanjut"| P03["P-03 Paket dan Pembayaran"]
  P03 -->|"Bayar dan Aktifkan Akun"| QR1(["Modal QRIS langganan"])
  QR1 -->|"pembayaran berhasil (webhook)"| P06["P-06 Onboarding"]
  QR1 -->|"batal atau gagal"| P03
  P06 -->|"1 Lengkapi profil usaha"| T12["T-12 Profil Usaha"]
  P06 -->|"2 Hubungkan POS Kasir"| T04["T-04 Koneksi POS"]
  T04 -->|"Application ID/Secret Key valid, outlet & pengaturan pesanan dipilih"| T05
  P06 -->|"3 Tambah menu: impor dari Pawoon atau manual"| T05["T-05 Menu"]
  T05 -->|"Impor dari Pawoon, pilih produk"| IMPM(["Modal Impor Menu: menu dibuat dan langsung terhubung"])
  T05 -->|"Tambah Manual"| T06["T-06 Form Item Menu"]
  IMPM -->|"semua menu terhubung, langkah 3 dan 4 selesai"| T07
  T06 -->|"ada menu belum terhubung"| T14["T-14 Pemetaan Menu"]
  P06 -->|"4 Petakan menu ke produk POS"| T14
  T14 -->|"semua menu terhubung"| T07
  P06 -->|"5 Atur meja dan unduh QR"| T07["T-07 Meja dan QR"]
  T07 --> T08["T-08 Cetak QR"]
  T07 -->|"semua langkah selesai"| T01["T-01 Dashboard Owner"]
```

Langkah:

1. Calon tenant membuka P-01, lalu mendaftar di P-02 (nama usaha, nama owner, email, kata sandi).
2. Di P-03 memilih paket dan membayar langganan lewat QRIS. Sistem mengaktifkan akun dan mengirim email aktivasi setelah webhook pembayaran sukses.
3. Owner masuk ke P-06 dan menyelesaikan lima langkah setup. Setiap kartu langkah membuka halaman yang sesuai dengan banner progres di atas konten ("← Kembali ke panduan awal"), lalu kembali ke P-06 dengan status terbarui. Banner hanya tampil bila halaman dibuka dari kartu P-06 dan setup belum selesai (aturan lengkap di ATURAN 5.3).
4. Urutan langkah: profil usaha, koneksi POS, menu, pemetaan menu, lalu meja dan QR. Koneksi POS sengaja didahulukan supaya menu bisa diimpor dari Pawoon (PRD 7.4c). Menu hasil impor langsung terhubung ke produk asalnya, sehingga langkah 4 selesai dengan sendirinya bila semua menu berasal dari impor; halaman pemetaan hanya diperlukan untuk menu yang ditambah manual.
5. Setelah koneksi POS, menu yang terpetakan, dan meja tersedia, usaha siap menerima pesanan dan `/dashboard` menampilkan T-01.

### 5.6 Owner: pemantauan pesanan dan kegagalan sinkronisasi (PRD 7.5, 7.6)

```mermaid
flowchart TD
  T01["T-01 Dashboard"] -->|"Pesanan terbaru atau Lihat semua pesanan"| T02["T-02 Pesanan Masuk"]
  T02 -->|"menu titik tiga, Lihat detail"| T03["T-03 Detail Pesanan"]
  T02 -->|"Riwayat Pesanan"| T10["T-10 Riwayat Pesanan"]
  T10 -->|"chevron"| T03
  T02 -->|"banner gagal terkirim, Lihat pesanan"| T02F["T-02 filter Gagal Terkirim"]
  T02F -->|"menu titik tiga, Kirim ulang ke POS"| OK{"Berhasil?"}
  OK -->|"ya"| T02
  OK -->|"tidak, kredensial tidak valid"| T04["T-04 Koneksi POS"]
  T04 -->|"ganti Application ID/Secret Key (koneksi terverifikasi otomatis)"| T02F
  OK -->|"tetap gagal"| MAN(["Owner input manual di POS"])
```

Aturan:

- Dapur bekerja dari struk cetak POS, bukan dari T-02. Layar ini murni pemantauan; pesanan dikelola oleh kasir.
- Kolom tabel T-02 dan T-10: Pesanan, Meja, Item (T-02) atau Waktu (T-10), Total, Metode, Status (badge Pesanan Diterima atau Selesai), Terkirim ke POS (teks Berhasil atau Gagal), dan Aksi (menu titik tiga, T-02). Semua pesanan yang tampil sudah lunas (QRIS berhasil, atau tunai yang sudah dikonfirmasi kasir di POS), sehingga tidak ada kolom Pembayaran.
- Aksi Owner hanya dua: **Lihat detail** (semua baris) dan **Kirim ulang ke POS** (khusus baris Gagal Terkirim). Tidak ada ubah status, batalkan, atau tandai dibayar.
- Notifikasi suara atau visual muncul di dasbor saat ada pesanan baru atau pengiriman ke POS gagal (PSN-4).
- Semua percobaan kirim tercatat di log sinkronisasi di basis data (jumlah percobaan dan pesan galat). Log tidak punya halaman di dasbor Owner (POS-8).

### 5.6a Owner: panel notifikasi (PSN-4)

```mermaid
flowchart TD
  BELL(["Lonceng di top bar"]) --> T15["T-15 Panel Notifikasi"]
  T15 -->|"Pesanan baru"| T02["T-02 Pesanan Masuk"]
  T15 -->|"Gagal terkirim ke POS"| T02F["T-02 filter Gagal Terkirim"]
  T15 -->|"Langganan akan berakhir / masuk Masa Tenggang"| T13["T-13 Langganan"]
  T15 -->|"Menu belum punya produk POS"| T14["T-14 Pemetaan Menu"]
```

Panel menampilkan state kosong ("belum ada notifikasi") bila tidak ada item. Hanya tersedia di sisi Owner.

### 5.7 Pembatalan pesanan dilakukan di kasir (PSN-3)

Owner tidak membatalkan pesanan dari dasbor. Pembatalan hanya dilakukan oleh kasir dengan menghapus pesanan di POS sebelum pembayaran, misalnya saat Customer tunai berubah pikiran. Pesanan yang dihapus tidak masuk ke rekap T-02 maupun T-10. Pesanan QRIS yang sudah dibayar tidak dapat dibatalkan; penanganan pengembalian dana mengikuti kebijakan tenant (TBD).

### 5.8 Owner: kelola menu, meja, laporan, profil, langganan

```mermaid
flowchart TD
  T05["T-05 Menu"] -->|"+ Tambah Menu atau Ubah"| T06["T-06 Form Item Menu"]
  T05 -->|"Impor dari Pawoon (POS terhubung)"| IMP0(["Modal Impor Menu: pilih produk, Impor n Menu"])
  IMP0 -->|"menu baru tersedia dan langsung terhubung"| T05
  T06 -->|"isi kategori, opsi, pemetaan POS, Simpan"| T05
  T05 -->|"toggle Tersedia"| TOG(["Menu tersedia atau habis"])
  T05 -->|"badge Belum dipetakan"| T14["T-14 Pemetaan Menu"]
  T14 -->|"Impor Produk dari POS (daftar masih kosong)"| IMP(["Mengimpor produk"])
  IMP --> T14B["T-14 baru diimpor, semua Tidak dihubungkan"]
  T14B -->|"Cocokkan Otomatis"| T14C["T-14 hasil pencocokan, Terhubung (belum tersimpan)"]
  T14C -->|"Simpan Pemetaan"| T05
  T14 -->|"Perbarui Produk dari POS"| T14D["T-14 produk baru muncul sebagai baris baru"]
  T07["T-07 Meja dan QR"] -->|"+ Tambah Meja, isi jumlah, simpan"| QRG(["Meja bernomor lanjutan dan kode QR dibuat otomatis"])
  T07 -->|"unduh atau cetak"| T08["T-08 Cetak QR"]
  T08 -->|"Unduh PDF atau Cetak"| T07
  T09["T-09 Laporan"] -->|"Ekspor CSV"| EXP(["File CSV"])
  T12["T-12 Profil Usaha"] -->|"Simpan Perubahan"| T12
  T13["T-13 Langganan"] -->|"Perpanjang, atau Ubah Paket lalu Lanjut ke Pembayaran"| QR2(["Modal QRIS langganan"])
  QR2 -->|"berhasil (webhook)"| T13
  T13 -->|"jatuh tempo lewat tanpa perpanjangan"| TG["Status Masa Tenggang (blok Perlu tindakan di T-01, T-13)"]
  TG -->|"bayar sebelum tenggang habis"| T13
  TG -->|"tenggang habis"| NONAKTIF(["Akses dasbor dibatasi ke T-13; Customer melihat C-10"])
  NONAKTIF -->|"bayar"| T13
```

Menu bisa dibuat dengan dua cara: **Tambah Menu** manual (T-06) atau **Impor dari Pawoon** (MNU-7). Impor mengambil nama, kategori, dan harga produk Pawoon yang dipilih, membuat menu berstatus tersedia tanpa foto, deskripsi, dan opsi, dan langsung menghubungkannya ke produk asal. Tombol impor tidak aktif bila POS belum terhubung. Aturan lengkap di `ATURAN_DAN_KONDISI.md` 5.6.

Kategori menu hanyalah atribut pada item (MNU-1). Tidak ada halaman kelola kategori. Daftar menu di T-05 dan C-01 diurutkan berdasarkan nama, dikelompokkan per kategori (MNU-5).

Tambah meja di T-07 memakai **input jumlah**, bukan form satu meja (MJA-1). Sistem membuat meja sebanyak jumlah itu dengan nama "Meja NN" yang dilanjutkan dari nomor tertinggi yang sudah ada, membuat kode QR untuk tiap meja baru, dan tidak mengubah meja maupun QR yang sudah ada. Jumlah dibatasi sisa kuota meja paket. Aturan lengkap di `ATURAN_DAN_KONDISI.md` 5.8.

### 5.8a Owner: aturan halaman Pemetaan Menu (T-14, POS-5, POS-13)

Arah pemetaan: **baris tabel = produk POS hasil impor**, dropdown = item menu platform. Hubungan satu ke satu: satu produk POS dengan satu item menu. Ringkasan di atas tabel berbunyi, misalnya, "64 produk Pawoon · 10 dari 12 menu Ordexa terhubung".

| State | Kapan tampil | Isi halaman | Aksi |
| --- | --- | --- | --- |
| Belum ada produk | Koneksi POS baru berhasil, belum pernah mengambil produk (baik lewat T-14 maupun lewat Impor Menu di T-05) | Empty state dengan penjelasan | Impor Produk dari POS |
| Mengimpor | Setelah tombol impor ditekan | Loading, tanpa tabel | Menunggu (otomatis berlanjut) |
| Baru diimpor | Impor pertama selesai | Semua baris Tidak dihubungkan; banner peringatan "N menu Ordexa belum punya produk POS" | Cocokkan Otomatis (utama), Simpan Pemetaan nonaktif; tombol Perbarui tidak ditampilkan |
| Hasil Cocokkan Otomatis | Setelah pencocokan, belum disimpan | Baris yang cocok Terhubung; sisanya tetap Tidak dihubungkan; banner info | Ubah dropdown, Simpan Pemetaan (aktif), Cocokkan Otomatis nonaktif |
| Tersimpan, semua menu terhubung | Setelah Simpan Pemetaan | Ringkasan "12 dari 12"; tanpa banner peringatan; toast "Pemetaan disimpan" | Perbarui Produk dari POS, Cocokkan Otomatis |
| Ada menu belum terhubung | Ada item menu platform tanpa produk POS | Banner peringatan menyebut nama menunya; baris yang belum terhubung ditaruh di atas | Pilih menu pada dropdown, Cocokkan Otomatis, Simpan |
| Setelah diperbarui | Setelah Perbarui Produk dari POS | Produk baru muncul sebagai baris baru Tidak dihubungkan di atas; banner info netral; pemetaan lama tetap | Hubungkan produk baru lalu simpan |

Aturan:

- Peringatan (warna warning) hanya untuk **item menu platform yang belum punya produk POS**, karena menu itu tidak ditampilkan di menu Customer (C-01) sampai dipetakan (POS-6). Produk POS yang tidak terhubung ke menu mana pun bukan kesalahan dan hanya berstatus netral "Tidak dihubungkan".
- Cocokkan Otomatis mencocokkan berdasarkan kemiripan nama dan tidak menimpa pilihan yang sudah dibuat Owner. Hasilnya baru berlaku setelah Simpan Pemetaan.
- Dropdown berisi item menu platform; menu yang sudah dipakai produk POS lain ditandai "sudah terpakai" agar tidak ada dua produk yang menunjuk ke satu menu.
- Perbarui Produk dari POS hanya menambah produk baru dan tidak menghapus pemetaan yang sudah ada. Perilaku produk yang dihapus atau diganti nama di Pawoon masih TBD (PRD Bab 13).
- Badge "Belum dipetakan" di T-05 berarti item menu itu belum punya produk POS, sama dengan sumber peringatan di T-14.
- Menu hasil Impor dari Pawoon (MNU-7) sudah terhubung sejak dibuat dan langsung tampil sebagai baris Terhubung. Daftar produk Pawoon di T-14 dan di modal impor berasal dari cache yang sama, sehingga T-14 terutama dipakai untuk menu yang ditambah manual.

**Alur POV 3 — Customer**

### 5.8a Isi Ringkasan Owner (T-01)

T-01 menjawab tiga pertanyaan Owner: apa yang perlu ditindak, bagaimana penjualan hari ini, dan apakah sistem sehat. Urutan blok dari atas:

1. **Perlu tindakan** (maksimal 3 baris + tautan): pesanan gagal terkirim ke POS (tautan ke T-02), menu Ordexa yang belum punya produk POS (tautan ke T-14), POS belum terhubung, serta pengingat Masa Tenggang atau langganan akan berakhir (tautan ke T-13). Bila tidak ada, blok tidak tampil. Saat setup belum selesai, blok ini diganti kartu progres (P-06).
2. **Empat KPI** penjualan (LAP-1).
3. **Pesanan terbaru** (5 baris: kode, meja, total, metode, jam, status Terkirim ke POS) dan **Menu terlaris** (5 item, catatan bila ada menu habis).
4. **Pendapatan 7 hari** dan **Status sistem** (koneksi POS Pawoon dan paket Langganan).

Ringkasan hanya menampilkan status Terkirim ke POS. Platform tidak punya status dapur (Diproses, Siap Disajikan), karena dapur bekerja dari struk cetak POS di luar sistem.

### 5.8b Aturan tabel dan pagination (Owner dan Super Admin)

- Tabel dan daftar panjang menampilkan **maksimal 5 data per halaman** dan memakai pagination bila data lebih banyak. Berlaku di S-02, S-04, T-02, T-05, T-10, T-13, dan T-14. Pengecualian T-07 (kartu meja): maksimal 12 kartu per halaman (grid 4x3).
- Pencarian, filter, dan tab diterapkan lebih dulu, baru hasilnya dipaginasi; mengubahnya kembali ke halaman 1.
- Ringkasan di dasbor (T-01, S-01) tampil maksimal 5 item dengan tautan "Lihat semua", tanpa pagination.
- Di T-14, pilihan yang belum disimpan bertahan antarhalaman, dan Cocokkan Otomatis serta Simpan Pemetaan berlaku untuk semua halaman.
- Rincian per halaman ada di `ATURAN_DAN_KONDISI.md` bagian 1.5.

### 5.9 Customer: pesan dan bayar QRIS (PRD 7.1)

```mermaid
flowchart TD
  QR(["Scan QR meja"]) -->|"QR valid dan tenant buka"| C01["C-01 Menu"]
  QR -->|"QR tidak dikenali atau tenant tutup"| C10["C-10 Error"]
  C01 -->|"ketuk item"| C02["C-02 Detail Item"]
  C02 -->|"Tambah"| C01
  C01 -->|"Lihat Keranjang"| C03["C-03 Keranjang"]
  C03 -->|"Tambah menu lain"| C01
  C03 -->|"Lanjut ke Pembayaran"| C04["C-04 Checkout"]
  C04 -->|"isi email, pilih QRIS, Bayar"| C05["C-05 Pembayaran QRIS"]
  C05 -->|"webhook Midtrans sukses"| C07["C-07 Status Pesanan"]
  C05 -->|"gagal atau waktu habis"| C08["C-08 Pembayaran Gagal"]
  C07 -->|"Lihat Struk"| C09["C-09 Struk Digital"]
```

Langkah dan perilaku sistem:

1. Customer memindai QR. Sistem mengenali tenant dan nomor meja, lalu membuka C-01. Bila QR tidak valid, tenant tutup, atau tenant nonaktif karena masa tenggang langganan sudah habis, tampil C-10.
2. Customer memilih item (membuka C-02 bila ada opsi atau catatan), mengisi keranjang, lalu membuka C-03.
3. Di C-04 Customer mengisi email (format divalidasi), memilih QRIS, dan menekan Bayar. Sistem membuat pesanan berstatus **Menunggu Pembayaran** dan menampilkan kode pesanan (format contoh `ODX-0427`).
4. C-05 menampilkan QRIS dari Midtrans beserta hitung mundur. Setelah webhook sukses, halaman berpindah otomatis ke C-07 dengan status **Pesanan Diterima**.
5. Sistem mengirim struk digital ke email, mengirim pesanan dan pembayaran ke POS, lalu POS mencetak struk untuk dapur.
6. Platform **tidak punya status Diproses dan Siap Disajikan**: dapur bekerja dari struk cetak POS di luar sistem. **Selesai** ditandai saat kasir menutup transaksi di POS (dibaca lewat polling). Owner tidak mengubah status dari dasbor.

### 5.10 Customer: bayar tunai di kasir (PRD 7.2)

```mermaid
flowchart TD
  C04["C-04 Checkout"] -->|"pilih Bayar di Kasir"| C06["C-06 Instruksi Bayar di Kasir"]
  C06 -->|"Lihat Status Pesanan"| C07["C-07 Status Pesanan"]
  C07 -->|"kasir menerima uang dan mengonfirmasi di POS, status tersinkron"| C07B["C-07 status Pesanan Diterima"]
  C07B -->|"Lihat Struk"| C09["C-09 Struk Digital"]
```

Perilaku sistem: pesanan dibuat dengan status **Menunggu Pembayaran Tunai** dan langsung diteruskan ke POS sebagai pesanan **belum dibayar**. Customer membayar di kasir lewat POS. Setelah kasir mengonfirmasi pembayaran di POS, status platform menjadi **Pesanan Diterima** dan pesanan baru tampil di T-02, lalu sistem mengirim struk digital ke email Customer dan memperbarui riwayat. Pembayaran tunai tidak dikonfirmasi dari dasbor Owner. Bila Customer berubah pikiran sebelum membayar, kasir menghapus pesanan di POS.

### 5.11 Customer: pembayaran gagal atau kedaluwarsa (PRD 7.3)

```mermaid
flowchart TD
  C05["C-05 Pembayaran QRIS"] -->|"gagal atau kedaluwarsa"| C08["C-08 Pembayaran Gagal"]
  C08 -->|"Coba Bayar Lagi"| C05
  C08 -->|"Bayar di Kasir"| C06["C-06 Instruksi Bayar di Kasir"]
  C08 -->|"Batalkan Pesanan"| C01["C-01 Menu, pesanan Dibatalkan"]
  C08 -->|"tidak ada tindakan sampai batas waktu (TBD)"| AUTO(["Sistem: status Dibatalkan"])
  C05 -->|"Bayar di Kasir"| C06
```

Selama berada di C-08, pesanan **belum diteruskan ke POS maupun dapur**. Pesanan yang dibatalkan tetap muncul di C-11 dengan status **Dibatalkan**.

### 5.12 Customer: memantau status dan pesanan susulan

```mermaid
flowchart TD
  C07["C-07 Status Pesanan"] -->|"Tambah Pesanan"| C01["C-01 Menu, meja yang sama"]
  C01 -->|"checkout"| C07N["Pesanan susulan baru, kode pesanan baru"]
  C07 -->|"Lihat Struk"| C09["C-09 Struk Digital"]
  C07 -->|"ikon riwayat"| C11["C-11 Riwayat Transaksi"]
```

Status yang tampil di C-07: Menunggu Pembayaran, Menunggu Pembayaran Tunai, Pesanan Diterima, Selesai, Dibatalkan. Tautan "Lihat Struk" aktif setelah pembayaran tercatat.

### 5.13 Customer: riwayat transaksi (PRD 7.7)

```mermaid
flowchart TD
  C01["C-01 Menu"] -->|"ikon riwayat"| CEK{"Sesi di perangkat ada?"}
  CEK -->|"ya"| C11["C-11 Riwayat Transaksi"]
  CEK -->|"tidak"| C12["C-12 Akses Riwayat"]
  C12 -->|"isi email, Kirim Tautan Akses"| C12S["C-12 state terkirim"]
  C12S -->|"buka tautan di email"| LINK{"Tautan masih berlaku?"}
  LINK -->|"ya"| C11
  LINK -->|"tidak"| C12E["C-12 state tautan kedaluwarsa"]
  C12E -->|"Kirim tautan baru"| C12
  C11 -->|"pilih transaksi"| C09["C-09 Detail dan Struk"]
  C09 -->|"Kirim Ulang Struk ke Email"| EM(["Email terkirim ulang"])
  C09 -->|"Kembali ke Riwayat"| C11
  C11 -->|"filter tanggal atau status"| C11
```

Riwayat hanya menampilkan transaksi pada tenant yang sedang dibuka, diurutkan terbaru di atas.

---

## 6. Siklus Status

### 6.1 Status pesanan

```mermaid
stateDiagram-v2
  state "Menunggu Pembayaran" as MP
  state "Menunggu Pembayaran Tunai" as MT
  state "Pesanan Diterima" as PD
  state "Selesai" as SL
  state "Dibatalkan" as DB
  [*] --> MP: checkout QRIS
  [*] --> MT: checkout Bayar di Kasir
  MP --> PD: webhook Midtrans sukses
  MP --> MT: pindah ke Bayar di Kasir
  MP --> DB: batal atau batas waktu
  MT --> PD: kasir konfirmasi bayar di POS
  MT --> DB: dihapus kasir di POS
  PD --> SL: kasir menutup transaksi di POS
  SL --> [*]
  DB --> [*]
```

### 6.1a Status langganan tenant

```mermaid
stateDiagram-v2
  state "Aktif" as AK
  state "Masa Tenggang" as MTG
  state "Berakhir / Nonaktif" as BR
  [*] --> AK: pembayaran langganan sukses (webhook)
  AK --> MTG: jatuh tempo terlewati tanpa perpanjangan
  MTG --> AK: dibayar selama masa tenggang
  MTG --> BR: masa tenggang habis tanpa pembayaran
  BR --> AK: dibayar (diaktifkan kembali)
  AK --> [*]
```

Selama **Masa Tenggang**, dasbor Owner tetap dapat diakses penuh dengan pengingat di blok Perlu tindakan (T-01), T-13, dan notifikasi (T-15). Saat **Berakhir / Nonaktif**, akses dasbor Owner dibatasi hanya ke T-13 dan Customer melihat C-10.

### 6.2 Status pendamping dan halaman tempat tampilnya

| Status | Nilai | Tampil di |
| --- | --- | --- |
| Pembayaran pesanan Customer | Menunggu, Dibayar, Gagal, Kedaluwarsa | C-05, C-08, C-09, T-03 |
| Pembayaran langganan tenant | Menunggu, Dibayar, Gagal, Kedaluwarsa | P-03, T-13 |
| Langganan tenant | Aktif, Masa Tenggang, Berakhir / Nonaktif | T-01 (banner), T-13, S-02, S-03 |
| Sinkron POS (kolom di UI: "Terkirim ke POS", teks tanpa badge) | Mengirim… (sementara), Berhasil, Gagal | T-01, T-02, T-03, T-10 |
| Struk digital | Menunggu, Terkirim, Gagal | C-09 (alert bila gagal), email |
| Koneksi POS | Terhubung, Gagal, Nonaktif | T-01, T-04 (status terdeteksi otomatis saat autentikasi, tanpa tombol uji koneksi) |
| Tenant | Aktif, Ditangguhkan, Nonaktif | S-02, S-03 |

---

## 7. Cakupan Kebutuhan PRD terhadap Halaman

Setiap ID kebutuhan fungsional PRD v0.7 punya tempat. Yang berlabel **sistem** dikerjakan di balik layar dan hanya terlihat lewat status.

| Modul | ID | Halaman / Keterangan |
| --- | --- | --- |
| PLT | PLT-1 | P-04, S-01 |
| | PLT-2 | S-02 |
| | PLT-3 | S-02, S-03 |
| | PLT-4 | S-04 |
| | PLT-5 | S-01 |
| | PLT-6 | dihapus (Super Admin tidak memantau integrasi POS) |
| AKN | AKN-1 | P-02, P-03 |
| | AKN-2 | P-04, tombol Keluar di sidebar |
| | AKN-3 | T-12 |
| | AKN-4 | P-03, T-13 (QRIS) |
| | AKN-5 | P-05, P-07, email reset (bersama Owner dan Super Admin) |
| | AKN-6 | T-13 (status Masa Tenggang), T-01 (banner), T-15 (notifikasi pengingat) |
| MNU | MNU-1, MNU-2 | T-05, T-06 |
| | MNU-3 | T-05 (toggle), T-06 |
| | MNU-4 | T-06, C-02 |
| | MNU-5 | T-05, C-01 |
| | MNU-6 | T-06, T-14, P-06 |
| | MNU-7 | T-05 (tombol dan modal Impor dari Pawoon), P-06 |
| MJA | MJA-1, MJA-2 | T-07 |
| | MJA-3 | T-07, T-08 |
| ORD | ORD-1 | C-01, C-10, C-13 |
| | ORD-2 | C-01 |
| | ORD-3, ORD-4 | C-02, C-03 |
| | ORD-5 | C-03, C-04 |
| | ORD-6, ORD-7 | C-04 |
| | ORD-8 | C-07 |
| | ORD-9 | C-07, C-01 |
| PAY | PAY-1 | C-04, C-05 |
| | PAY-2 | C-04, C-06 |
| | PAY-3 | sistem (webhook), terlihat di C-05 ke C-07 |
| | PAY-4 | C-09 |
| | PAY-5 | C-08 |
| | PAY-6 | email struk, C-09 |
| | PAY-7 | C-09 (state gagal kirim) |
| RIW | RIW-1 | C-01, C-07 (ikon riwayat) |
| | RIW-2, RIW-6 | C-11 |
| | RIW-3 | C-09 |
| | RIW-4 | C-12, email tautan sementara |
| | RIW-5 | C-09 |
| PSN | PSN-1, PSN-5 | T-02 |
| | PSN-2 | T-03 |
| | PSN-3 | T-02 (menu titik tiga: Kirim ulang ke POS) |
| | PSN-4 | T-02 (notifikasi suara dan visual), T-15 (panel notifikasi, termasuk pengingat Masa Tenggang) |
| LAP | LAP-1, LAP-2 | T-09, T-01 |
| | LAP-3 | T-10 |
| | LAP-4 | T-09, T-10 |
| POS | POS-1, POS-2, POS-3, POS-4 | T-04 |
| | POS-5 | T-14, T-06 |
| | POS-6, POS-7 | sistem, terlihat sebagai status sinkron di T-02, T-03 |
| | POS-8 | sistem (dicatat di basis data, tanpa halaman) |
| | POS-9 | T-02, T-03 |
| | POS-10 | sistem (pencegahan kirim ganda) |
| | POS-11 | T-04 (ganti kredensial / putus koneksi) |
| | POS-12 | sistem (polling atau webhook, TBD), terlihat di status C-07, T-02 |
| | POS-13 | T-14 (ringkasan jumlah terhubung, peringatan menu tanpa produk POS, produk baru saat diperbarui) |

Fitur Fase Lanjutan (PRD Bab 12) sengaja tidak punya halaman: e-wallet dan virtual account (untuk pemesanan Customer maupun langganan tenant), promo dan loyalitas, notifikasi WhatsApp, take-away dan delivery, stok bahan baku, POS selain Pawoon, sinkronisasi ketersediaan, nama, dan harga menu dari POS, multi-cabang, ulasan, multi-bahasa, serta penagihan otomatis (auto-debit) langganan.

---

## 8. Celah dan Keputusan yang Masih Terbuka

Hal-hal ini memengaruhi alur di atas dan belum diputuskan di PRD (Bab 13). Alur pada dokumen ini memakai asumsi yang disebut di kolom kedua.

| Isu | Asumsi di dokumen ini |
| --- | --- |
| Batas waktu pembayaran pesanan Customer sebelum pesanan dibatalkan otomatis | Ditulis "TBD" pada alur 5.11 |
| Tujuan setelah Customer menekan "Batalkan Pesanan" di C-08 | Kembali ke C-01, pesanan tercatat Dibatalkan dan terlihat di C-11 |
| Email wajib atau opsional di C-04 | Diperlakukan wajib (sesuai ORD-6) |
| Masa berlaku tautan akses riwayat dan lama penyimpanan riwayat | Tidak disebut angka; hanya "berlaku singkat" |
| Format identitas tenant di URL (path atau subdomain) | Ditulis `{tenant}`; penentuan mengikuti paket hosting Rumahweb |
| Pembayaran langganan saat registrasi, perpanjangan, atau ganti paket | Memakai modal QRIS yang sama di P-03 dan T-13 (tanpa Virtual Account) |
| Durasi masa tenggang sebelum tenant dinonaktifkan karena belum perpanjang langganan | Belum ada angka; ditulis "TBD" (lihat 6.1a) |
| Perilaku dasbor Owner dan menu pelanggan saat langganan berakhir atau tenant ditangguhkan | Owner melihat status Masa Tenggang dengan banner pengingat sebelum akses dibatasi ke T-13 saja; Customer melihat C-10 (varian tutup) setelah tenant Berakhir/Nonaktif atau Ditangguhkan |
| Penanganan pembatalan pesanan | Hanya kasir yang membatalkan, dengan menghapus pesanan di POS sebelum bayar; Owner tidak punya aksi batal (5.7) |
| Cara platform tahu kasir mengonfirmasi atau menghapus pesanan tunai | Polling `GET /transactions` dengan pencocokan `id` transaksi dari `POST /orders`; Pawoon tidak punya webhook (TBD) |
| Pesanan QRIS sudah dibayar lalu di-void kasir | Belum diputuskan; tidak ada status refund di T-02 |
| Nama atau nomor telepon Customer saat memesan | Tidak dikumpulkan; hanya email |
| Keamanan tambahan untuk Super Admin (2FA, pembatasan IP) di luar login bersama dengan Owner | Belum diputuskan; login P-04 saat ini identik untuk kedua peran |
