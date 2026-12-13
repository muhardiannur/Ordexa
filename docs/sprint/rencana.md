# Sprint

Setiap sprint berlangsung 1 minggu. Backend dan frontend dikerjakan paralel. Uji akhir dilakukan di tahap terpisah setelah Sprint 4.

Rincian langkah yang bisa dicentang ada di [checklist-backend.md](checklist-backend.md) dan [checklist-frontend.md](checklist-frontend.md).

**Definisi selesai:** sebuah fitur atau halaman baru selesai bila semua toast, banner, status, dan state gagal di tabel state file modulnya sudah jalan. Backend mengirim hasilnya (flash `toast`, data banner, nilai status), frontend menampilkannya lewat komponen. Daftar toast dan banner tidak ditulis ulang di sini; sumbernya file modul.

**Teks di layar:** microcopy disamakan dengan frame Figma; teks buatan sendiri hanya untuk state yang tidak digambar (galat validasi, tautan tidak valid, halaman error), dengan bahasa Indonesia yang jelas dan ringkas ([AGENTS.md](../../AGENTS.md) 1.4).

Kolom **Modul** menunjuk file yang berisi aturan lengkap fitur tersebut. Sebelum mengerjakan baris mana pun, cek juga [keputusan-terbuka.md](../keputusan-terbuka.md).

## Ringkasan

| Sprint | Fokus | Hasil akhir |
| --- | --- | --- |
| 1 | Fondasi, akun, registrasi, langganan | Calon tenant bisa mendaftar, membayar langganan QRIS, login, dan mengatur ulang kata sandi |
| 2 | Setup Owner sampai siap jualan | Owner menyelesaikan onboarding: profil usaha, koneksi POS, menu (impor dari Pawoon atau manual), pemetaan menu, meja dan QR |
| 3 | Customer pesan dan bayar | Customer bisa memesan, membayar QRIS atau memilih bayar di kasir, menerima struk, dan membuka riwayat |
| 4 | Kirim ke POS, pemantauan, laporan, Super Admin | Pesanan masuk ke POS, Owner memantau pesanan dan melihat laporan, Super Admin mengelola tenant dan paket |

---

## Sprint 1: Fondasi, Akun, Registrasi, dan Langganan

