# Checklist Frontend

Urutan kerja frontend per sprint, dari atas ke bawah. Ruang lingkup fitur tetap mengikuti [rencana.md](rencana.md); file ini hanya memecahnya jadi langkah yang bisa dicentang. Pasangannya: [checklist-backend.md](checklist-backend.md).

**Cara pakai**

- Kerjakan berurutan. Langkah di bawah bergantung pada langkah di atasnya kecuali diberi tanda ∥ (boleh paralel).
- Selesai satu langkah: ganti `[ ]` jadi `[x]`. Bila ditunda, biarkan kosong dan tambahkan `(ditunda ke Sprint n)`.
- Setiap halaman: baca frame Figma-nya lewat Figma MCP dulu (lihat [AGENTS.md](../../AGENTS.md) 1.4), kerjakan **semua state** di tabel state file modul (normal, kosong, gagal, toast). Daftar item di bawah adalah pengingat state yang mudah terlewat, bukan pengganti tabel state di file modul.
- **Definisi selesai sebuah halaman:** semua toast, banner, state kosong/gagal, dan galat validasi di tabel state modulnya tampil dari data atau flash backend, bukan teks tetap di Blade.
- **Microcopy (teks di layar):** samakan dengan frame Figma: judul, label tombol, pesan, empty state, dan toast diambil dari `get_design_context`, jangan mengarang. Hanya bila state **tidak digambar** di Figma (galat validasi, tautan tidak valid, halaman error, dan sejenisnya) boleh menulis sendiri, dengan syarat bahasa Indonesia yang jelas, ringkas, dan ramah (UX friendly): sebut apa yang terjadi dan apa yang perlu dilakukan, Customer disapa "kamu". Teks buatan sendiri diberi komentar `{{-- teks sendiri: tidak ada di Figma --}}` supaya mudah dicari dan diganti bila desainnya ditambahkan.
- Bila backend belum siap, slice dulu dengan data dummy, lalu sambungkan saat langkah backend pasangannya tercentang.
- Label: **W** = Wajib, **P** = Penting (boleh digeser bila waktu mepet, lihat catatan sprint).
- Figma: **DS** = page Design System, **SA** = Super Admin, **OW** = Admin Tenant/Owner, **CU** = Customer.

---

## Sprint 1: Fondasi, Akun, Registrasi, Langganan

### 1.1 Fondasi tampilan · [design](../design.md) · Figma DS

Letak file dan penamaan variabel: [struktur-kode.md](../struktur-kode.md) 10.2. Nama variabel = code syntax Figma (DS/01–DS/03).

- [x] **W** `resources/css/app.css` jadi file import saja (`tailwindcss`, font, `tokens/*`, `base.css`, `@source`)
- [x] **W** `tokens/colors.css`: primitif + alias (`@theme inline`), reset warna bawaan yang tidak dipakai
- [x] **W** `tokens/typography.css`: font + 17 text style (`text-h2`, `text-body-sm`, ...; mono lewat `@utility`)
- [x] **W** Font self-host: `npm i @fontsource-variable/manrope @fontsource/jetbrains-mono`; hapus Instrument Sans dan link fonts.bunny.net
- [x] **W** `tokens/spacing.css` (termasuk token layout seperti `customer-max-width`, `sidebar-width`), `tokens/radius.css`, `tokens/shadows.css`, `tokens/motion.css`
- [x] **W** `base.css`: body, heading, focus ring, tabular-nums
- [x] **W** Ikon: 64 SVG Lucide di `resources/svg/icons/` + `icon.blade.php`
- [x] **W** Interaktivitas ringan (modal, dropdown, tab, bottom sheet, toast hilang otomatis ±3 detik, hitung mundur, polling status, salin tautan): Alpine.js (`npm i alpinejs`, diinisialisasi di `resources/js/app.js`, dibundel Vite, tanpa CDN), polling dengan `fetch`; tanpa framework SPA (keputusan 24 Nov 2026)
- [x] **W** Helper format tampilan di satu tempat (`app/Support/Format.php`): Rupiah `Rp22.000`, jam `10.42`, tanggal `6 Nov 2026`; semua view memakainya, tidak ada format manual di Blade
- [x] **W** Paginator Laravel dirender lewat `x-navigation.pagination` ("Menampilkan 1–5 dari N <jenis data>", Sebelumnya/Berikutnya nonaktif di ujung)

