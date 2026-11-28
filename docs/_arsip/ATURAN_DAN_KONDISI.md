# ATURAN DAN KONDISI TIAP STATE (Dokumen Handoff)

## Platform Ordexa: Super Admin, Owner / Admin Tenant, dan Customer

| | |
| --- | --- |
| **Versi Dokumen** | 1.3 |
| **Tanggal** | 22 November 2026 |
| **Disusun oleh** | Muhammad (Pengembang) |
| **Tujuan** | Menjelaskan aturan bisnis dan kondisi tiap state di semua halaman, supaya orang lain yang menerima handoff (developer, desainer, penguji) tahu apa yang seharusnya tampil dan terjadi pada setiap kondisi, tanpa harus menebak dari wireframe. |
| **Sumber** | `PRD_VER_7.md` (v0.7), `ARSITEKTUR_HALAMAN.md`, `design.md` (v1.16.0), dan file Figma "Ordexa" (halaman Super Admin, Admin Tenant/Owner, Customer). |
| **Dokumen terkait** | `PRD_VER_7.md` (kebutuhan dan alur), `ARSITEKTUR_HALAMAN.md` (kode halaman, rute, alur), `design.md` (design system), `STRUKTUR_PROJECT_LARAVEL.md` (struktur kode). |

---

# 0. Cara Membaca Dokumen Ini

## 0.1 Penanda status keputusan

Setiap aturan diberi penanda bila statusnya belum final, supaya pembaca tahu mana yang sudah pasti.

| Penanda | Arti |
| --- | --- |
| *(tanpa penanda)* | Sudah diputuskan dan tercantum di PRD, ARSITEKTUR, atau design.md. |
| **[Usulan]** | Aturan yang disimpulkan dari alur yang sudah ada dan dipakai di wireframe, tetapi belum tertulis di PRD. Perlu dikonfirmasi saat implementasi. |
| **[TBD]** | Belum diputuskan. Wireframe tidak mencakupnya atau hanya menampilkan contoh. |

## 0.2 Cara membaca tabel state

Tiap halaman punya tabel state dengan kolom berikut.

| Kolom | Isi |
| --- | --- |
| **State** | Nama kondisi halaman. |
| **Frame Figma** | Nama frame persis di Figma, untuk mencocokkan dengan wireframe. Nama frame memakai kode halaman (misalnya `T-02`), sedangkan nama section tidak. |
| **Kapan tampil** | Syarat sehingga state itu muncul. |
| **Yang tampil** | Isi halaman pada kondisi itu. |
| **Aksi dan tujuan** | Aksi yang tersedia dan ke state atau halaman mana aksi itu mengarah. |

## 0.3 Kode halaman

| Awalan | Arti | Contoh |
| --- | --- | --- |
| **P-** | Halaman publik dan bersama (landing, registrasi, login, onboarding) | P-04 Login |
| **S-** | Super Admin | S-02 Daftar Tenant |
| **T-** | Owner / Admin Tenant (tenant) | T-05 Menu |
| **C-** | Customer (mobile) | C-07 Status Pesanan |

Daftar lengkap halaman, rute, dan referensi kebutuhan ada di `ARSITEKTUR_HALAMAN.md` Bab 2.

---

# 1. Aturan Lintas Peran

## 1.1 Peran dan hak akses

| Peran | Siapa | Bisa | Tidak bisa |
| --- | --- | --- | --- |
| **Super Admin** | Pengelola platform | Melihat ringkasan penggunaan, melihat daftar dan detail tenant, menangguhkan, menonaktifkan, dan mengaktifkan kembali tenant, membuat dan mengubah paket langganan. | Melihat status integrasi POS tenant (urusan Owner). Melihat Application ID atau Secret Key POS tenant. Mengubah menu, pesanan, atau pengaturan POS tenant. Mengganti atau memperpanjang paket milik tenant. Punya panel notifikasi. |
| **Owner / Admin Tenant** | Pemilik usaha | Mengelola profil usaha, menu, meja dan QR, koneksi dan pemetaan POS, melihat dan memantau pesanan, laporan, serta langganan. Mengirim ulang pesanan yang gagal terkirim ke POS. | Mengubah status pesanan. Membatalkan pesanan. Menandai pesanan dibayar. Mengonfirmasi pembayaran tunai. Mengakses data tenant lain. |
| **Customer** | Pelanggan di meja | Memindai QR, memesan, membayar (QRIS atau tunai di kasir), memantau status, melihat struk dan riwayat. | Membuat akun atau login. Membayar dengan metode selain QRIS dan tunai di kasir. Membatalkan pesanan yang sudah dibayar. |
| **Kasir (di luar platform)** | Staf yang memakai POS Pawoon | Menerima pembayaran tunai, menghapus pesanan yang belum dibayar, mencetak struk untuk dapur (semua di POS Pawoon). | Tidak punya akun atau layar di Ordexa. |

## 1.2 Prinsip produk yang memengaruhi banyak layar

1. **Ordexa tidak menggantikan POS.** POS Pawoon tetap sistem utama untuk kasir dan pencetakan struk. Ordexa meneruskan pesanan ke POS dan memantaunya.
2. **Dapur bekerja dari struk cetak POS**, bukan dari layar Ordexa. Tidak ada layar kasir atau dapur di Ordexa.
3. **Tab Pesanan Owner murni pemantauan.** Hanya dua aksi: **Lihat detail** dan **Kirim ulang ke POS** (khusus baris Gagal Terkirim).
4. **Pembatalan hanya oleh kasir**, dengan menghapus pesanan di POS sebelum pembayaran. Owner tidak membatalkan pesanan. Pesanan yang dihapus kasir tidak tampil di rekap Owner (T-02, T-10). Tidak ada tab Dibatalkan di sisi Owner.
5. **Pesanan QRIS yang sudah dibayar tidak dapat dibatalkan dari platform.** Penanganan pengembalian dana mengikuti kebijakan tenant **[TBD]**.
6. **Semua pesanan yang tampil di Owner sudah lunas.** QRIS yang berhasil, atau tunai yang sudah dikonfirmasi kasir di POS. Karena itu tidak ada kolom Pembayaran maupun status "menunggu" di tab Pesanan.
7. **Pembayaran Customer hanya QRIS dan Bayar di Kasir.** Pembayaran langganan tenant juga hanya QRIS (Midtrans), tanpa Virtual Account. Perpanjangan langganan manual, tanpa auto-debit.
8. **Customer tidak punya akun.** Identitasnya adalah nomor meja, kode pesanan, dan email yang diisi saat checkout (wajib).
9. **Satu tenant satu usaha (bukan multi-outlet).** Data antartenant terpisah penuh.
10. **Kredensial POS (Application ID dan Secret Key) disimpan terenkripsi** dan tidak pernah ditampilkan utuh setelah disimpan, termasuk ke Super Admin.

## 1.3 Aturan umum tampilan state

1. Setiap halaman yang menampilkan data punya state **sukses (ada data)** dan **kosong (belum ada data)**. Form yang bisa diisi punya state **form kosong** selain state terisi.
2. Wireframe tidak mencakup state gagal untuk sisi Super Admin. Pengecualian yang sengaja dibuat: **Gagal Terkirim** (sinkronisasi POS), **pembayaran gagal atau kedaluwarsa** (C-08), dan **halaman error Customer** (C-10).
3. **Toast** muncul setelah aksi yang berhasil (tambah, ubah, hapus, simpan, unduh, kirim ulang), mengikuti status (sukses hijau, gagal merah, peringatan kuning, info biru). Toast hilang sendiri setelah beberapa detik dan tidak memblokir halaman. Di Figma toast dibuat sebagai frame overlay terpisah berawalan "Toast ·".
4. **Aksi yang merusak atau tidak bisa diurungkan** (hapus menu, hapus meja, putuskan integrasi, tangguhkan, nonaktifkan, batalkan pesanan Customer) selalu lewat **dialog atau sheet konfirmasi**.
5. **Setiap aksi async** (simpan, impor, hubungkan, bayar) menampilkan state loading pada tombol atau halaman.
6. **Status tidak boleh hanya dibedakan warna.** Selalu ada label teks.
7. **Frame bantu animasi** di Figma (nama berakhiran "· bantu buka" atau "· bantu tutup") dipakai untuk transisi panel, drawer, dan bottom sheet di prototype. Jangan dihapus.
8. Ukuran frame: Owner dan Super Admin 1440x960, Customer 390x844 (menu panjang boleh lebih tinggi), landing page, T-01 Ringkasan, dan S-01 Ringkasan Penggunaan boleh setinggi isinya.
9. **Tabel dan daftar panjang di dasbor Owner dan Super Admin memakai pagination, maksimal 5 data per halaman** (aturan lengkap di 1.5).

## 1.4 Tampilan kosong dan onboarding

- Owner yang baru mendaftar melihat **P-06 Setup Awal** di rute `/dashboard`, bukan T-01. Setelah lima langkah setup selesai, rute yang sama menampilkan T-01.
- Selama setup belum selesai, T-01 versi "setup belum selesai" menampilkan **kartu progres** dengan tombol Lanjutkan ke langkah berikutnya.
- Pada halaman tujuan langkah setup, ada **banner progres** ("Langkah n dari 5 · nama langkah" dengan tautan "← Kembali ke panduan awal") dan setelah langkah selesai muncul **banner "Langkah n selesai"** dengan tombol lanjut ke langkah berikutnya. Kapan keduanya tampil: lihat 5.3 (Banner di halaman tujuan).

## 1.5 Tabel dan pagination (Owner dan Super Admin)

Berlaku untuk **dasbor Owner dan Super Admin**. Tidak berlaku untuk sisi Customer (mobile).

**Aturan umum**

1. **Satu halaman menampilkan maksimal 5 data.** Bila jumlah data lebih dari 5, tampil pagination di bawah tabel. Bila 5 data atau kurang, pagination disembunyikan.
2. **Bentuk pagination:** di kiri teks "Menampilkan 1–5 dari N <jenis data>" (misalnya "Menampilkan 1–5 dari 213 pesanan"), di kanan tombol Sebelumnya, nomor halaman, dan Berikutnya. Halaman aktif diberi penanda. Bila halaman banyak, nomor di tengah diringkas dengan elipsis. Sebelumnya nonaktif di halaman pertama, Berikutnya nonaktif di halaman terakhir.
3. **Urutan kerja:** pencarian, filter, dan tab diterapkan lebih dulu pada seluruh data, baru hasilnya dipaginasi. Mengubah pencarian, filter, tab, atau periode **mengembalikan ke halaman 1**.
4. Angka total (jumlah pada tab, teks "dari N", ringkasan) selalu menghitung **seluruh data**, bukan hanya yang tampil di halaman itu.
5. Bila item terakhir pada suatu halaman dihapus, tampilan pindah ke halaman sebelumnya.
6. Daftar yang diperbarui otomatis (pesanan masuk) **tidak berpindah halaman sendiri**. Pengguna yang sedang di halaman 2 atau lebih tetap di halamannya; data baru masuk ke halaman 1 **[Usulan]**.
7. **Ringkasan di dasbor (T-01, S-01) bukan tabel penuh.** Daftar seperti Pesanan aktif, Menu terlaris, Pendaftaran terbaru, dan Daftar tenant (S-01) menampilkan **maksimal 5 item** (di S-01: maksimal 4, mengikuti ruang kartu) dengan tautan "Lihat semua", tanpa pagination.

**Halaman yang memakai pagination**

| Halaman | Yang dipaginasi | Catatan khusus |
| --- | --- | --- |
| S-02 Daftar Tenant | Baris tenant | Tab Semua, Aktif, Ditangguhkan, Nonaktif dan pencarian difilter dulu, lalu dipaginasi |
| S-04 Paket Langganan | Daftar paket | Biasanya sedikit; pagination tampil hanya bila paket lebih dari 5 |
| T-02 Pesanan Masuk | Baris pesanan | Jumlah pada tab (Semua, Aktif, Gagal Terkirim, Selesai) mengikuti total. Pindah tab kembali ke halaman 1 |
| T-10 Riwayat Pesanan | Baris pesanan | Ekspor CSV mengekspor **seluruh hasil filter**, bukan hanya halaman yang tampil |
| T-05 Manajemen Menu | Item menu | Daftar tetap berurutan kategori lalu nama. Judul kategori (misalnya "Kopi · 4 menu") tampil lagi di tiap halaman untuk item yang ada di halaman itu **[Usulan]**. Jumlah "menu" dan "habis" di ringkasan mengikuti total |
| Modal Impor Menu dari Pawoon (T-05) | Tidak dipaginasi | Daftar produk Pawoon di dalam modal **digulir**, karena Owner perlu memilih banyak produk sekaligus. Pencarian dan filter kategori dipakai untuk mempersempit. Pilihan tetap tersimpan saat mencari atau memfilter **[Usulan]** |
| T-07 Meja & QR | Kartu meja | **Pengecualian: 12 kartu per halaman** (grid 4 kolom x 3 baris), bukan 5. T-08 (Cetak QR) mencetak semua meja, tidak dipaginasi |
| T-14 Pemetaan Menu | Baris produk Pawoon | Produk Tidak dihubungkan tetap di urutan atas. **Pilihan dropdown yang belum disimpan tetap tersimpan saat pindah halaman.** **Cocokkan Otomatis** berlaku ke **semua halaman**, dan **Simpan Pemetaan** menyimpan semua perubahan dari semua halaman. Ringkasan "x dari y menu Ordexa terhubung" menghitung total |
| T-13 Langganan & Tagihan | Riwayat tagihan | Kartu paket dan pemakaian paket tidak dipaginasi |
| T-09 Laporan Penjualan | Tidak dipaginasi | Tabel Menu terlaris dan Penjualan per kategori adalah ringkasan **maksimal 5 baris** **[Usulan]** |
| T-15 Notifikasi (panel) | **[TBD]** | Panel adalah popover, bukan tabel. Belum diputuskan apakah dibatasi 5 terbaru dengan "Lihat semua" |

**Cara pagination ditampilkan di wireframe Figma**