| Halaman / Fitur | Backend | Frontend | Prioritas | Modul |
| --- | --- | --- | --- | --- |
| Setup proyek | • Setup Laravel, .env, koneksi database<br>• Config Midtrans dan Pawoon dari .env (`.env.example` tanpa nilai rahasia)<br>• Putuskan skema yang masih TBD sebelum migrasi<br>• Migrasi seluruh tabel (termasuk notifications) beserta relasi model<br>• Konteks tenant di luar request (Job, Command, webhook)<br>• Queue worker dan scheduler<br>• Konfigurasi email dan penyimpanan file (logo, foto menu, QR)<br>• Locale `id`, zona waktu `Asia/Jakarta`, teks galat validasi bahasa Indonesia<br>• Pengamanan rahasia: `APP_KEY` dicadangkan di luar repo, `$hidden` pada kredensial POS, log bebas rahasia<br>• Seeder: paket, akun Super Admin, tenant dan data dummy | • Fondasi CSS: token warna, tipografi, jarak, radius, bayangan, motion di `resources/css/tokens/`, font self-host, 64 ikon<br>• 60 komponen dasar (action, form, feedback, navigation, data, overlay) sesuai Figma DS; komponen pola per aktor dibuat bersama halaman pertama yang memakainya<br>• Interaktivitas ringan (Alpine.js), helper format Rupiah/tanggal/jam, paginator<br>• Tema email tunggal (Markdown Mail) dan template email aktivasi dan reset | Wajib | [data-dan-status](../data-dan-status.md), [struktur-kode](../struktur-kode.md), [design](../design.md) |
| Layout Owner dan Super Admin | • Middleware peran untuk area Owner dan Super Admin<br>• Middleware pemisahan data per tenant<br>• Kerangka route per aktor dan konvensi umpan balik aksi (toast lewat flash, galat lewat FormRequest) | • Layout Owner: sidebar, top bar nama dan avatar, ikon lonceng, tombol Keluar di bawah sidebar<br>• Layout Super Admin: sidebar, top bar tanpa lonceng<br>• Semua layout menampilkan toast dari flash<br>• Dasbor responsif (drawer sidebar di bawah `lg`) dan slot banner<br>• Halaman error umum (404, 403, 419, 429, 500) | Wajib | [struktur-kode](../struktur-kode.md), [design](../design.md) |
| Login | • Satu form login, diarahkan sesuai peran<br>• Logout<br>• Batas percobaan login<br>• Tolak login bila tenant ditangguhkan atau nonaktif | • Form login dan pesan galat (kredensial salah, terlalu banyak percobaan, tenant ditangguhkan) | Wajib | [login-sandi](../modul/publik/login-sandi.md) |
| Lupa dan atur kata sandi | • Token reset dan email tautan reset<br>• Validasi token kedaluwarsa atau sudah dipakai | • Halaman lupa kata sandi (3 state)<br>• Halaman atur kata sandi baru (3 state) dan state tautan tidak valid | Penting | [login-sandi](../modul/publik/login-sandi.md) |
| Landing page | • Data paket dan harga diambil dari tabel paket | • Halaman landing, bagian paket dan harga, tombol Daftar dan Masuk | Wajib | [landing-registrasi](../modul/publik/landing-registrasi.md) |
| Registrasi akun dan usaha | • Validasi data, email unik<br>• Simpan akun Owner dan tenant dengan status menunggu pembayaran<br>• Verifikasi email dengan kode 6 angka sebelum pilih paket (ditambahkan 12 Des 2026) | • Form langkah 1 dari 2 (kosong, terisi, galat inline)<br>• Modal kode verifikasi email dan template email kodenya | Wajib | [landing-registrasi](../modul/publik/landing-registrasi.md) |
| Registrasi paket dan pembayaran | • Respons tiruan Midtrans dan `MidtransClient` (Http client, batas waktu `custom_expiry`)<br>• Order ID `{jenis}-{id}-{percobaan}`, satu baris pembayaran per percobaan<br>• Transaksi QRIS Midtrans untuk langganan; `qr_string` diubah jadi SVG<br>• Webhook Midtrans: signature, cek ulang status, cocokkan jumlah, idempoten<br>• Aktifkan tenant dan langganan setelah bayar sukses<br>• Email aktivasi akun<br>• Status bayar: menunggu, dibayar, gagal, kedaluwarsa | • Pilih paket (langkah 2 dari 2): belum pilih paket dan paket terpilih<br>• Modal QRIS (`shared/qris-modal`) dengan hitung mundur dan cek status<br>• Tampilan gagal dan kedaluwarsa<br>• Pembayaran Berhasil dengan tombol menuju dasbor | Wajib | [landing-registrasi](../modul/publik/landing-registrasi.md), [pembayaran](../modul/customer/pembayaran.md) (webhook) |
| Langganan dan tagihan | • Data paket aktif dan masa berlaku<br>• Riwayat tagihan<br>• Perpanjang dan ganti paket memakai alur QRIS yang sama<br>• Unduh bukti pembayaran per tagihan (Penting) | • Halaman langganan: kartu paket, chip status, pemakaian paket, riwayat tagihan, unduh bukti<br>• Perpanjang dan Ubah Paket lewat modal QRIS (komponen sama dengan registrasi), state berhasil | Wajib | [langganan](../modul/owner/langganan.md) |

| Catatan | Isi |
| --- | --- |
| Prasyarat | Akun sandbox Midtrans (uji bayar lewat Midtrans QRIS Simulator), akun email (SMTP), dan URL publik untuk webhook saat pengembangan (misalnya ngrok) yang diisi di Payment Notification URL dasbor Midtrans |
| Bila waktu mepet | Lupa dan atur kata sandi digeser ke Sprint 2. Landing page bisa digeser ke Sprint 3 |
| Perhatian | "Tolak login bila tenant nonaktif" bertentangan dengan aturan "langganan berakhir → akses dibatasi ke T-13". Bedakan status tenant (manual Super Admin) dan status langganan; lihat [keputusan-terbuka.md](../keputusan-terbuka.md) |

---

## Sprint 2: Setup Owner sampai Siap Jualan