Komponen dasar (letak, tag, dan padanan Figma: [struktur-kode.md](../struktur-kode.md) 10.1). Komponen pola per aktor (`customer/`, `owner/`, `super-admin/`, `public/`, `shared/`) dibuat bersama halaman pertama yang memakainya di sprint masing-masing. Setiap komponen mencakup semua variasi di Figma (varian properti dan State Default, Hover, Pressed, Focus, Error, Disabled, Loading); loading tombol: spinner di kiri label, ukuran tetap, klik nonaktif.

- [x] **W** `action/` (4): button (40 / 52 / 44 / 28), icon-button, link, button-group
- [x] **W** `form/` (13): field, input, search-input, secret-input, select (dengan label 44 / tanpa label 40), textarea, checkbox, radio, toggle, option-row, stepper, image-upload, chip
- [x] **W** `feedback/` (10): badge, status-pill-pos, count-pill, alert, banner, setup-banner, toast, spinner, progress-bar, empty-state
- [x] **W** `navigation/` (13): logo, nav-item, tabs (+ item), segmented (+ item), pagination, dropdown (+ item), notification-button, sidebar, top-bar, public-navbar
- [x] **W** `data/` (14): avatar, card, kpi, menu-photo, table (+ header-cell, cell, row, group-row), bar-chart, list-item-card, notification-item, info-row, qr-code
- [x] **W** `overlay/` (6): scrim, modal (440/600/720), confirm-dialog (440/480), side-panel (form 640 / detail 560), bottom-sheet, notification-panel

### 1.2 Layout · [design](../design.md) · Figma OW, SA

- [x] **W** Layout publik / auth (split)
- [x] **W** Layout `dashboard` peran Owner: sidebar 248px, top bar nama + avatar, ikon lonceng, tombol Keluar di bawah sidebar
- [x] **W** Layout `dashboard` peran Super Admin: sidebar, top bar tanpa lonceng
- [x] **W** Responsif dasbor: di bawah `lg` sidebar menjadi drawer dari tombol burger; tabel lebar scroll horizontal di dalam container (T-02 dan T-03 juga untuk tablet)
- [x] **W** Slot banner di bawah page header (urutan setup, error, peringatan, info; maksimal dua sekaligus; tidak bisa ditutup), diisi dari data ([design](../design.md) 9.4)
- [x] **W** Semua layout (publik, auth, dashboard, customer) membaca `session('toast')` sekali dan merender `<x-feedback.toast>` (`variant`, `message`); halaman tidak merender toast sendiri
- [x] **P** Halaman error umum (404, 403, 419, 429, 500) memakai layout auth/publik + `empty-state`; tidak digambar di Figma, jadi teks sendiri dan komponen yang sudah ada saja (keputusan 24 Nov 2026)

### 1.3 Login dan sandi · P-04, P-05, P-07 · [login-sandi](../modul/publik/login-sandi.md) · Figma OW / SA

> Tampilan selesai dan tersambung ke backend 27 Nov 2026. Data dan kontraknya: [struktur-kode.md](../struktur-kode.md) 10.6.

- [x] **W** P-04 form login (terisi dan kosong)
- [x] **W** P-04 pesan galat: email atau kata sandi salah, terlalu banyak percobaan, tenant ditangguhkan atau nonaktif (tidak digambar, teks sendiri; tidak membocorkan alasan internal)
- [x] **P** P-05 lupa kata sandi (3 state: kosong, terisi, tautan terkirim)
- [x] **P** P-07 atur kata sandi baru (3 state: kosong, terisi, berhasil) + state tautan tidak valid (tidak digambar, teks sendiri; tombol Minta Tautan Baru ke P-05)

