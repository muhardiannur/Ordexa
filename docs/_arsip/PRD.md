# PRODUCT REQUIREMENTS DOCUMENT (PRD)

## Platform SaaS Self-Service Food Ordering System

**STATUS: DRAFT SEMENTARA**

| | |
| --- | --- |
| **Nama Produk** | Platform SaaS Self-Service Food Ordering System (nama brand: Ordexa) |
| **Versi Dokumen** | v0.7 (Draft Sementara) |
| **Disusun oleh** | Muhammad (Pengembang) |
| **Untuk** | Pelaku usaha F&B (restoran, kafe, kedai) sebagai tenant. Klien yang menjadi acuan saat ini sudah memiliki sistem POS sendiri (Pawoon) sehingga platform ini dirancang untuk terintegrasi dengan POS tersebut (Klien) |
| **Tanggal** | 22 November 2026 |
| **Dokumen Terkait** | `STRUKTUR_PROJECT_LARAVEL.md` (struktur folder implementasi), `ARSITEKTUR_HALAMAN.md` (kode halaman T-xx/C-xx/S-xx/P-xx), `design.md` (design system); disusun dari brief awal proyek mata kuliah Digital Bisnis, direvisi berdasarkan kondisi operasional klien, hasil wawancara dengan klien (metode pembayaran digital yang dipakai pelanggan), dokumentasi resmi Pawoon Open API, serta hasil revisi wireframe Figma (pembayaran langganan QRIS, masa tenggang, dan penyelarasan alur login/lupa sandi Owner dan Super Admin) |

---

# 1. Ringkasan Produk (Overview)

Banyak usaha makanan dan minuman skala kecil hingga menengah masih menerima pesanan secara manual: pelanggan memanggil pelayan, pesanan dicatat di kertas atau disampaikan lisan, lalu kasir menghitung total secara terpisah. Proses ini rawan salah catat, memperlambat antrean saat jam ramai, membutuhkan banyak tenaga pelayan, dan tidak menghasilkan data penjualan yang rapi. Usaha kecil umumnya juga tidak mampu membangun sistem pemesanan sendiri karena biaya pengembangan yang tinggi.

Solusi yang akan dibangun adalah platform SaaS (Software as a Service) bernama **Ordexa**, berbasis web, yang memungkinkan banyak usaha F&B (multi-tenant) berlangganan sistem pemesanan mandiri. Pelanggan memindai kode QR di meja, melihat menu, memesan, dan membayar sendiri melalui ponsel tanpa perlu mengunduh aplikasi. Pemilik usaha dapat mengelola menu, meja, memantau pesanan, serta melihat laporan penjualan dari satu dasbor.

Platform ini **tidak dimaksudkan menggantikan sistem kasir yang sudah dipakai tenant**. Banyak tenant sudah memiliki sistem POS sendiri, misalnya Pawoon pada klien acuan proyek ini, sehingga platform menyediakan fitur integrasi dengan POS eksternal melalui API. Setiap pesanan yang masuk dari Customer akan diteruskan ke POS tenant, sehingga data penjualan tetap terpusat di POS yang sudah berjalan dan alur kerja kasir maupun dapur tidak terganggu. Di sisi dapur, pesanan tetap diproses dari struk nota yang dicetak oleh POS, sama seperti sistem lama tenant.

Platform ini ditangani oleh pengelola platform (Super Admin) yang mengatur tenant dan paket langganan. Tujuan besarnya adalah mempercepat layanan, mengurangi kesalahan pesanan, dan menyediakan sistem pemesanan yang terjangkau serta mudah dipasangkan dengan sistem yang sudah dimiliki usaha F&B.

# 2. Tujuan & Sasaran (Goals)

- Mempercepat proses pemesanan dengan membiarkan pelanggan memesan dan membayar sendiri dari meja masing-masing.
- Mengurangi kesalahan pencatatan pesanan dengan mengirim pesanan secara digital langsung ke POS tenant, sehingga struk untuk dapur tercetak otomatis tanpa pencatatan ulang.
- Memastikan platform dapat berjalan berdampingan dengan sistem POS yang sudah dipakai tenant (Pawoon) tanpa mengubah atau merusak sistem tersebut.
- Memusatkan pengelolaan menu, meja, pengaturan integrasi POS, dan pemantauan pesanan dalam satu dasbor bagi pemilik usaha.
- Menyediakan data penjualan dan menu terlaris sebagai dasar keputusan bisnis pemilik usaha, dengan data pesanan yang selaras antara platform dan POS.
- Menyediakan model langganan yang terjangkau dan mudah cara bayarnya (cukup QRIS) sehingga usaha kecil dapat memakai sistem pemesanan digital tanpa membangun sistem sendiri.
- Memberikan satu platform yang dapat melayani banyak tenant dengan data yang terpisah dan aman.

# 3. Pengguna & Peran (Users & Roles)

- **Super Admin (Pengelola Platform) :** mengelola seluruh tenant, mengatur paket langganan, memantau status langganan dan penggunaan platform, serta menonaktifkan tenant bila diperlukan. Masuk lewat login yang sama dengan Owner (lihat AKN-2) dan punya alur lupa/atur ulang kata sandi sendiri yang prosesnya identik dengan milik Owner (lihat AKN-5).
- **Owner / Admin Tenant :** pemilik atau pengelola usaha F&B yang mengatur profil usaha, menu, meja dan kode QR, pengaturan integrasi POS kasir, memantau pesanan, melihat laporan penjualan, serta mengelola langganan (termasuk membayar lewat QRIS dan memperpanjang sebelum atau selama masa tenggang).
- **Customer (Pelanggan) :** memindai kode QR di meja, melihat menu, memesan, memasukkan email untuk menerima struk digital, membayar, memantau status pesanannya, serta melihat riwayat transaksinya tanpa membuat akun.

# 4. Ruang Lingkup (Scope)

## 4.1 Termasuk (MVP)

- Pendaftaran tenant, login, dan pengaturan profil usaha.
- Manajemen menu (item beserta kategori, harga, foto, ketersediaan), termasuk impor produk dari POS Pawoon menjadi menu.
- Manajemen meja dan pembuatan kode QR per meja.
- Pemesanan mandiri oleh pelanggan melalui web (keranjang, catatan pesanan, checkout).
- Pembayaran digital **Customer** melalui payment gateway khusus QRIS dan opsi pembayaran tunai yang diselesaikan di kasir menggunakan POS tenant.
- Pembayaran **langganan tenant** (saat registrasi, perpanjangan, atau ganti paket) melalui **QRIS** via Midtrans, dibayar manual setiap periode tanpa penagihan otomatis (tanpa auto-debit), dengan pengingat sebelum jatuh tempo dan masa tenggang sebelum akses tenant dibatasi.
- Input email Customer pada saat checkout dan pengiriman struk digital ke email tersebut.
- Menu riwayat transaksi bagi Customer.
- Pengaturan integrasi POS eksternal (Pawoon) oleh Owner melalui API, termasuk pengiriman pesanan Customer ke POS secara otomatis.
- Pemantauan pesanan dan status sinkronisasi ke POS oleh Owner.
- Laporan penjualan dasar untuk tenant.
- Manajemen tenant dan paket langganan oleh Super Admin.

## 4.2 Di Luar Lingkup Awal / Fase Lanjutan

Fitur berikut ditunda setelah rilis awal dan dijelaskan pada Bab 12: aplikasi seluler asli (native), program loyalitas dan promo, integrasi pesan ke WhatsApp, pemesanan antar/take-away dan delivery, manajemen stok bahan baku, integrasi dengan penyedia POS lain selain Pawoon, metode pembayaran digital selain QRIS (e-wallet dan Virtual Account, baik untuk pesanan Customer maupun langganan tenant), serta dukungan multi-cabang. Modul kasir, dasbor dapur, pencetakan struk, serta akun staf kasir dan dapur tidak dibangun karena sudah ditangani oleh POS dan alur dapur milik tenant.