- Semua tabel yang lebih dari 5 data menampilkan **5 baris pertama** dan komponen `Pagination` di bawah tabel (teks "Menampilkan 1–5 dari N ...", Sebelumnya, nomor halaman, Berikutnya). Tombol di halaman pertama atau terakhir ditampilkan redup.
- Frame state sesudah aksi menampilkan **halaman tempat data yang berubah berada**. Contoh: setelah tambah 3 meja, T-07 menampilkan halaman 1 (Meja 01 sampai 12, "Menampilkan 1–12 dari 15 meja"); Meja 13 sampai 15 ada di halaman 2; setelah Warung Bu Tini ditangguhkan, S-02 menampilkan halaman 2.
- Frame tambahan akibat aturan ini: `S-02 · Daftar Tenant (halaman 2)` (jalur ke menu aksi Warung Bu Tini) dan `T-07 · Meja & QR (halaman 2)` (Meja 13 sampai 15, terbuka dari frame "setelah tambah"). Tombol nomor halaman dan Berikutnya di frame ini sudah terhubung di prototype.
- Halaman lain pada T-05, T-10, dan T-14 tidak dibuat sebagai frame terpisah; pagination di sana hanya ilustrasi.
- T-02 (total 5 pesanan), T-13 (riwayat tagihan 3 sampai 4 baris), dan S-04 tidak menampilkan pagination karena datanya tidak lebih dari 5.

## 1.6 Daftar banner

Banner adalah pesan lebar penuh satu baris di bawah page header dan di atas tab, toolbar, atau konten. Tabel ini memuat **semua jenis banner** beserta kapan muncul dan hilang. Banner yang tidak tercantum di sini tidak ada di wireframe.

| ID | Banner | Halaman | Tingkat | Teks (contoh) | Muncul bila | Hilang bila | Aksi |
| --- | --- | --- | --- | --- | --- | --- | --- |
| B-01 | Progres setup | T-12, T-04, T-05/T-06, T-14, T-07 | Netral | "Langkah n dari 5 · nama langkah" | Lihat 5.3 | Langkah selesai (diganti B-02), setup selesai, atau Owner pindah halaman | ← Kembali ke panduan awal: P-06 |
| B-02 | Langkah setup selesai | Sama dengan B-01 | Sukses | "✓ Langkah n selesai · Berikutnya: nama langkah n+1". Varian impor menu: "✓ Langkah 3 dan 4 selesai · Berikutnya: Atur meja dan unduh kode QR" | Lihat 5.3 | Owner pindah halaman | Lanjut ke langkah n+1. Kembali ke panduan awal. Langkah 5: Buka Ringkasan |
| B-03 | Gagal terkirim | T-02 | Error | "n pesanan gagal terkirim ke POS setelah beberapa kali percobaan otomatis. Kirim ulang atau input manual di kasir." | Ada minimal satu pesanan berstatus Gagal (2.3) | Otomatis hilang saat tidak ada lagi pesanan Gagal (misalnya setelah Kirim ulang berhasil). Tidak bisa ditutup | Lihat pesanan: T-02 filter Gagal Terkirim |
| B-04 | Menu belum dipetakan | T-05 | Peringatan | "n menu belum dipetakan ke produk POS. Menu ini belum tampil ke pelanggan sampai dipetakan." | Ada minimal satu menu Ordexa tanpa produk POS | Otomatis hilang saat semua menu terpetakan. Tidak bisa ditutup | Petakan di Pengaturan POS: T-14 |
| B-05 | Pemetaan | T-14 | Peringatan atau info (lihat di bawah) | Lihat di bawah | Lihat di bawah | Lihat di bawah | Sesuai varian |
| B-06 | Koneksi berhasil | T-04 | Sukses | Bila belum ada menu: "Pawoon terhubung ke outlet nama outlet. Lanjutkan dengan mengimpor produk Pawoon sebagai menu." Bila sudah ada menu yang belum terhubung: "... Lanjutkan dengan memetakan menu ke produk Pawoon." | Setelah Simpan dan Mulai Sinkron berhasil (state baru terhubung) | Saat Owner pindah tab atau memuat ulang halaman | Impor Menu: T-05 (modal impor). Atau Petakan Menu: T-14 |
| B-07 | Integrasi nonaktif | T-04 | Peringatan | "Integrasi dinonaktifkan. Pesanan baru tidak dikirim ke POS sampai dihubungkan lagi." | Integrasi berstatus Nonaktif | Otomatis hilang setelah dihubungkan lagi. Tidak bisa ditutup | Hubungkan Lagi |
| B-08 | Tagihan belum dibayar | T-13 | Peringatan | Teks belum final **[TBD]** | Langganan berstatus Masa Tenggang | Otomatis hilang setelah pembayaran berhasil | Perpanjang Sekarang |
| B-09 | Pesanan aktif | C-01 (Customer) | Info | "Pesanan aktif · ODX-0427 · Pesanan Diterima" | Customer punya pesanan yang dibuat dari perangkat atau sesi yang sama di tenant itu dengan status Menunggu Pembayaran, Menunggu Pembayaran Tunai, atau Pesanan Diterima. Bila lebih dari satu, tampil yang terbaru | Pesanan menjadi Selesai atau Dibatalkan | Lihat status: C-07 |

Varian B-05 (T-14):

| Varian | Teks (contoh) | Muncul bila | Hilang bila |
| --- | --- | --- | --- |
| Belum punya produk POS (peringatan) | "12 menu Ordexa belum punya produk POS. Menu ini belum tampil ke pelanggan sampai dipetakan." Bila hanya beberapa, sebut nama menunya | Ada menu Ordexa tanpa produk POS (termasuk setelah impor pertama) | Semua menu terhubung dan tersimpan |
| Hasil cocok otomatis (info) | "12 menu Ordexa dicocokkan otomatis berdasarkan kemiripan nama. Periksa kembali, lalu simpan pemetaan." | Setelah Cocokkan Otomatis, belum disimpan | Setelah Simpan Pemetaan |
| Produk baru (info) | "2 produk baru ditemukan di Pawoon: nama produk. Hubungkan ke menu Ordexa jika ingin dijual lewat Ordexa." | Setelah Perbarui Produk dari POS dan ada produk baru | Produk baru sudah dihubungkan atau Owner pindah halaman |

Aturan umum banner:
1. **Banner error dan peringatan tidak bisa ditutup.** Banner hilang sendiri begitu kondisinya terselesaikan. Banner info dan sukses hilang saat Owner pindah halaman. Wireframe tidak punya tombol tutup.
2. **Isi dihitung dari data**, bukan teks tetap: angka n dan nama menu atau outlet mengikuti kondisi saat itu.
3. **Bila lebih dari satu banner di halaman yang sama**, urutan dari atas: banner setup (B-01 atau B-02), error, peringatan, lalu info. Tampil maksimal dua banner sekaligus. Bila ada lebih banyak kondisi, ringkasnya ada di blok Perlu tindakan T-01.
4. Banner tidak menggantikan blok **Perlu tindakan** di T-01. Kondisi yang sama (gagal terkirim, menu belum dipetakan, POS belum terhubung, Masa Tenggang) tampil di T-01 sebagai baris, bukan banner.
5. Banner tidak dipakai untuk pesan sesaat. Itu tugas **toast** (1.3 poin 3).

---

# 2. Kamus Status

Setiap nilai status di bawah dipakai konsisten di semua layar. Label di kolom "Label UI" dipakai persis seperti tertulis.

## 2.1 Status pesanan

| Label UI | Arti | Terjadi saat | Tampil di |
| --- | --- | --- | --- |
| Menunggu Pembayaran | Pesanan QRIS dibuat, belum dibayar | Customer menekan Bayar di C-04 dengan QRIS | C-05, C-07, C-11 |
| Menunggu Pembayaran Tunai | Pesanan tunai dibuat, menunggu kasir menerima uang | Customer memilih Bayar di Kasir | C-06, C-07, C-11 |
| Pesanan Diterima | Pembayaran sudah tercatat | Webhook Midtrans sukses (QRIS), atau kasir mengonfirmasi bayar di POS (tunai) | C-07, C-09, C-11, T-02 dan T-10 (kolom Status), T-03 |
| Selesai | Pesanan selesai | Ditandai saat kasir menutup transaksi di POS (polling `GET /transactions`) | C-07, C-11, T-02 (kolom Status dan tab Selesai), T-10 (kolom Status) |
| Dibatalkan | Pesanan batal | QRIS: Customer membatalkan di C-08 atau batas waktu habis. Tunai: kasir menghapus pesanan di POS | C-07, C-11. **Tidak tampil di Owner** |

Alur status: Menunggu Pembayaran atau Menunggu Pembayaran Tunai, lalu Pesanan Diterima, Selesai. Platform tidak punya status dapur (Diproses, Siap Disajikan): dapur bekerja dari struk cetak POS di luar sistem. Dari Menunggu Pembayaran bisa pindah ke Menunggu Pembayaran Tunai (Customer memilih Bayar di Kasir). Dari kedua status menunggu bisa ke Dibatalkan. Diagram lengkap ada di `ARSITEKTUR_HALAMAN.md` 6.1.

## 2.2 Status pembayaran pesanan Customer

| Label UI | Arti | Tampil di |
| --- | --- | --- |
| Menunggu | Belum dibayar | C-05, C-07 |
| Dibayar atau Lunas | Pembayaran diterima (webhook Midtrans, atau kasir untuk tunai) | C-07, C-09, T-03 |
| Gagal | Pembayaran gagal | C-08 |
| Kedaluwarsa | Waktu bayar habis | C-08 |

## 2.3 Status sinkron ke POS (kolom UI: "Terkirim ke POS")

| Label UI | Arti | Tampil di |
| --- | --- | --- |
| Mengirim… | Keadaan sementara: pesanan sedang dikirim atau sedang dicoba ulang otomatis. Bukan status tetap | T-02, T-03, T-10 |
| Berhasil | POS menerima pesanan (ada referensi pesanan POS) | T-02, T-03, T-10 |
| Gagal | Pengiriman gagal setelah semua percobaan ulang otomatis habis (batas waktu tercapai) | T-01 (banner), T-02, T-03, T-15 |

Nilai tetap hanya dua: **Berhasil** dan **Gagal**. Tampilan di tabel T-02 dan T-10: **teks biasa tanpa badge**, karena badge dipakai untuk kolom **Status** pesanan di sebelahnya. **Berhasil** berupa teks muted, **Gagal** teks tebal (hi-fi: warna error), tanpa ikon. **Mengirim…** berwarna info dan hanya tampil sesaat. Daftar Pesanan terbaru di T-01 tetap memakai badge dengan teks lengkap ("Terkirim ke POS" atau "Gagal terkirim"), karena tanpa header kolom dan tanpa kolom Status.

## 2.4 Status langganan tenant

| Label UI | Arti | Akibat bagi Owner | Akibat bagi Customer |
| --- | --- | --- | --- |
| Aktif | Langganan berlaku | Akses penuh | Menu normal |
| Masa Tenggang | Jatuh tempo terlewati, belum diperpanjang (durasi **[TBD]**) | Akses dasbor tetap penuh, ada banner pengingat di T-01, T-13, dan notifikasi di T-15 | Menu normal |
| Berakhir / Nonaktif | Masa tenggang habis tanpa pembayaran | Akses dasbor dibatasi hanya ke T-13 sampai bayar | C-10 varian "tenant tutup" |

Transisi: pembayaran sukses menjadi Aktif. Aktif menjadi Masa Tenggang saat jatuh tempo terlewati. Masa Tenggang kembali Aktif bila dibayar, atau menjadi Berakhir bila tenggang habis. Berakhir kembali Aktif bila dibayar.

## 2.5 Status tenant (diatur Super Admin)

| Label UI | Arti | Akibat |
| --- | --- | --- |
| Aktif | Tenant berjalan normal | Normal |
| Ditangguhkan | Dihentikan sementara oleh Super Admin | Customer melihat C-10 varian tenant tutup. Perilaku dasbor Owner **[TBD]** |
| Nonaktif | Dinonaktifkan oleh Super Admin | Customer melihat C-10 varian tenant tutup. Perilaku dasbor Owner **[TBD]** |

Status tenant berbeda dengan status langganan. Status langganan berubah otomatis mengikuti pembayaran, sedangkan status tenant diubah manual oleh Super Admin.

## 2.6 Status koneksi POS

| Label UI | Arti | Tampil di |
| --- | --- | --- |
| Terhubung | Autentikasi ke Pawoon berhasil (terdeteksi otomatis) | T-01, T-04 |
| Gagal | Autentikasi gagal (kredensial tidak valid, jaringan) | T-01, T-04 |
| Belum terhubung | Belum pernah mengisi kredensial | T-04 |
| Nonaktif | Integrasi diputus oleh Owner | T-04 |

Tidak ada tombol "Uji Koneksi". Status diperoleh otomatis dari hasil autentikasi saat kredensial disimpan.

## 2.7 Status pemetaan menu ke produk POS (T-14)

| Label UI | Arti | Peringatan? |
| --- | --- | --- |
| Terhubung | Produk POS ini sudah dipasangkan dengan satu item menu Ordexa | Tidak |
| Tidak dihubungkan | Produk POS ini belum dipasangkan dengan menu Ordexa mana pun | **Tidak.** Wajar, karena tidak semua produk kasir dijual lewat Ordexa |
| Belum dipetakan (badge di T-05) | Item menu Ordexa belum punya produk POS | **Ya.** Menu ini belum tampil di menu Customer (C-01) sampai dipetakan |

Peringatan hanya berlaku untuk **menu Ordexa tanpa produk POS**, bukan untuk produk POS tanpa menu. Aturan lengkap ada di 5.7.

## 2.8 Status lain

| Jenis | Nilai | Tampil di |
| --- | --- | --- |
| Pembayaran langganan tenant | Menunggu, Dibayar, Gagal, Kedaluwarsa | P-03, T-13 |
| Struk digital | Menunggu, Terkirim, Gagal | C-09 (alert bila gagal), email |
| Ketersediaan menu | Tersedia, Habis | T-05 (toggle), C-01 (baris diredupkan, badge Habis, tidak bisa dipesan) |
| Paket langganan | Data paket: nama, harga, durasi, batas fitur | S-04, P-03, T-13 |
---

# 3. Bagian Bersama: Login dan Akun (Owner dan Super Admin)

Satu form login dipakai bersama oleh Owner dan Super Admin. Lupa kata sandi dan atur kata sandi baru juga satu alur yang sama untuk keduanya; hanya email tujuan yang berbeda. Frame yang sama tersedia di halaman Figma Super Admin (section Login) dan Owner (section Masuk).