### 1.4 Landing · P-01 · [landing-registrasi](../modul/publik/landing-registrasi.md)

> Tampilan selesai dan tersambung ke backend 27 Nov 2026. Data dan kontraknya: [struktur-kode.md](../struktur-kode.md) 10.6.

- [x] **W** Navbar publik, hero, cara kerja, fitur, integrasi POS, harga (data paket), FAQ, CTA gelap, footer
- [x] **W** Tautan: Mulai Sekarang dan Daftar ke P-02, Masuk ke P-04

### 1.5 Registrasi · P-02, P-03 · [landing-registrasi](../modul/publik/landing-registrasi.md)

> Tampilan selesai dan tersambung ke backend 27 Nov 2026. Data dan kontraknya: [struktur-kode.md](../struktur-kode.md) 10.6.

- [x] **W** P-02 form akun dan usaha (langkah 1 dari 2): kosong, terisi, galat inline (email sudah terdaftar, format, kata sandi)
- [x] **W** P-03 pilih paket (langkah 2 dari 2): belum pilih paket (tombol bayar nonaktif), paket terpilih (border tebal primary, ringkasan harga)
- [x] **W** Komponen `shared/qris-modal` (isi `shared/qris-panel`): QR, hitung mundur, total, kode referensi, cek status otomatis (dipakai ulang di T-13)
- [x] **W** Tampilan gagal dan kedaluwarsa (modal QRIS), batal kembali ke P-03
- [x] **W** P-03 Pembayaran Berhasil: konfirmasi + tombol menuju dasbor (P-06)

### 1.6 Langganan · T-13 · [langganan](../modul/owner/langganan.md) · Figma OW

> Tampilan selesai dan tersambung ke backend 27 Nov 2026. Data dan kontraknya: [struktur-kode.md](../struktur-kode.md) 10.6.

- [x] **W** Kartu paket aktif: nama, harga per bulan, tanggal berakhir, chip status
- [x] **W** Pemakaian paket (menu aktif dan meja aktif terhadap batas)
- [x] **W** Tabel riwayat tagihan (tanggal, periode, paket, nominal, metode, status), pagination 5
- [x] **P** Unduh bukti pada riwayat + toast "Bukti diunduh" (backend: lihat checklist backend 1.7)
- [x] **W** Perpanjang memakai `shared/qris-modal`, lalu state Perpanjangan Berhasil (tanggal baru, riwayat bertambah, toast)
- [x] **W** Ubah Paket: daftar paket, tombol bayar nonaktif sampai paket baru dipilih, `shared/qris-modal`, lalu state Ganti Paket Berhasil

### 1.7 Email · [produk](../produk.md) 8.1

> Tema dan template selesai 27 Nov 2026; Mailable dan pengirimannya dikerjakan backend ([struktur-kode.md](../struktur-kode.md) 10.7). Belum diuji di klien email sungguhan.

Email tidak bisa memakai class Tailwind. Semua email memakai Laravel Markdown Mail dengan satu tema (`resources/views/vendor/mail/html/themes/ordexa.css`, dipilih di `config/mail.php`), nilai hex diambil dari token Figma; ini satu-satunya pengecualian aturan CSS (keputusan 24 Nov 2026). Teks dan urutan isi mengikuti produk.md 8.1 dan modul terkait; Figma hanya menggambar email tautan akses riwayat (frame `Simulasi ·`, dipakai sebagai acuan teks, bukan untuk di-slice).