# 5. Asumsi & Batasan (Assumptions & Constraints)

- **[Asumsi]** Sistem berbentuk aplikasi web responsif yang dibuka melalui peramban ponsel (tanpa unduh aplikasi), dengan pendekatan Mobile First untuk sisi pelanggan.
- **[Asumsi]** Arsitektur multi-tenant: seluruh tenant berbagi satu aplikasi, dengan data setiap tenant dipisahkan secara logis.
- **[Asumsi]** Pemesanan dilakukan untuk makan di tempat (dine-in) dengan identifikasi meja melalui kode QR.
- **[Asumsi]** Pelanggan tidak perlu membuat akun; pesanan diidentifikasi melalui nomor meja dan kode pesanan, sedangkan alamat email yang diinput saat checkout dipakai untuk mengirim struk digital dan mengakses riwayat transaksi.
- **[Asumsi]** Pembayaran digital **Customer** memakai payment gateway pihak ketiga dan pada MVP hanya menyediakan QRIS, karena hasil wawancara dengan klien menunjukkan pelanggan umumnya membayar dengan QRIS dan tidak memakai e-wallet, transfer virtual account, maupun metode lain. Pembayaran tunai diterima kasir melalui POS tenant, bukan melalui dasbor platform.
- **[Asumsi]** Pembayaran **langganan tenant** (saat registrasi, perpanjangan, atau ganti paket) hanya memakai **QRIS** melalui Midtrans dan diverifikasi otomatis lewat webhook, sama seperti pembayaran digital Customer. Virtual Account tidak disediakan pada MVP karena keterbatasan SDM tim: satu metode berarti lebih sedikit layar, aturan, dan pengujian, sementara QRIS sudah dapat dibayar dari aplikasi m-banking dan e-wallet mana pun. Perpanjangan dilakukan **manual** oleh Owner setiap periode (tidak ada auto-debit/penagihan otomatis); sistem mengirim pengingat sebelum masa aktif berakhir dan memberi **masa tenggang** (durasi: TBD) sebelum akses dasbor tenant dibatasi.
- **[Asumsi]** Tenant sudah memiliki POS sendiri (pada klien acuan: Pawoon) yang tetap menjadi sistem utama untuk kasir dan pencetakan struk. Platform tidak mengubah cara kerja POS tersebut.
- **[Terverifikasi]** POS Pawoon menyediakan Open API yang dapat dipakai pihak ketiga tanpa memerlukan persetujuan atau kemitraan khusus dari pihak Pawoon, dikonfirmasi dari dokumentasi resmi Pawoon Open API (Postman collection). Autentikasi memakai skema OAuth2 *client credentials*: tenant membuat aplikasi di dashboard Pawoon (menu Aplikasi > Marketplace > Open API) untuk memperoleh pasangan **Application ID** dan **Secret Key**, yang ditukar menjadi token akses (Bearer) melalui `POST /oauth/token`. Endpoint yang dipakai platform: `GET /outlets` (daftar outlet), `GET /company-sales-types` (daftar tipe penjualan), `GET /company-payment-methods` (daftar metode bayar), dan `POST /orders` (mengirim pesanan / Submit Order).
- **[Asumsi]** Pencetakan struk otomatis di kasir saat pesanan masuk masih berupa asumsi karena belum diverifikasi langsung dari dokumentasi API; perlu dikonfirmasi saat implementasi.
- **[Terverifikasi]** Berdasarkan Postman collection Pawoon Open API: `POST /orders` menerima `feature_flags.order_accepted_type` (`auto` langsung terkonfirmasi, `manual` menunggu kasir menerima atau menolak) dan mengembalikan `id` transaksi; `PUT /orders/status` hanya mengubah status pengiriman/kurir (tidak ada status dapur); tidak ada webhook maupun endpoint khusus untuk membaca status order; data transaksi dapat dibaca lewat `GET /transactions` (memuat `id`, `receipt_code`, `void_id`, `online_order_status`, tanpa filter `receipt_code`).
- **[Asumsi]** Tab Pesanan Owner hanya untuk pemantauan. Pesanan tunai baru tampil di sana setelah kasir menerima uang dan mengonfirmasinya di POS, sehingga semua pesanan yang tampil sudah lunas. Cara platform mengetahui konfirmasi atau penghapusan oleh kasir (polling `GET /transactions` dengan pencocokan `id` transaksi) perlu dikonfirmasi saat implementasi.
- **[Asumsi]** Pembayaran QRIS yang diteruskan ke Pawoon dicatat memakai satu metode bayar kustom (misalnya "QRIS Ordexa") yang dibuat sendiri oleh tenant di akun Pawoon mereka, karena Pawoon tidak menyediakan metode bayar bawaan khusus untuk integrasi pihak ketiga seperti Ordexa.
- **[Asumsi]** Alur dapur tetap memakai struk nota cetak yang keluar dari POS. Begitu struk diterima dari kasir, pesanan langsung diproses oleh staf dapur. Staf dapur tidak memperbarui status apa pun di Ordexa, sehingga platform tidak memiliki status Diproses dan Siap Disajikan.
- **[Asumsi]** Model bisnis berupa langganan bulanan per tenant dengan beberapa paket; besaran harga paket belum ditentukan.
- **[Asumsi]** Pembaruan status pesanan secara waktu nyata dapat memanfaatkan teknologi seperti WebSocket atau polling berkala.
- **[Asumsi]** Aplikasi dibangun dengan Laravel dan MySQL (lihat Bab 10), dan di-hosting pada layanan web host Rumahweb; paket hosting yang dipilih ditentukan kemudian.
- **[Batasan]** Sistem membutuhkan koneksi internet, baik dari sisi pelanggan maupun Owner. POS tenant juga harus terhubung ke internet agar pesanan dapat diteruskan.
- **[Batasan]** Kemampuan platform meneruskan pesanan dan membaca status dari POS bergantung pada API Pawoon sesuai asumsi di atas; bila saat implementasi ada kemampuan API yang ternyata berbeda dari dokumentasi (khususnya pencetakan struk otomatis dan pembacaan status pesanan, lihat Bab 5), alur integrasi perlu disesuaikan.
- **[Batasan]** Penggunaan payment gateway dan layanan cloud dapat menimbulkan biaya tambahan (biaya transaksi dan biaya infrastruktur).
- **[Batasan]** Proyek dikerjakan dalam lingkup tugas mata kuliah sehingga waktu dan sumber daya pengembangan terbatas.

# 6. Kebutuhan Fungsional (Functional Requirements)

## 6.1 Super Admin — Manajemen Platform

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **PLT-1** | Super Admin dapat login ke dasbor pengelola platform. | **Wajib** |
| **PLT-2** | Super Admin dapat melihat daftar tenant beserta status langganannya. | **Wajib** |
| **PLT-3** | Super Admin dapat mengaktifkan, menonaktifkan, atau menangguhkan tenant. | **Wajib** |
| **PLT-4** | Super Admin dapat membuat dan mengubah paket langganan (nama paket, harga, batas fitur). | **Wajib** |
| **PLT-5** | Super Admin dapat melihat ringkasan penggunaan platform (jumlah tenant aktif, tenant baru, pendapatan langganan, dan jumlah pesanan) pada periode yang dipilih. | **Penting** |
| **PLT-6** | *(Dihapus, 12 November 2026.)* Super Admin tidak memantau integrasi POS tenant. Kendala POS ditangani Owner sendiri lewat Pengaturan POS Kasir, Ringkasan, dan notifikasi. Nomor ID dipertahankan agar ID lain tidak bergeser. | — |

