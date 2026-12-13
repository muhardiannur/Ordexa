# Produk Ordexa

Platform SaaS Self-Service Food Ordering System (brand: **Ordexa**).

| | |
| --- | --- |
| Status | Draft sementara, PRD v0.7 |
| Tanggal | 22 November 2026 |
| Disusun oleh | Muhammad (Pengembang) |
| Untuk | Pelaku usaha F&B (restoran, kafe, kedai) sebagai tenant. Klien acuan (Kedai Rimbun) sudah memakai POS Pawoon, sehingga platform dirancang terintegrasi dengan POS tersebut |
| Asal | Brief awal mata kuliah Digital Bisnis, direvisi berdasarkan kondisi operasional klien, wawancara klien (metode bayar pelanggan), dokumentasi resmi Pawoon Open API, dan revisi wireframe Figma |

Dokumen ini adalah konteks produk. Detail per halaman ada di `docs/modul/`, model data dan status di [data-dan-status.md](data-dan-status.md), hal yang belum diputuskan di [keputusan-terbuka.md](keputusan-terbuka.md).

---

## 1. Ringkasan produk

Banyak usaha F&B kecil hingga menengah masih menerima pesanan secara manual: pelanggan memanggil pelayan, pesanan dicatat di kertas atau disampaikan lisan, lalu kasir menghitung total terpisah. Proses ini rawan salah catat, memperlambat antrean saat ramai, butuh banyak pelayan, dan tidak menghasilkan data penjualan yang rapi. Usaha kecil umumnya tidak mampu membangun sistem pemesanan sendiri.

Ordexa adalah platform SaaS berbasis web, multi-tenant, tempat banyak usaha F&B berlangganan sistem pemesanan mandiri. Pelanggan memindai QR di meja, melihat menu, memesan, dan membayar dari ponsel tanpa mengunduh aplikasi. Pemilik usaha mengelola menu, meja, memantau pesanan, dan melihat laporan dari satu dasbor.

Ordexa **tidak menggantikan sistem kasir tenant**. Pesanan dari Customer diteruskan ke POS tenant (Pawoon) lewat API, sehingga data penjualan tetap terpusat di POS dan alur kasir maupun dapur tidak terganggu. Dapur tetap memproses pesanan dari struk nota yang dicetak POS.

Platform dikelola Super Admin yang mengatur tenant dan paket langganan. Tujuan besarnya: mempercepat layanan, mengurangi kesalahan pesanan, dan menyediakan sistem pemesanan yang terjangkau serta mudah dipasangkan dengan sistem yang sudah dimiliki usaha F&B.

### 1.1 Peta alur global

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
  POS -->|"polling status"| PLATFORM
  PLATFORM -->|"struk digital"| EM(["Email Customer"])
  PLATFORM --> OW
  SA["POV Super Admin: kelola tenant"] --> PLATFORM