## 3.1 P-04 Login

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-04 · Masuk` | Halaman dibuka dengan email dan kata sandi terisi | Email, kata sandi, tombol Masuk, tautan Lupa kata sandi | Masuk berhasil, peran Owner: `/dashboard` (P-06 atau T-01). Peran Super Admin: S-01. Lupa kata sandi: P-05 |
| Form kosong | `P-04 · Masuk (form kosong)` | Pertama kali dibuka | Field kosong, tombol Masuk | Mengisi form |
| Kredensial salah | tidak digambar | Email atau kata sandi tidak cocok | Alert galat di atas form, field tetap terisi | Coba lagi, atau Lupa kata sandi |

Aturan:
- Pengarahan setelah login ditentukan oleh peran akun, bukan oleh pilihan di form.
- Kata sandi disimpan dalam bentuk hash. Komunikasi memakai HTTPS.
- Tombol **Keluar** ada di bagian bawah sidebar Owner dan Super Admin (bukan di dropdown avatar). Setelah Keluar, pengguna kembali ke P-04.
- Keamanan tambahan khusus Super Admin (2FA, batas IP) **[TBD]**.

## 3.2 P-05 Lupa Kata Sandi

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-05 · Lupa Kata Sandi` | Email sudah diisi | Field email, tombol Kirim Tautan Reset | Kirim: state tautan terkirim |
| Form kosong | `P-05 · Lupa Kata Sandi (form kosong)` | Pertama kali dibuka | Field email kosong | Mengisi form |
| Tautan terkirim | `P-05 · Lupa Kata Sandi (tautan terkirim)` | Setelah Kirim Tautan Reset | Konfirmasi bahwa tautan dikirim ke email | Buka tautan di email: P-07 |

Aturan: pesan konfirmasi tidak membocorkan apakah email terdaftar **[Usulan]**.

## 3.3 P-07 Atur Kata Sandi Baru

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-07 · Atur Kata Sandi Baru` | Tautan valid, kata sandi baru diisi | Dua field kata sandi, tombol Simpan Kata Sandi | Simpan: state berhasil |
| Form kosong | `P-07 · Atur Kata Sandi Baru (form kosong)` | Tautan valid, belum diisi | Field kosong | Mengisi form |
| Berhasil | `P-07 · Atur Kata Sandi Baru (berhasil)` | Setelah disimpan | Konfirmasi berhasil, tombol Masuk | Masuk: P-04 |
| Tautan tidak valid atau kedaluwarsa | tidak digambar | Token sudah dipakai atau lewat masa berlaku (lama **[TBD]**) | Pesan tautan tidak valid | Minta Tautan Baru: P-05 |

---

# 4. POV Super Admin

Navigasi: sidebar **Ringkasan Penggunaan, Tenant, Paket Langganan**. Tombol Keluar di bawah sidebar. Top bar hanya menampilkan nama dan avatar (tanpa dropdown) dan tanpa lonceng notifikasi. Setiap halaman Super Admin hanya punya state sukses dan kosong; tidak ada state gagal.

## 4.1 S-01 Ringkasan Penggunaan

Tujuan: gambaran cepat penggunaan platform (PLT-5).

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada data | `S-01 · Ringkasan Penggunaan` | Platform punya tenant | Empat KPI: Tenant aktif ("dari n tenant terdaftar"), Tenant baru (dibanding periode lalu), Pendapatan langganan (total pembayaran paket yang lunas), Pesanan (seluruh tenant, dibanding periode lalu). Grafik pesanan per hari, kartu Daftar tenant, daftar pendaftaran terbaru, pilihan periode | Item di kartu Daftar tenant: S-03 detail tenant itu. Lihat semua (Daftar tenant dan Pendaftaran terbaru): S-02 |
| Kosong | `S-01 · Ringkasan Penggunaan (kosong)` | Platform belum punya tenant | KPI bernilai nol (Pendapatan langganan "Rp0 · Belum ada pembayaran") dan empty state | Tidak ada aksi data |

Aturan:
- **Periode:** Tenant baru, Pendapatan langganan, Pesanan, dan grafik mengikuti pilihan periode. Tenant aktif selalu kondisi terkini. Label KPI tidak menyebut bulan (bukan "Pesanan bulan ini").
- Kartu **Daftar tenant** (sebelumnya "Perlu perhatian") hanya memuat tenant yang butuh tindakan Super Admin: tenant Ditangguhkan, langganan Masa Tenggang, atau langganan akan berakhir dalam 30 hari **[Usulan]**. Urutan dari yang paling mendesak. Tampil **maksimal 4 item** (sesuai ruang kartu), tanpa angka jumlah di samping judul; tautan **Lihat semua** di pojok kanan atas kartu membuka S-02 (tabel daftar tenant). Tiap item dua baris: nama tenant, lalu keterangan dan tanggal. **Menekan item membuka S-03 Detail Tenant milik tenant itu** (di prototype semua item mengarah ke satu contoh S-03).
- Kartu **Pendaftaran terbaru** menampilkan **maksimal 4 tenant terbaru** (tenant, paket, tanggal daftar, status) dengan tautan **Lihat semua** di pojok kanan atas ke S-02.
- Frame `S-01 · Ringkasan Penggunaan` setinggi 976 (sedikit lebih tinggi dari 960) agar kedua kartu muat.
- **Tidak ada status integrasi POS** di sisi Super Admin (PLT-6 dihapus, 12 November 2026). Kendala POS ditangani Owner.

## 4.2 S-02 Daftar Tenant

Tujuan: melihat semua tenant dan mengubah statusnya (PLT-2, PLT-3).

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada data | `S-02 · Daftar Tenant` | Ada tenant | Tab Semua, Aktif, Ditangguhkan, Nonaktif (dengan jumlah). Pencarian dan filter paket. Kolom Tenant, Paket, Status, Langganan berakhir, menu aksi (tanpa kolom jumlah pesanan dan tanpa kolom Integrasi POS: angka pesanan ada di S-01, status POS bukan urusan Super Admin) | Menu aksi baris: lihat state berikut |
| Menu aksi terbuka | `Menu aksi baris (overlay)` | Menekan titik tiga pada baris | Popover: Lihat detail, Tangguhkan, Nonaktifkan, atau Aktifkan kembali sesuai status | Lihat detail: S-03. Tangguhkan atau Nonaktifkan: dialog |
| Dialog Tangguhkan | `Dialog Tangguhkan (dari daftar)` | Memilih Tangguhkan | Dialog konfirmasi dan alasan | Ya: toast, baris menjadi Ditangguhkan. Batal: kembali |
| Dialog Nonaktifkan | `Dialog Nonaktifkan (dari daftar)` | Memilih Nonaktifkan | Dialog konfirmasi dan alasan | Ya: toast, baris menjadi Nonaktif. Batal: kembali |
| Setelah ditangguhkan | `S-02 · Daftar Tenant (Warung Bu Tini ditangguhkan)` | Setelah dialog Tangguhkan disetujui | Baris tenant berstatus Ditangguhkan (warning), toast muncul | Aktifkan kembali dari menu aksi |
| Setelah dinonaktifkan | `S-02 · Daftar Tenant (Warung Bu Tini nonaktif)` | Setelah dialog Nonaktifkan disetujui | Baris tenant berstatus Nonaktif (netral), toast muncul | Aktifkan kembali dari menu aksi |
| Toast | `Toast · Tenant ditangguhkan`, `Toast · Tenant dinonaktifkan`, `Toast · Tenant diaktifkan` | Setelah aksi berhasil | Pesan singkat di pojok | Hilang otomatis |
| Kosong | `S-02 · Daftar Tenant (kosong)` | Belum ada tenant | Empty state | Tidak ada aksi data |

Aturan aksi per status tenant:

| Status tenant | Aksi yang tersedia di menu aksi | Catatan |
| --- | --- | --- |
| Aktif | Lihat detail, Tangguhkan, Nonaktifkan | |
| Ditangguhkan | Lihat detail, Aktifkan kembali, Nonaktifkan | Kombinasi aksi **[Usulan]** |
| Nonaktif | Lihat detail, Aktifkan kembali | |

- Setiap perubahan status **selalu lewat dialog konfirmasi** dan diakhiri toast.
- Alasan di dialog bersifat catatan untuk pencatatan. Apakah wajib diisi **[TBD]**.
- Efek ke Customer: tenant Ditangguhkan atau Nonaktif membuat menu Customer menampilkan C-10 varian tenant tutup. Efek ke dasbor Owner **[TBD]**.
- Status integrasi POS **tidak ditampilkan** (keputusan 12 November 2026): Super Admin tidak menangani kendala POS tenant.

## 4.3 S-03 Detail Tenant

Tujuan: memeriksa satu tenant dan mengubah statusnya (PLT-3).

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Aktif | `S-03 · Detail Tenant` | Tenant berstatus Aktif | Kartu Profil usaha dan Langganan (paket, status, tanggal berakhir), ringkasan pesanan (tanpa kartu Integrasi POS). Tombol Tangguhkan dan Nonaktifkan di header | Tangguhkan atau Nonaktifkan: dialog |
| Dialog Tangguhkan | `Dialog Tangguhkan (dari detail)` | Menekan Tangguhkan | Dialog konfirmasi dan alasan | Ya: state Ditangguhkan |
| Dialog Nonaktifkan | `Dialog Nonaktifkan (dari detail)` | Menekan Nonaktifkan | Dialog konfirmasi dan alasan | Ya: state Nonaktif |
| Ditangguhkan | `S-03 · Detail Tenant (ditangguhkan)` | Setelah Tangguhkan | Badge Ditangguhkan, tombol berubah menjadi Aktifkan kembali dan Nonaktifkan | Aktifkan kembali: state diaktifkan kembali |
| Nonaktif | `S-03 · Detail Tenant (nonaktif)` | Setelah Nonaktifkan | Badge Nonaktif, tombol Aktifkan kembali | Aktifkan kembali: state diaktifkan kembali |
| Diaktifkan kembali | `S-03 · Detail Tenant (diaktifkan kembali)` | Setelah Aktifkan kembali | Kembali berstatus Aktif, toast Tenant diaktifkan | Aksi seperti state Aktif |

Aturan:
- Status langganan (Aktif, Masa Tenggang, Berakhir) tampil baca saja di kartu Langganan. Super Admin **tidak memperpanjang dan tidak mengganti paket** tenant dari halaman ini (tidak ada tombol Ubah Paket). Ganti paket hanya dilakukan Owner di T-13 karena selalu disertai pembayaran QRIS. Mengelola katalog paket dilakukan di S-04 lewat menu samping.
- Kredensial POS tidak pernah ditampilkan.

## 4.4 S-04 Paket Langganan

Tujuan: mengelola paket yang bisa dipilih tenant (PLT-4).

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada paket | `S-04 · Paket Langganan` | Sudah ada paket | Daftar paket (nama, harga, batas, fitur), tombol Buat Paket | Buat Paket: drawer buat. Ubah: drawer ubah |
| Drawer Buat Paket | `S-04 · Buat Paket (drawer)` | Menekan Buat Paket | Drawer berisi form (terisi contoh) | Simpan Paket: setelah buat. Batal: tutup |
| Drawer Buat Paket (form kosong) | `S-04 · Buat Paket (form kosong)` | Drawer dibuka tanpa isi | Semua field kosong | Mengisi form |
| Drawer Ubah Paket | `S-04 · Ubah Paket (drawer)` | Menekan Ubah pada paket | Drawer berisi data paket terpilih | Simpan Paket: setelah ubah |
| Setelah buat | `S-04 · Paket Langganan (setelah buat)` | Setelah Simpan di drawer buat | Paket baru muncul di daftar, toast Paket dibuat | |
| Setelah ubah | `S-04 · Paket Langganan (setelah ubah)` | Setelah Simpan di drawer ubah | Perubahan tampil di daftar, toast Paket diubah | |
| Kosong | `S-04 · Paket Langganan (kosong)` | Belum ada paket | Empty state dengan ajakan Buat Paket | Buat Paket |
| Toast | `Toast · Paket dibuat`, `Toast · Paket diubah` | Setelah simpan | Pesan singkat | Hilang otomatis |

Isi form paket: nama paket, harga per bulan (awalan Rp), durasi, deskripsi (opsional), batas fitur (maksimal menu dan meja, atau "Tanpa batas"), dan fitur yang disertakan (Integrasi POS Pawoon, Laporan penjualan, Ekspor CSV atau Excel).

Aturan:
- Harga dan batas fitur masing-masing paket belum ditentukan (PRD Bab 13). Nilai di wireframe hanya contoh.
- Apakah integrasi POS termasuk di semua paket **[TBD]**.
- Perubahan paket memengaruhi pilihan di P-03 dan T-13. Efek ke tenant yang sedang berlangganan paket itu **[TBD]**.
- Frame berakhiran "bantu buka" dan "bantu tutup" adalah bantuan animasi drawer, jangan dihapus.
---

# 5. POV Owner / Admin Tenant

Navigasi sidebar: **Ringkasan, Pesanan, Menu, Meja & QR, Laporan, Pengaturan POS Kasir, Profil Usaha, Langganan**. Tombol Keluar di bawah sidebar. Top bar: lonceng notifikasi (T-15) dan nama serta avatar (tanpa dropdown). Tidak ada pill status POS di top bar; status koneksi POS dilihat di T-04 dan kartu Integrasi POS di T-01. Satu section Figma per tab sidebar.

## 5.1 P-01 Landing Page

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Sukses | `P-01 · Landing Page` | Halaman publik dibuka | Penjelasan cara kerja Ordexa, integrasi POS Pawoon, paket, ajakan daftar | Mulai Sekarang atau Daftar: P-02. Masuk: P-04 |

Frame ini satu-satunya yang boleh lebih tinggi dari 960.

## 5.2 Registrasi Tenant (P-02, P-03)

Alur: P-02 (akun dan usaha), P-03 (paket dan pembayaran), lalu pembayaran berhasil dan masuk ke P-06.

### P-02 Akun dan Usaha

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-02 · Registrasi: Akun & Usaha` | Data sudah diisi | Nama usaha, nama owner, email, kata sandi, tombol Lanjut | Lanjut: P-03 |
| Form kosong | `P-02 · Registrasi: Akun & Usaha (form kosong)` | Pertama kali dibuka | Semua field kosong | Mengisi form |

Aturan: Lanjut hanya jalan bila semua field wajib valid (format email divalidasi). Email yang sudah terdaftar ditolak **[Usulan]**.

### P-03 Paket dan Pembayaran

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Belum pilih paket | `P-03 · Registrasi: Paket & Pembayaran (belum pilih paket)` | Baru masuk dari P-02 | Daftar paket, tombol bayar nonaktif | Pilih paket |
| Paket dipilih | `P-03 · Registrasi: Paket & Pembayaran` | Satu paket dipilih | Kartu paket terpilih (border tebal primary), ringkasan harga, tombol Bayar dan Aktifkan Akun | Bayar: modal QRIS |
| Modal QRIS | `P-03 · Modal QRIS Langganan` | Menekan Bayar dan Aktifkan Akun | Kode QR, hitung mundur, total bayar, kode referensi | Otomatis berpindah saat webhook sukses. Batal atau gagal: P-03 |
| Pembayaran berhasil | `P-03 · Pembayaran Berhasil` | Webhook Midtrans sukses | Konfirmasi, tombol menuju dasbor | Ke dasbor: P-06 |