## 6.2 Owner / Admin Tenant — Akun & Profil Usaha

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **AKN-1** | Calon tenant dapat mendaftar dan membuat akun Owner beserta data usaha. | **Wajib** |
| **AKN-2** | Owner dapat login dan logout dengan aman. Login dipakai bersama dengan Super Admin lewat satu form yang sama. | **Wajib** |
| **AKN-3** | Owner dapat mengubah profil usaha (nama, logo, alamat, jam operasional). | **Wajib** |
| **AKN-4** | Owner dapat memilih, melihat, dan memperpanjang paket langganan, membayar melalui **QRIS**. | **Wajib** |
| **AKN-5** | Pengguna dapat mengatur ulang kata sandi melalui email. Alur ini dipakai bersama oleh Owner dan Super Admin (proses identik; hanya email tujuan yang berbeda). | **Penting** |
| **AKN-6** | Sistem mengirim pengingat sebelum masa langganan berakhir, dan memberi **masa tenggang** sebelum akses dasbor Owner dibatasi apabila tenant belum memperpanjang. | **Penting** |

## 6.3 Owner / Admin Tenant — Manajemen Menu

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **MNU-1** | Owner dapat menentukan kategori pada setiap item menu (misalnya makanan, minuman, camilan) saat menambah atau mengubah item menu. | **Wajib** |
| **MNU-2** | Owner dapat menambah, mengubah, dan menghapus item menu (nama, deskripsi, harga, foto). | **Wajib** |
| **MNU-3** | Owner dapat menandai item menu sebagai tersedia atau habis. | **Wajib** |
| **MNU-4** | Owner dapat menambahkan opsi atau varian pada item menu (misalnya ukuran, tingkat kepedasan, tambahan topping). | **Penting** |
| **MNU-5** | Sistem menampilkan item menu dalam daftar yang dikelompokkan berdasarkan kategori dan diurutkan berdasarkan nama. | **Penting** |
| **MNU-6** | Owner dapat menghubungkan setiap item menu di platform dengan produk yang sesuai di POS agar pesanan terbaca benar oleh POS (lihat POS-5). Satu item menu terhubung ke satu produk POS; item menu yang belum punya produk POS tidak ditampilkan di menu Customer sampai dipetakan, sehingga tidak ada pesanan yang tidak bisa diteruskan ke kasir. | **Wajib** |
| **MNU-7** | Owner dapat mengimpor produk dari POS (Pawoon) menjadi item menu platform tanpa input ulang satu per satu. Owner memilih produk yang ingin dijual lewat platform; sistem mengambil **nama, kategori, dan harga** dari POS, membuat item menu baru dengan status tersedia, tanpa foto, deskripsi, dan opsi, lalu **langsung menghubungkannya ke produk POS asalnya** (lihat MNU-6). Impor hanya bisa dipakai setelah POS terhubung, mengikuti sisa kuota menu paket, dan tidak mengubah menu yang sudah ada. Penambahan menu manual (MNU-2) tetap tersedia. | **Penting** |

## 6.4 Owner / Admin Tenant — Manajemen Meja & QR

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **MJA-1** | Owner dapat menambah, mengubah, dan menghapus data meja. Penambahan meja dilakukan dengan mengisi **jumlah meja** (bukan satu per satu): sistem membuat meja sebanyak jumlah itu dengan nama otomatis "Meja NN" yang **dilanjutkan dari nomor meja tertinggi** yang sudah ada (misalnya sudah ada Meja 01 sampai 12, tambah 3 menjadi Meja 13 sampai 15), sehingga tidak ada nomor ganda. Meja yang sudah ada tidak ikut berubah. Jumlah yang dapat ditambahkan dibatasi sisa kuota meja pada paket langganan. | **Wajib** |
| **MJA-2** | Sistem membuat kode QR unik untuk setiap meja yang mengarah ke halaman menu tenant dengan nomor meja terkait. | **Wajib** |
| **MJA-3** | Owner dapat mengunduh atau mencetak kode QR meja. | **Wajib** |

## 6.5 Customer — Pemesanan Mandiri

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **ORD-1** | Customer memindai kode QR di meja dan sistem menampilkan menu tenant sesuai meja tersebut. | **Wajib** |
| **ORD-2** | Customer melihat daftar menu per kategori beserta foto, deskripsi, dan harga. | **Wajib** |
| **ORD-3** | Customer menambahkan, mengubah jumlah, dan menghapus item pada keranjang. | **Wajib** |
| **ORD-4** | Customer dapat menulis catatan pada pesanan atau item (misalnya "tanpa bawang"). | **Wajib** |
| **ORD-5** | Customer melihat ringkasan pesanan dan total harga sebelum checkout. | **Wajib** |
| **ORD-6** | Customer menginput alamat email pada halaman checkout untuk menerima struk digital pesanan, dan sistem memvalidasi format email tersebut. | **Wajib** |
| **ORD-7** | Customer mengirim pesanan dan memperoleh kode pesanan. | **Wajib** |
| **ORD-8** | Customer memantau status pesanan secara langsung ("Menunggu Pembayaran", "Menunggu Pembayaran Tunai", "Pesanan Diterima", "Selesai", "Dibatalkan"). Platform tidak punya status dapur (Diproses, Siap Disajikan): dapur bekerja dari struk cetak POS di luar sistem. Status "Selesai" ditandai saat kasir menutup transaksi di POS (dibaca Ordexa lewat polling `GET /transactions`). | **Wajib** |
| **ORD-9** | Customer dapat menambah pesanan susulan pada meja yang sama. | **Penting** |

## 6.5a Customer — Pembayaran

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **PAY-1** | Customer dapat membayar secara digital melalui payment gateway dengan metode QRIS. Metode e-wallet dan transfer virtual account tidak disediakan pada MVP untuk pembayaran pemesanan Customer. | **Wajib** |
| **PAY-2** | Customer dapat memilih bayar tunai di kasir. Pesanan diteruskan ke POS dan pembayaran diterima langsung oleh kasir melalui POS tenant. | **Wajib** |
| **PAY-3** | Sistem memperbarui status pembayaran secara otomatis setelah menerima notifikasi dari payment gateway. | **Wajib** |
| **PAY-4** | Sistem menampilkan bukti pembayaran atau struk digital kepada Customer. | **Penting** |
| **PAY-5** | Sistem menangani pembayaran yang kedaluwarsa atau gagal dan memberi opsi mencoba kembali. | **Penting** |
| **PAY-6** | Sistem mengirim struk digital ke email Customer setelah pembayaran tercatat berhasil. Struk memuat nama tenant, kode pesanan, nomor meja, rincian item beserta catatan, total harga, metode pembayaran, status pembayaran, dan waktu transaksi. | **Wajib** |
| **PAY-7** | Sistem mencatat status pengiriman struk digital pada pesanan (menunggu, terkirim, atau gagal). Bila pengiriman email gagal, sistem mencoba mengirim ulang secara otomatis dan struk tetap dapat dilihat Customer pada halaman pesanan dan riwayat transaksi. | **Penting** |

## 6.5b Customer — Riwayat Transaksi

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **RIW-1** | Customer dapat membuka menu Riwayat Transaksi dari halaman menu tenant. | **Wajib** |
| **RIW-2** | Sistem menampilkan daftar transaksi Customer pada tenant yang sedang dibuka, berisi kode pesanan, tanggal, total harga, metode pembayaran, dan status, dengan urutan terbaru di atas. | **Wajib** |
| **RIW-3** | Customer dapat membuka detail transaksi (rincian item, catatan, total, dan bukti pembayaran) dari daftar riwayat. | **Wajib** |
| **RIW-4** | Riwayat dikaitkan dengan alamat email yang diinput saat checkout. Untuk membukanya di perangkat lain atau setelah sesi berakhir, Customer memasukkan email dan sistem mengirim tautan akses sementara yang berlaku singkat ke email tersebut. | **Wajib** |
| **RIW-5** | Customer dapat meminta pengiriman ulang struk digital suatu transaksi ke email yang terdaftar pada transaksi tersebut. | **Penting** |
| **RIW-6** | Customer dapat memfilter riwayat berdasarkan rentang tanggal atau status. | **Penting** |