- [x] **W** Tema email tunggal `resources/views/vendor/mail/html/themes/ordexa.css` (warna dari token Figma: `primary-default`, `text-primary`, `bg-background`, `border-default`, tidak ada warna di luar token) dan komponen Markdown Mail yang dipakai semua template
- [x] **W** Template email aktivasi akun (tombol ke P-04 atau dasbor)
- [x] **P** Template email tautan reset kata sandi (tombol ke P-07, masa berlaku)

### Selesai Sprint 1

- [x] Semua halaman Sprint 1 dicek terhadap frame Figma dan tersambung ke backend
- [x] Teks di layar cocok dengan Figma; teks buatan sendiri berpenanda dan ringkas
- [x] Dasbor dicek di lebar desktop dan di bawah `lg` (drawer sidebar)

---

## Sprint 2: Setup Owner sampai Siap Jualan

### 2.1 Onboarding · P-06 · [onboarding-profil](../modul/owner/onboarding-profil.md) · Figma OW

- [ ] **W** Kartu progres 5 langkah, enam state: 0/5, 1/5, 2/5, 3/5, 4/5, selesai (semua centang + ajakan menuju dasbor); tiap kartu langkah menuju halamannya
- [ ] **W** Komponen setup banner: progres (B-01) dan "Langkah n selesai" (B-02), termasuk varian "Langkah 3 dan 4 selesai" dan "Semua langkah setup selesai"
- [ ] **W** Banner B-01/B-02 tampil di halaman tujuan yang benar: T-12, T-04, T-05/T-06, T-14, T-07, dengan tombol "← Kembali ke panduan awal"

### 2.2 Profil usaha · T-12 · [onboarding-profil](../modul/owner/onboarding-profil.md)

- [ ] **W** Form profil: nama usaha, unggah logo (PNG atau JPG maks. 1 MB, state galat ukuran/format), alamat
- [ ] **W** Jam operasional per hari
- [ ] **W** Tautan halaman menu (dipakai semua QR meja) + tombol salin, toast "Tautan disalin"
- [ ] **W** State: belum lengkap, terisi, tersimpan (toast "Profil disimpan")

### 2.3 Koneksi POS · T-04 · [pengaturan-pos](../modul/owner/pengaturan-pos.md) · Figma OW

- [ ] **W** Tab Pengaturan POS (Koneksi, Pemetaan Menu)
- [ ] **W** Belum terhubung: form Application ID dan Secret Key (input rahasia, tidak menampilkan nilai utuh setelah disimpan), tautan Panduan kredensial + modal panduan
- [ ] **W** Memverifikasi (loading pada tombol "Simpan dan Hubungkan"; tidak ada tombol Uji Koneksi) dan galat kredensial tidak valid / jaringan
- [ ] **W** Pilih outlet dan pesanan: outlet tujuan, tipe penjualan, metode bayar QRIS (dari daftar Pawoon), Simpan dan Mulai Sinkron, Kembali
- [ ] **W** Baru terhubung: ringkasan read-only, toast "POS terhubung", banner B-06 dengan aksi Impor Menu atau Petakan Menu
- [ ] **W** Terhubung: `status-pill-pos` (4 state), outlet, "Token akses aktif sampai …", Application ID dan Secret Key tersamar, ringkasan pencatatan pesanan di Pawoon, tombol Ganti Kredensial dan Putuskan Integrasi
- [ ] **W** Dialog konfirmasi Putuskan Integrasi (tombol danger), toast "Integrasi diputus"
- [ ] **W** Nonaktif: pill Nonaktif, banner B-07, ajakan Hubungkan Lagi ke form
- [ ] **W** Status Gagal (token tidak bisa diperbarui / kredensial dicabut): pill Gagal + pesan galat + ajakan Ganti Kredensial

### 2.4 Menu · T-05, T-06 · [menu](../modul/owner/menu.md) · Figma OW