| Halaman / Fitur | Backend | Frontend | Prioritas | Modul |
| --- | --- | --- | --- | --- |
| Onboarding | • Hitung status 5 langkah: profil usaha, koneksi POS, menu, pemetaan menu, meja dan QR<br>• Langkah pemetaan otomatis selesai bila semua menu berasal dari impor<br>• Dashboard menampilkan onboarding sampai setup selesai | • Kartu progres 5 langkah (enam state, 0/5 sampai selesai)<br>• Banner progres dan banner "Langkah n selesai" di halaman tujuan, termasuk varian "Langkah 3 dan 4 selesai" dan "Semua langkah setup selesai" | Wajib | [onboarding-profil](../modul/owner/onboarding-profil.md) |
| Profil usaha | • Ubah nama usaha, logo, alamat, jam operasional | • Form profil usaha: logo (PNG atau JPG maks. 1 MB), jam operasional per hari, tautan halaman menu dengan tombol salin | Wajib | [onboarding-profil](../modul/owner/onboarding-profil.md) |
| Pengaturan POS: koneksi | • Respons tiruan Pawoon (`PAWOON_FAKE`) dan `PawoonClient`: OAuth2, baca semua halaman, klasifikasi galat<br>• Simpan Application ID dan Secret Key terenkripsi<br>• Autentikasi ke Pawoon; token disimpan terenkripsi dan diperpanjang otomatis (Command `RefreshPosTokens`)<br>• Ambil outlet, tipe penjualan, dan metode bayar<br>• Status koneksi otomatis dan pesan galat<br>• Ganti kredensial; putus koneksi menghapus kredensial dan token dari database (outlet dan pemetaan tetap) | • Tab koneksi: form kredensial dan panduan, memverifikasi, pilihan outlet, tipe penjualan, metode bayar<br>• Status koneksi (Terhubung, Gagal, Nonaktif), banner koneksi berhasil dan integrasi nonaktif, dialog Putuskan Integrasi | Wajib | [pengaturan-pos](../modul/owner/pengaturan-pos.md) |
| Manajemen menu | • Tambah, ubah, hapus item menu: nama, deskripsi, harga, foto<br>• Kategori pada item menu<br>• Tandai tersedia atau habis<br>• Opsi dan varian (ukuran, level pedas, topping)<br>• Urutan per kategori lalu nama<br>• Batas jumlah menu sesuai kuota paket | • Daftar menu per kategori, pencarian, filter, toggle tersedia, hapus dengan konfirmasi<br>• Banner menu belum dipetakan<br>• Drawer form item menu termasuk varian dan modal grup opsi<br>• Empty state (POS terhubung dan belum terhubung) | Wajib (varian Penting) | [menu](../modul/owner/menu.md) |
| Impor menu dari Pawoon | • Ambil daftar produk dan kategori dari Pawoon (wajib outlet tenant, hanya produk `sellable`, semua halaman; dipakai bersama dengan pemetaan menu)<br>• Buat menu dari produk terpilih: nama, kategori, harga; status tersedia; langsung terpetakan ke produk asal<br>• Kategori baru dibuat otomatis bila belum ada<br>• Tolak produk yang sudah jadi menu dan produk berharga Rp0<br>• Batasi jumlah sesuai sisa kuota menu, simpan sekaligus | • Tombol Impor dari Pawoon di header halaman menu<br>• Modal impor: memuat produk, daftar dengan pilihan, pencarian, filter kategori, produk yang sudah jadi menu nonaktif, info kuota dan jumlah terpilih<br>• Tombol impor nonaktif dan tautan Hubungkan POS bila POS belum terhubung<br>• Toast hasil impor | Penting | [menu](../modul/owner/menu.md) |
| Pengaturan POS: pemetaan menu | • Impor produk dari Pawoon<br>• Cocokkan otomatis (kemiripan nama) dan manual<br>• Perbarui produk tanpa menghapus pemetaan lama<br>• Ringkasan jumlah terhubung, peringatan menu tanpa produk POS, penanda produk baru | • Tab pemetaan menu dengan tujuh state (belum ada produk, mengimpor, baru diimpor, hasil cocok otomatis, semua terhubung, ada yang belum terhubung, setelah diperbarui)<br>• Banner pemetaan tiga varian<br>• Pilihan yang belum disimpan bertahan antarhalaman | Wajib | [pengaturan-pos](../modul/owner/pengaturan-pos.md) |
| Meja dan QR | • Tambah meja berdasarkan jumlah, nomor lanjut dari nomor tertinggi<br>• Batas kuota paket, simpan sekaligus<br>• Ubah nama (unik) dan hapus meja<br>• Kode QR unik per meja, file QR untuk diunduh dan dicetak | • Grid 12 kartu per halaman, pencarian, empty state<br>• Modal tambah jumlah dengan pratinjau nomor dan info kuota<br>• Ubah, hapus dengan konfirmasi, unduh satu QR<br>• Modal cetak QR (pilihan layout masih KT-58) | Wajib | [meja-qr](../modul/owner/meja-qr.md) |
| Akun Saya (tambahan 7 Des 2026) | • Ubah nama dan email masuk; ganti email wajib kata sandi saat ini, email lama diberi tahu, tautan reset lama dihapus<br>• Ganti kata sandi; sesi di perangkat lain diakhiri, email pemberitahuan<br>• Batas salah kata sandi 5 kali per menit per akun | • Menu Akun Saya di sidebar bawah, di atas Keluar<br>• Kartu Data diri dan Kata sandi, isian kata sandi muncul saat email diganti, dialog konfirmasi email baru, galat inline, dua toast | Penting | [onboarding-profil](../modul/owner/onboarding-profil.md) 5 |

