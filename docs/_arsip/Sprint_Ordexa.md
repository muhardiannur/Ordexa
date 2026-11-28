# Rincian Implementasi Ordexa per Sprint

Setiap sprint berlangsung 1 minggu. Backend dan frontend dikerjakan paralel. Uji akhir dilakukan di tahap terpisah setelah Sprint 4.

## Ringkasan Sprint

| Sprint | Fokus | Hasil akhir |
| --- | --- | --- |
| Sprint 1 | Fondasi, akun, registrasi, langganan | Calon tenant bisa mendaftar, membayar langganan QRIS, login, dan mengatur ulang kata sandi |
| Sprint 2 | Setup Owner sampai siap jualan | Owner menyelesaikan onboarding: profil usaha, koneksi POS, menu (impor dari Pawoon atau manual), pemetaan menu, meja dan QR |
| Sprint 3 | Customer pesan dan bayar | Customer bisa memesan, membayar QRIS atau memilih bayar di kasir, menerima struk, dan membuka riwayat |
| Sprint 4 | Kirim ke POS, pemantauan, laporan, Super Admin | Pesanan masuk ke POS, Owner memantau pesanan dan melihat laporan, Super Admin mengelola tenant dan paket |


## Sprint 1: Fondasi, Akun, Registrasi, dan Langganan

| Halaman / Fitur | Backend | Frontend | Prioritas |
| --- | --- | --- | --- |
| Setup proyek | • Setup Laravel, .env, koneksi database<br>• Migrasi seluruh tabel beserta relasi model<br>• Queue worker dan scheduler<br>• Konfigurasi email dan penyimpanan file (logo, foto menu, QR)<br>• Seeder: paket, akun Super Admin, tenant dan data dummy | • Setup aset dan warna, huruf, jarak sesuai design.md<br>• Komponen umum: tombol, input, tabel, pagination 5 per halaman, modal, drawer, toast, badge status, empty state | Wajib |
| Layout Owner dan Super Admin | • Middleware peran untuk area Owner dan Super Admin<br>• Middleware pemisahan data per tenant | • Layout Owner: sidebar, top bar nama dan avatar, ikon lonceng, tombol Keluar di bawah sidebar<br>• Layout Super Admin: sidebar, top bar tanpa lonceng | Wajib |
| Login | • Satu form login, diarahkan sesuai peran<br>• Logout<br>• Batas percobaan login<br>• Tolak login bila tenant ditangguhkan atau nonaktif | • Form login dan pesan galat | Wajib |
| Lupa dan atur kata sandi | • Token reset dan email tautan reset<br>• Validasi token kedaluwarsa atau sudah dipakai | • Halaman lupa kata sandi<br>• Halaman atur kata sandi baru | Penting |
| Landing page | • Data paket dan harga diambil dari tabel paket | • Halaman landing, bagian paket dan harga, tombol Daftar dan Masuk | Wajib |
| Registrasi akun dan usaha | • Validasi data, email unik<br>• Simpan akun Owner dan tenant dengan status menunggu pembayaran | • Form langkah 1 dari 2 | Wajib |
| Registrasi paket dan pembayaran | • Transaksi QRIS Midtrans untuk langganan<br>• Webhook Midtrans dengan verifikasi signature<br>• Aktifkan tenant dan langganan setelah bayar sukses<br>• Email aktivasi akun<br>• Status bayar: menunggu, dibayar, gagal, kedaluwarsa | • Pilih paket (langkah 2 dari 2)<br>• Modal QRIS dengan hitung mundur dan cek status<br>• Tampilan gagal dan kedaluwarsa | Wajib |
| Langganan dan tagihan | • Data paket aktif dan masa berlaku<br>• Riwayat tagihan<br>• Perpanjang dan ganti paket memakai alur QRIS yang sama | • Halaman langganan dan modal QRIS (komponen sama dengan registrasi) | Wajib |

| Catatan | Isi |
| --- | --- |
| Prasyarat | Akun sandbox Midtrans, akun email (SMTP), dan URL publik untuk webhook saat pengembangan (misalnya ngrok). |
| Bila waktu mepet | Lupa dan atur kata sandi digeser ke Sprint 2. Landing page bisa digeser ke Sprint 3. |


## Sprint 2: Setup Owner sampai Siap Jualan