- [ ] **W** Tabel menu per kategori (`group-row`): kolom Menu, Kategori, Harga, Opsi, Pemetaan POS (badge), Tersedia (toggle), Aksi; ringkasan "n menu · n habis", info kuota
- [ ] **W** Pencarian, filter kategori dan status; pagination 5 (judul kategori tampil lagi per halaman)
- [ ] **W** Toggle tersedia: baris redup bila habis, jumlah "habis" bertambah, toast
- [ ] **W** Hapus menu: dialog konfirmasi, toast "Menu dihapus"
- [ ] **W** Empty state dua varian: POS terhubung (Impor dari Pawoon + Tambah Manual) dan POS belum terhubung (hanya Tambah Manual, tombol impor tidak ditampilkan, tautan "Hubungkan POS Kasir →")
- [ ] **W** Banner B-04 (menu belum dipetakan) dengan tautan ke T-14
- [ ] **W** Drawer form item menu: kosong, tambah, ubah; unggah foto, kategori, harga, deskripsi; toast "Menu ditambahkan" dan "Perubahan disimpan"
- [ ] **P** Bagian opsi dan varian di drawer + modal "Tambah Grup Opsi" (grup bertambah terdaftar)

### 2.5 Impor dari Pawoon · [menu](../modul/owner/menu.md)

- [ ] **P** Tombol Impor dari Pawoon di header T-05 (nonaktif + tautan Hubungkan POS bila belum terhubung)
- [ ] **P** Modal impor: memuat produk ("Mengambil produk dari Pawoon…"), daftar dengan kotak pilih, pencarian, filter kategori, jumlah produk
- [ ] **P** Produk yang sudah jadi menu nonaktif dengan keterangan "Sudah jadi menu: nama menu"; produk Rp0 tidak bisa dipilih
- [ ] **P** Ringkasan "n produk dipilih · Sisa kuota", tombol "Impor n Menu" (nonaktif bila melebihi kuota)
- [ ] **P** Toast hasil impor ("n menu diimpor dari Pawoon")

### 2.6 Pemetaan menu · T-14 · [pengaturan-pos](../modul/owner/pengaturan-pos.md)

- [ ] **W** Tabel produk Pawoon dengan dropdown menu Ordexa; status Tidak dihubungkan (netral, garis putus-putus) dan Terhubung; pagination 5
- [ ] **W** State: belum ada produk (empty state + Impor Produk dari POS), mengimpor (loading penuh halaman), baru diimpor, hasil pencocokan otomatis, semua terhubung, ada menu belum terhubung, setelah diperbarui
- [ ] **W** Aksi: Cocokkan Otomatis, Simpan Pemetaan, Perbarui Produk (tampil sesuai state; tidak tampil di "baru diimpor"); toast "Pemetaan disimpan", "Produk diperbarui"
- [ ] **W** Pilihan yang belum disimpan bertahan antarhalaman
- [ ] **W** Banner B-05 tiga varian: belum punya produk POS (peringatan), hasil cocok otomatis (info), produk baru ditemukan (info)
- [ ] **P** Ringkasan terhubung ("10 dari 12 menu Ordexa terhubung"), peringatan menyebut nama menu, penanda produk baru

### 2.7 Meja dan QR · T-07, T-08 · [meja-qr](../modul/owner/meja-qr.md) · Figma OW

- [ ] **W** Grid 12 kartu per halaman (nama, kode QR, tanggal dibuat), pencarian, jumlah meja; badge Baru pada meja baru
- [ ] **W** Empty state "belum ada meja"
- [ ] **W** Modal tambah jumlah meja: form kosong, terisi (pratinjau nomor "Meja 13, 14, 15"), info "Sisa kuota: n meja", Simpan nonaktif sampai valid; toast "n meja ditambahkan"
- [ ] **W** Ubah nama (galat nama sudah dipakai) dan hapus meja (dialog konfirmasi), toast
- [ ] **W** Unduh satu QR + toast "QR meja diunduh"
- [ ] **W** T-08 modal cetak QR: pilih layout dan pratinjau (`// TBD:` KT-58), Unduh PDF atau Cetak (tampilan cetak lewat varian `print:`, tanpa CSS sendiri), toast "QR diunduh"; varian satu meja
- [ ] **W** Versi setup (meja pertama): banner "Langkah 5 selesai · Semua langkah setup selesai", tombol Buka Ringkasan