| Catatan | Isi |
| --- | --- |
| Prasyarat | Akun Pawoon khusus uji (Application ID dan Secret Key). Pawoon tidak punya sandbox, jadi akun ini berjalan di production. Dibutuhkan paling lambat sebelum uji alur akhir Sprint 2; sebelumnya pengembangan memakai respons tiruan (`PAWOON_FAKE=true`). Lihat KT-61 |
| Urutan kerja backend | Koneksi POS lebih dulu, karena impor menu dan pemetaan bergantung pada autentikasi Pawoon. Endpoint ambil produk dibuat sekali dan dipakai bersama |
| Kenapa POS di sprint ini | Menu yang belum dipetakan tidak tampil ke Customer, jadi Sprint 3 butuh menu yang sudah terpetakan |
| Bila waktu mepet | Impor menu, varian menu, dan ringkasan pemetaan digeser (menu tetap bisa ditambah manual). Koneksi POS, menu manual, pemetaan, serta meja dan QR tidak boleh digeser |
| Perhatian | Grup opsi sudah punya tabel `menu_option_groups` (data-dan-status 1.2). Sprint 2 butuh migrasi tambahan: dua kolom nama di `pos_integrations` (KT-88) dan `tenants.setup_selesai_pada` (KT-101); slug tenant tidak berubah saat nama usaha diubah (KT-100) |

---

## Sprint 3: Customer Pesan dan Bayar

| Halaman / Fitur | Backend | Frontend | Prioritas | Modul |
| --- | --- | --- | --- | --- |
| Menu dari QR meja | • Validasi kode meja dan tenant<br>• Cek tenant aktif, jam operasional, dan status langganan<br>• Tampilkan hanya menu tersedia yang sudah dipetakan, per kategori | • Halaman menu per kategori, item habis, ikon riwayat, banner pesanan aktif<br>• Tampilan frame ponsel saat dibuka di desktop<br>• Halaman error: QR tidak valid, tenant tutup, tenant nonaktif | Wajib | [pemesanan](../modul/customer/pemesanan.md) |
| Detail item dan keranjang | • Hitung ulang harga di server<br>• Simpan opsi terpilih per item pesanan | • Bottom sheet detail item, opsi wajib, dan catatan<br>• Keranjang: ubah jumlah, hapus, catatan, state kosong | Wajib | [pemesanan](../modul/customer/pemesanan.md) |
| Checkout | • Validasi format email<br>• Buat pesanan dan kode pesanan<br>• Pilihan QRIS atau bayar di kasir | • Ringkasan pesanan, input email (galat format), pilihan metode bayar | Wajib | [pemesanan](../modul/customer/pemesanan.md) |
| Pembayaran QRIS | • Transaksi QRIS Midtrans untuk pesanan (`MidtransClient` yang sama, order ID `PSN-…`)<br>• Webhook memperbarui status bayar (idempoten)<br>• Batas waktu bayar dikirim ke Midtrans; hitung mundur membaca waktu kedaluwarsa transaksi | • Tampilkan QR, hitung mundur, cek status otomatis, unduh QR | Wajib | [pembayaran](../modul/customer/pembayaran.md) |
| Bayar di kasir | • Status "Menunggu Pembayaran Tunai"<br>• Pindah dari QRIS ke bayar di kasir | • Halaman instruksi bayar di kasir | Wajib | [pembayaran](../modul/customer/pembayaran.md) |
| Pembayaran gagal atau kedaluwarsa | • Coba bayar lagi atau batalkan pesanan | • Halaman gagal dan kedaluwarsa<br>• Bottom sheet konfirmasi batal | Penting | [pembayaran](../modul/customer/pembayaran.md) |
| Status pesanan | • Endpoint status pesanan<br>• Pesanan susulan di meja yang sama | • Halaman status (lima state: menunggu pembayaran, menunggu tunai, diterima, selesai, dibatalkan), pembaruan otomatis, tombol Tambah Pesanan dan Lihat Struk | Wajib (susulan Penting) | [pemesanan](../modul/customer/pemesanan.md) |
| Struk digital | • Kirim email struk setelah bayar sukses<br>• Status kirim struk dan kirim ulang otomatis bila gagal<br>• Kirim ulang struk atas permintaan Customer | • Halaman struk dan detail transaksi<br>• Peringatan bila email gagal terkirim, tombol kirim ulang dan toast<br>• Template email struk | Wajib (kirim ulang Penting) | [pembayaran](../modul/customer/pembayaran.md), [pemesanan](../modul/customer/pemesanan.md) |
| Riwayat transaksi | • Riwayat per email, terbaru di atas<br>• Filter tanggal dan status<br>• Tautan akses sementara lewat email | • Daftar riwayat (state kosong) dan filter<br>• Halaman akses riwayat lewat email (tiga state)<br>• Template email tautan akses | Wajib (filter Penting) | [pemesanan](../modul/customer/pemesanan.md) |
| Data pesanan untuk Owner | • Daftar pesanan lunas dengan tab Semua, Aktif, Gagal Terkirim, Selesai<br>• Filter meja dan status kirim ke POS<br>• Detail pesanan<br>• Riwayat pesanan dengan filter tanggal | • Dikerjakan di Sprint 4 | Wajib | [pesanan](../modul/owner/pesanan.md) |