| Halaman / Fitur | Backend | Frontend | Prioritas |
| --- | --- | --- | --- |
| Onboarding | • Hitung status 5 langkah setup dengan urutan: profil usaha, koneksi POS, menu, pemetaan menu, meja dan QR<br>• Langkah pemetaan otomatis selesai bila semua menu berasal dari impor<br>• Dashboard menampilkan onboarding sampai setup selesai | • Kartu progres 5 langkah<br>• Banner progres dan banner "Langkah n selesai" di halaman tujuan, termasuk varian "Langkah 3 dan 4 selesai" | Wajib |
| Profil usaha | • Ubah nama usaha, logo, alamat, jam operasional | • Form profil usaha | Wajib |
| Pengaturan POS: koneksi | • Simpan Application ID dan Secret Key terenkripsi<br>• Autentikasi ke Pawoon<br>• Ambil outlet, tipe penjualan, dan metode bayar<br>• Status koneksi otomatis dan pesan galat<br>• Ganti kredensial dan putus koneksi | • Tab koneksi: form kredensial, pilihan outlet, tipe penjualan, metode bayar, status koneksi | Wajib |
| Manajemen menu | • Tambah, ubah, hapus item menu: nama, deskripsi, harga, foto<br>• Kategori pada item menu<br>• Tandai tersedia atau habis<br>• Opsi dan varian (ukuran, level pedas, topping)<br>• Urutan per kategori lalu nama<br>• Batas jumlah menu sesuai kuota paket | • Daftar menu dan toggle tersedia<br>• Drawer form item menu termasuk varian<br>• Empty state dengan tombol Impor dari Pawoon dan Tambah Manual | Wajib (varian Penting) |
| Impor menu dari Pawoon | • Ambil daftar produk dan kategori dari Pawoon (dipakai bersama dengan pemetaan menu)<br>• Buat menu dari produk yang dipilih: nama, kategori, harga; status tersedia; langsung terpetakan ke produk asal<br>• Kategori baru dibuat otomatis bila belum ada<br>• Tolak produk yang sudah jadi menu dan produk berharga Rp0<br>• Batasi jumlah sesuai sisa kuota menu, simpan sekaligus | • Tombol Impor dari Pawoon di header halaman menu<br>• Modal impor: memuat produk, daftar produk dengan pilihan, pencarian, filter kategori, info kuota<br>• Tombol impor nonaktif dan tautan Hubungkan POS bila POS belum terhubung<br>• Toast hasil impor | Penting |
| Pengaturan POS: pemetaan menu | • Impor produk dari Pawoon<br>• Cocokkan otomatis (kemiripan nama) dan manual<br>• Perbarui produk tanpa menghapus pemetaan lama<br>• Ringkasan jumlah terhubung, peringatan menu tanpa produk POS, penanda produk baru | • Tab pemetaan menu<br>• Pilihan yang belum disimpan bertahan antarhalaman | Wajib |
| Meja dan QR | • Tambah meja berdasarkan jumlah, nomor lanjut dari nomor tertinggi<br>• Batas kuota paket, simpan sekaligus<br>• Ubah nama (unik) dan hapus meja<br>• Kode QR unik per meja, file QR untuk diunduh dan dicetak | • Grid 12 kartu per halaman<br>• Modal tambah jumlah dengan pratinjau nomor dan info kuota<br>• Modal cetak QR | Wajib |

| Catatan | Isi |
| --- | --- |
| Prasyarat | Akun uji Pawoon (Application ID dan Secret Key). |
| Urutan kerja backend | Koneksi POS dikerjakan lebih dulu, karena impor menu dan pemetaan menu bergantung pada autentikasi Pawoon. Endpoint ambil produk dibuat sekali dan dipakai bersama oleh keduanya. |
| Kenapa POS di sprint ini | Menu yang belum dipetakan ke produk POS tidak tampil ke Customer, jadi Sprint 3 butuh menu yang sudah terpetakan. |
| Bila waktu mepet | Impor menu, varian menu, dan ringkasan pemetaan digeser (menu tetap bisa ditambah manual). Koneksi POS, menu manual, pemetaan, serta meja dan QR tidak boleh digeser. |


## Sprint 3: Customer Pesan dan Bayar

| Halaman / Fitur | Backend | Frontend | Prioritas |
| --- | --- | --- | --- |
| Menu dari QR meja | • Validasi kode meja dan tenant<br>• Cek tenant aktif, jam operasional, dan status langganan<br>• Tampilkan hanya menu tersedia yang sudah dipetakan, per kategori | • Halaman menu per kategori dan ikon riwayat<br>• Tampilan frame ponsel saat dibuka di desktop<br>• Halaman error: QR tidak valid, tenant tutup | Wajib |
| Detail item dan keranjang | • Hitung ulang harga di server | • Bottom sheet detail item, varian, dan catatan<br>• Keranjang: ubah jumlah, hapus, catatan | Wajib |
| Checkout | • Validasi format email<br>• Buat pesanan dan kode pesanan<br>• Pilihan QRIS atau bayar di kasir | • Ringkasan pesanan, input email, pilihan metode bayar | Wajib |
| Pembayaran QRIS | • Transaksi QRIS Midtrans untuk pesanan<br>• Webhook memperbarui status bayar<br>• Batas waktu bayar | • Tampilkan QR, hitung mundur, cek status otomatis | Wajib |
| Bayar di kasir | • Status "Menunggu Pembayaran Tunai"<br>• Pindah dari QRIS ke bayar di kasir | • Halaman instruksi bayar di kasir | Wajib |
| Pembayaran gagal atau kedaluwarsa | • Coba bayar lagi atau batalkan pesanan | • Halaman gagal dan kedaluwarsa | Penting |
| Status pesanan | • Endpoint status pesanan<br>• Pesanan susulan di meja yang sama | • Halaman status, tombol Tambah Pesanan dan Lihat Struk | Wajib (pesanan susulan Penting) |
| Struk digital | • Kirim email struk setelah bayar sukses<br>• Status kirim struk dan kirim ulang otomatis bila gagal<br>• Kirim ulang struk atas permintaan Customer | • Halaman struk dan detail transaksi<br>• Peringatan bila email gagal terkirim | Wajib (kirim ulang Penting) |
| Riwayat transaksi | • Riwayat per email, terbaru di atas<br>• Filter tanggal dan status<br>• Tautan akses sementara lewat email | • Daftar riwayat dan filter<br>• Halaman akses riwayat lewat email | Wajib (filter Penting) |
| Data pesanan untuk Owner | • Daftar pesanan lunas dengan tab Semua, Aktif, Gagal Terkirim, Selesai<br>• Filter meja dan status kirim ke POS<br>• Detail pesanan<br>• Riwayat pesanan dengan filter tanggal | • Dikerjakan di Sprint 4 | Wajib |