### Selesai Sprint 2

- [ ] Banner onboarding muncul di halaman tujuan yang benar setelah tiap langkah selesai
- [ ] Setiap halaman Sprint 2 punya empty state, galat, dan toast sesuai tabel state modulnya
- [ ] Teks di layar cocok dengan Figma; teks buatan sendiri berpenanda dan ringkas

---

## Sprint 3: Customer Pesan dan Bayar

Alur utama dulu (menu → item → keranjang → checkout → QRIS → status), riwayat dan struk menyusul. Semua di layout Customer, mobile 390x844, tanpa pagination, menyapa "kamu".

### 3.1 Layout Customer · C-13 · [pemesanan](../modul/customer/pemesanan.md) · Figma CU

- [ ] **W** `layouts/customer`: frame ponsel `max-w-customer-max-width` (token 480px) di tengah saat dibuka di desktop; elemen fixed (bar bawah, toast, sheet) selebar frame
- [ ] **W** Header / app bar Customer

### 3.2 Alur pesan · C-01 s.d. C-04 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** C-01 menu per kategori + chip kategori + ikon riwayat; item habis (diredupkan, tanda Habis, tidak bisa ditambah); keranjang mengambang saat ada isi
- [ ] **W** C-01 banner B-09 "Pesanan aktif · kode · status" (tautan ke C-07), dan varian pesanan susulan
- [ ] **W** C-02 bottom sheet detail item: foto, deskripsi, grup opsi (wajib/tidak, tambahan harga), catatan, jumlah; tombol tambah nonaktif bila opsi wajib kosong
- [ ] **W** C-03 keranjang: ubah jumlah, hapus, catatan; state keranjang kosong (ajakan kembali ke menu)
- [ ] **W** C-04 checkout: ringkasan, input email (galat format di bawah kolom), pilihan metode bayar (QRIS, Bayar di Kasir), tombol Bayar aktif hanya bila email valid dan metode dipilih

### 3.3 Pembayaran · C-05, C-06, C-08 · [pembayaran](../modul/customer/pembayaran.md)

- [ ] **W** C-05 QRIS: QR, nominal, kode pesanan, hitung mundur dari waktu kedaluwarsa transaksi, langkah 1–3, cek status otomatis (pindah ke C-07 saat berhasil), Unduh QR, Bayar di Kasir
- [ ] **W** C-06 instruksi bayar di kasir: badge Menunggu Pembayaran Tunai, kode pesanan besar, nomor meja, total, langkah, tombol Lihat Status Pesanan
- [ ] **P** C-08 gagal / kedaluwarsa: dua varian, tombol Coba Lagi, Bayar di Kasir, Batalkan Pesanan
- [ ] **P** C-08 bottom sheet Konfirmasi Batal (Ya: Dibatalkan, kembali ke C-01)

### 3.4 Status dan struk · C-07, C-09 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** C-07 status pesanan (hero Menunggu Pembayaran memakai gaya varian Menunggu Pembayaran Tunai dengan teks sendiri), lima state: Menunggu Pembayaran, Menunggu Pembayaran Tunai, Pesanan Diterima (QRIS dan tunai), Selesai, Dibatalkan (alert error); ikon status lingkaran 48 (clock / receipt / check), pelacak 3 langkah, rincian item, tombol Tambah Pesanan dan Lihat Struk (aktif setelah pembayaran tercatat); pembaruan otomatis
- [ ] **W** C-09 struk digital: rincian transaksi, pembayaran, total, status kirim email
- [ ] **W** C-09 detail transaksi (belum lunas atau dibatalkan, tanpa struk)
- [ ] **W** Peringatan email struk gagal terkirim (alert error) + tombol Kirim Ulang Struk ke Email, toast kirim ulang