| Catatan | Isi |
| --- | --- |
| Batasan sementara | Pesanan bayar di kasir masih berhenti di "Menunggu Pembayaran Tunai" dan pesanan belum terkirim ke POS. Keduanya selesai di Sprint 4 |
| Urutan kerja frontend | Alur utama dulu: menu, detail item, keranjang, checkout, pembayaran QRIS, status pesanan. Riwayat dan struk menyusul |
| Bila waktu mepet | Kirim ulang struk, filter riwayat, dan pesanan susulan digeser ke Sprint 4 |
| Perhatian | Batas waktu bayar QRIS masih TBD (KT-31, usulan 10 menit). Skema penyimpanan opsi terpilih per item pesanan diputuskan di langkah 1.1 checklist backend |

---

## Sprint 4: Kirim ke POS, Pemantauan, Laporan, dan Super Admin

| Halaman / Fitur | Backend | Frontend | Prioritas | Modul |
| --- | --- | --- | --- | --- |
| Kirim pesanan ke POS | • Kirim pesanan yang sudah dibayar atau bayar tunai ke Pawoon: meja, item, jumlah, catatan; `receipt_code` = kode pesanan, simpan id pesanan POS<br>• Kirim data pembayaran digital ke POS<br>• Catat log pengiriman di database per jenis aksi<br>• Kirim ulang otomatis dengan jeda bertahap dari config, lalu status Gagal<br>• Cegah pesanan terkirim ganda | • Kolom "Terkirim ke POS" di dashboard, pesanan, detail, dan riwayat | Wajib | [sinkron-pos](../modul/sistem/sinkron-pos.md) |
| Baca data dari POS | • Command terjadwal `PollPosTransactions` men-dispatch Job per tenant; baca transaksi Pawoon per jendela waktu dan cocokkan dengan id pesanan POS<br>• Konfirmasi bayar tunai (lewat data pembayaran), pesanan dihapus kasir, transaksi selesai | • Status di halaman Customer dan Owner ikut berubah | Penting | [sinkron-pos](../modul/sistem/sinkron-pos.md) |
| Pesanan masuk dan detail | • Kirim ulang manual untuk pesanan gagal terkirim | • Tabel pesanan dengan tab, filter, pembaruan otomatis, banner gagal terkirim, empty state<br>• Panel detail pesanan dengan timeline status<br>• Menu titik tiga: Kirim ulang ke POS | Wajib | [pesanan](../modul/owner/pesanan.md) |
| Riwayat pesanan | • Sudah dibuat di Sprint 3 | • Tabel riwayat dengan filter tanggal, ekspor CSV, state kosong | Wajib | [pesanan](../modul/owner/pesanan.md) |
| Panel notifikasi | • Notifikasi pesanan baru, gagal terkirim, dan masa tenggang<br>• Tandai sudah dibaca | • Panel dari ikon lonceng (ada dan belum ada notifikasi), titik belum dibaca, suara saat pesanan baru | Penting | [pesanan](../modul/owner/pesanan.md) |
| Laporan penjualan | • Ringkasan harian, mingguan, bulanan (jumlah pesanan, pendapatan)<br>• Menu terlaris per periode<br>• Ekspor CSV atau Excel | • Halaman laporan: periode, KPI, grafik, menu terlaris, penjualan per kategori, dropdown ekspor, state kosong | Wajib (terlaris dan ekspor Penting) | [ringkasan-laporan](../modul/owner/ringkasan-laporan.md) |
| Dashboard Owner | • Data perlu tindakan, 4 KPI, 5 pesanan terbaru, 5 menu terlaris, pendapatan 7 hari, status sistem | • Halaman dashboard Owner (ada data, belum ada pesanan, setup belum selesai) | Wajib | [ringkasan-laporan](../modul/owner/ringkasan-laporan.md) |
| Masa tenggang langganan | • Scheduler cek jatuh tempo dan kirim email pengingat<br>• Ubah status Aktif ke Masa Tenggang ke Berakhir<br>• Saat berakhir, Owner hanya bisa membuka halaman langganan dan Customer melihat halaman error | • Pengingat di dashboard (blok Perlu tindakan)<br>• State masa tenggang dan berakhir di halaman langganan (chip dan banner)<br>• Template email pengingat | Penting | [langganan](../modul/owner/langganan.md) |
| Dashboard platform (Super Admin) | • Jumlah tenant aktif, tenant baru, pendapatan langganan, jumlah pesanan per periode | • Halaman dashboard: KPI, grafik, daftar tenant, pendaftaran terbaru, filter periode, state kosong | Penting | [tenant](../modul/super-admin/tenant.md) |
| Daftar dan detail tenant | • Daftar tenant dan status langganan<br>• Detail tenant<br>• Aktifkan, tangguhkan, nonaktifkan tenant | • Tabel tenant (tab, pencarian, filter paket, menu aksi), halaman detail, dialog konfirmasi dengan alasan, toast | Wajib | [tenant](../modul/super-admin/tenant.md) |
| Paket langganan | • Buat dan ubah paket: nama, harga, batas fitur termasuk kuota meja<br>• Nonaktifkan dan aktifkan kembali paket; paket nonaktif disaring dari landing, registrasi, dan Ubah Paket | • Tabel paket, drawer buat dan ubah paket, state kosong | Wajib | [paket](../modul/super-admin/paket.md) |