## 6.6 Owner / Admin Tenant — Pemantauan Pesanan

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **PSN-1** | Owner melihat daftar pesanan yang sudah lunas (QRIS berhasil atau tunai yang sudah dikonfirmasi kasir) dan diperbarui otomatis, berisi nomor meja, item, total, metode pembayaran, status pesanan (Pesanan Diterima atau Selesai), dan status pengiriman ke POS (kolom "Terkirim ke POS": Berhasil atau Gagal). | **Wajib** |
| **PSN-2** | Owner dapat membuka detail pesanan (rincian item, catatan, pembayaran, dan riwayat pengiriman ke POS) tanpa mengubah status secara manual. | **Wajib** |
| **PSN-3** | Owner dapat mengirim ulang pesanan yang pengirimannya ke POS berstatus Gagal (tab "Gagal Terkirim"). Pembatalan pesanan hanya dilakukan oleh kasir di POS sebelum pembayaran. | **Wajib** |
| **PSN-4** | Sistem memberi notifikasi suara atau visual pada dasbor saat ada pesanan baru, pengiriman ke POS yang gagal, atau langganan memasuki masa tenggang. | **Penting** |
| **PSN-5** | Owner dapat memfilter pesanan berdasarkan tab (Semua, Aktif, Gagal Terkirim, Selesai), meja, dan status pengiriman ke POS. | **Penting** |

Catatan: tab Pesanan murni untuk pemantauan. Owner tidak mengubah status, membatalkan, atau menandai pembayaran pesanan; pesanan dikelola oleh kasir.

## 6.7 Owner / Admin Tenant — Laporan Penjualan

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **LAP-1** | Owner melihat ringkasan penjualan harian, mingguan, dan bulanan (jumlah pesanan dan total pendapatan) dari pesanan yang masuk melalui platform. | **Wajib** |
| **LAP-2** | Owner melihat daftar menu terlaris pada periode tertentu. | **Penting** |
| **LAP-3** | Owner melihat riwayat seluruh pesanan beserta statusnya dan dapat memfilternya berdasarkan tanggal. | **Wajib** |
| **LAP-4** | Owner dapat mengekspor laporan penjualan ke format CSV atau Excel. | **Penting** |

## 6.8 Owner / Admin Tenant — Pengaturan Integrasi POS Kasir

| **ID** | **Kebutuhan Fungsional** | **Prioritas** |
| --- | --- | --- |
| **POS-1** | Owner dapat membuka menu Pengaturan POS Kasir (pada MVP: terintegrasi khusus dengan Pawoon). | **Wajib** |
| **POS-2** | Owner dapat memasukkan Application ID dan Secret Key dari akun Pawoon usahanya, lalu sistem menyimpannya secara aman (terenkripsi) dan mengautentikasi ke Pawoon melalui OAuth2 *client credentials*. | **Wajib** |
| **POS-3** | Setelah autentikasi berhasil, sistem mengambil daftar outlet, tipe penjualan, dan metode bayar dari akun Pawoon tenant, lalu Owner memilih outlet tujuan, tipe penjualan, dan metode bayar yang dipakai untuk mencatat pesanan dari Ordexa di Pawoon. | **Wajib** |
| **POS-4** | Sistem menampilkan status koneksi POS (terhubung atau gagal) secara otomatis berdasarkan hasil autentikasi, beserta pesan galat yang jelas bila gagal, tanpa memerlukan aksi "uji koneksi" terpisah dari Owner. | **Wajib** |
| **POS-5** | Owner dapat mengimpor daftar produk dari POS melalui API, lalu menghubungkan setiap produk POS dengan item menu di platform, secara otomatis (berdasarkan kemiripan nama) atau manual. Daftar produk dapat diperbarui kapan saja tanpa menghapus pemetaan yang sudah ada. | **Wajib** |
| **POS-6** | Sistem otomatis mengirim setiap pesanan Customer yang sah (sudah dibayar, atau bayar tunai) ke POS beserta nomor meja, item, jumlah, dan catatan, sehingga POS mencetak struk untuk dapur. | **Wajib** |
| **POS-7** | Sistem mengirim data pembayaran digital yang berhasil ke POS agar pencatatan penjualan di POS selaras dengan platform. | **Wajib** |
| **POS-8** | Sistem mencatat log sinkronisasi setiap pesanan (berhasil, gagal, jumlah percobaan, pesan galat) di basis data untuk penelusuran masalah. Log tidak ditampilkan di antarmuka; Owner melihat hasil pengiriman per pesanan lewat kolom "Terkirim ke POS" (PSN-1). | **Wajib** |
| **POS-9** | Bila pengiriman ke POS gagal, sistem mencoba mengirim ulang secara otomatis dengan jeda bertahap sampai batas waktu tertentu (nilai: TBD), memberi notifikasi kepada Owner jika tetap gagal (status Gagal), serta menyediakan tombol kirim ulang manual untuk pesanan berstatus Gagal. | **Wajib** |
| **POS-10** | Sistem mencegah pesanan terkirim ganda ke POS saat pengiriman diulang. | **Wajib** |
| **POS-11** | Owner dapat memutus/menonaktifkan integrasi POS, atau mengganti Application ID dan Secret Key (hubungkan ulang) kapan saja. | **Penting** |
| **POS-12** | Sistem membaca data pesanan dari POS (konfirmasi pembayaran tunai oleh kasir, dan pesanan yang dihapus atau di-void kasir) melalui polling atau webhook bila tersedia. POS tidak menyediakan status dapur. | **Penting** |
| **POS-13** | Di halaman pemetaan, sistem menampilkan ringkasan jumlah produk POS dan jumlah item menu platform yang sudah terhubung, memperingatkan Owner bila ada item menu platform yang belum punya produk POS, dan menampilkan produk POS baru sebagai baris baru saat daftar diperbarui. Produk POS yang tidak terhubung ke item menu mana pun bukan kesalahan. | **Penting** |

# 7. Alur Pengguna Utama (Key User Flows)

## 7.1 Alur Pemesanan oleh Customer (Bayar Digital)

1. Customer duduk di meja dan memindai kode QR yang tersedia.
2. Sistem membuka halaman menu tenant dan mengenali nomor meja.
3. Customer memilih item menu, mengatur jumlah, dan menulis catatan jika perlu.
4. Customer membuka keranjang dan memeriksa ringkasan pesanan.
5. Customer menginput alamat email untuk menerima struk digital, lalu menekan tombol checkout.
6. Sistem membuat pesanan dengan status "Menunggu Pembayaran" dan menampilkan pilihan metode pembayaran.
7. Customer memilih pembayaran QRIS, lalu menyelesaikannya dengan memindai kode QRIS yang ditampilkan melalui payment gateway.
8. Sistem menerima konfirmasi pembayaran, lalu mengubah status pesanan menjadi "Pesanan Diterima".
9. Sistem mengirim struk digital ke email Customer dan mencatat transaksi pada riwayat transaksi.
10. Sistem mengirim pesanan beserta data pembayarannya ke POS tenant (Pawoon) melalui API.
11. POS mencetak struk nota; struk diteruskan ke staf dapur dan langsung diproses.
12. Pesanan disajikan ke meja. Status pesanan menjadi "Selesai" saat kasir menutup transaksi di POS.

## 7.2 Alur Pemesanan dengan Pembayaran Tunai