### 3.5 Riwayat · C-11, C-12 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** C-11 daftar riwayat (kode, tanggal, total, metode, status; terbaru di atas) dan state kosong
- [ ] **P** Filter tanggal dan status (bottom sheet)
- [ ] **W** C-12 akses riwayat lewat email (3 state: awal, terkirim "berlaku 15 menit", tautan kedaluwarsa dengan tombol kirim tautan baru)

### 3.6 Error · C-10 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** Layar Error tiga jenis: QR tidak dikenali, tenant tutup (jam buka kembali), tenant nonaktif (langganan berakhir / ditangguhkan / nonaktif); tidak membocorkan alasan internal

### 3.7 Email · [produk](../produk.md) 8.1

- [ ] **W** Template email struk digital (nama tenant, kode pesanan, meja, item + catatan, total, metode, status, waktu; tautan ke C-09); dipakai juga untuk kirim ulang struk
- [ ] **W** Template email tautan akses riwayat (berlaku 15 menit; acuan teks: frame `Simulasi · Email Tautan Akses`)

### Selesai Sprint 3

- [ ] Uji di ponsel asli dan di desktop (frame ponsel)
- [ ] Semua state C-01 s.d. C-13 dicek terhadap frame Figma (termasuk bottom sheet dan alert)
- [ ] Teks di layar cocok dengan Figma; teks buatan sendiri berpenanda, ringkas, dan memakai "kamu"

---

## Sprint 4: Kirim ke POS, Pemantauan, Laporan, Super Admin

### 4.1 Pemantauan pesanan · T-02, T-03, T-10 · [pesanan](../modul/owner/pesanan.md) · Figma OW

- [ ] **W** T-02 tabel pesanan: tab Semua, Aktif, Gagal Terkirim, Selesai (dengan jumlah), pencarian kode, filter meja dan status POS, kolom Status (badge) dan Terkirim ke POS (teks), pembaruan otomatis (data baru ke halaman 1, tidak pindah halaman sendiri)
- [ ] **W** T-02 penanda baris: pesanan baru bergaris kiri primary, baris gagal bergaris kiri merah
- [ ] **W** T-02 banner B-03 (gagal terkirim) dengan tautan ke tab Gagal Terkirim
- [ ] **W** T-02 empty state: belum ada pesanan, dan tab Gagal Terkirim kosong
- [ ] **W** Menu titik tiga: Lihat detail; Kirim ulang ke POS (hanya baris Gagal Terkirim) + toast, baris diperbarui, banner hilang bila tidak ada gagal lain
- [ ] **W** T-03 panel samping detail (hanya baca): kode, badge status, meja, waktu, email, pembayaran, Terkirim ke POS, item + opsi + catatan, total, timeline status; tombol Kirim ulang pada baris Gagal
- [ ] **W** T-10 riwayat: filter rentang tanggal, pencarian, kolom Waktu/Meja/Total/Metode/Status/Terkirim ke POS, Ekspor CSV (seluruh hasil filter), pagination 5, state kosong

### 4.2 Notifikasi · T-15 · [pesanan](../modul/owner/pesanan.md)

- [ ] **P** `notification-panel` dari ikon lonceng: ada notifikasi (judul, keterangan, waktu; belum dibaca bertanda titik primary; tiap item ke halaman terkait) dan belum ada notifikasi (empty state)
- [ ] **P** Dot notifikasi di `notification-button` bila ada yang belum dibaca; tandai sudah dibaca
- [ ] **P** Suara saat pesanan baru
- [ ] **P** Jenis notifikasi: pesanan baru, gagal terkirim, langganan akan berakhir / masa tenggang (menu belum punya produk POS: `// TBD:` usulan)

### 4.3 Dashboard dan laporan · T-01, T-09 · [ringkasan-laporan](../modul/owner/ringkasan-laporan.md) · Figma OW