Aturan:
- Transisi ke "berhasil" **otomatis mengikuti webhook Midtrans**. Tidak ada tombol Simulasi di produk nyata.
- Akun tenant aktif dan email aktivasi dikirim **setelah** webhook sukses, bukan saat tombol Bayar ditekan.
- Modal pembayaran langganan ini dipakai ulang di T-13.
- Kartu yang tidak dipilih berborder tipis `border-strong` 1px.

## 5.3 P-06 Setup Awal (Onboarding)

Tampil di `/dashboard` selama lima langkah setup belum selesai. Setelah semua selesai, rute yang sama menampilkan T-01.

| State | Frame Figma | Kapan tampil | Yang tampil |
| --- | --- | --- | --- |
| Baru mendaftar (0 dari 5) | `P-06 · Setup Awal (baru mendaftar)` | Akun baru, belum ada langkah selesai | Sambutan, progres 0 dari 5 (0%), lima kartu langkah |
| 1 dari 5 | `P-06 · Setup Awal (1 dari 5 selesai)` | Profil usaha selesai | Progres 1 dari 5, langkah 1 bercentang |
| 2 dari 5 | `P-06 · Setup Awal (2 dari 5 selesai)` | Profil dan koneksi POS selesai | Progres 2 dari 5 |
| 3 dari 5 | `P-06 · Setup Awal (3 dari 5 selesai)` | Sampai menu selesai, masih ada menu yang belum terhubung (menu ditambah manual) | Progres 3 dari 5 |
| 4 dari 5 | `P-06 · Setup Awal (4 dari 5 selesai)` | Sampai pemetaan menu selesai. Langsung tercapai dari 2 dari 5 bila semua menu berasal dari impor | Progres 4 dari 5 |
| Selesai | `P-06 · Setup Awal (selesai)` | Semua lima langkah selesai | Semua centang, ajakan menuju dasbor |

Lima langkah dan tujuan masing-masing:

| Langkah | Tujuan | Dianggap selesai bila **[Usulan]** |
| --- | --- | --- |
| 1. Lengkapi profil usaha | T-12 | Profil usaha tersimpan |
| 2. Hubungkan POS Kasir | T-04 | Kredensial Pawoon valid dan outlet, tipe penjualan, metode bayar tersimpan |
| 3. Tambah menu beserta kategorinya | T-05 (Impor dari Pawoon) atau T-06 (Tambah Manual) | Minimal satu menu tersimpan |
| 4. Petakan menu ke produk POS | T-14 | Ada minimal satu menu dan tidak ada menu Ordexa yang belum punya produk POS. **Otomatis selesai** bila semua menu berasal dari impor |
| 5. Atur meja dan unduh kode QR | T-07 / T-08 | Minimal satu meja dibuat (lewat input jumlah meja) |

Aturan:
- Setiap kartu membuka halaman tujuan. Di halaman tujuan ada **banner progres** dan, setelah langkah selesai, **banner "Langkah n selesai"** (lihat tabel Banner di halaman tujuan di bawah).
- **Koneksi POS didahulukan (langkah 2)** supaya menu bisa langsung diimpor dari Pawoon di langkah 3. Owner tetap boleh menambah menu manual sebelum POS terhubung, karena urutan langkah tidak dipaksakan.
- Impor menu di langkah 3 hanya bisa dipakai setelah langkah 2 selesai. Bila POS belum terhubung, T-05 menampilkan state "belum ada menu, POS belum terhubung" (lihat 5.6).
- Langkah 4 bergantung pada langkah 2 dan 3. Menu hasil impor langsung terhubung, sehingga bila semua menu berasal dari impor, **langkah 3 dan 4 selesai bersamaan** dan banner langsung menawarkan langkah 5.
- Kartu langkah 4 tetap tampil supaya Owner tahu menu yang ditambah manual perlu dipetakan.
- Bila Owner kemudian menambah menu manual yang belum terhubung, langkah 4 kembali belum selesai selama setup belum tuntas **[Usulan]**. Setelah setup tuntas, kondisi itu cukup tampil sebagai banner di T-05, T-14, dan blok Perlu tindakan T-01.
- Selama setup belum selesai, T-01 versi "setup belum selesai" menampilkan kartu progres dengan tombol Lanjutkan.
- Tombol "Simulasi" yang tampak di wireframe P-06 hanyalah alat bantu demo prototype dan bukan fitur produk.

**Banner di halaman tujuan langkah setup** **[Usulan]**

Ada dua banner (B-01 dan B-02, lengkapnya di 1.6) yang tampil di halaman tujuan langkah setup:

| Banner | Isi | Muncul bila | Aksi |
| --- | --- | --- | --- |
| B-01 Progres | "Langkah n dari 5 · nama langkah" (misalnya "Langkah 2 dari 5 · Hubungkan POS Kasir"), tautan "← Kembali ke panduan awal" | Setup belum selesai, halaman dibuka dari kartu langkah di P-06 (lewat parameter di URL), dan langkah n belum memenuhi kriteria selesai (tabel di atas) | Kembali ke P-06 |
| B-02 Langkah 1 sampai 4 selesai | "✓ Langkah n selesai · Berikutnya: nama langkah n+1", tombol "Lanjut ke langkah n+1", tautan "Kembali ke panduan awal" | Seketika setelah kriteria selesai langkah n terpenuhi (misalnya setelah Simpan). Menggantikan B-01 | Lanjut: halaman tujuan langkah berikutnya. Tautan: P-06 |
| B-02 Langkah 3 dan 4 selesai | "✓ Langkah 3 dan 4 selesai · Berikutnya: Atur meja dan unduh kode QR", tombol "Lanjut ke langkah 5" | Di T-05, seketika setelah impor menu pada langkah 3 berhasil dan **semua** menu (termasuk menu manual yang sudah ada) terhubung ke produk POS. Menggantikan B-01. Bila masih ada menu manual yang belum terhubung, yang tampil adalah varian biasa "✓ Langkah 3 selesai · Berikutnya: Petakan menu ke produk POS" | Lanjut: T-07. Tautan: P-06 (4 dari 5) |
| B-02 Langkah 5 selesai | "✓ Langkah 5 selesai · Semua langkah setup selesai", tombol "Buka Ringkasan", tautan "Lihat panduan awal" | Meja pertama dibuat dan langkah 1 sampai 4 sudah selesai | Buka Ringkasan: T-01. Tautan: P-06 versi semua selesai |

- Halaman yang memakai banner: T-12 Profil Usaha (langkah 1), T-04 Pengaturan POS Kasir (langkah 2), T-05 dan T-06 Menu (langkah 3), T-14 Pemetaan Menu (langkah 4), dan T-07 Meja & QR (langkah 5).
- Banner **tidak tampil** bila Owner membuka halaman biasa lewat menu samping tanpa lewat kartu P-06, atau setelah kelima langkah selesai. Banner juga hilang saat Owner pindah ke halaman lain.
- Banner berada di bawah page header dan di atas konten halaman, lebar penuh, satu baris.
- Bila langkah terakhir yang tersisa bukan langkah 5 (misalnya Owner membuat meja lebih dulu), B-02 menyebut langkah berikutnya yang **belum selesai**, dan banner "Semua langkah setup selesai" tampil di halaman langkah yang terakhir diselesaikan **[Usulan]**.

## 5.4 T-01 Ringkasan (Dashboard Owner)

**Tujuan halaman:** menjawab tiga hal bagi Owner: (1) apa yang perlu ditindak sekarang, (2) bagaimana penjualan hari ini, (3) apakah sistem (POS dan langganan) sehat.

**Susunan dari atas ke bawah**

| Blok | Isi | Aturan |
| --- | --- | --- |
| Perlu tindakan | Daftar maksimal 3 hal yang butuh keputusan Owner, masing-masing dengan tautan aksi | Lihat tabel di bawah. Bila tidak ada, tampil "Semua beres" |
| Empat KPI | Pendapatan hari ini (dibanding kemarin), Pesanan hari ini ("Hanya pesanan lunas"), Rata-rata per pesanan, Terkirim ke POS (misalnya 41/42) | Hanya pesanan lunas. Tanpa rincian status dapur |
| Pesanan terbaru | 5 pesanan lunas terakhir: kode, meja, total, metode, jam, status Terkirim ke POS | **Tanpa status pesanan**, karena platform tidak punya status dapur. Tautan Lihat semua pesanan ke T-02. Daftar ini tanpa header kolom, jadi teksnya lengkap: "Terkirim ke POS" atau "Gagal terkirim" |
| Menu terlaris hari ini | 5 menu teratas beserta jumlah terjual | Catatan "n menu sedang habis" dengan tautan Kelola menu ke T-05 |
| Pendapatan 7 hari terakhir | Grafik batang, hari berjalan disorot | |
| Status sistem | POS Pawoon (status koneksi, sinkron terakhir, terkirim hari ini) dan Langganan (paket, status, tanggal berakhir, pemakaian menu dan meja) | Tautan Pengaturan ke T-04 dan Kelola ke T-13 |

**Isi blok Perlu tindakan** (urut prioritas, maksimal 3 ditampilkan)

| Kondisi | Teks | Tautan |
| --- | --- | --- |
| Ada pesanan Gagal Terkirim | "n pesanan gagal terkirim ke POS. Kirim ulang atau input manual di kasir agar tidak terlewat dapur." | Lihat pesanan: T-02 filter Gagal Terkirim |
| POS belum terhubung atau terputus | "POS Pawoon belum terhubung. Pesanan yang masuk tidak bisa diteruskan ke kasir." | Hubungkan POS: T-04 |
| Ada menu Ordexa tanpa produk POS | "n menu Ordexa belum punya produk POS. Menu ini belum tampil ke pelanggan sampai dipetakan." | Petakan menu: T-14 |
| Langganan akan berakhir atau Masa Tenggang | Pengingat tanggal berakhir | Perpanjang: T-13 |

Batas "akan berakhir" (berapa hari sebelum jatuh tempo) **[TBD]**. Bila lebih dari 3 kondisi terjadi, 3 teratas yang tampil, urut sesuai tabel.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada data | `T-01 · Ringkasan` | Setup selesai dan sudah ada pesanan | Semua blok di atas | Tautan di tiap blok |
| Belum ada pesanan | `T-01 · Ringkasan (belum ada pesanan)` | Setup selesai, belum ada pesanan hari ini | KPI nol, empty state pada Pesanan terbaru, Menu terlaris, dan grafik. Status sistem dan Pemakaian paket mengikuti data tenant saat itu. Blok Perlu tindakan hanya tampil bila ada yang perlu ditindak | Tautan di tiap blok |
| Setup belum selesai | `T-01 · Ringkasan (setup belum selesai)` | Lima langkah belum tuntas tetapi Owner membuka Ringkasan | Kartu progres setup menggantikan blok Perlu tindakan. Blok lain tampil kosong | Lanjutkan: langkah setup berikutnya |

Aturan tambahan:
- Frame T-01 boleh lebih tinggi dari 960 karena isinya panjang (scroll di aplikasi nyata).
- Ringkasan tidak memuat tabel penuh dan tidak memakai pagination; tiap daftar maksimal 5 item (lihat 1.5).
- Bila langganan Masa Tenggang, kondisi itu masuk ke blok Perlu tindakan (bukan banner terpisah).
- Pesanan baru atau pengiriman gagal juga memicu notifikasi suara atau visual di dasbor (PSN-4).
- Laporan detail ada di T-09. Ringkasan tidak menggantikannya.

## 5.5 Pesanan: T-02, T-03, T-10

Tab Pesanan murni untuk pemantauan. Yang tampil hanya pesanan lunas. Kolom: Pesanan (kode dan jam), Meja, Item, Total, Metode, **Status** (badge Pesanan Diterima atau Selesai), **Terkirim ke POS** (teks Berhasil atau Gagal), Aksi (menu titik tiga). Tidak ada kolom Pembayaran, karena semua baris sudah lunas.

### T-02 Pesanan Masuk

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada pesanan | `T-02 · Pesanan Masuk` | Ada pesanan lunas | Banner error bila ada gagal terkirim, tab (Semua, Aktif, Gagal Terkirim, Selesai, masing-masing dengan jumlah), pencarian kode pesanan, filter meja dan status POS, tabel. Pesanan baru bergaris kiri primary, baris gagal terkirim bergaris kiri merah | Riwayat Pesanan: T-10. Menu titik tiga: lihat di bawah |
| Filter Gagal Terkirim | `T-02 · Pesanan Masuk (filter Gagal Terkirim)` | Memilih tab Gagal Terkirim atau tautan di banner | Hanya baris Gagal Terkirim | Kirim ulang ke POS |
| Tidak ada gagal terkirim | `T-02 · Pesanan Masuk (tidak ada gagal terkirim)` | Tab Gagal Terkirim saat tidak ada baris | Empty state pada tab itu | |
| Belum ada pesanan | `T-02 · Pesanan Masuk (belum ada pesanan)` | Belum ada pesanan lunas | Empty state | |
| Menu aksi, pesanan aktif | `T-02 · Menu aksi (pesanan aktif)` | Menekan titik tiga pada baris biasa | Popover hanya berisi Lihat detail | Lihat detail: panel T-03 |
| Menu aksi, gagal kirim | `T-02 · Menu aksi (baris gagal kirim)` | Menekan titik tiga pada baris Gagal Terkirim | Popover berisi Lihat detail dan Kirim ulang ke POS | Kirim ulang: toast, baris diperbarui |
| Setelah kirim ulang | `T-02 · Pesanan Masuk (ODX-0430 terkirim ulang)` | Kirim ulang berhasil | Baris berubah menjadi Berhasil, banner hilang bila tak ada gagal lain | |
| Toast | `Toast · Kirim ulang` | Setelah kirim ulang | Pesan singkat | Hilang otomatis |