1. Customer memindai kode QR, memilih menu, menginput alamat email, dan melakukan checkout.
2. Customer memilih metode bayar tunai di kasir.
3. Sistem membuat pesanan dengan status "Menunggu Pembayaran Tunai" dan menampilkan kode pesanan.
4. Sistem meneruskan pesanan ke POS tenant melalui API sebagai pesanan yang belum dibayar.
5. Customer menuju kasir dan membayar sesuai total pesanan. Kasir memproses pembayaran langsung di POS (Pawoon), bukan di platform.
6. POS mencetak struk nota yang diteruskan ke staf dapur untuk diproses.
7. Setelah kasir mengonfirmasi pembayaran di POS, status pesanan di platform menjadi "Pesanan Diterima" dan baru pada saat itu pesanan tampil di tab Pesanan Owner.
8. Setelah pembayaran tercatat, sistem mengirim struk digital ke email Customer dan memperbarui riwayat transaksi.
9. Bila Customer berubah pikiran sebelum membayar, Customer menyampaikannya ke kasir dan kasir menghapus pesanan di POS; pesanan tidak masuk ke rekap tab Pesanan.

## 7.3 Alur Pembatalan atau Kegagalan Pembayaran

1. Customer mengirim pesanan dan memilih pembayaran QRIS, tetapi pembayaran gagal atau melewati batas waktu.
2. Sistem mengubah status pembayaran menjadi "Gagal" atau "Kedaluwarsa" dan pesanan belum diteruskan ke POS maupun dapur.
3. Customer dapat mencoba kembali pembayaran atau mengganti ke metode bayar tunai.
4. Jika tidak ada tindakan dalam batas waktu tertentu (nilai batas: TBD), sistem mengubah status pesanan menjadi "Dibatalkan".
5. Pembatalan pesanan hanya dilakukan oleh kasir dengan menghapus pesanan di POS sebelum pembayaran. Pesanan QRIS yang sudah dibayar tidak dapat dibatalkan dari platform; penanganan pengembalian dana mengikuti kebijakan tenant (TBD).

## 7.4 Alur Pendaftaran Tenant dan Penyiapan Usaha

1. Calon tenant membuka halaman platform dan mendaftar dengan data usaha dan akun Owner.
2. Calon tenant memilih paket langganan dan menyelesaikan pembayaran langganan lewat **QRIS**.
3. Sistem mengaktifkan akun tenant setelah pembayaran terverifikasi lewat webhook, dan mengarahkan Owner ke dasbor.
4. Owner melengkapi profil usaha.
5. Owner membuka Pengaturan POS Kasir, memasukkan Application ID dan Secret Key dari akun Pawoon usahanya. Sistem mengautentikasi secara otomatis, lalu Owner memilih outlet tujuan, tipe penjualan, dan metode bayar untuk QRIS dari data yang diambil dari akun Pawoon tersebut.
6. Owner mengisi menu dengan mengimpor produk dari Pawoon (lihat 7.4c) atau menambah item menu sendiri beserta kategorinya. Menu hasil impor langsung terhubung ke produk POS.
7. Bila ada menu yang ditambah sendiri, Owner menghubungkannya dengan produk POS di halaman pemetaan (lihat 7.4b). Langkah ini selesai dengan sendirinya bila semua menu berasal dari impor.
8. Owner mengatur daftar meja dengan mengisi jumlah meja (nomor dan kode QR tiap meja dibuat otomatis), lalu mengunduh kode QR setiap meja dan menempatkannya di meja usaha.
9. Setelah koneksi POS, menu yang terpetakan, dan meja tersedia, usaha siap menerima pesanan dari Customer.

## 7.4b Alur Pemetaan Menu ke Produk POS

1. Owner membuka tab Pemetaan Menu. Bila daftar produk POS masih kosong, Owner menekan "Impor Produk dari POS". Sistem menampilkan proses mengimpor, lalu menampilkan seluruh produk POS dengan status "Tidak dihubungkan" dan peringatan bahwa item menu platform belum punya produk POS.
2. Owner menekan "Cocokkan Otomatis". Sistem mengisi pasangan berdasarkan kemiripan nama untuk semua item menu platform; baris yang cocok berstatus "Terhubung". Produk POS yang tidak punya padanan tetap "Tidak dihubungkan". Itu normal, karena tidak semua produk kasir dijual lewat platform.
3. Owner memeriksa hasilnya dan dapat mengganti pilihan menu pada tiap baris lewat dropdown (menu yang sudah dipakai produk lain ditandai "sudah terpakai"), lalu menekan "Simpan Pemetaan". Pemetaan baru berlaku setelah disimpan.
4. Saat produk di Pawoon bertambah, Owner menekan "Perbarui Produk dari POS". Produk baru muncul sebagai baris baru berstatus "Tidak dihubungkan" dan pemetaan yang sudah ada tidak berubah. Owner menghubungkannya ke item menu bila ingin dijual lewat platform.
5. Peringatan di atas halaman hanya muncul bila ada item menu platform yang belum punya produk POS, karena menu itu belum ditampilkan ke Customer sampai dipetakan.

## 7.4c Alur Impor Menu dari POS

1. Owner membuka halaman Menu dan menekan "Impor dari Pawoon" (tombol di samping "Tambah Menu", atau di tampilan menu kosong). Tombol tidak aktif bila POS belum terhubung, dengan tautan ke Pengaturan POS Kasir.
2. Sistem mengambil daftar produk dan kategori dari akun Pawoon tenant (outlet yang dipilih saat menghubungkan POS), lalu menampilkannya dalam daftar dengan kotak pilih, pencarian, dan filter kategori. Daftar yang sama dipakai sebagai cache produk di halaman pemetaan (7.4b).
3. Produk yang sudah terhubung ke menu platform, produk berharga Rp0, dan produk yang tidak dijual (bahan resep) tidak bisa dipilih dan diberi keterangan alasannya.
4. Owner memilih produk, lalu menekan "Impor n Menu". Jumlah yang dipilih tidak boleh melebihi sisa kuota menu paket.
5. Sistem membuat item menu baru dari setiap produk terpilih: nama, kategori (kategori baru dibuat bila belum ada; produk tanpa kategori masuk "Lainnya"), dan harga dari Pawoon; status tersedia; foto, deskripsi, dan opsi kosong; pemetaan langsung ke produk asal. Semua menu disimpan sekaligus, atau tidak sama sekali bila gagal.
6. Sistem menampilkan pesan hasil, misalnya "5 menu diimpor dari Pawoon". Owner dapat melengkapi foto, deskripsi, dan opsi lewat Ubah Menu.
7. Impor adalah salinan sekali ambil. Perubahan nama atau harga di Pawoon setelah impor tidak ikut tersinkron otomatis; Owner mengubahnya di platform.

## 7.4a Alur Perpanjangan Langganan dan Masa Tenggang

1. Owner melihat status dan tanggal berakhir langganan di T-13 (Langganan & Tagihan).
2. Beberapa hari sebelum masa aktif berakhir, sistem mengirim notifikasi pengingat (tampil di T-15 Panel Notifikasi dan/atau email).
3. Owner menekan "Perpanjang" atau "Ganti Paket", lalu menyelesaikan pembayaran lewat QRIS. Sistem memperbarui langganan secara otomatis setelah menerima webhook sukses dari Midtrans.
4. Bila tanggal berakhir terlewati tanpa perpanjangan, status langganan berubah menjadi **"Masa Tenggang"** selama durasi tertentu (TBD). Selama masa tenggang, dasbor Owner tetap dapat diakses penuh, disertai banner pengingat untuk segera membayar.
5. Bila masa tenggang berakhir tanpa pembayaran, akses dasbor Owner dibatasi hanya ke halaman T-13 sampai pembayaran dilakukan, dan Customer melihat halaman menu dalam kondisi tutup (lihat C-10).

## 7.5 Alur Pemrosesan Pesanan di Sisi POS dan Dapur

1. Pesanan Customer yang sah masuk ke POS tenant melalui API.
2. POS mencetak struk nota di kasir.
3. Struk diteruskan dari kasir ke staf dapur dan langsung diproses.
4. Dapur menyiapkan pesanan dan pesanan disajikan ke meja.
5. Kasir menutup transaksi di POS. Status **Selesai** di platform ditandai saat kasir menutup transaksi di POS, dibaca lewat polling `GET /transactions` (field pemicu dikonfirmasi saat implementasi); Owner tidak memperbarui status secara manual.
6. Owner memantau pesanan, status sinkronisasi, dan laporan penjualan melalui dasbor platform.