| Catatan | Isi |
| --- | --- |
| Batasan sementara | Pesanan bayar di kasir masih berhenti di "Menunggu Pembayaran Tunai" dan pesanan belum terkirim ke POS. Keduanya selesai di Sprint 4. |
| Urutan kerja frontend | Kerjakan alur utama dulu: menu, detail item, keranjang, checkout, pembayaran QRIS, status pesanan. Riwayat dan struk menyusul. |
| Bila waktu mepet | Kirim ulang struk, filter riwayat, dan pesanan susulan digeser ke Sprint 4. |


## Sprint 4: Kirim ke POS, Pemantauan, Laporan, dan Super Admin

| Halaman / Fitur | Backend | Frontend | Prioritas |
| --- | --- | --- | --- |
| Kirim pesanan ke POS | • Kirim pesanan yang sudah dibayar atau bayar tunai ke Pawoon: meja, item, jumlah, catatan<br>• Kirim data pembayaran digital ke POS<br>• Catat log pengiriman di database<br>• Kirim ulang otomatis dengan jeda bertahap, lalu status Gagal<br>• Cegah pesanan terkirim ganda | • Kolom "Terkirim ke POS" di dashboard, pesanan, detail, dan riwayat | Wajib |
| Baca data dari POS | • Polling transaksi Pawoon: konfirmasi bayar tunai, pesanan dihapus kasir, transaksi selesai | • Status di halaman Customer dan Owner ikut berubah | Penting |
| Pesanan masuk dan detail pesanan | • Kirim ulang manual untuk pesanan gagal terkirim | • Tabel pesanan dengan tab, filter, dan pembaruan otomatis<br>• Panel detail pesanan<br>• Menu titik tiga: Kirim ulang ke POS | Wajib |
| Riwayat pesanan | • Sudah dibuat di Sprint 3 | • Tabel riwayat dengan filter tanggal | Wajib |
| Panel notifikasi | • Notifikasi pesanan baru, gagal terkirim, dan masa tenggang<br>• Tandai sudah dibaca | • Panel dari ikon lonceng, suara saat pesanan baru | Penting |
| Laporan penjualan | • Ringkasan harian, mingguan, bulanan (jumlah pesanan, pendapatan)<br>• Menu terlaris per periode<br>• Ekspor CSV atau Excel | • Halaman laporan, filter periode, tombol ekspor | Wajib (terlaris dan ekspor Penting) |
| Dashboard Owner | • Data perlu tindakan, 4 KPI, 5 pesanan terbaru, 5 menu terlaris, pendapatan 7 hari, status sistem | • Halaman dashboard Owner | Wajib |
| Masa tenggang langganan | • Scheduler cek jatuh tempo dan kirim email pengingat<br>• Ubah status Aktif ke Masa Tenggang ke Nonaktif<br>• Saat nonaktif, Owner hanya bisa membuka halaman langganan dan Customer melihat halaman error | • Banner pengingat di dashboard dan halaman langganan | Penting |
| Dashboard platform (Super Admin) | • Jumlah tenant aktif, tenant baru, pendapatan langganan, jumlah pesanan per periode | • Halaman dashboard dan filter periode | Penting |
| Daftar dan detail tenant | • Daftar tenant dan status langganan<br>• Detail tenant<br>• Aktifkan, tangguhkan, nonaktifkan tenant | • Tabel tenant, halaman detail, dialog konfirmasi | Wajib |
| Paket langganan | • Buat dan ubah paket: nama, harga, batas fitur termasuk kuota meja | • Tabel paket dan drawer ubah paket | Wajib |

| Catatan | Isi |
| --- | --- |
| Urutan kerja backend | Dahulukan pengiriman ke POS dan polling, karena alur bayar di kasir baru tuntas setelah itu. |
| Bila waktu mepet | Dashboard platform, menu terlaris, ekspor laporan, suara notifikasi, dan masa tenggang digeser ke awal tahap uji akhir. |