Aturan:
- **Satu-satunya aksi** selain Lihat detail adalah Kirim ulang ke POS, dan hanya pada baris Gagal Terkirim. Tidak ada ubah status, batalkan, atau tandai dibayar.
- Pesanan tunai baru tampil setelah kasir menerima uang dan mengonfirmasinya di POS. Pesanan yang dihapus kasir tidak pernah tampil.
- Daftar diperbarui otomatis (polling berkala atau WebSocket).
- **Penanda pesanan baru** (garis kiri primary dan latar primary-subtle) tampil pada pesanan lunas yang masuk setelah Owner terakhir membuka halaman T-02. Pesanan yang masuk saat halaman sedang terbuka langsung diberi penanda. Saat Owner meninggalkan T-02 lalu membukanya lagi, atau memuat ulang halaman, semua penanda hilang. Membuka detail sebuah pesanan (T-03) langsung menghilangkan penanda pada baris itu. Waktu terakhir membuka T-02 disimpan per akun Owner.
- **Penanda gagal terkirim** (garis kiri merah dan latar error-subtle) bukan penanda baru: tetap tampil selama status Terkirim ke POS bernilai Gagal, dan hilang setelah kirim ulang berhasil.
- Bila Kirim ulang gagal lagi, Owner dapat memeriksa koneksi POS di T-04, atau menginput pesanan manual di POS.
- Tab **Aktif** berisi pesanan lunas yang belum Selesai. Status Selesai ditandai saat kasir menutup transaksi di POS.

### T-03 Detail Pesanan (panel)

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Panel terbuka | `T-03 · Detail Pesanan (panel)` | Memilih Lihat detail | Panel kanan hanya baca: kode, badge status, meja, waktu pesan, email pelanggan, pembayaran (misalnya "QRIS · Lunas"), status Terkirim ke POS (misalnya "Berhasil · #PW-88213"), item beserta opsi dan catatan, total, riwayat status | Tutup panel. Pada baris Gagal Terkirim tersedia Kirim ulang |
| Animasi | `Panel pesanan · bantu buka`, `Panel pesanan · bantu tutup` | Transisi panel | Frame bantu animasi | Jangan dihapus |

Aturan: panel tidak memiliki tombol Ubah Status atau Batalkan Pesanan.

### T-10 Riwayat Pesanan

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada data | `T-10 · Riwayat Pesanan` | Ada riwayat | Semua pesanan yang masuk lewat Ordexa termasuk yang selesai. Filter rentang tanggal, pencarian, kolom Waktu, Meja, Total, Metode, Status (badge), Terkirim ke POS (teks), tombol Ekspor CSV, pagination 5 data per halaman (1.5) | Baris atau chevron: panel T-03. Ekspor CSV: unduh |
| Kosong | `T-10 · Riwayat Pesanan (kosong)` | Belum ada riwayat | Empty state | |

## 5.6 Menu: T-05 dan T-06

Aturan menu:
- Kategori hanya atribut pada item menu (misalnya Kopi, Non-Kopi, Makanan, Camilan). Tidak ada halaman kelola kategori.
- Daftar menu dikelompokkan per kategori (dengan jumlah menu) dan diurutkan berdasarkan nama. Urutan yang sama dipakai di C-01.
- Item menu **Habis** tetap tampil di menu Customer tetapi tidak dapat dipesan.
- Kolom **Pemetaan POS** menampilkan badge **Terpetakan** (sudah punya produk POS) atau **Belum dipetakan** (belum punya, warna warning).
- Bila ada menu yang belum dipetakan, banner di atas daftar menjelaskan bahwa menu itu belum tampil ke pelanggan sampai dipetakan, dengan tautan **Petakan di Pengaturan POS** ke T-14.
- Batas jumlah menu mengikuti paket langganan (lihat 5.11), termasuk untuk menu hasil impor.
- Menu bisa dibuat dengan dua cara: **Tambah Menu** (manual, T-06) dan **Impor dari Pawoon** (modal impor). Keduanya menghasilkan data menu yang sama; tidak ada penanda asal menu di tabel **[Usulan]**.

### T-05 Manajemen Menu

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada menu | `T-05 · Menu` | Ada menu | Tombol Impor dari Pawoon dan Tambah Menu di header, ringkasan "12 menu · 1 habis", pencarian, filter kategori dan status, banner menu belum dipetakan, tabel per kategori (Menu, Kategori, Harga, Opsi, Pemetaan POS, Tersedia, Aksi) | Impor dari Pawoon: modal impor. Tambah Menu: T-06 tambah. Ubah: T-06 ubah. Hapus: konfirmasi. Toggle Tersedia. Petakan di Pengaturan POS: T-14 |
| Ditandai habis | `T-05 · Menu (Latte ditandai habis)` | Toggle Tersedia dimatikan | Baris diredupkan, jumlah "habis" bertambah, toast | |
| Belum ada menu | `T-05 · Menu (belum ada menu)` | Belum ada menu, POS sudah terhubung | Empty state "Impor produk dari Pawoon atau tambah menu sendiri." dengan tombol utama **Impor dari Pawoon** dan tombol kedua **Tambah Manual** | Impor dari Pawoon: modal impor (memuat produk). Tambah Manual: T-06 tambah |
| Belum ada menu, POS belum terhubung | `T-05 · Menu (belum ada menu, POS belum terhubung)` | Belum ada menu dan POS belum terhubung | Tombol utama **Tambah Manual**, tombol Impor dari Pawoon nonaktif, tautan **Hubungkan POS Kasir untuk impor →** | Tambah Manual: T-06 tambah. Tautan: T-04 |
| Setelah tambah | `T-05 · Menu (setelah tambah)` | Setelah simpan di T-06 tambah | Menu baru di daftar, toast Menu ditambahkan | |
| Setelah ubah | `T-05 · Menu (setelah ubah)` | Setelah simpan di T-06 ubah | Perubahan tampil, toast Perubahan disimpan | |
| Konfirmasi hapus | `T-05 · Hapus Menu (konfirmasi)` | Menekan hapus | Dialog konfirmasi | Hapus: state setelah hapus. Batal |
| Setelah hapus | `T-05 · Menu (setelah hapus)` | Setelah dikonfirmasi | Menu hilang, toast Menu dihapus | |
| Toast | `Toast · Latte habis`, `Toast · Menu ditambahkan`, `Toast · Perubahan disimpan`, `Toast · Menu dihapus`, `Toast · 5 menu diimpor`, `Toast · 2 menu diimpor` | Setelah aksi | Pesan singkat | Hilang otomatis |
| Setup (menu manual pertama) | `T-05 · Menu (setup, menu pertama ditambahkan)` | Onboarding langkah 3 lewat Tambah Manual | Daftar berisi satu menu berstatus Belum dipetakan, banner "Langkah 3 selesai · Berikutnya: Petakan menu ke produk POS" | Lanjut ke langkah 4: T-14 |
| Setup (menu diimpor) | `T-05 · Menu (setup, menu diimpor)` | Onboarding langkah 3 lewat impor | Daftar berisi menu hasil impor (deskripsi "Belum ada deskripsi", opsi kosong, semua Terpetakan), tanpa banner belum dipetakan, banner "Langkah 3 dan 4 selesai · Berikutnya: Atur meja dan unduh kode QR", toast "5 menu diimpor dari Pawoon" | Lanjut ke langkah 5: T-07 |
| Setelah impor | `T-05 · Menu (setelah impor)` | Impor dari daftar yang sudah berisi menu | Menu baru masuk ke kategori masing-masing, jumlah menu bertambah, toast "2 menu diimpor dari Pawoon". Banner belum dipetakan tetap tampil bila masih ada menu manual yang belum terhubung | |

### Modal Impor Menu dari Pawoon

Membuat item menu dari produk Pawoon tanpa input ulang (PRD MNU-7, alur 7.4c). Dibuka dari tombol **Impor dari Pawoon** di header T-05 atau di empty state.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Memuat produk | `T-05 · Impor Menu dari Pawoon (memuat produk)` | Modal baru dibuka, produk sedang diambil dari Pawoon | Loading "Mengambil produk dari Pawoon…", tombol Impor nonaktif | Otomatis lanjut ke pilih produk. Batal atau tutup |
| Pilih produk | `T-05 · Impor Menu dari Pawoon (pilih produk)` | Produk berhasil diambil, belum ada menu Ordexa | Deskripsi singkat "Pilih produk Pawoon yang ingin dijual lewat Ordexa.", pencarian, filter kategori Pawoon, jumlah produk, tabel bergulir (kotak pilih, Produk Pawoon dengan kode, Kategori, Harga, Keterangan), ringkasan "n produk dipilih · Sisa kuota paket", tombol **Impor n Menu** | Impor n Menu: T-05 setup (menu diimpor) atau T-05 setelah impor. Batal atau tutup |
| Sebagian sudah jadi menu | `T-05 · Impor Menu dari Pawoon (sebagian sudah jadi menu)` | Dibuka dari daftar yang sudah berisi menu | Sama seperti pilih produk; produk yang sudah terhubung ke menu Ordexa nonaktif dengan keterangan "Sudah jadi menu: nama menu" | Sama seperti di atas |
| Gagal mengambil produk **[Usulan]** | Tidak ada frame | Token Pawoon tidak valid atau Pawoon tidak bisa dihubungi | Pesan galat di dalam modal dan tombol Coba Lagi | Coba Lagi. Bila kredensial tidak valid: tautan ke T-04 |
| Melebihi kuota **[Usulan]** | Tidak ada frame | Jumlah dipilih melebihi sisa kuota menu paket | Ringkasan kuota berwarna peringatan, tombol Impor nonaktif, tautan Ubah paket ke T-13 | Kurangi pilihan atau ubah paket |

Aturan impor:
1. **Hanya bisa dipakai bila POS terhubung.** Bila belum, tombol Impor dari Pawoon nonaktif dengan keterangan dan tautan ke T-04.
2. **Data yang diambil hanya nama, kategori, dan harga.** Foto, deskripsi, dan opsi kosong; menu langsung berstatus **Tersedia**. Owner melengkapinya lewat Ubah Menu (T-06).
3. **Menu hasil impor langsung terhubung** ke produk Pawoon asalnya (pemetaan 1:1, sama dengan T-14). Tidak perlu dipetakan lagi.
4. **Kategori** mengikuti kategori produk di Pawoon. Kategori yang belum ada di Ordexa dibuat otomatis; produk tanpa kategori masuk "Lainnya" **[Usulan]**.
5. **Produk yang tidak bisa dipilih** (baris redup, kotak pilih nonaktif, keterangan alasannya): produk yang sudah terhubung ke menu Ordexa ("Sudah jadi menu: nama menu"), produk berharga Rp0 ("Harga Rp0 di Pawoon", karena pelanggan bisa memesan gratis), dan produk yang tidak dijual di Pawoon (bahan resep) yang tidak ditampilkan sama sekali.
6. **Nama sama dengan menu manual yang belum terhubung:** kotak pilih nonaktif dengan keterangan "Nama sudah dipakai menu Ordexa", supaya tidak terbentuk dua menu bernama sama. Owner menghubungkan keduanya di T-14 **[Usulan]**.
7. **Kuota:** jumlah yang dipilih dibatasi sisa kuota menu paket. Ringkasan di footer menampilkan "n produk dipilih · Sisa kuota: x menu".
8. **Simpan sekaligus:** semua menu terpilih dibuat dalam satu proses, atau tidak ada yang dibuat bila gagal.
9. **Salinan sekali ambil:** perubahan nama atau harga di Pawoon setelah impor tidak ikut tersinkron. Owner mengubahnya di T-06 (sinkronisasi dari POS adalah fitur Fase Lanjutan).
10. **Daftar produk** sama dengan cache produk di T-14. Impor memperbarui cache itu, sehingga produk hasil impor tampil Terhubung di T-14.
11. **Produk bervarian di Pawoon** **[TBD]**: usulan setiap varian tampil sebagai baris tersendiri (misalnya "Susu Segar - Strawberry"), karena satu menu hanya terhubung ke satu produk POS.
12. Menu hasil impor yang dihapus melepaskan pemetaannya, sehingga produk itu bisa diimpor lagi.
13. Daftar di modal **digulir, bukan dipaginasi** (lihat 1.5). Kotak pilih di header memilih atau melepas semua produk yang bisa dipilih pada hasil pencarian dan filter.

### T-06 Form Item Menu (drawer)

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Tambah, form kosong | `T-06 · Tambah Menu (form kosong)` | Tambah Menu dari daftar kosong | Semua field kosong | Mengisi form |
| Tambah, terisi | `T-06 · Tambah Menu` | Form sudah diisi | Field terisi | Simpan: T-05 setelah tambah |
| Tambah (setup) | `T-06 · Tambah Menu (setup, terisi)` | Onboarding langkah 3 lewat Tambah Manual | Form terisi | Simpan: T-05 setup |
| Ubah | `T-06 · Ubah Menu` | Ubah pada baris menu | Data menu terisi | Simpan Perubahan: T-05 setelah ubah |
| Tambah grup opsi | `T-06 · Ubah Menu + Tambah Grup Opsi (modal)` | Menekan Tambah grup opsi | Modal grup opsi | Simpan: grup bertambah |
| Grup opsi bertambah | `T-06 · Ubah Menu (grup opsi bertambah)` | Setelah simpan modal | Grup opsi baru terdaftar | Simpan Perubahan |
| Animasi | frame berakhiran "bantu buka" dan "bantu tutup" | Transisi drawer | Bantuan animasi | Jangan dihapus |

Isi form: foto (Ganti foto), nama menu, kategori, harga (awalan Rp), deskripsi (opsional), **Pemetaan produk POS** (pilih produk Pawoon, boleh dikosongkan dan diisi nanti di Pengaturan POS Kasir), ketersediaan (Tersedia untuk dipesan), dan **Opsi dan varian** (grup opsi seperti ukuran, tingkat manis, topping; tiap grup punya aturan Wajib atau tidak, jumlah pilihan, dan tambahan harga per pilihan).

Aturan: pemetaan di T-06 dan T-14 memakai **sumber data yang sama** (satu menu dengan satu produk POS). Mengubahnya di salah satu otomatis tampak di yang lain **[Usulan]**. Perilaku pemetaan saat menu dihapus (pemetaan ikut dilepas, produk POS kembali Tidak dihubungkan) **[Usulan]**.

## 5.7 Pengaturan POS Kasir

Satu halaman dengan dua tab: **Koneksi (T-04), Pemetaan Menu (T-14)**. Pada MVP hanya terintegrasi dengan POS Pawoon.

### 5.7.1 T-04 Koneksi