## 7.6 Alur Kegagalan Sinkronisasi ke POS

1. Pesanan sah (sudah dibayar atau bayar tunai) dibuat, tetapi pengiriman ke POS gagal (misalnya koneksi terputus atau kredensial tidak valid).
2. Sistem menandai pesanan dengan status sinkronisasi "Gagal Terkirim" dan otomatis mencoba mengirim ulang dengan jeda bertahap sampai batas waktu yang ditetapkan (nilai: TBD).
3. Jika tetap gagal, sistem memberi notifikasi kepada Owner pada dasbor sehingga pesanan dapat ditangani manual agar tidak terlewat oleh dapur.
4. Owner memperbaiki penyebab kegagalan (misalnya memperbarui kredensial API) lalu menekan tombol kirim ulang, atau memasukkan pesanan secara manual di POS.
5. Sistem mencatat seluruh percobaan pada log sinkronisasi di basis data (tidak ditampilkan di dasbor Owner).

## 7.7 Alur Melihat Riwayat Transaksi

1. Customer membuka halaman menu tenant dan memilih menu Riwayat Transaksi.
2. Jika sesi Customer masih tersimpan di perangkat, sistem langsung menampilkan daftar transaksi.
3. Jika sesi tidak ditemukan, Customer memasukkan alamat email yang dipakai saat checkout.
4. Sistem mengirim tautan akses sementara ke email tersebut.
5. Customer membuka tautan, lalu sistem menampilkan daftar transaksi pada tenant tersebut.
6. Customer memilih salah satu transaksi untuk melihat detailnya, atau meminta pengiriman ulang struk ke email.

# 8. Model Data (High-Level)

| **Entitas** | **Field Utama** | **Keterangan** |
| --- | --- | --- |
| **tenant** | id_tenant, nama_usaha, logo, alamat, jam_operasional, status, id_paket | Data usaha F&B yang berlangganan platform. |
| **pengguna** | id_pengguna, id_tenant, nama, email, kata_sandi_hash, peran | Akun Super Admin dan Owner / Admin Tenant. Customer tidak memiliki akun. |
| **paket_langganan** | id_paket, nama_paket, harga, batas_fitur, durasi | Paket langganan yang disediakan platform. |
| **langganan** | id_langganan, id_tenant, id_paket, tanggal_mulai, tanggal_berakhir, status | Riwayat dan status langganan tenant. Status: *aktif*, *masa_tenggang*, *berakhir/nonaktif*. |
| **menu** | id_menu, id_tenant, nama_menu, deskripsi, kategori, harga, foto, tersedia | Item yang dijual tenant; kategori disimpan sebagai atribut menu. |
| **opsi_menu** | id_opsi, id_menu, nama_opsi, tambahan_harga | Varian atau tambahan pada item menu. |
| **meja** | id_meja, id_tenant, nomor_meja, kode_qr | Meja fisik dan kode QR terkait. `nomor_meja` unik per tenant; meja baru diberi nomor lanjutan dari nomor tertinggi milik tenant tersebut. |
| **pesanan** | id_pesanan, id_tenant, id_meja, kode_pesanan, status_pesanan, status_sinkron_pos, id_pesanan_pos, status_struk, email_customer, total_harga, catatan, waktu_dibuat | Pesanan dari Customer, termasuk status pengiriman dan referensinya di POS serta status pengiriman struk digital. |
| **item_pesanan** | id_item_pesanan, id_pesanan, id_menu, jumlah, harga_satuan, catatan_item | Rincian item dalam satu pesanan. |
| **pembayaran** | id_pembayaran, id_pesanan_atau_langganan, jenis_pembayaran, metode, status_pembayaran, jumlah, referensi_gateway, waktu_bayar | Catatan pembayaran Customer (QRIS atau tunai, diterima di POS) dan pembayaran langganan tenant (QRIS via Midtrans). `jenis_pembayaran` membedakan pembayaran pesanan vs langganan. |
| **integrasi_pos** | id_integrasi, id_tenant, penyedia_pos, application_id_terenkripsi, secret_key_terenkripsi, id_outlet_pos, id_tipe_penjualan_pos, id_metode_bayar_qris_pos, status_koneksi, terakhir_sinkron | Pengaturan koneksi tenant ke POS eksternal, termasuk outlet, tipe penjualan, dan metode bayar QRIS yang dipakai untuk pencatatan pesanan di POS. |
| **pemetaan_menu_pos** | id_pemetaan, id_menu, id_produk_pos | Hubungan satu item menu platform dengan satu produk di POS. Daftar produk POS hasil impor disimpan sebagai cache per tenant (skema TBD) dan dipakai bersama oleh impor menu (MNU-7) dan halaman pemetaan. Menu hasil impor langsung mendapat baris pemetaan ke produk asalnya. |
| **log_sinkronisasi** | id_log, id_pesanan, status, jumlah_percobaan, pesan_galat, waktu | Riwayat pengiriman pesanan ke POS. |
| **[ulasan]** | [id_ulasan, id_pesanan, rating, komentar] | Ulasan pelanggan (usulan Fase Lanjutan). |
| **[promo]** | [id_promo, id_tenant, kode_promo, potongan, masa_berlaku] | Promo dan diskon (usulan Fase Lanjutan). |

**Catatan:** field dalam [tanda kurung siku] merupakan bagian dari fitur usulan/Fase Lanjutan (Bab 12).

# 9. Kebutuhan Non-Fungsional (Non-Functional Requirements)

- **Responsivitas / Mobile First :** halaman pelanggan harus nyaman dipakai di layar ponsel, sedangkan dasbor Owner harus dapat dipakai di ponsel, tablet, maupun komputer.
- **Keamanan & Hak Akses :** akses dibatasi berdasarkan peran (Super Admin, Owner, Customer); kata sandi disimpan dalam bentuk hash dan komunikasi memakai HTTPS.
- **Keamanan Kredensial POS :** kunci atau kredensial API POS disimpan terenkripsi, tidak ditampilkan utuh setelah disimpan, dan hanya dapat dipakai oleh tenant pemiliknya.
- **Isolasi Data Tenant :** data setiap tenant, termasuk pengaturan dan kredensial integrasi POS, tidak boleh dapat diakses oleh tenant lain.
- **Tidak Mengganggu POS Tenant :** integrasi hanya melakukan operasi yang diperlukan (mengirim pesanan dan pembayaran, serta membaca produk dan status bila tersedia) dan tidak mengubah data atau konfigurasi POS di luar kebutuhan tersebut.
- **Keandalan Integrasi :** pesanan yang sudah sah tidak boleh hilang saat POS tidak dapat dihubungi; sistem menyimpan pesanan, mengulang pengiriman, dan memberi peringatan kepada Owner bila tetap gagal.
- **Skalabilitas :** sistem dapat melayani banyak tenant dan lonjakan pesanan pada jam ramai tanpa penurunan kinerja yang berarti.
- **Performa :** halaman menu pelanggan dimuat dengan cepat (target waktu muat: TBD), status pesanan diperbarui hampir seketika, dan pesanan diteruskan ke POS dalam waktu singkat (target: TBD).
- **Ketahanan Koneksi :** sistem menangani koneksi yang tidak stabil dengan pesan galat yang jelas dan mencegah pesanan ganda, baik pada pengiriman dari Customer maupun pada pengiriman ke POS.
- **Privasi Data :** data pribadi yang dikumpulkan dari Customer dibatasi seminimal mungkin (hanya alamat email untuk pengiriman struk dan akses riwayat transaksi), riwayat hanya dapat dibuka melalui tautan akses sementara (berlaku singkat dan ditandatangani sistem) yang dikirim ke email terkait, dan data pembayaran sensitif tidak disimpan langsung oleh sistem.
- **Ketersediaan :** sistem tersedia selama jam operasional tenant (target ketersediaan: TBD).
- **Penomoran Halaman (Pagination) :** tabel dan daftar panjang di dasbor Owner dan Super Admin menampilkan maksimal 5 data per halaman dan memakai pagination bila data lebih banyak; pencarian, filter, dan tab diterapkan sebelum pembagian halaman. Ringkasan di dasbor (misalnya pesanan aktif, menu terlaris) tampil maksimal 5 item dengan tautan Lihat semua. Pengecualian: grid kartu meja (Meja & QR) menampilkan maksimal 12 kartu per halaman. Aturan ini tidak mencakup sisi Customer.
- **Kemudahan Penggunaan :** pelanggan dapat menyelesaikan pemesanan tanpa panduan dan tanpa membuat akun, dan Owner dapat menyiapkan integrasi POS tanpa keahlian teknis yang mendalam.