| Catatan | Isi |
| --- | --- |
| Prasyarat | Akun Pawoon khusus uji dari Sprint 2. Pesanan uji masuk ke kasir akun itu (production), bukan ke tenant sungguhan |
| Urutan kerja backend | Dahulukan pengiriman ke POS dan polling, karena alur bayar di kasir baru tuntas setelah itu |
| Bila waktu mepet | Dashboard platform, menu terlaris, ekspor laporan, suara notifikasi, dan masa tenggang digeser ke awal tahap uji akhir |
| Perhatian | Notifikasi "Menu belum punya produk POS" (T-15) dipakai karena digambar di Figma panel notifikasi. Pesanan tunai Gagal terkirim tampil sebagai pengecualian di tab Gagal Terkirim (KT-105); jendela polling mulai dari pesanan tertua yang masih menunggu (KT-106). Jeda dan batas retry ke POS masih TBD (KT-42, usulan 1, 5, 15 menit, batas 1 jam). Interval polling (KT-44), cara tahu kasir mengonfirmasi atau menghapus pesanan (KT-43), dan nilai `order_accepted_type` (KT-49) diverifikasi dengan akun Pawoon khusus uji |

---

## Setelah Sprint 4 (opsional, bila waktu longgar)

| Pekerjaan | Rujukan | Catatan |
| --- | --- | --- |
| Ketersediaan menu otomatis dari stok Pawoon | [KT-117](../keputusan-terbuka.md), [produk](../produk.md) fase lanjutan | Dahului satu panggilan uji ke akun Pawoon untuk memastikan data stok terisi. Tidak boleh menggeser uji akhir. Perkiraan sekitar 8 pekerjaan |