Alur: belum terhubung, form kredensial, memverifikasi, pilih outlet dan pengaturan pesanan, terhubung, lalu nonaktif atau diputus.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Belum terhubung | `T-04 · Koneksi POS (belum terhubung)` | Belum pernah mengisi kredensial | Form Application ID dan Secret Key kosong, tautan Panduan kredensial Pawoon | Simpan dan Hubungkan |
| Form terisi | `T-04 · Koneksi POS (form terisi)` | Kredensial sudah diisi | Field terisi, Secret Key tersamar | Simpan dan Hubungkan: memverifikasi |
| Form terisi, pertama kali | `T-04 · Koneksi POS (form terisi, pertama kali)` | Alur onboarding langkah 2 | Sama seperti di atas | Simpan dan Hubungkan: memverifikasi |
| Panduan kredensial | `T-04 · Panduan Kredensial Pawoon (modal)` | Menekan tautan panduan | Modal langkah mendapatkan Application ID dan Secret Key di dasbor Pawoon | Tutup |
| Memverifikasi | `T-04 · Koneksi POS (menghubungkan)` | Setelah Simpan dan Hubungkan | Loading, tombol dalam keadaan loading | Otomatis lanjut ke pilih outlet bila valid |
| Pilih outlet dan pesanan | `T-04 · Hubungkan POS: Outlet & Pesanan` | Autentikasi berhasil | Pilihan Outlet tujuan, Tipe penjualan, Metode bayar QRIS (diambil dari akun Pawoon) | Simpan dan Mulai Sinkron: terhubung. Kembali |
| Baru terhubung | `T-04 · Koneksi POS (baru terhubung)` | Setelah Simpan dan Mulai Sinkron | Ringkasan read-only, toast POS terhubung, banner B-06. Pada onboarding: banner "Langkah 2 selesai · Berikutnya: Tambah menu beserta kategorinya" | Impor Menu: T-05. Lanjut ke langkah 3: T-05 |
| Terhubung | `T-04 · Koneksi POS` | Koneksi aktif | Badge Terhubung beserta outlet, "Token akses aktif sampai ...", Application ID dan Secret Key read-only tersamar, ringkasan pencatatan pesanan di Pawoon (Outlet, Tipe penjualan, Pembayaran QRIS, Bayar di kasir), tombol Ganti Kredensial dan Putuskan Integrasi | Ganti Kredensial: form. Putuskan Integrasi: konfirmasi |
| Konfirmasi putus | `T-04 · Putuskan Integrasi (konfirmasi)` | Menekan Putuskan Integrasi | Dialog konfirmasi (tombol danger) | Putuskan: nonaktif. Batal |
| Nonaktif | `T-04 · Koneksi POS (nonaktif)` | Integrasi diputus | Badge Nonaktif, ajakan hubungkan ulang | Hubungkan ulang: form |
| Toast | `Toast · POS terhubung`, `Toast · Integrasi diputus` | Setelah aksi | Pesan singkat | Hilang otomatis |

Aturan:
- Verifikasi **otomatis** saat kredensial disimpan (OAuth2 *client credentials*). **Tidak ada tombol Uji Koneksi.** Hasilnya langsung Terhubung atau Gagal dengan pesan galat yang jelas.
- Kredensial disimpan terenkripsi dan tidak pernah ditampilkan utuh lagi.
- Outlet, tipe penjualan, dan metode bayar **tidak dapat diedit** di tampilan Terhubung. Untuk mengubahnya, perbarui data di dasbor Pawoon lalu tekan Ganti Kredensial.
- Token akses diperpanjang otomatis oleh Ordexa.
- Pembayaran QRIS dicatat di Pawoon memakai satu metode bayar kustom (misalnya "QRIS Ordexa") yang dibuat tenant di akun Pawoon-nya.
- Memutus integrasi menghentikan pengiriman pesanan ke POS. Perilaku menu Customer saat POS tidak terhubung **[TBD]**.

### 5.7.2 T-14 Pemetaan Menu

Tujuan: menghubungkan produk POS (hasil impor) dengan item menu Ordexa agar pesanan terbaca benar oleh POS (MNU-6, POS-5, POS-13).

Menu yang dibuat lewat **Impor dari Pawoon** di T-05 sudah terhubung otomatis, jadi T-14 terutama dipakai untuk **menu yang ditambah manual** dan untuk menghubungkan produk baru. Daftar produk Pawoon di T-14 dan di modal impor berasal dari cache yang sama.

**Arah pemetaan:** baris tabel adalah **produk Pawoon**, dropdown berisi **menu Ordexa**. Hubungan **satu produk POS dengan satu menu Ordexa**. Kolom: Produk Pawoon (nama, kode, kategori), Harga, Menu Ordexa, Status. Teks ringkasan di atas tabel, misalnya "64 produk Pawoon · 10 dari 12 menu Ordexa terhubung · 6 Nov 2026, 08.05".

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Belum ada produk | `T-14 · Pemetaan Menu (belum ada produk)` | Koneksi POS baru berhasil, belum pernah impor | Empty state yang menjelaskan perlunya impor | Impor Produk dari POS: mengimpor |
| Mengimpor | `T-14 · Pemetaan Menu (mengimpor produk)` | Setelah tombol impor | Loading penuh halaman | Otomatis lanjut ke baru diimpor |
| Baru diimpor | `T-14 · Pemetaan Menu (baru diimpor)` | Impor pertama selesai | Ringkasan "64 produk Pawoon berhasil diimpor · 0 dari 12 menu Ordexa terhubung". Banner warning "12 menu Ordexa belum punya produk POS". **Semua baris** berstatus Tidak dihubungkan dengan dropdown kosong ("Pilih menu Ordexa"). Tombol **Cocokkan Otomatis** (utama, hitam) dan Simpan Pemetaan (nonaktif). Tombol Perbarui Produk **tidak** tampil | Cocokkan Otomatis: hasil pencocokan otomatis. Mengisi dropdown manual |
| Hasil cocok otomatis | `T-14 · Pemetaan Menu (hasil pencocokan otomatis)` | Setelah Cocokkan Otomatis, belum disimpan | Baris yang namanya cocok terisi dan berstatus Terhubung (semua 12 menu Ordexa). Produk tanpa padanan tetap Tidak dihubungkan. Banner info "12 menu Ordexa dicocokkan otomatis berdasarkan kemiripan nama. Periksa kembali, lalu simpan pemetaan." Simpan Pemetaan aktif, Cocokkan Otomatis nonaktif | Ganti pilihan lewat dropdown. Simpan Pemetaan: semua terhubung |
| Semua terhubung | `T-14 · Pemetaan Menu (semua terhubung)` | Setelah Simpan Pemetaan | Ringkasan "12 dari 12 menu Ordexa terhubung". Tanpa banner peringatan. Toast Pemetaan disimpan. Pada onboarding: banner "Langkah 4 selesai · Berikutnya: Atur meja dan unduh kode QR" | Perbarui Produk dari POS: setelah diperbarui |
| Ada menu belum terhubung | `T-14 · Pemetaan Menu` | Ada menu Ordexa tanpa produk POS | Ringkasan "10 dari 12". Banner warning menyebut nama menunya. Baris yang belum terhubung di atas | Pilih menu di dropdown, Cocokkan Otomatis, Simpan Pemetaan. Perbarui Produk dari POS: toast tanpa perubahan |
| Setelah diperbarui | `T-14 · Pemetaan Menu (setelah perbarui produk)` | Perbarui Produk dari POS dari kondisi semua terhubung | Ringkasan "66 produk Pawoon". Banner info netral "2 produk baru ditemukan di Pawoon: ...". Produk baru di atas sebagai baris Tidak dihubungkan. Pemetaan lama tetap | Hubungkan produk baru ke menu Ordexa bila ingin dijual, lalu Simpan Pemetaan |
| Toast | `Toast · Pemetaan disimpan`, `Toast · Produk diperbarui` | Setelah aksi | Pesan singkat | Hilang otomatis |

Aturan inti:
1. **Yang diperingatkan hanya menu Ordexa yang belum punya produk POS**, karena menu itu belum tampil di menu Customer (C-01) sampai dipetakan. Aturan ini mencegah pesanan yang tidak bisa diteruskan ke POS (POS-6). Produk POS yang tidak terhubung ke menu mana pun **bukan kesalahan**; statusnya netral "Tidak dihubungkan" (garis putus-putus, tanpa warna peringatan).
2. **Jumlah produk POS dan menu Ordexa tidak harus sama.** Contoh: 64 produk Pawoon dan 12 menu Ordexa. Ringkasan di atas tabel membuat selisih itu terlihat.
3. **Cocokkan Otomatis** mencocokkan berdasarkan kemiripan nama, tidak menimpa pilihan yang sudah dibuat Owner, dan hasilnya baru berlaku setelah **Simpan Pemetaan**.
4. Dropdown berisi menu Ordexa. Menu yang sudah dipakai produk POS lain diberi tanda "sudah terpakai" supaya tidak ada dua produk menunjuk ke satu menu.
5. Setelah Cocokkan Otomatis, semua baris yang berhasil dicocokkan **seragam berstatus Terhubung**. Tidak ada status perantara seperti "disarankan". Owner memeriksa sendiri, lalu menyimpan.
6. **Perbarui Produk dari POS** hanya menambah produk baru dan **tidak menghapus** pemetaan yang sudah ada. Tombolnya hanya tampil bila daftar produk sudah ada (tidak tampil di state Baru diimpor dan Hasil cocok otomatis).
7. Bila belum ada menu Ordexa sama sekali, tidak ada yang bisa dipetakan **[Usulan]**: empty state "Belum ada menu di Ordexa" dengan tombol **Impor dari Pawoon** (membuka modal impor di T-05) dan tautan Tambah Menu.
8. Produk POS yang sudah terhubung lalu dihapus atau diganti nama di Pawoon: **[TBD]**. Usulan: baris ditandai "Produk tidak ditemukan di POS" dan menu terkait dianggap belum terhubung sampai dipilih ulang.
9. Satu menu hanya boleh terhubung ke satu produk POS (varian per ukuran dan sebagainya **[TBD]**).

Pintu masuk ke T-14: kartu langkah 4 di P-06, banner dan badge di T-05 ("Petakan di Pengaturan POS"), notifikasi T-15 ("menu belum punya produk POS"), dan langsung dari tab.

### 5.7.3 Log sinkronisasi (tanpa halaman)

Halaman T-11 Log Sinkronisasi **dihapus** (keputusan 10 November 2026): log tetap dicatat sistem, tetapi tidak ditampilkan di antarmuka Owner. Owner cukup melihat kolom "Terkirim ke POS" di T-02 dan T-03, blok Perlu tindakan di T-01, dan notifikasi T-15.

- Setiap percobaan kirim ke POS tercatat di tabel `log_sinkronisasi` (status, jumlah percobaan, pesan galat dari Pawoon, waktu) untuk penelusuran oleh pengembang (POS-8).
- Percobaan ulang otomatis berjeda bertahap (usulan 1, 5, 15 menit dan seterusnya) sampai batas waktu tertentu (usulan 1 jam). Nilai final jeda dan batas waktu **[TBD]**.
- Pengiriman ulang tidak boleh membuat pesanan ganda di POS (POS-10); sistem mencocokkan pesanan yang sama sebelum mengirim ulang.
- Kode T-11 tidak dipakai ulang supaya penomoran halaman lain tetap sama.

## 5.8 Meja dan QR: T-07 dan T-08

Aturan: tiap meja punya kode QR unik (misalnya "Kode QR: a7k2") yang membuka `/{tenant}/meja/{kode_meja}`. Kode QR dibuat otomatis saat meja disimpan.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada meja | `T-07 · Meja & QR` | Ada meja | Kartu meja (nama, kode QR, tanggal dibuat), pencarian, jumlah meja, tombol Tambah Meja dan Cetak QR | Tambah Meja: modal jumlah meja. Ubah atau hapus. Unduh QR. Cetak QR: T-08 |
| Belum ada meja | `T-07 · Meja & QR (belum ada meja)` | Belum ada meja | Empty state "Isi jumlah meja, nomor dan kode QR dibuat otomatis" | Tambah Meja |
| Tambah, form kosong | `T-07 · Tambah Meja (form kosong)` | Tambah Meja dibuka | Field Jumlah meja kosong, kotak "Meja baru" berisi "—", info "Sisa kuota: n meja", Simpan nonaktif | Mengisi jumlah |
| Tambah, terisi | `T-07 · Tambah Meja (terisi)` | Jumlah sudah diisi (contoh 3) | Pratinjau "Meja 13, Meja 14, Meja 15", info "Sisa kuota: 3 meja" | Simpan: setelah tambah |
| Jumlah melebihi kuota | tidak digambar | Jumlah lebih besar dari sisa kuota meja paket | Input error dan pesan "Melebihi sisa kuota paket (n meja)", Simpan nonaktif, tautan Ubah Paket ke T-13 **[Usulan]** | Memperbaiki jumlah atau Ubah Paket |
| Setelah tambah | `T-07 · Meja & QR (setelah tambah)`, `T-07 · Meja & QR (halaman 2)` | Setelah simpan | Halaman 1 tetap Meja 01 sampai 12 ("Menampilkan 1–12 dari 15 meja"); Meja 13 sampai 15 di halaman 2 berbadge Baru, masing-masing dengan QR sendiri; toast "3 meja ditambahkan (Meja 13–15)" | |
| Ubah | `T-07 · Ubah Meja` | Ubah pada meja | Data meja terisi | Simpan: setelah ubah |
| Setelah ubah | `T-07 · Meja & QR (setelah ubah)` | Setelah simpan | Perubahan tampil, toast Meja diubah | |
| Konfirmasi hapus | `T-07 · Hapus Meja (konfirmasi)` | Hapus pada meja | Dialog konfirmasi | Hapus: setelah hapus |
| Setelah hapus | `T-07 · Meja & QR (setelah hapus)` | Setelah dikonfirmasi | Meja hilang, toast Meja dihapus | |
| Cetak QR | `T-08 · Cetak Kode QR` | Cetak QR | Modal pilih layout dan pratinjau | Unduh PDF atau Cetak: toast QR diunduh (PDF) |
| Unduh satu QR | `Toast · QR meja diunduh` | Unduh QR pada satu meja | Toast | |
| Setup (meja pertama) | `T-07 · Tambah Meja (form kosong, meja pertama)`, `T-07 · Tambah Meja (meja pertama terisi)`, `T-07 · Meja & QR (meja pertama ditambahkan)`, `T-08 · Cetak Kode QR (1 meja)`, `Toast · Meja pertama ditambahkan`, `Toast · QR 1 meja diunduh (PDF)` | Onboarding langkah 5 (langkah terakhir) | Versi satu meja untuk alur setup, banner "Langkah 5 selesai · Semua langkah setup selesai" | Buka Ringkasan: T-01 |