# 10. Teknologi yang Digunakan (Tech Stack)

## 10.1 Backend

- **Framework :** PHP (Laravel 10 / 11).
- Menerapkan pola arsitektur MVC (Model-View-Controller) yang modular dan terstruktur.
- Memanfaatkan fitur routing dinamis dan middleware untuk mengisolasi data antar-tenant.
- Menggunakan modul autentikasi resmi (seperti Laravel Breeze) untuk otentikasi aman berbasis peran (Super Admin dan Owner / Admin Tenant).
- Memanfaatkan temporary signed URL Laravel untuk tautan akses riwayat transaksi Customer, sehingga tidak memerlukan tabel khusus untuk menyimpan token.

## 10.2 Frontend

- **Template Engine :** Laravel Blade, mengelola komponen tampilan secara langsung dari sisi server tanpa kompleksitas setup API terpisah.
- **CSS Framework :** Tailwind CSS untuk styling komponen UI.

## 10.3 Pengelolaan Data & Database

- **DBMS :** MySQL (dikelola melalui phpMyAdmin, XAMPP/Laragon) untuk mengelola data relasional entitas tenant, pengguna, meja, menu, pesanan, dan transaksi pembayaran.
- **Object-Relational Mapping :** Laravel Eloquent ORM & Migrations untuk memfasilitasi pembuatan skema database, manipulasi relasi data yang aman, dan migrasi terstruktur antar-anggota tim pengembang melalui Git/GitHub.

## 10.4 Pustaka Pihak Ketiga

- **Pembuat Kode QR :** library simplesoftwareio/simple-qrcode (atau API publik QR).
- **Payment Gateway :** Midtrans untuk transaksi QRIS Customer, QRIS langganan tenant, dan verifikasi otomatis melalui HTTP Webhook.
- **Ekspor Laporan :** library Excel untuk ekspor rekapitulasi data penjualan ke format CSV.

## 10.5 Deployment

- **Pengembangan Lokal (Development) :** Composer, Laragon / XAMPP, Git, Visual Studio Code / Antigravity, dan Figma.
- **Web Host :** menggunakan rumahweb.com untuk hosting.

# 11. Integrasi Pihak Ketiga

| **Layanan** | **Fungsi** | **Catatan** |
| --- | --- | --- |
| **POS Pawoon (Open API)** | Menerima pesanan dari platform (Submit Order) sehingga struk tercetak di POS tenant dan data penjualan tetap terpusat di POS. | Autentikasi OAuth2 *client credentials* memakai Application ID dan Secret Key milik tenant, tanpa kemitraan khusus dari Pawoon (lihat Bab 5). Endpoint yang dipakai: `GET /outlets`, `GET /company-sales-types`, `GET /company-payment-methods`, `GET /products`, `GET /products/categories`, `POST /orders`. Pengaturannya dilakukan Owner pada menu Pengaturan POS Kasir. |
| **Payment Gateway (Midtrans)** | Memproses pembayaran QRIS dari Customer, serta pembayaran QRIS dari langganan tenant. | Status pembayaran diverifikasi otomatis melalui HTTP Webhook; terdapat biaya per transaksi. |
| **Web Hosting (Rumahweb)** | Menjalankan aplikasi, basis data, dan penyimpanan file. | Paket hosting belum ditentukan (TBD); potensi biaya bulanan. |
| **Penyimpanan Gambar** | Menyimpan foto menu dan logo usaha. | Dapat memakai layanan penyimpanan objek atau CDN. |
| **Layanan Email** | Mengirim email pendaftaran, atur ulang kata sandi, struk digital Customer, pengingat langganan, dan tautan akses riwayat transaksi. | Penyedia belum ditentukan (TBD). |
| **WhatsApp API** | Mengirim notifikasi pesanan kepada Customer. | Fase Lanjutan. |

# 12. Fitur Usulan / Fase Lanjutan

- **Metode Pembayaran Digital Tambahan.** Menambah e-wallet dan transfer virtual account pada sisi pemesanan Customer, serta Virtual Account multi-bank untuk pembayaran langganan tenant, bila ke depan dibutuhkan dan SDM tim memungkinkan; memperluas fitur pembayaran digital (PAY-1) dan memanfaatkan kemampuan Midtrans yang sudah dipakai.
- **Program Loyalitas dan Promo.** Tenant dapat membuat kode promo, diskon, atau poin loyalitas untuk mendorong pelanggan kembali; terkait dengan data pesanan dan pembayaran pada MVP.
- **Notifikasi WhatsApp.** Customer menerima pembaruan status pesanan melalui WhatsApp sehingga tidak perlu menjaga layar tetap terbuka; melengkapi fitur status pesanan (ORD-8).
- **Pemesanan Take-Away dan Delivery.** Pelanggan dapat memesan tanpa duduk di meja, termasuk pengantaran; memerlukan perluasan alur pemesanan dan data alamat.
- **Manajemen Stok Bahan Baku.** Stok berkurang otomatis saat pesanan masuk dan menu otomatis ditandai habis saat stok kosong; memperluas fitur ketersediaan menu (MNU-3).
- **Integrasi dengan Penyedia POS Lain.** Menambah dukungan untuk POS selain Pawoon sehingga tenant dengan sistem kasir berbeda dapat memakai platform; memperluas fitur Pengaturan POS Kasir (POS-1, POS-2).
- **Sinkronisasi Ketersediaan, Nama, dan Harga Menu dari POS.** Menu yang ditandai habis di POS otomatis ikut ditandai habis di platform, dan perubahan nama atau harga produk di POS ikut memperbarui menu yang terhubung, melalui pembacaan data produk dari API POS; memperluas MNU-3, MNU-7, dan POS-5.
- **Dukungan Multi-Cabang.** Satu Owner mengelola beberapa cabang usaha dengan laporan terkonsolidasi.
- **Ulasan dan Rating Pelanggan.** Customer memberi penilaian setelah pesanan selesai sebagai umpan balik bagi tenant.
- **Dukungan Multi-Bahasa.** Antarmuka pelanggan tersedia dalam beberapa bahasa untuk melayani wisatawan.
- **Penagihan Otomatis (Auto-Debit) Langganan.** Opsi perpanjangan otomatis bagi tenant yang menginginkannya, sebagai pelengkap model manual yang jadi default MVP (lihat AKN-4, 7.4a).

# 13. Pertanyaan Terbuka / TBD