```

Alur detail "di balik layar" (pesanan, pembayaran, POS, email) ada di [modul/sistem/sinkron-pos.md](modul/sistem/sinkron-pos.md).

---

## 2. Tujuan

- Mempercepat pemesanan dengan membiarkan pelanggan memesan dan membayar sendiri dari meja.
- Mengurangi kesalahan pencatatan dengan mengirim pesanan digital langsung ke POS tenant, sehingga penjualan tercatat di POS dan struk dapur diharapkan tercetak otomatis tanpa pencatatan ulang (pencetakan otomatis masih asumsi, KT-50). Customer yang membayar QRIS cukup memakai struk digital.
- Memastikan platform berjalan berdampingan dengan POS tenant (Pawoon) tanpa mengubah atau merusak sistem tersebut.
- Memusatkan pengelolaan menu, meja, integrasi POS, dan pemantauan pesanan dalam satu dasbor Owner.
- Menyediakan data penjualan dan menu terlaris sebagai dasar keputusan bisnis, dengan data pesanan yang selaras antara platform dan POS.
- Menyediakan langganan terjangkau dengan cara bayar mudah (cukup QRIS) sehingga usaha kecil bisa memakai pemesanan digital tanpa membangun sistem sendiri.
- Melayani banyak tenant dalam satu platform dengan data terpisah dan aman.

---

## 3. Pengguna, peran, dan hak akses

| Peran | Siapa | Bisa | Tidak bisa |
| --- | --- | --- | --- |
| **Super Admin** | Pengelola platform | Login (form yang sama dengan Owner, AKN-2) dan alur lupa sandi yang identik (AKN-5). Melihat ringkasan penggunaan; melihat daftar dan detail tenant; menangguhkan, menonaktifkan, dan mengaktifkan kembali tenant; membuat dan mengubah paket langganan | Melihat status integrasi POS tenant. Melihat Application ID atau Secret Key POS. Mengubah menu, pesanan, atau pengaturan POS tenant. Mengganti atau memperpanjang paket milik tenant. Punya panel notifikasi |
| **Owner / Admin Tenant** | Pemilik atau pengelola usaha | Mengubah nama, email masuk, dan kata sandi akunnya sendiri (T-16); mengelola profil usaha, menu, meja dan QR, koneksi dan pemetaan POS; memantau pesanan; melihat laporan; mengelola langganan (bayar QRIS, perpanjang sebelum atau selama masa tenggang); mengirim ulang pesanan yang gagal terkirim ke POS | Mengubah status pesanan. Membatalkan pesanan. Menandai pesanan dibayar. Mengonfirmasi pembayaran tunai. Mengakses data tenant lain |
| **Customer** | Pelanggan di meja | Memindai QR, memesan, mengisi email untuk struk, membayar (QRIS atau tunai di kasir), memantau status, melihat struk dan riwayat transaksi, tanpa akun | Membuat akun atau login. Membayar dengan metode selain QRIS dan tunai di kasir. Membatalkan pesanan yang sudah dibayar |
| **Kasir** (di luar platform) | Staf yang memakai POS Pawoon | Menerima pembayaran tunai, menghapus pesanan yang belum dibayar, mencetak struk untuk dapur (semua di POS Pawoon) | Tidak punya akun atau layar di Ordexa |

### 3.1 Prinsip produk yang memengaruhi banyak layar

1. **Ordexa tidak menggantikan POS.** POS Pawoon tetap sistem utama untuk kasir dan pencetakan struk. Ordexa meneruskan pesanan ke POS dan memantaunya.
2. **Dapur bekerja dari struk cetak POS**, bukan dari layar Ordexa. Tidak ada layar kasir atau dapur.
3. **Tab Pesanan Owner murni pemantauan.** Hanya dua aksi: Lihat detail dan Kirim ulang ke POS (khusus baris Gagal Terkirim).
4. **Pembatalan hanya oleh kasir**, dengan menghapus pesanan di POS sebelum pembayaran. Pesanan yang dihapus kasir tidak tampil di rekap Owner (T-02). Tidak ada tab Dibatalkan di sisi Owner.
5. **Pesanan QRIS yang sudah dibayar tidak dapat dibatalkan dari platform.** Pengembalian dana mengikuti kebijakan tenant **[TBD]**.
6. **Semua pesanan yang tampil di Owner sudah lunas.** Karena itu tidak ada kolom Pembayaran maupun status "menunggu" di tab Pesanan. Satu pengecualian (KT-105, 2 Des 2026): pesanan tunai yang Gagal terkirim ke POS tampil hanya di tab Gagal Terkirim T-02 (badge "Belum dibayar"), blok Perlu tindakan T-01, dan notifikasi, supaya bisa dikirim ulang; tidak dihitung di KPI dan T-09.
7. **Pembayaran Customer hanya QRIS dan Bayar di Kasir.** Langganan tenant hanya QRIS (Midtrans), tanpa Virtual Account. Perpanjangan manual, tanpa auto-debit.
8. **Customer tidak punya akun.** Identitasnya: nomor meja, kode pesanan, dan email (wajib) saat checkout.
9. **Satu tenant satu usaha** (bukan multi-outlet). Data antartenant terpisah penuh.
10. **Kredensial POS disimpan terenkripsi** dan tidak pernah ditampilkan utuh setelah disimpan, termasuk ke Super Admin.

---

## 4. Ruang lingkup

### 4.1 Termasuk MVP

- Pendaftaran tenant, login, dan pengaturan profil usaha.
- Manajemen menu (kategori, harga, foto, ketersediaan), termasuk impor produk dari POS Pawoon menjadi menu.
- Manajemen meja dan pembuatan kode QR per meja.
- Pemesanan mandiri oleh pelanggan lewat web (keranjang, catatan, checkout).
- Pembayaran **Customer** lewat payment gateway khusus QRIS, dan opsi tunai yang diselesaikan di kasir memakai POS tenant.
- Pembayaran **langganan tenant** (registrasi, perpanjangan, ganti paket) lewat **QRIS** via Midtrans, dibayar manual setiap periode (tanpa auto-debit), dengan pengingat sebelum jatuh tempo dan masa tenggang sebelum akses dibatasi.
- Input email Customer saat checkout dan pengiriman struk digital ke email tersebut.
- Riwayat transaksi Customer.
- Pengaturan integrasi POS (Pawoon) oleh Owner lewat API, termasuk pengiriman pesanan Customer ke POS secara otomatis.
- Pemantauan pesanan dan status sinkronisasi ke POS oleh Owner.
- Laporan penjualan dasar untuk tenant.
- Manajemen tenant dan paket langganan oleh Super Admin.

### 4.2 Di luar lingkup awal

Ditunda ke fase lanjutan (lihat bagian 10): aplikasi native, loyalitas dan promo, notifikasi WhatsApp, take-away dan delivery, stok bahan baku, POS selain Pawoon, metode bayar digital selain QRIS (e-wallet dan Virtual Account, baik untuk Customer maupun langganan), dan multi-cabang.

**Tidak dibangun sama sekali** karena sudah ditangani POS dan alur dapur tenant: modul kasir, dasbor dapur, pencetakan struk, serta akun staf kasir dan dapur.

---

## 5. Asumsi dan batasan

| Jenis | Isi |
| --- | --- |
| Asumsi | Aplikasi web responsif lewat peramban ponsel (tanpa unduh aplikasi), Mobile First untuk sisi pelanggan |
| Asumsi | Multi-tenant: semua tenant berbagi satu aplikasi, data dipisahkan secara logis |
| Asumsi | Pemesanan dine-in, identifikasi meja lewat kode QR |
| Asumsi | Pelanggan tanpa akun; pesanan diidentifikasi nomor meja dan kode pesanan; email saat checkout dipakai untuk struk dan akses riwayat |
| Asumsi | Pembayaran digital Customer lewat payment gateway, MVP hanya QRIS, karena wawancara klien menunjukkan pelanggan umumnya membayar dengan QRIS (tidak memakai e-wallet, VA, maupun metode lain). Tunai diterima kasir lewat POS, bukan lewat dasbor platform |
| Asumsi | Pembayaran langganan hanya QRIS via Midtrans, diverifikasi otomatis lewat webhook. VA tidak disediakan karena keterbatasan SDM tim (satu metode = lebih sedikit layar, aturan, dan pengujian; QRIS bisa dibayar dari m-banking dan e-wallet mana pun). Perpanjangan manual; ada pengingat sebelum berakhir dan masa tenggang (durasi **[TBD]**) |
| Asumsi | Tenant sudah punya POS (klien acuan: Pawoon) yang tetap jadi sistem utama kasir dan struk. Platform tidak mengubah cara kerja POS |
| Asumsi | Pencetakan struk otomatis di kasir saat pesanan masuk belum diverifikasi dari dokumentasi API; perlu dikonfirmasi saat implementasi |
| Asumsi | Tab Pesanan Owner hanya pemantauan. Pesanan tunai baru tampil setelah kasir mengonfirmasi di POS. Cara platform mengetahui konfirmasi atau penghapusan oleh kasir (polling `GET /transactions`, cocokkan `id` transaksi) perlu dikonfirmasi saat implementasi |
| Asumsi | Pembayaran QRIS yang diteruskan ke Pawoon dicatat memakai satu metode bayar kustom (misalnya "QRIS Ordexa") yang dibuat tenant di akun Pawoon-nya, karena Pawoon tidak punya metode bawaan untuk integrasi pihak ketiga |
| Asumsi | Dapur memakai struk nota cetak dari POS dan langsung memproses. Staf dapur tidak memperbarui status apa pun di Ordexa |
| Asumsi | Model bisnis: langganan bulanan per tenant dengan beberapa paket; harga belum ditentukan |
| Asumsi | Pembaruan status waktu nyata memakai WebSocket atau polling berkala **[TBD]** |
| Asumsi | Hosting di Rumahweb; paket hosting ditentukan kemudian |
| Terverifikasi | Fakta Pawoon Open API: lihat [modul/sistem/sinkron-pos.md](modul/sistem/sinkron-pos.md) bagian 2 |
| Batasan | Butuh koneksi internet di sisi pelanggan, Owner, dan POS tenant |
| Batasan | Kemampuan meneruskan pesanan dan membaca status bergantung pada API Pawoon; bila saat implementasi berbeda dari dokumentasi (khususnya cetak struk otomatis dan pembacaan status), alur integrasi disesuaikan |
| Batasan | Payment gateway dan layanan cloud dapat menimbulkan biaya tambahan |
| Batasan | Proyek mata kuliah: waktu dan sumber daya terbatas |

---

## 6. Kebutuhan non-fungsional

| NFR | Isi |
| --- | --- |
| Responsivitas / Mobile First | Halaman pelanggan nyaman di ponsel; dasbor Owner bisa dipakai di ponsel, tablet, dan komputer |
| Keamanan dan hak akses | Akses dibatasi per peran (Super Admin, Owner, Customer); kata sandi di-hash; HTTPS |
| Keamanan kredensial POS | Kredensial API POS terenkripsi, tidak ditampilkan utuh setelah disimpan, hanya dipakai tenant pemiliknya. Tidak pernah masuk log, pesan galat, atau respons endpoint mana pun. Kunci enkripsi aplikasi (`APP_KEY`) dicadangkan di luar server dan tidak diganti di production |
| Isolasi data tenant | Data tiap tenant, termasuk pengaturan dan kredensial POS, tidak dapat diakses tenant lain |
| Tidak mengganggu POS | Integrasi hanya mengirim pesanan dan pembayaran, serta membaca produk dan status. Tidak mengubah data atau konfigurasi POS di luar itu |
| Keandalan integrasi | Pesanan sah tidak boleh hilang saat POS tidak bisa dihubungi: disimpan, dikirim ulang, dan Owner diperingatkan bila tetap gagal |
| Skalabilitas | Melayani banyak tenant dan lonjakan pesanan jam ramai tanpa penurunan kinerja berarti |
| Performa | Menu pelanggan dimuat cepat (target **[TBD]**), status pesanan hampir seketika, pesanan diteruskan ke POS dalam waktu singkat (target **[TBD]**) |
| Ketahanan koneksi | Pesan galat jelas pada koneksi tidak stabil; cegah pesanan ganda, baik dari Customer maupun ke POS |
| Privasi data | Data pribadi Customer minimal (hanya email); riwayat hanya lewat tautan akses sementara bertanda tangan; data pembayaran sensitif tidak disimpan sistem |
| Ketersediaan | Tersedia selama jam operasional tenant (target **[TBD]**) |
| Pagination | Tabel dan daftar panjang dasbor Owner dan Super Admin maksimal 7 data per halaman (grid meja 12). Detail di [design.md](design.md) bagian Pagination |
| Kemudahan penggunaan | Pelanggan memesan tanpa panduan dan tanpa akun; Owner menyiapkan integrasi POS tanpa keahlian teknis mendalam |

---

## 7. Tech stack

| Lapisan | Pilihan |
| --- | --- |
| Backend | PHP, **Laravel 12** (terpasang di `composer.json`; PRD menulis "10/11", lihat [keputusan-terbuka.md](keputusan-terbuka.md)). Pola MVC modular; routing dan middleware untuk isolasi tenant |
| Autentikasi | Modul autentikasi resmi (misalnya Laravel Breeze, **belum terpasang**) untuk login berbasis peran Super Admin dan Owner |
| Tautan riwayat Customer | Temporary signed URL Laravel (tanpa tabel token) |
| Frontend | Laravel Blade, Tailwind CSS |
| Database | MySQL (phpMyAdmin, XAMPP/Laragon); Eloquent ORM dan Migrations, dikelola lewat Git/GitHub |
| QR | `simplesoftwareio/simple-qrcode` (atau API publik QR) |
| Payment gateway | Midtrans: QRIS Customer, QRIS langganan tenant, verifikasi lewat HTTP webhook |
| Ekspor laporan | Library Excel untuk CSV/Excel |
| Pengembangan lokal | Composer, Laragon/XAMPP, Git, VS Code / Antigravity, Figma |
| Hosting | Rumahweb (paket **[TBD]**) |

---

## 8. Integrasi pihak ketiga

| Layanan | Fungsi | Catatan |
| --- | --- | --- |
| POS Pawoon (Open API) | Menerima pesanan dari platform (Submit Order) agar struk tercetak di POS dan penjualan terpusat di POS | OAuth2 client credentials dengan Application ID dan Secret Key milik tenant, tanpa kemitraan khusus. Endpoint: `GET /outlets`, `GET /company-sales-types`, `GET /company-payment-methods`, `GET /products`, `GET /products/categories`, `POST /orders`, `GET /transactions`. Diatur Owner di Pengaturan POS Kasir |
| Midtrans | QRIS Customer dan QRIS langganan tenant | Status diverifikasi otomatis lewat webhook; ada biaya per transaksi |
| Rumahweb | Menjalankan aplikasi, database, penyimpanan file | Paket **[TBD]**; potensi biaya bulanan |
| Penyimpanan gambar | Foto menu dan logo usaha | Bisa object storage atau CDN |
| Layanan email | Pendaftaran, reset sandi, struk digital, pengingat langganan, tautan akses riwayat | Penyedia **[TBD]** |
| WhatsApp API | Notifikasi pesanan ke Customer | Fase lanjutan |

### 8.1 Titik sentuh email

| Email | Pemicu | Penerima | Mengarah ke | Ref | Modul |
| --- | --- | --- | --- | --- | --- |
| Kode verifikasi email | Lanjut di P-02, atau tombol Kirim ulang | Calon tenant | Modal kode di P-02 | AKN-1 | [landing-registrasi](modul/publik/landing-registrasi.md) |
| Aktivasi akun | Setelah pembayaran P-03 sukses (webhook) | Owner | P-04 atau `/dashboard` | AKN-1 | [landing-registrasi](modul/publik/landing-registrasi.md) |
| Tautan reset kata sandi | Kirim di P-05 | Owner, Super Admin | P-07 | AKN-5 | [login-sandi](modul/publik/login-sandi.md) |
| Struk digital | Pembayaran tercatat berhasil | Customer | C-09 (struk tetap bisa dilihat di web) | PAY-6, PAY-7 | [pembayaran](modul/customer/pembayaran.md) |
| Tautan akses riwayat (sementara) | Kirim di C-12 | Customer | C-11 lewat signed URL | RIW-4 | [pemesanan](modul/customer/pemesanan.md) |
| Kirim ulang struk | Tombol di C-09 | Customer | C-09 | RIW-5 | [pemesanan](modul/customer/pemesanan.md) |
| Pengingat langganan / masuk masa tenggang | Beberapa hari sebelum jatuh tempo, dan saat masuk tenggang | Owner | T-13 | AKN-6, PSN-4 | [langganan](modul/owner/langganan.md) |
| Konfirmasi email baru | Kirim Tautan atau Kirim Ulang di T-16 | Owner, ke **email baru** | T-16 lewat signed URL 60 menit (wajib masuk sebagai pemilik akun) | AKN-7 | [onboarding-profil](modul/owner/onboarding-profil.md) |
| Email masuk diganti | Tautan konfirmasi email baru dibuka | Owner, ke **email lama** | Tanpa tombol | AKN-7 | [onboarding-profil](modul/owner/onboarding-profil.md) |
| Kata sandi diganti | Simpan kata sandi baru di T-16 | Owner | P-05 (bila bukan pemiliknya yang mengganti) | AKN-7 | [onboarding-profil](modul/owner/onboarding-profil.md) |

---

## 9. Ringkasan halaman

| POV | Kode | Jumlah layar | Device |
| --- | --- | --- | --- |
| Bersama: Login & Akun (Owner dan Super Admin) | P-04, P-05, P-07 | 3 | Desktop |
| Super Admin | S-01 s.d. S-04 | 4 | Desktop |
| Owner / Admin Tenant | P-01, P-02, P-03, P-06, T-01 s.d. T-16 (tanpa T-11) | 19 | Desktop / Tablet |
| Customer (tanpa akun) | C-01 s.d. C-13 | 13 | Mobile (C-13 = C-01 dibuka di desktop) |
| **Total layar unik** | | **40** | |

Dengan halaman bersama: Super Admin 7, Owner 23, Customer 13. Daftar lengkap halaman, rute, controller, dan view ada di [struktur-kode.md](struktur-kode.md) bagian 2.

---

## 10. Indeks kebutuhan fungsional

Teks lengkap tiap ID ada di file modul. Label **sistem** berarti dikerjakan di balik layar dan hanya terlihat lewat status.

| Kelompok | ID | Prioritas | Halaman | Modul |
| --- | --- | --- | --- | --- |
| PLT Super Admin | PLT-1 | Wajib | P-04, S-01 | [login-sandi](modul/publik/login-sandi.md), [tenant](modul/super-admin/tenant.md) |
| | PLT-2 | Wajib | S-02 | [tenant](modul/super-admin/tenant.md) |
| | PLT-3 | Wajib | S-02, S-03 | [tenant](modul/super-admin/tenant.md) |
| | PLT-4 | Wajib | S-04 | [paket](modul/super-admin/paket.md) |
| | PLT-5 | Penting | S-01 | [tenant](modul/super-admin/tenant.md) |
| | PLT-6 | Dihapus 12 Nov 2026 | — | Super Admin tidak memantau POS; nomor dipertahankan |
| AKN Akun | AKN-1 | Wajib | P-02, P-03 | [landing-registrasi](modul/publik/landing-registrasi.md) |
| | AKN-2 | Wajib | P-04, tombol Keluar | [login-sandi](modul/publik/login-sandi.md) |
| | AKN-3 | Wajib | T-12 | [onboarding-profil](modul/owner/onboarding-profil.md) |
| | AKN-4 | Wajib | P-03, T-13 | [landing-registrasi](modul/publik/landing-registrasi.md), [langganan](modul/owner/langganan.md) |
| | AKN-5 | Penting | P-05, P-07 | [login-sandi](modul/publik/login-sandi.md) |
| | AKN-6 | Penting | T-13, T-01, T-15 | [langganan](modul/owner/langganan.md) |
| | AKN-7 | Penting | T-16 | [onboarding-profil](modul/owner/onboarding-profil.md) 5. Owner dapat mengubah nama, email masuk (berlaku setelah dikonfirmasi lewat tautan di email baru), dan kata sandi akunnya (tambahan 7 Des 2026) |
| MNU Menu | MNU-1 s.d. MNU-7 | Wajib (MNU-4, 5, 7 Penting) | T-05, T-06, T-14, C-01, C-02, P-06 | [menu](modul/owner/menu.md) |
| MJA Meja | MJA-1 s.d. MJA-3 | Wajib | T-07, T-08 | [meja-qr](modul/owner/meja-qr.md) |
| ORD Pemesanan | ORD-1 s.d. ORD-9 | Wajib (ORD-9 Penting) | C-01 s.d. C-04, C-07, C-10, C-13 | [pemesanan](modul/customer/pemesanan.md) |
| PAY Pembayaran | PAY-1 s.d. PAY-7 | Wajib (PAY-4, 5, 7 Penting) | C-04 s.d. C-09 | [pembayaran](modul/customer/pembayaran.md) |
| RIW Riwayat | RIW-1 s.d. RIW-6 | Wajib (RIW-5, 6 Penting) | C-01, C-07, C-09, C-11, C-12 | [pemesanan](modul/customer/pemesanan.md) |
| PSN Pesanan | PSN-1 s.d. PSN-5 | Wajib (PSN-4, 5 Penting) | T-02, T-03, T-15 | [pesanan](modul/owner/pesanan.md) |
| LAP Laporan | LAP-1, LAP-2, LAP-4 | Wajib (LAP-2, 4 Penting) | T-01, T-09 | [ringkasan-laporan](modul/owner/ringkasan-laporan.md) |
| | LAP-3 | Wajib | T-02 | [pesanan](modul/owner/pesanan.md) |
| POS Integrasi | POS-1 s.d. POS-5, POS-11, POS-13 | Wajib (POS-11, 13 Penting) | T-04, T-14, T-06 | [pengaturan-pos](modul/owner/pengaturan-pos.md) |
| | POS-6 s.d. POS-10, POS-12 | Wajib (POS-12 Penting) | sistem; terlihat di T-02, T-03, C-07 | [sinkron-pos](modul/sistem/sinkron-pos.md) |

---

## 11. Fase lanjutan

Sengaja tidak punya halaman di MVP.

- **Metode bayar digital tambahan:** e-wallet dan VA untuk Customer, VA multi-bank untuk langganan, bila SDM memungkinkan (memperluas PAY-1, memakai Midtrans yang sama).
- **Loyalitas dan promo:** kode promo, diskon, poin (entitas usulan `promo`).
- **Notifikasi WhatsApp:** status pesanan lewat WhatsApp (melengkapi ORD-8).
- **Take-away dan delivery:** perluasan alur pemesanan dan data alamat.
- **Stok bahan baku:** stok berkurang otomatis, menu otomatis habis (memperluas MNU-3).
- **Ketersediaan menu otomatis dari stok Pawoon (KT-117):** Ordexa membaca stok dari Pawoon secara berkala. Menu yang stoknya habis tidak tampil ke Customer dan saklar "Tersedia untuk dipesan" terkunci sampai stok ditambah di Pawoon. Ordexa tidak menghitung stok sendiri. Dikerjakan setelah Sprint 4 bila waktu longgar (memperluas MNU-3).
- **POS lain selain Pawoon:** memperluas POS-1, POS-2 (tambah folder `app/Services/<Penyedia>/`).
- **Sinkronisasi ketersediaan, nama, dan harga menu dari POS:** memperluas MNU-3, MNU-7, POS-5.
- **Multi-cabang:** satu Owner banyak cabang, laporan terkonsolidasi.
- **Ulasan dan rating:** entitas usulan `ulasan`.
- **Multi-bahasa** untuk antarmuka pelanggan.
- **Auto-debit langganan:** opsi pelengkap model manual (lihat AKN-4).

---

## 12. Glosarium

| Istilah | Arti |
| --- | --- |
| SaaS | Layanan perangkat lunak lewat internet dengan sistem langganan, tanpa instalasi |
| Multi-tenant | Satu aplikasi melayani banyak tenant dengan data terpisah |
| Tenant | Usaha F&B yang berlangganan platform |
| Self-service ordering | Pemesanan oleh pelanggan sendiri tanpa pelayan |
| MVP | Versi awal produk dengan fitur paling esensial |
| Kode QR | Kode dua dimensi yang membuka halaman menu meja tertentu |
| QRIS | Standar kode QR pembayaran nasional Indonesia |
| Virtual Account (VA) | Nomor rekening sementara untuk satu transaksi. Tidak dipakai di MVP |
| Masa Tenggang | Periode setelah langganan berakhir di mana dasbor Owner masih penuh dengan pengingat, sebelum akses dibatasi |
| Payment Gateway | Layanan pihak ketiga pemroses pembayaran digital |
| POS | Sistem kasir untuk mencatat penjualan dan mencetak struk |
| Pawoon | Aplikasi POS klien acuan, target integrasi MVP |
| Application ID & Secret Key | Kredensial dari dasbor Pawoon (Aplikasi > Marketplace > Open API) untuk OAuth2 client credentials |
| Submit Order | Endpoint Pawoon `POST /orders` untuk mengirim pesanan |
| API | Antarmuka pertukaran data antarsistem |
| Sinkronisasi | Menyelaraskan data pesanan dan pembayaran antara platform dan POS |
| Struk Nota | Bukti pesanan cetak dari POS, dasar dapur menyiapkan pesanan |
| Struk Digital | Bukti transaksi elektronik ke email Customer |
| Riwayat Transaksi | Daftar pesanan Customer sebelumnya |
| Tautan Akses Sementara | Tautan bertanda tangan ke email Customer untuk membuka riwayat; hangus setelah masa berlaku |
| Dine-in / Take-away | Makan di tempat / dibawa pulang |
| F&B | Food & Beverage |
| Dasbor | Halaman ringkasan dan pengelolaan untuk pengguna terdaftar |
| Mobile First | Desain yang memprioritaskan layar ponsel |
| Laravel, MVC, ORM | Framework PHP; pola Model-View-Controller; Object-Relational Mapping |
| Midtrans | Payment gateway untuk Customer dan langganan tenant |
| Webhook | Notifikasi otomatis dari layanan eksternal saat suatu peristiwa terjadi |