- [ ] **W** T-01: blok Perlu tindakan (maksimal 3 baris urut prioritas, bukan banner, warna tema status: pesanan Gagal Terkirim, POS belum terhubung atau terputus, menu tanpa produk POS, langganan akan berakhir / Masa Tenggang; saat tidak ada kondisi pakai varian Kosong "Semua beres. Tidak ada yang perlu ditindak."), 4 KPI, 5 pesanan terbaru, 5 menu terlaris, grafik pendapatan 7 hari (batang hari ini primary), status sistem dan pemakaian paket
- [ ] **W** T-01 state: ada data, belum ada pesanan (KPI nol + empty state per blok), setup belum selesai (kartu progres menggantikan Perlu tindakan)
- [ ] **W** T-09: pilihan periode Harian, Mingguan, Bulanan; KPI (pendapatan, jumlah pesanan dengan rincian QRIS dan tunai, rata-rata per pesanan, item terjual); grafik pendapatan per hari; state belum ada data
- [ ] **P** T-09 menu terlaris dan penjualan per kategori (maksimal 5 baris)
- [ ] **P** T-09 dropdown Ekspor (CSV atau Excel) + toast "Laporan diunduh"

### 4.4 Masa tenggang · [langganan](../modul/owner/langganan.md)

- [ ] **P** Pengingat di blok Perlu tindakan T-01
- [ ] **P** T-13 state masa tenggang: chip Masa Tenggang (warning), tanggal berakhir dan batas tenggang, banner B-08 dengan tombol Perpanjang Sekarang
- [ ] **P** T-13 state langganan berakhir (Owner hanya bisa membuka T-13): banner dan teks `// TBD:` karena B-08 belum diputuskan
- [ ] **P** Template email pengingat jatuh tempo dan masuk masa tenggang

### 4.5 Super Admin · S-01 s.d. S-04 · [tenant](../modul/super-admin/tenant.md), [paket](../modul/super-admin/paket.md) · Figma SA

- [ ] **W** S-02 tabel tenant: tab Semua, Aktif, Ditangguhkan, Nonaktif (dengan jumlah), pencarian, filter paket, kolom Tenant (logo + nama + email), Paket, Status, Langganan berakhir, menu aksi (sesuai status); pagination 5; state kosong; tanpa kolom pesanan dan Integrasi POS
- [ ] **W** S-02 dialog Tangguhkan dan Nonaktifkan (konfirmasi + alasan), toast, baris berubah (Ditangguhkan warning, Nonaktif netral); Aktifkan kembali
- [ ] **W** S-03 detail tenant: kartu Profil usaha dan Langganan, ringkasan pesanan, tombol aksi sesuai status (Aktif, Ditangguhkan, Nonaktif), dialog yang sama dengan S-02, toast "Tenant diaktifkan"
- [ ] **W** S-04 tabel paket (Baris Paket: jumlah tenant pemakai, badge Aktif/Nonaktif, menu titik tiga Nonaktifkan / Aktifkan kembali + toast) + drawer Buat Paket (kosong dan terisi) dan Ubah Paket; toast "Paket dibuat" dan "Paket diubah"; state kosong dengan ajakan Buat Paket; pagination hanya bila > 5
- [ ] **P** S-01 dashboard platform: 4 KPI (tenant aktif, tenant baru, pendapatan langganan, pesanan), grafik pesanan per hari, kartu Daftar tenant dan Pendaftaran terbaru (maksimal 4 item, "Lihat semua"), filter periode, state kosong

### Selesai Sprint 4

- [ ] Status di halaman Customer dan Owner ikut berubah saat POS mengonfirmasi atau menghapus pesanan
- [ ] Semua halaman dan state di semua file modul sudah dicek terhadap frame Figma (tidak ada frame non-bantu yang belum di-slice)
- [ ] Teks di layar cocok dengan Figma; teks buatan sendiri berpenanda dan ringkas