- Apakah ada mitra usaha nyata untuk uji coba selain klien acuan (Kedai Rimbun)?
- Menu dikelola dari mana? (Keputusan: platform tetap sumber utama menu. Impor dari POS (MNU-7) hanya cara cepat membuat menu, berupa salinan sekali ambil yang langsung terhubung ke produk asalnya.)
- Produk Pawoon yang punya varian (`has_variant`): apakah setiap varian diimpor sebagai item menu terpisah (misalnya "Susu Segar - Strawberry"), karena satu item menu hanya terhubung ke satu produk POS? Usulan: ya, induk produk tanpa harga tidak ditampilkan.
- Apakah foto dan deskripsi produk dari Pawoon (bila ada) ikut diimpor? Keputusan MVP: tidak, hanya nama, kategori, dan harga.
- Bagaimana jika produk POS yang sudah terhubung dihapus atau diganti namanya di Pawoon? Usulan: baris ditandai "Produk tidak ditemukan di POS" dan item menu terkait dianggap belum terhubung sampai Owner memilih ulang.
- Apakah satu item menu platform boleh terhubung ke lebih dari satu produk POS (misalnya varian ukuran)? MVP: satu item menu ke satu produk POS.
- Bagaimana penanganan pembatalan atau perubahan pesanan yang sudah terkirim ke POS dan struknya sudah tercetak?
- Berapa harga dan batasan fitur masing-masing paket langganan (misalnya batas jumlah menu atau meja)? Apakah integrasi POS termasuk di semua paket?
- Apakah ada masa uji coba gratis (free trial) untuk tenant baru?
- Berapa batas jumlah meja yang boleh ditambahkan sekali tambah pada paket tanpa batas meja? (Usulan: 50.)
- Siapa yang menanggung biaya transaksi Midtrans (tenant, pelanggan, atau platform)?
- Apakah platform memungut komisi dari setiap transaksi, atau hanya biaya langganan?
- Bagaimana alur dana pembayaran digital pelanggan dicairkan ke tenant, dan bagaimana pencatatannya di POS agar kas tidak selisih?
- Apakah pajak dan biaya layanan (service charge) perlu ditampilkan pada pesanan, dan bagaimana menyelaraskannya dengan pengaturan pajak di POS?
- Apa kebijakan pembatalan dan pengembalian dana (refund)?
- Berapa batas waktu pembayaran sebelum pesanan Customer otomatis dibatalkan?
- Apakah pembayaran dilakukan sebelum pesanan diteruskan ke dapur, atau pesanan boleh masuk dulu dan dibayar setelah makan?
- Apakah pesanan susulan pada meja yang sama digabung ke satu tagihan?
- Apakah pengisian email saat checkout bersifat wajib atau opsional bagi Customer?
- Bagaimana platform mengetahui kasir sudah mengonfirmasi atau menghapus pesanan tunai (polling `GET /transactions` dan pencocokan `id` transaksi dari `POST /orders`), dan bagaimana perlakuan pesanan tunai yang dihapus kasir?
- Apakah `receipt_code` ditentukan oleh Ordexa saat `POST /orders` atau dibuat oleh Pawoon?
- Bagaimana bila pesanan QRIS sudah dibayar lalu di-void kasir di POS?
- Berapa masa berlaku tautan akses sementara riwayat transaksi, dan berapa lama riwayat disimpan?
- Berapa jeda dan batas waktu percobaan kirim ulang otomatis pesanan ke POS sebelum berstatus Gagal? (Usulan: 1, 5, 15 menit, batas 1 jam.)
- Berapa jumlah maksimal percobaan kirim ulang struk digital ke email Customer bila pengiriman gagal?
- Apakah riwayat transaksi hanya menampilkan transaksi pada tenant yang sedang dibuka, atau lintas tenant?
- Apakah Customer perlu memasukkan nama atau nomor telepon saat memesan?
- Apa target waktu pengerjaan dan tenggat pengumpulan proyek mata kuliah?
- Paket hosting Rumahweb apa yang akan dipakai, dan apakah diperlukan domain khusus atau subdomain per tenant?
- **Berapa lama durasi masa tenggang** sebelum tenant dinonaktifkan karena belum memperpanjang langganan?
- Apakah Super Admin memerlukan pengamanan tambahan (misalnya 2FA atau pembatasan IP) di luar login bersama dengan Owner?

# 14. Glosarium

- **SaaS (Software as a Service) :** model layanan perangkat lunak yang diakses melalui internet dengan sistem berlangganan, tanpa instalasi di perangkat pengguna.
- **Multi-tenant :** arsitektur di mana satu aplikasi melayani banyak tenant dengan data yang dipisahkan satu sama lain.
- **Tenant :** pelaku usaha F&B yang berlangganan dan memakai platform.
- **Self-service ordering :** pemesanan yang dilakukan pelanggan sendiri tanpa bantuan pelayan.
- **MVP (Minimum Viable Product) :** versi awal produk dengan fitur paling esensial untuk dirilis dan diuji.
- **Kode QR :** kode dua dimensi yang dipindai dengan kamera ponsel untuk membuka halaman menu meja tertentu.
- **QRIS :** standar kode QR pembayaran nasional di Indonesia.
- **Virtual Account (VA) :** nomor rekening sementara yang diterbitkan bank (lewat payment gateway) khusus untuk satu transaksi, dibayar lewat transfer ATM, m-banking, atau internet banking. Tidak dipakai pada MVP (lihat Bab 12).
- **Masa Tenggang :** periode toleransi setelah tanggal berakhir langganan di mana dasbor Owner masih dapat diakses penuh sambil menampilkan pengingat untuk membayar, sebelum akses dibatasi.
- **Payment Gateway :** layanan pihak ketiga yang memproses pembayaran digital antara pelanggan atau tenant dan penjual/platform.
- **POS (Point of Sale) :** sistem kasir yang dipakai tenant untuk mencatat transaksi penjualan dan mencetak struk.
- **Pawoon :** aplikasi POS (kasir) yang dipakai klien acuan proyek ini dan menjadi target integrasi MVP.
- **Application ID & Secret Key :** pasangan kredensial yang diperoleh tenant dari dashboard Pawoon (menu Aplikasi > Marketplace > Open API) untuk mengautentikasi integrasi Ordexa dengan akun Pawoon mereka, memakai skema OAuth2 *client credentials*.
- **Submit Order :** endpoint API Pawoon (`POST /orders`) yang dipakai platform untuk mengirim pesanan Customer ke akun Pawoon tenant.
- **API (Application Programming Interface) :** antarmuka yang memungkinkan dua sistem saling bertukar data, dalam hal ini platform dan POS tenant.
- **Sinkronisasi :** proses menyelaraskan data pesanan dan pembayaran antara platform dan POS.
- **Struk Nota :** bukti pesanan cetak yang dikeluarkan POS dan dipakai staf dapur sebagai dasar menyiapkan pesanan.
- **Struk Digital :** bukti transaksi elektronik yang dikirim ke email Customer setelah pembayaran tercatat.
- **Riwayat Transaksi :** daftar pesanan Customer sebelumnya yang dapat dibuka melalui menu riwayat.
- **Tautan Akses Sementara :** tautan bertanda tangan yang dikirim ke email Customer untuk membuka riwayat transaksi di perangkat lain, dan hangus setelah masa berlakunya habis.
- **Dine-in :** makan di tempat.
- **Take-away :** pesanan dibawa pulang.
- **F&B (Food & Beverage) :** sektor usaha makanan dan minuman.
- **Dasbor (Dashboard) :** halaman ringkasan dan pengelolaan untuk pengguna terdaftar.
- **Mobile First :** pendekatan desain yang memprioritaskan tampilan pada layar ponsel.
- **Laravel :** framework PHP yang dipakai untuk membangun aplikasi platform ini.
- **MVC (Model-View-Controller) :** pola arsitektur yang memisahkan data, tampilan, dan logika aplikasi.
- **ORM (Object-Relational Mapping) :** teknik mengelola data basis data melalui objek pada kode program.
- **Midtrans :** penyedia payment gateway yang dipakai untuk pembayaran digital Customer maupun langganan tenant.
- **Webhook :** notifikasi otomatis dari layanan eksternal (misalnya payment gateway atau POS) ke sistem saat suatu peristiwa terjadi.

---

*Dokumen ini merupakan draft sementara dan dapat berubah seiring pembahasan lebih lanjut dengan klien.*