Aturan tambah meja (input jumlah):
1. **Tidak ada form tambah satu meja dengan nama.** Owner hanya mengisi jumlah meja (angka bulat minimal 1). Menambah satu meja tetap lewat modal yang sama dengan jumlah 1.
2. **Penamaan otomatis "Meja NN"** (dua digit, misalnya Meja 01, Meja 13). Nama generik ini dipakai apa adanya; mengganti nama hanya lewat Ubah Meja dan tidak wajib.
3. **Nomor dilanjutkan dari nomor tertinggi.** Sistem mencari angka terbesar di antara meja tenant yang namanya berpola "Meja <angka>", lalu memberi nomor berurutan mulai dari angka itu + 1. Bila belum ada meja, mulai dari Meja 01. Contoh: ada Meja 01 sampai 12, tambah 3 menjadi Meja 13, 14, 15.
4. **Tidak boleh ada nama ganda.** Sebelum disimpan sistem memeriksa ulang bahwa tidak ada nama yang bentrok. Nomor yang kosong di tengah (misalnya Meja 07 pernah dihapus) tidak diisi ulang. Meja yang sudah diganti nama manual dan tidak berpola "Meja <angka>" tidak ikut dihitung **[Usulan]**.
5. **Meja yang sudah ada tidak disentuh.** Nama, kode QR, dan QR yang sudah tercetak tetap berlaku; hanya meja baru yang mendapat kode QR baru.
6. **Jumlah dibatasi sisa kuota meja paket** (contoh Basic 15 meja: sudah 12, maksimal tambah 3). Untuk paket tanpa batas, maksimal sekali tambah **[TBD]** (usulan 50).
7. Simpan bersifat satu kesatuan: semua meja baru dibuat sekaligus, atau tidak ada yang dibuat bila gagal.

Aturan tambahan:
- Menghapus meja membuat QR lama tidak lagi valid; pemindaian menampilkan C-10 "QR tidak dikenali" **[Usulan]**.
- Batas jumlah meja mengikuti paket (lihat 5.11).
- Ubah Meja tetap tersedia untuk mengganti nama satu meja; nama baru juga harus unik per tenant.

## 5.9 Laporan Penjualan: T-09

Ringkasan penjualan dari **pesanan yang masuk lewat Ordexa**.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Bulanan | `T-09 · Laporan Penjualan` | Ada data, periode Bulanan | Pilihan periode (Harian, Mingguan, Bulanan), KPI (pendapatan, jumlah pesanan dengan rincian QRIS dan tunai, rata-rata per pesanan, item terjual), grafik pendapatan per hari, menu terlaris, penjualan per kategori | Ganti periode. Ekspor |
| Harian | `T-09 · Laporan Penjualan (harian)` | Memilih Harian | Data hari terpilih | |
| Dropdown ekspor | `T-09 · Pilihan Ekspor (dropdown)` | Menekan Ekspor | Pilihan CSV atau Excel | Pilih: unduh, toast |
| Toast | `Toast · Laporan diunduh` | Setelah unduh | Pesan singkat | |
| Belum ada data | `T-09 · Laporan Penjualan (belum ada data)` | Belum ada penjualan | Empty state | |

Aturan: laporan hanya menghitung pesanan lunas yang tercatat di Ordexa. Pesanan yang dihapus kasir sebelum dibayar tidak masuk laporan.

## 5.10 Profil Usaha: T-12

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Terisi | `T-12 · Profil Usaha` | Profil sudah lengkap | Logo (PNG atau JPG maks. 1 MB), nama usaha, alamat, tautan halaman menu (misalnya `ordexa.id/kedai-rimbun`, dipakai semua QR meja), jam operasional per hari | Simpan Perubahan: tersimpan |
| Tersimpan | `T-12 · Profil Usaha (tersimpan)` | Setelah simpan | Toast Profil disimpan | |
| Belum lengkap | `T-12 · Profil Usaha (belum lengkap)` | Profil baru | Field kosong atau default | Mengisi |
| Toast | `Toast · Profil disimpan`, `Toast · Tautan disalin` | Setelah aksi | Pesan singkat | |
| Setup | `T-12 · Profil Usaha (setup, terisi)`, `T-12 · Profil Usaha (setup, tersimpan)` | Onboarding langkah 1 | Versi alur setup | Lanjut ke langkah 2 |

Aturan:
- Informasi ini tampil di halaman pemesanan Customer dan di struk digital.
- **Jam operasional:** di luar jam yang diatur, Customer melihat halaman tutup (C-10 varian tenant tutup).

## 5.11 Langganan dan Tagihan: T-13

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Aktif | `T-13 · Langganan & Tagihan` | Langganan Aktif | Kartu paket aktif (nama, harga per bulan, tanggal berakhir), chip status, pemakaian paket (menu aktif dan meja aktif terhadap batas), riwayat tagihan (tanggal, periode, paket, nominal, metode, status, unduh bukti) | Perpanjang. Ubah Paket. Unduh bukti |
| Masa tenggang | `T-13 · Langganan & Tagihan (masa tenggang)` | Jatuh tempo terlewati, belum bayar | Chip Masa Tenggang (warning), tanggal berakhir dan batas tenggang, banner tagihan belum dibayar dengan tombol Perpanjang Sekarang | Perpanjang |
| Bayar QRIS (Perpanjang) | `T-13 · QRIS Perpanjang` | Menekan Perpanjang (juga Perpanjang Sekarang saat Masa Tenggang) | Modal kode QR, hitung mundur, total | Otomatis berhasil lewat webhook |
| Berhasil (Perpanjang) | `T-13 · Perpanjangan Berhasil`, `T-13 · Langganan & Tagihan (diperpanjang)` | Webhook sukses | Konfirmasi, kartu paket dengan tanggal baru, riwayat tagihan bertambah | |
| Ubah paket | `T-13 · Ubah Paket (belum memilih paket)`, `T-13 · Ubah Paket (Pro dipilih)` | Menekan Ubah Paket | Daftar paket, tombol bayar nonaktif sampai ada paket baru terpilih | Pilih paket, lalu bayar |
| Bayar QRIS (Ubah Paket) | `T-13 · QRIS Paket Pro` | Menekan Lanjut ke Pembayaran setelah memilih paket | Modal kode QR, hitung mundur, total | Otomatis berhasil lewat webhook |
| Berhasil (Ubah Paket) | `T-13 · Ganti Paket Berhasil`, `T-13 · Langganan & Tagihan (paket Pro)` | Webhook sukses | Paket baru aktif | |
| Unduh bukti | `Toast · Bukti diunduh` | Menekan Unduh pada riwayat | Toast | |

Aturan:
- Perpanjangan **manual** setiap periode. Tidak ada auto-debit di MVP.
- Sistem mengirim pengingat beberapa hari sebelum berakhir (notifikasi T-15 dan email). Setelah jatuh tempo, status menjadi **Masa Tenggang** (durasi **[TBD]**; wireframe memakai contoh beberapa hari), lalu **Berakhir** bila tenggang habis.
- **Masa Tenggang:** dasbor tetap penuh dengan banner pengingat. **Berakhir:** akses dasbor dibatasi hanya ke T-13 sampai pembayaran, dan Customer melihat C-10 (tenant tutup).
- Pembayaran hanya lewat QRIS: tidak ada langkah pilih metode atau pilih bank. Pembayaran sukses dikonfirmasi lewat webhook Midtrans, tanpa tombol simulasi.
- Pemakaian paket menampilkan menu dan meja terhadap batas (contoh "12 dari 50 menu", "12 dari 15 meja"). Peringatan muncul saat kuota hampir penuh dan menyarankan paket lebih tinggi. Perilaku saat kuota penuh (tombol Tambah dinonaktifkan atau diarahkan ke Ubah Paket) **[Usulan]**.
- Bila belum memilih paket baru di Ubah Paket, tombol bayar nonaktif.

## 5.12 Notifikasi: T-15

Panel muncul dari lonceng di top bar Owner. Tidak ada di sisi Super Admin.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada notifikasi | `Notifikasi (panel)` | Ada notifikasi | Daftar item (judul, keterangan, waktu). Belum dibaca bertanda titik primary | Tiap item mengarah ke halaman terkait (lihat tabel) |
| Belum ada | `Notifikasi (belum ada)` | Tidak ada notifikasi | Empty state "belum ada notifikasi" | |

Jenis notifikasi dan tujuannya:

| Notifikasi | Pemicu | Tujuan |
| --- | --- | --- |
| Pesanan baru | Pesanan lunas baru masuk | T-02 |
| Gagal terkirim ke POS | Pengiriman tetap gagal setelah percobaan otomatis | T-02 filter Gagal Terkirim |
| Langganan akan berakhir atau masuk Masa Tenggang | Beberapa hari sebelum jatuh tempo, dan saat masuk tenggang | T-13 |
| Menu belum punya produk POS | Ada menu Ordexa tanpa produk POS | T-14 |

---

# 6. POV Customer (tanpa akun)

Customer tidak membuat akun. Masuk lewat QR meja, ukuran mobile 390x844. Semua halaman dibuka pada tenant yang sedang aktif. Satu section Figma per alur: **01 Pesan & Bayar QRIS, 02 Bayar Tunai di Kasir, 03 Riwayat, 04 Gagal**.

## 6.1 Aturan umum Customer

| Aturan | Penjelasan |
| --- | --- |
| Identitas | Customer dikenali lewat email yang diisi di checkout dan sesi di perangkat. Tidak ada kata sandi |
| Konteks meja | Nomor meja berasal dari QR dan dibawa sampai pesanan dibuat |
| Metode bayar | Hanya **QRIS** dan **Bayar di Kasir** (tunai). Virtual Account tidak dipakai di mana pun pada MVP |
| Pesanan sampai ke kasir | Pesanan QRIS diteruskan ke POS setelah webhook sukses. Pesanan tunai diteruskan ke POS langsung sebagai pesanan **belum dibayar**, lalu tampil di tab Pesanan Owner setelah kasir mengonfirmasi pembayaran |
| Menu habis | Tetap tampil, tidak dapat ditambahkan ke keranjang |
| Menu belum terhubung ke produk POS | Menu belum tampil di menu Customer (C-01) sampai dipetakan, jadi Customer tidak bisa memesannya dan tidak ada pesanan yang tertahan karena belum dipetakan (POS-6). Begitu dipetakan dan disimpan di T-14, menu langsung tampil |
| Tambah pesanan | Dari C-07, Customer dapat memesan lagi di meja yang sama. Hasilnya **pesanan baru dengan kode baru**, bukan menambah pesanan lama |
| Tampilan desktop | C-13 hanya C-01 yang dibuka di desktop dan tampil sebagai satu kolom ponsel di tengah layar |

## 6.2 C-01 Menu dan C-02 Detail Item

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Menu normal | QR valid, tenant buka | Nama dan meja, daftar menu dikelompokkan per kategori (urut nama), foto, harga, tombol tambah. Keranjang mengambang bila ada isi | Ketuk item: C-02. Lihat Keranjang: C-03. Ikon riwayat: C-11 atau C-12 |
| Item habis | Item ditandai tidak tersedia | Item diredupkan, tanda Habis, tidak bisa ditambah | Tidak ada |
| Detail item (C-02) | Mengetuk item | Bottom sheet: foto, deskripsi, grup opsi (wajib atau tidak, tambahan harga), catatan, jumlah | Tambah ke Keranjang |
| Opsi wajib belum dipilih | Grup opsi Wajib kosong | Tombol tambah nonaktif sampai terpenuhi | Memilih opsi |
| QR tidak dikenali atau tenant tutup | Respons dari C-01 | C-10 | Lihat 6.7 |

## 6.3 C-03 Keranjang dan C-04 Checkout

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Keranjang berisi | Ada item | Daftar item (opsi, catatan, jumlah), subtotal | Ubah jumlah, hapus item, Lanjut ke Pembayaran: C-04 |
| Keranjang kosong | Semua item dihapus | Empty state dan ajakan kembali ke menu | Kembali ke C-01 |
| Checkout, belum diisi | Dari C-03 | Ringkasan pesanan, kolom email, dua pilihan metode (QRIS, Bayar di Kasir) | Mengisi email dan memilih metode |
| Email tidak valid | Format salah | Pesan galat di bawah kolom, tombol Bayar tidak jalan | Memperbaiki |
| Siap bayar | Email valid dan metode dipilih | Tombol Bayar aktif | QRIS: C-05. Bayar di Kasir: C-06 |

Aturan: email wajib karena dipakai untuk struk dan akses riwayat. Pesanan dibuat saat tombol Bayar ditekan, dengan status **Menunggu Pembayaran** (QRIS) atau **Menunggu Pembayaran Tunai** (Bayar di Kasir).

## 6.4 Pembayaran

### C-05 Pembayaran QRIS

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Menunggu bayar | Setelah Bayar dengan QRIS | Kode QRIS dari Midtrans, nominal, kode pesanan, hitung mundur | Halaman memantau status. Webhook sukses: C-07 |
| Gagal atau waktu habis | Pembayaran ditolak atau hitung mundur habis | Berpindah ke C-08 | Lihat C-08 |

Batas waktu pembayaran (contoh sekitar 10 menit di wireframe) **[TBD]**.

### C-06 Instruksi Bayar di Kasir

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Instruksi | Memilih Bayar di Kasir | Kode pesanan besar, nomor meja, total, langkah: sebutkan kode ke kasir lalu bayar | Lihat Status Pesanan: C-07 |

Aturan tunai (PRD 7.2):
- Pesanan langsung diteruskan ke POS sebagai pesanan **belum dibayar**, sehingga kasir dan dapur bisa melihatnya.
- Customer membayar di kasir. Pembayaran diproses di POS Pawoon, bukan di Ordexa.
- Setelah kasir mengonfirmasi pembayaran, status tersinkron ke Ordexa, C-07 menjadi **Pesanan Diterima**, dan baru saat itu pesanan tampil di tab Pesanan Owner.
- Bila kasir menghapus pesanan di POS sebelum dibayar, pesanan tidak pernah masuk ke Owner.

### C-08 Pembayaran Gagal atau Kedaluwarsa

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Gagal | Pembayaran QRIS ditolak | Penjelasan gagal, kode pesanan | Coba Lagi (QRIS baru), Bayar di Kasir: C-06, Batalkan Pesanan |
| Kedaluwarsa | Hitung mundur habis | Penjelasan waktu habis | Sama seperti di atas |

Aturan:
- C-08 adalah **state dari proses pembayaran**, bukan tujuan navigasi biasa.
- Selama di C-08 pesanan **belum diteruskan ke POS maupun dapur**.
- Batalkan Pesanan mengubah status menjadi **Dibatalkan**, kembali ke C-01. Pesanan itu tetap tampil di riwayat Customer (C-11) berstatus Dibatalkan.
- Bila QRIS ternyata dibayar setelah kedaluwarsa **[TBD]**: usulan sistem menolak pembayaran itu atau mengembalikan dana lewat Midtrans.

## 6.5 C-07 Status Pesanan

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Menunggu Pembayaran | Pesanan QRIS belum lunas (jarang terlihat) | Status dan kode | Kembali ke C-05 |
| Menunggu Pembayaran Tunai | Dari C-06, kasir belum konfirmasi | Pesan "tunjukkan kode ke kasir" | Menunggu. Pembaruan otomatis |
| Pesanan Diterima | Pembayaran tercatat (webhook atau konfirmasi kasir) | Status, kode, meja, rincian item, total | Lihat Struk: C-09. Tambah Pesanan: C-01 |
| Selesai | Pesanan selesai (kasir menutup transaksi) | Status Selesai | Lihat Struk |
| Dibatalkan | Pesanan dibatalkan (kedaluwarsa, Customer batal, atau kasir) | Status Dibatalkan | Kembali ke menu |

Aturan:
- Tautan "Lihat Struk" aktif **setelah pembayaran tercatat**.
- Tidak ada status Diproses dan Siap Disajikan. Struk yang dicetak kasir diteruskan ke dapur di luar sistem, jadi staf dapur tidak memperbarui status apa pun di Ordexa.
- Pembatalan **hanya dilakukan kasir di POS**, bukan Owner di Ordexa.

## 6.6 Riwayat: C-09, C-11, C-12

| Halaman | State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| C-11 Riwayat | Ada transaksi | Sesi ada atau tautan akses valid | Daftar transaksi tenant ini, terbaru di atas, filter tanggal dan status | Pilih transaksi: C-09 |
| C-11 Riwayat | Kosong | Belum ada transaksi | Empty state | |
| C-12 Akses | Awal | Tidak ada sesi di perangkat | Kolom email | Kirim Tautan Akses |
| C-12 Akses | Terkirim | Setelah kirim | Pesan cek email | Buka tautan di email: C-11 |
| C-12 Akses | Kedaluwarsa | Tautan lewat batas waktu | Pesan tautan tidak berlaku | Kirim tautan baru |
| C-09 Struk | Struk digital | Dari C-07 atau C-11, pembayaran tercatat | Rincian transaksi, pembayaran, total | Kirim Ulang Struk ke Email, Kembali |
| C-09 Detail | Detail transaksi | Transaksi belum lunas atau dibatalkan | Detail tanpa struk | Kembali |

Aturan:
- Tautan akses riwayat bersifat sementara (signed URL), berlaku **15 menit**.
- Riwayat hanya memuat transaksi pada tenant yang sedang dibuka.
- Sesi dan akses riwayat lintas perangkat bergantung pada email yang sama.

## 6.7 C-10 Halaman Error

| Varian | Kapan tampil | Yang tampil | Aksi |
| --- | --- | --- | --- |
| QR tidak dikenali | Kode meja tidak ada, meja dihapus, atau salah | Pesan "QR tidak dikenali", saran memindai ulang atau bertanya ke staf | Tidak ada tautan lanjut |
| Tenant tutup | Di luar jam operasional, langganan **Berakhir**, atau tenant ditangguhkan atau nonaktif | Pesan kedai sedang tutup. Isi pesan tidak membocorkan alasan internal | Tidak ada |

C-10 adalah respons error dari C-01, bukan halaman yang dituju dari menu.

---

## 6.8 Daftar Frame Figma Customer

| Alur (section) | Frame |
| --- | --- |
| 01 Pesan & Bayar QRIS | `C-01 · Menu`, `C-01 · Menu (Es Kopi ditambahkan)`, `C-02 · Detail Item (bottom sheet)`, `C-03 · Keranjang`, `C-04 · Checkout (QRIS)`, `C-05 · Pembayaran QRIS`, `C-07 · Status Pesanan (Diterima)`, `C-09 · Struk Digital`, `C-01 · Menu (pesanan susulan, ada pesanan aktif)` |
| 02 Bayar Tunai di Kasir | `C-04 · Checkout (Bayar di Kasir)`, `C-06 · Instruksi Bayar di Kasir`, `C-07 · Status Pesanan (Menunggu Tunai)`, `C-07 · Status Pesanan (Diterima · tunai)` |
| 03 Riwayat | `C-12 · Akses Riwayat (isi email)`, `C-12 · Akses Riwayat (tautan terkirim)`, `Simulasi · Email Tautan Akses`, `C-11 · Riwayat Transaksi`, `C-11 · Filter Riwayat (bottom sheet)`, `C-09 · Struk Digital (email gagal terkirim)`, `C-09 · Toast kirim ulang (overlay)` |
| 04 Gagal | `C-08 · Pembayaran Gagal / Kedaluwarsa`, `C-08 · Konfirmasi Batal (bottom sheet)`, `C-10 · Error (QR tidak dikenali)`, `C-10 · Error (tenant tutup)` |

Catatan: frame C-07 hanya punya state Menunggu Tunai dan Diterima (Diproses dan Siap Disajikan sudah dihapus, 10 November 2026). Frame "bantu buka" dan "bantu tutup" ada untuk C-02, C-08, dan C-11. `Simulasi · Email Tautan Akses` hanya alat bantu prototype.

---

# 7. Aturan Sistem dan Integrasi

## 7.1 Kapan pesanan dikirim ke POS

| Jenis | Saat pengiriman |
| --- | --- |
| QRIS | Setelah webhook Midtrans sukses (pesanan lunas) |
| Tunai | Langsung setelah pesanan dibuat, sebagai pesanan belum dibayar. Setelah kasir mengonfirmasi pembayaran, Ordexa membaca statusnya dan pesanan tampil di tab Pesanan Owner (log "Kirim pembayaran" atau "Baca status") |

Pesanan QRIS yang belum lunas tidak diteruskan.

## 7.2 Pengiriman gagal dan percobaan ulang

1. Kirim gagal: sistem mencoba ulang otomatis dengan jeda bertahap sampai batas waktu (selama itu kolom Terkirim ke POS menampilkan Mengirim…).
2. Batas waktu tercapai dan masih gagal: kolom Terkirim ke POS menjadi **Gagal** (muncul di tab Gagal Terkirim), blok Perlu tindakan di T-01, banner di T-02, notifikasi T-15.
3. Owner memilih Kirim ulang (T-02) atau memperbaiki penyebab (kredensial di T-04) lalu kirim ulang.
4. Pengiriman ulang tidak boleh menggandakan pesanan di POS (idempotensi, POS-10).
5. Bila tetap gagal, Owner menginput pesanan manual di POS.

## 7.3 Sinkronisasi dari POS

- Ordexa membaca status transaksi dari Pawoon secara berkala (polling `GET /transactions`).
- Dipakai untuk: konfirmasi pembayaran tunai oleh kasir, pembatalan oleh kasir.
- Pawoon tidak menyediakan status dapur, dan platform memang tidak memakai status Diproses atau Siap Disajikan.

## 7.4 Token dan kredensial POS

- Token akses Pawoon diperpanjang otomatis.
- Bila token tidak dapat diperbarui (kredensial dicabut), status POS menjadi bermasalah, Owner diminta Ganti Kredensial di T-04.
- Kredensial disimpan terenkripsi dan tidak pernah ditampilkan utuh.

## 7.5 Pembayaran langganan

- Hanya QRIS via Midtrans (tanpa Virtual Account dan tanpa langkah pilih metode).
- Hasil selalu dari webhook, tidak ada simulasi di produk nyata.
- Perpanjangan manual. Siklus status di 2.4.

---

# 8. Matriks Kondisi Lintas Peran

Satu kondisi dan dampaknya di tiap peran. Gunakan tabel ini untuk memeriksa konsistensi saat membuat fitur baru.

| Kondisi | Super Admin | Owner | Customer |
| --- | --- | --- | --- |
| Tenant **Ditangguhkan** oleh Super Admin | Status di S-02, bisa Aktifkan kembali | Akses dasbor **[TBD]**, usulan: hanya melihat pesan penangguhan | C-10 tenant tutup |
| Tenant **Nonaktif** (tenggang habis) | Status di S-02 | Akses dibatasi ke T-13 sampai bayar | C-10 tenant tutup |
| Langganan **Masa Tenggang** | Terlihat di S-02 | Banner di T-01, chip di T-13 | Normal, bisa memesan |
| Langganan **Berakhir** | Terlihat di S-02 | Akses dibatasi ke T-13 | C-10 tenant tutup |
| POS **terputus** atau nonaktif | Tidak ada tampilan | T-04 nonaktif, kartu Integrasi POS di T-01 | Pesanan baru tidak dapat diteruskan **[TBD]**: usulan menu tetap tampil, Owner diperingatkan |
| Kirim ke POS **gagal** | Tidak ada | Banner, Gagal Terkirim, notifikasi | Tetap melihat Pesanan Diterima karena sudah bayar |
| Menu **habis** | Tidak ada | Toggle di T-05 | Tampil redup, tidak bisa dipesan |
| Menu **belum terhubung** ke produk POS | Tidak ada | Badge dan banner di T-05, banner di T-14, notifikasi | Tidak tampil di C-01 sampai dipetakan (PRD MNU-6) |
| POS **belum terhubung** saat Owner mengisi menu | Tidak ada | Impor dari Pawoon nonaktif, Tambah Manual tetap bisa (T-05) | Menu belum tampil karena belum terhubung ke produk POS |
| Pesanan tunai **dihapus kasir** sebelum dibayar | Tidak ada | Tidak pernah muncul | C-07 tetap menunggu atau Dibatalkan **[TBD]** |
| Pesanan **dibatalkan kasir** setelah lunas | Tidak ada | Tidak ada tab Dibatalkan di Owner **[TBD]** | Status Dibatalkan **[TBD]** |
| QRIS dibayar **setelah kedaluwarsa** | Tidak ada | **[TBD]** | **[TBD]**, usulan ditolak atau refund |
| Di **luar jam operasional** | Tidak ada | Mengatur di T-12 | C-10 tenant tutup |
| Kuota paket **hampir penuh** | Batas paket di S-04 | Peringatan di T-13 dan tombol Tambah | Tidak ada |
| Paket **diubah** Super Admin | Edit di S-04 | Berlaku pada pembayaran berikutnya **[TBD]** | Tidak ada |

---

# 9. Daftar Terbuka dan Ketidaksesuaian

## 9.1 Daftar [TBD]

| No | Hal yang belum diputuskan | Dampak | Usulan |
| --- | --- | --- | --- |
| 1 | **Diputuskan** (10 November 2026): tidak ada status Diproses dan Siap Disajikan; dapur bekerja dari struk cetak kasir di luar sistem | C-07, status pesanan | Tidak ada tindakan lagi |
| 2 | **Diputuskan:** pesanan dibatalkan kasir tidak ditampilkan di Owner (tidak ada tab Dibatalkan, tidak masuk T-02, T-10, dan laporan T-09); Customer tetap melihat status Dibatalkan | T-02, T-09, C-07 | Tidak ada tindakan lagi |
| 3 | Produk POS dihapus atau diganti nama di Pawoon | T-14 | Tandai "Produk tidak ditemukan di POS" |
| 4 | Pemetaan satu menu ke banyak produk (varian ukuran) | T-14, MNU-6 | Tetap 1:1 untuk MVP |
| 5 | Durasi Masa Tenggang | T-13, C-10 | Tentukan di PRD |
| 6 | Jeda dan batas waktu percobaan ulang otomatis | sistem (tanpa halaman) | Jeda bertahap 1, 5, 15 menit, batas 1 jam |
| 7 | Batas waktu QRIS | C-05 | Contoh 10 menit |
| 8 | Perilaku saat POS terputus (Customer) | C-01 | Menu tetap tampil, Owner diperingatkan |
| 9 | **Diputuskan** (PRD MNU-6): menu yang belum terhubung ke produk POS tidak ditampilkan di menu Customer | C-01 | Tidak ada tindakan lagi |
| 11 | QRIS dibayar setelah kedaluwarsa | C-08 | Tolak atau refund |
| 12 | Akses Owner saat tenant ditangguhkan | Semua T- | Pesan penangguhan saja |
| 13 | Kriteria selesai tiap langkah onboarding | P-06 | Lihat tabel 5.3 |
| 14 | Produk bervarian di Pawoon saat impor menu | Modal Impor Menu, T-14 | Tiap varian jadi baris dan menu tersendiri |
| 15 | Produk tanpa kategori di Pawoon saat impor | Modal Impor Menu | Masuk kategori "Lainnya" |

## 9.2 Teks wireframe yang belum sesuai aturan

Tidak ada. Inventaris terakhir (10 November 2026) tidak menemukan teks wireframe yang bertentangan dengan dokumen ini. Teks "Kirim ulang atau input manual di kasir" di T-01 dan T-02 sudah sesuai alur kegagalan POS (PRD 7.6), dan kartu laporan "Pesanan dibatalkan" di T-09 sudah diganti "Item terjual".

---

# 10. Lampiran: Konvensi Figma

| Konvensi | Aturan |
| --- | --- |
| Ukuran | Desktop 1440x960 (Landing boleh lebih tinggi), mobile 390x844 |
| Struktur | Page per peran (Super Admin, Admin Tenant/Owner, Customer, Design System). Satu section per tab sidebar |
| Nama frame | Kode halaman, titik tengah, nama, lalu state di kurung, misalnya `T-14 · Pemetaan Menu (baru diimpor)`. Section tidak memakai kode halaman |
| State kosong | Baris paling bawah section, bernama "(kosong)" atau "(belum ada ...)" |
| Toast | Overlay prototype, hilang otomatis 2,5 detik |
| Frame bantu | Berakhiran "bantu buka" dan "bantu tutup", untuk animasi panel dan drawer. Jangan dihapus |
| Navigasi prototype | NAVIGATE harus antar frame tingkat atas yang berbeda; overlay untuk toast dan modal |
| Gaya | Wireframe grayscale (Inter, teks hitam, border tipis). Garis putus-putus hanya untuk badge "Belum dipetakan" atau "Tidak dihubungkan" |
| Dropdown kosong | Border solid, placeholder teks (bukan putus-putus) |
