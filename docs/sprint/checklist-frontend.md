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

Letak file dan penamaan variabel: [struktur-kode.md](../struktur-kode.md) 10.2. Nama variabel = code syntax Figma (DS/01 s.d. DS/03).

- [x] **W** `resources/css/app.css` jadi file import saja (`tailwindcss`, font, `tokens/*`, `base.css`, `@source`)
- [x] **W** `tokens/colors.css`: primitif + alias (`@theme inline`), reset warna bawaan yang tidak dipakai
- [x] **W** `tokens/typography.css`: font + 17 text style (`text-h2`, `text-body-sm`, ...; mono lewat `@utility`)
- [x] **W** Font self-host: `npm i @fontsource-variable/manrope @fontsource/jetbrains-mono`; hapus Instrument Sans dan link fonts.bunny.net
- [x] **W** `tokens/spacing.css` (termasuk token layout seperti `customer-max-width`, `sidebar-width`), `tokens/radius.css`, `tokens/shadows.css`, `tokens/motion.css`
- [x] **W** `base.css`: body, heading, focus ring, tabular-nums
- [x] **W** Ikon: 64 SVG Lucide di `resources/svg/icons/` + `icon.blade.php`
- [x] **W** Interaktivitas ringan (modal, dropdown, tab, bottom sheet, toast hilang otomatis ±3 detik, hitung mundur, polling status, salin tautan): Alpine.js (`npm i alpinejs`, diinisialisasi di `resources/js/app.js`, dibundel Vite, tanpa CDN), polling dengan `fetch`; tanpa framework SPA (keputusan 24 Nov 2026)
- [x] **W** Helper format tampilan di satu tempat (`app/Support/Format.php`): Rupiah `Rp22.000`, jam `10.42`, tanggal `6 Nov 2026`; semua view memakainya, tidak ada format manual di Blade
- [x] **W** Paginator Laravel dirender lewat `x-navigation.pagination` ("Menampilkan 1-7 dari N <jenis data>", Sebelumnya/Berikutnya nonaktif di ujung)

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
- [x] **W** Slot banner di bawah page header, khusus banner setup di atas page header (urutan setup, error, peringatan, info; maksimal dua sekaligus; tidak bisa ditutup), diisi dari data ([design](../design.md) 9.4)
- [x] **W** Semua layout (publik, auth, dashboard, customer) membaca `session('toast')` sekali dan merender `<x-feedback.toast>` (`variant`, `message`); halaman tidak merender toast sendiri
- [x] **P** Halaman error umum (404, 403, 419, 429, 500) memakai layout auth/publik + `empty-state`; tidak digambar di Figma, jadi teks sendiri dan komponen yang sudah ada saja (keputusan 24 Nov 2026)
- [x] **P** Efek motion saat halaman dibuka, dipasang di layout: isi memudar masuk dan naik sedikit, Customer hanya memudar, hanya saat pindah menu, mati bila perangkat meminta gerakan dikurangi; modal, panel, sheet, dan drawer bergerak saat dibuka dan ditutup tanpa menggeser halaman ([design](../design.md) 7)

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
- [x] **W** P-02 modal kode verifikasi email (kode salah, hitung mundur Kirim ulang, Ganti email) dan template emailnya (ditambahkan 12 Des 2026)
- [x] **W** P-03 pilih paket (langkah 2 dari 2): belum pilih paket (tombol bayar nonaktif), paket terpilih (border tebal primary, ringkasan harga)
- [x] **W** Komponen `shared/qris-modal` (isi `shared/qris-panel`): QR, hitung mundur, total, kode referensi, cek status otomatis (dipakai ulang di T-13)
- [x] **W** Tampilan gagal dan kedaluwarsa (modal QRIS), batal kembali ke P-03
- [x] **W** P-03 Pembayaran Berhasil: konfirmasi + tombol menuju dasbor (P-06)

### 1.6 Langganan · T-13 · [langganan](../modul/owner/langganan.md) · Figma OW

> Tampilan selesai dan tersambung ke backend 27 Nov 2026. Data dan kontraknya: [struktur-kode.md](../struktur-kode.md) 10.6.

- [x] **W** Kartu paket aktif: nama, harga per bulan, tanggal berakhir, chip status
- [x] **W** Pemakaian paket (menu aktif dan meja aktif terhadap batas)
- [x] **W** Tabel riwayat tagihan (tanggal, periode, paket, nominal, metode, status), pagination 7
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

- [x] **W** Kartu progres 5 langkah, enam state: 0/5, 1/5, 2/5, 3/5, 4/5, selesai (semua centang + ajakan menuju dasbor); tiap kartu langkah menuju halamannya
- [x] **W** Komponen setup banner: progres (B-01) dan "Langkah n selesai" (B-02), termasuk varian "Langkah 3 dan 4 selesai" dan "Semua langkah setup selesai"
- [x] **W** Banner B-01/B-02 tampil di halaman tujuan yang benar: T-12, T-04, T-05/T-06, T-14, T-07, dengan tombol "← Kembali ke panduan awal"
- [x] **W** Aturan tampil banner: hanya bila halaman dibuka dari kartu P-06 (parameter di URL), tidak tampil lewat menu samping atau setelah lima langkah selesai, hilang saat pindah halaman; B-02 menggantikan B-01 seketika setelah langkah selesai; bila langkah terakhir yang tersisa bukan langkah 5, B-02 menyebut langkah berikutnya yang belum selesai

### 2.2 Profil usaha · T-12 · [onboarding-profil](../modul/owner/onboarding-profil.md)

- [x] **W** Form profil: nama usaha, unggah logo (PNG atau JPG maks. 1 MB, state galat ukuran/format), alamat; tanpa field kontak (I-19)
- [x] **W** Jam operasional per hari
- [x] **W** Tautan halaman menu (dipakai semua QR meja) + tombol salin, toast "Tautan halaman menu disalin"
- [x] **W** State: belum lengkap, terisi, tersimpan (toast "Profil usaha berhasil disimpan"), setup terisi dan setup tersimpan (banner B-01 lalu B-02 "Langkah 1 selesai")

### 2.3 Koneksi POS · T-04 · [pengaturan-pos](../modul/owner/pengaturan-pos.md) · Figma OW

- [x] **W** Tab Pengaturan POS (Koneksi, Pemetaan Menu)
- [x] **W** Belum terhubung: form Application ID dan Secret Key (input rahasia, tidak menampilkan nilai utuh setelah disimpan), tautan Panduan kredensial + modal panduan
- [x] **W** Memverifikasi (loading pada tombol "Hubungkan"; tidak ada tombol Uji Koneksi) dan galat kredensial tidak valid / jaringan
- [x] **W** Pilih outlet dan pesanan: outlet tujuan, tipe penjualan, metode bayar untuk QRIS (dari daftar Pawoon, bantuan "Jika belum ada, buat dulu di dasbor Pawoon."), Simpan dan Mulai Sinkron (nonaktif sampai ketiganya dipilih), Kembali
- [x] **W** Daftar metode bayar kosong (tidak digambar, teks sendiri, `// TBD:` KT-98): dropdown nonaktif, petunjuk membuat metode "QRIS Ordexa" di dasbor Pawoon, tautan Muat ulang daftar
- [x] **W** Baru terhubung: ringkasan read-only, toast "Pawoon berhasil terhubung", banner B-06 yang teksnya bergantung kondisi (belum ada menu: ajakan Impor Menu; ada menu belum terhubung: ajakan Petakan Menu); saat onboarding hanya B-02 "Langkah 2 selesai · Berikutnya: Tambah menu beserta kategorinya" (B-06 disembunyikan)
- [x] **W** Terhubung: header koneksi (`status-pill-pos` 4 state + outlet, "Token akses aktif s.d. …" tanpa teks perpanjangan), kartu Kredensial (Application ID dan Secret Key tersamar, Ganti Kredensial) dan kartu Pencatatan pesanan di Pawoon (tiga baris: Outlet tujuan, Tipe penjualan, Metode bayar untuk QRIS; tanpa deskripsi dan petunjuk) sejajar tinggi dalam grid dua kolom, tombol Putuskan Integrasi
- [x] **W** Dialog konfirmasi Putuskan Integrasi (tombol danger), toast "Integrasi Pawoon dinonaktifkan"
- [x] **W** Nonaktif: pill Nonaktif, banner B-07, ajakan Hubungkan Lagi ke form
- [x] **W** Status Gagal (tidak digambar, teks sendiri; token tidak bisa diperbarui / kredensial dicabut): pill Gagal + pesan galat + ajakan Ganti Kredensial

### 2.4 Menu · T-05, T-06 · [menu](../modul/owner/menu.md) · Figma OW

- [x] **W** Tabel menu per kategori (`group-row`): kolom Menu, Kategori, Harga, Opsi, Produk POS (badge Terhubung / Belum terhubung), Tersedia (toggle), Aksi; ringkasan "n menu · n habis" (total, bukan per halaman), info kuota; menu hasil impor tanpa deskripsi menampilkan "Belum ada deskripsi"
- [x] **W** Pencarian, filter kategori dan status; pagination 7 (judul kategori tampil lagi per halaman)
- [x] **W** Toggle tersedia: baris redup bila habis, jumlah "habis" bertambah, toast
- [x] **W** Hapus menu: dialog konfirmasi, toast "Menu dihapus"
- [x] **W** Empty state dua varian: POS terhubung (Impor dari Pawoon + Tambah Manual) dan POS belum terhubung (hanya Tambah Manual, tombol impor tidak ditampilkan, tautan "Hubungkan POS Kasir →")
- [x] **W** Banner B-04 (menu belum dipetakan) dengan tautan ke T-14
- [x] **W** Drawer form item menu: kosong, tambah, ubah; unggah foto (`// TBD:` KT-72, usulan maks. 2 MB), nama, kategori, harga (awalan Rp), deskripsi opsional, ketersediaan; toast "Menu ditambahkan" dan "Perubahan disimpan"
- [x] **W** Field Produk POS di drawer: pilih produk Pawoon (boleh kosong, diisi nanti di T-14; produk yang sudah terpakai ditandai), sumber data sama dengan T-14
- [x] **W** Kuota menu penuh (tidak digambar, `// TBD:` KT-26): tombol Tambah Menu nonaktif dengan tautan Ubah Paket ke T-13
- [x] **P** Bagian opsi dan varian di drawer + modal "Tambah Grup Opsi" (nama grup, Wajib atau tidak, jumlah pilihan, pilihan dengan tambahan harga; grup bertambah terdaftar)
- [x] **P** Grup Varian dari Pawoon: tanpa hapus grup, tanpa tambah atau hapus pilihan, nama bisa diubah; produk bervarian berketerangan "n varian" di modal impor dan T-14
- [x] **P** Harga asal Pawoon terkunci di T-06; banner info menu yang harganya berubah di T-05 dan T-14
- [x] **P** T-06: memilih produk Pawoon mengisi nama dan kategori; pilihan dikembalikan memulihkan isian
- [x] **P** T-06: pratinjau deskripsi, foto, grup Varian, dan Opsi Tambahan saat produk dipilih
- [x] **P** T-06: data produk Pawoon tampil sekaligus setelah lengkap; isian terkunci dan Simpan nonaktif selama menunggu
- [x] **P** T-06: data terbaru menimpa isian otomatis saja; tombol hapus redup di grup Varian
- [x] **P** Header setup dengan deretan lima langkah di halaman onboarding
- [x] **W** Modal Kelola Kategori T-05 (6 Des 2026, KT-116): tombol di baris filter T-05, daftar kategori dengan jumlah menu, tambah, ubah nama (nama kembar: pesan dan Simpan mati), hapus dengan konfirmasi; teks sendiri, tidak ada di Figma awal
- [x] **W** Form T-06 hanya memilih kategori dari daftar (6 Des 2026, KT-116): tidak ada tambah kategori dari form, kotak isian teks dan opsi "+ Tambah Kategori" dihapus; petunjuk bila daftar kosong. Kategori baru lewat Kelola Kategori T-05.

### 2.5 Impor dari Pawoon · [menu](../modul/owner/menu.md)

- [x] **P** Tombol Impor dari Pawoon di header T-05 (nonaktif + tautan Hubungkan POS bila belum terhubung)
- [x] **P** Modal impor: memuat produk ("Mengambil produk dari Pawoon…"), daftar bergulir (tanpa pagination) dengan kotak pilih, pencarian, filter kategori, jumlah produk; kotak pilih di header memilih semua produk yang bisa dipilih pada hasil pencarian dan filter; pilihan tetap tersimpan saat mencari atau memfilter
- [x] **P** Gagal mengambil produk (tidak digambar, teks sendiri): pesan galat di modal, tombol Coba Lagi; kredensial tidak valid: tautan ke T-04
- [x] **P** Baris nonaktif (redup, kotak nonaktif, keterangan): "Sudah jadi menu: nama menu", "Harga Rp0 di Pawoon", "Nama sudah dipakai menu Ordexa" (`// TBD:` KT-25)
- [x] **P** Ringkasan "n produk dipilih · Sisa kuota: x menu", tombol "Impor n Menu"; melebihi kuota (tidak digambar): ringkasan berwarna peringatan, Impor nonaktif, tautan Ubah paket ke T-13
- [x] **P** Hasil impor: toast "n menu diimpor dari Pawoon", menu masuk kategori masing-masing, B-04 tetap bila masih ada menu manual belum terhubung; saat onboarding T-05 setup (menu diimpor) dengan B-02 "Langkah 3 dan 4 selesai" tanpa B-04

### 2.6 Pemetaan menu · T-14 · [pengaturan-pos](../modul/owner/pengaturan-pos.md)

- [x] **W** Tabel produk Pawoon (nama, kode, kategori), Harga, dropdown menu Ordexa (menu yang dipakai produk lain ditandai "sudah terpakai"), status Tidak dihubungkan (netral, garis putus-putus) dan Terhubung; baris Tidak dihubungkan di atas; pagination 7
- [x] **W** State: belum ada produk (empty state + Impor Produk dari POS), mengimpor (loading penuh halaman), baru diimpor, hasil pencocokan otomatis, semua terhubung, ada menu belum terhubung, setelah diperbarui
- [x] **W** State belum ada menu Ordexa (tidak digambar, teks sendiri): empty state "Belum ada menu di Ordexa", tombol Impor dari Pawoon (membuka modal di T-05) dan tautan Tambah Menu
- [x] **W** Aksi: Cocokkan Otomatis (primary di "baru diimpor", selalu aktif), Simpan Pemetaan (nonaktif di "baru diimpor"), Perbarui Produk (tidak tampil di "baru diimpor" dan "hasil cocok otomatis"); toast "Pemetaan disimpan", "Produk diperbarui"
- [x] **W** Pilihan yang belum disimpan bertahan antarhalaman
- [x] **W** Banner B-05 tiga varian: belum punya produk POS (peringatan), hasil cocok otomatis (info), produk baru ditemukan (info)
- [x] **P** Ringkasan terhubung ("64 produk Pawoon · 10 dari 12 menu Ordexa terhubung · waktu impor"), peringatan menyebut nama menu, penanda produk baru
- [x] **P** Produk terhubung yang hilang di Pawoon (`// TBD:` KT-22): baris bertanda "Produk tidak ditemukan di POS", menu terkait dianggap belum terhubung

### 2.7 Meja dan QR · T-07, T-08 · [meja-qr](../modul/owner/meja-qr.md) · Figma OW

- [x] **W** Grid 12 kartu per halaman (gambar QR, nama; I-33), pencarian, jumlah meja, pagination "Menampilkan 1-12 dari n meja"; badge Baru pada meja baru (meja baru bisa jatuh di halaman berikutnya)
- [x] **W** Empty state "belum ada meja"
- [x] **W** Modal tambah jumlah meja: form kosong (kotak "Meja baru" berisi "-"), terisi (pratinjau "Meja 13, Meja 14, Meja 15"), info "Sisa kuota: n meja", Simpan nonaktif sampai valid; toast "3 meja ditambahkan (Meja 13-15)"
- [x] **W** Melebihi kuota (tidak digambar): input error "Melebihi sisa kuota paket (n meja)", Simpan nonaktif, tautan Ubah Paket ke T-13; kuota penuh: tombol Tambah Meja nonaktif + tautan Ubah Paket (`// TBD:` KT-26)
- [x] **W** Ubah nama (galat nama sudah dipakai, toast "Meja diubah") dan hapus meja (dialog konfirmasi, toast "Meja dihapus")
- [x] **W** Unduh satu QR + toast "QR meja diunduh"
- [x] **W** T-08 modal cetak QR: pilih layout dan pratinjau (`// TBD:` KT-58), Unduh PDF atau Cetak (Cetak membuka PDF dari server di tab baru), toast "QR n meja diunduh sebagai PDF"; varian satu meja
- [x] **W** Versi setup (meja pertama): modal tambah satu meja, T-08 versi satu meja, toast "Meja pertama ditambahkan" dan "QR 1 meja diunduh (PDF)", banner "Langkah 5 selesai · Semua langkah setup selesai" (`// TBD:` KT-71), tombol Buka Ringkasan

### 2.8 Akun Saya · T-16 · [onboarding-profil](../modul/owner/onboarding-profil.md) 5 · Figma OW

Tambahan 7 Des 2026. Frame di seksi "Akun Saya" page Owner.

- [x] **P** Sidebar Owner: Akun Saya (ikon user) di atas garis, Keluar di bawah garis, disorot saat dibuka; Super Admin tetap hanya Keluar (komponen DS/08 Sidebar dan 76 wireframe sidebar sudah disamakan)
- [x] **P** Kartu Data diri: nama lengkap, email, Simpan Perubahan mati sampai ada perubahan; isian "Kata sandi saat ini" muncul hanya saat email diganti
- [x] **P** Dialog "Ganti email masuk?" menampilkan email baru sebelum tautan dikirim (tombol Kirim Tautan); Batal tidak mengirim
- [x] **P** Kotak info "Email baru menunggu konfirmasi" dengan tombol kecil Kirim Ulang dan Batalkan; toast tautan dikirim, dikirim ulang, email diganti, dan dibatalkan; email `emails/new-email-verification`
- [x] **P** Kartu Kata sandi: tiga isian, keterangan perangkat lain keluar, Ganti Kata Sandi mati sampai ketiganya terisi
- [x] **P** Galat inline (sandi salah, ulangi tidak sama, email sudah dipakai, terlalu banyak percobaan) dan toast "Data akun berhasil disimpan", "Kata sandi berhasil diganti"
- [x] **P** Email pemberitahuan ganti email dan ganti kata sandi (`emails/account-email-changed`, `emails/password-changed`)

### Selesai Sprint 2

- [x] Banner onboarding muncul di halaman tujuan yang benar setelah tiap langkah selesai
- [x] Setiap halaman Sprint 2 punya empty state, galat, dan toast sesuai tabel state modulnya
- [x] Teks di layar cocok dengan Figma; teks buatan sendiri berpenanda dan ringkas

---

## Sprint 3: Customer Pesan dan Bayar

Alur utama dulu (menu → item → keranjang → checkout → QRIS → status), riwayat dan struk menyusul. Semua di layout Customer, mobile 390x844, tanpa pagination, menyapa "kamu".

### 3.1 Layout Customer · C-13 · [pemesanan](../modul/customer/pemesanan.md) · Figma CU

- [x] **W** `layouts/customer`: frame ponsel `max-w-customer-max-width` (token 480px) di tengah saat dibuka di desktop; elemen fixed (bar bawah, toast, sheet) selebar frame
- [x] **W** Header / app bar Customer

### 3.2 Alur pesan · C-01 s.d. C-04 · [pemesanan](../modul/customer/pemesanan.md)

- [x] **W** C-01 menu per kategori (urut nama) + chip kategori + ikon riwayat (ke C-11 bila sesi riwayat ada, ke C-12 bila tidak); item habis (diredupkan, tanda Habis, tidak bisa ditambah); keranjang mengambang saat ada isi
- [x] **W** C-01 banner B-09 "Pesanan aktif · kode · status" (status = label pelacak C-07, termasuk "Meneruskan Pesanan"; tautan ke C-07), dan varian pesanan susulan
- [x] **W** C-02 bottom sheet detail item: foto, deskripsi, grup opsi (wajib/tidak, tambahan harga), catatan, jumlah; tombol tambah nonaktif bila opsi wajib kosong
- [x] **W** C-03 keranjang: ubah jumlah, hapus, catatan, Tambah menu lain, subtotal, info meja; state keranjang kosong (ajakan kembali ke menu)
- [x] **W** C-04 checkout: ringkasan, input email (galat format di bawah kolom), pilihan metode bayar (QRIS, Bayar di Kasir), tombol Bayar aktif hanya bila email valid dan metode dipilih
- [x] **W** Galat saat Bayar bila item berubah (habis, belum terpetakan, tenant tutup): kembali ke C-03 dengan galat di item terkait (tidak digambar, teks sendiri)

### 3.3 Pembayaran · C-05, C-06, C-08 · [pembayaran](../modul/customer/pembayaran.md)

- [x] **W** C-05 QRIS: QR, nominal, kode pesanan, hitung mundur dari waktu kedaluwarsa transaksi, langkah 1-3, cek status otomatis (pindah ke C-07 Pembayaran Berhasil saat webhook mencatat Dibayar; ke C-08 saat gagal atau hitung mundur habis), Unduh QR, Bayar di Kasir
- [x] **W** C-06 instruksi bayar di kasir: `x-customer.cash-instruction` (kartu kode pesanan, border putus-putus, nomor meja, tanpa badge); judul, deskripsi, dan baris "Total dibayar tunai" sebagai elemen halaman (KT-99); tanpa catatan status; tombol Lihat Status Pesanan
- [x] **P** C-08 gagal / kedaluwarsa: dua varian dengan kode pesanan, tombol Coba Bayar Lagi (QR baru di C-05), Bayar di Kasir (ke C-06), Batalkan Pesanan
- [x] **P** C-08 bottom sheet Konfirmasi Batal (Ya: Dibatalkan, kembali ke C-01)

### 3.4 Status dan struk · C-07, C-09 · [pemesanan](../modul/customer/pemesanan.md)

- [x] **W** C-07 komponen: `order-status-hero` 4 varian (Menunggu Pembayaran = clock warning, Meneruskan Pesanan = hanya ikon loader-circle berputar tanpa lingkaran, `animate-spinner` + `motion-reduce:animate-none`, Pembayaran Berhasil = circle-check success, Pesanan Diterima = receipt info), `order-tracker` 3 langkah turunan (Langkah aktif 0-3, jam hanya pada langkah tercapai, tanpa Selesai; data-dan-status 2.6), `status-summary-row`
- [x] **W** C-07 state (8 frame Figma): QRIS Menunggu Pembayaran, Pembayaran Berhasil (belum tercatat di kasir), Pesanan Diterima; tunai Meneruskan Pesanan (belum tercatat, tanpa langkah aktif), Menunggu Pembayaran, Pembayaran Berhasil, Pesanan Diterima; Dibatalkan (alert error). Judul kartu = label langkah aktif, kecuali "Meneruskan Pesanan"; QRIS dan tunai hanya beda deskripsi
- [x] **W** C-07 aturan tampil: kartu ringkasan ("n item · total | Lihat Struk") dan baris "Struk dikirim ke {email}" hanya pada Pembayaran Berhasil dan Pesanan Diterima; langkah Pesanan Diterima tampil setelah sinkron POS Berhasil dan paling cepat 5 detik setelah Pembayaran Berhasil tampil; aksi per state: Kembali ke Pembayaran (QRIS menunggu, ke C-05), Lihat Struk dan Tambah Pesanan (setelah bayar), Kembali ke Menu (Dibatalkan); teks tanpa klaim dapur (KT-50)
- [x] **W** C-07 pembaruan otomatis: polling endpoint status Ordexa tiap 3-5 detik dengan `fetch` (bukan memanggil Pawoon; `// TBD:` KT-44), berhenti di Pesanan Diterima atau Dibatalkan
- [x] **W** C-09 struk digital: rincian transaksi, pembayaran, total, status kirim email; tanpa aksi Unduh (struk diunduh dari lampiran PDF di email, KT-96)
- [x] **W** C-09 detail transaksi (belum lunas atau dibatalkan, tanpa struk)
- [x] **W** Peringatan email struk gagal terkirim (alert error) + tombol Kirim Ulang Struk ke Email, toast kirim ulang

### 3.5 Riwayat · C-11, C-12 · [pemesanan](../modul/customer/pemesanan.md)

- [x] **W** C-11 daftar riwayat (kode, tanggal, total, metode, badge Lunas atau Dibatalkan; terbaru di atas; filter status Semua, Lunas, Dibatalkan) dan state kosong
- [x] **P** Filter tanggal dan status (bottom sheet)
- [x] **W** C-12 akses riwayat lewat email (3 state: awal, terkirim "berlaku 15 menit", tautan kedaluwarsa dengan tombol kirim tautan baru); teks terkirim mengikuti frame Figma ("Tautan akses sudah dikirim ke {email}. Buka tautan itu untuk melihat riwayat di {nama tenant}.", Buka Aplikasi Email, hitung mundur "Kirim ulang dalam 00:45"; KT-104)

### 3.6 Error · C-10 · [pemesanan](../modul/customer/pemesanan.md)

- [x] **W** Layar Error tiga jenis: QR tidak dikenali (juga alamat tenant tanpa meja, KT-100), tenant tutup (jam buka kembali), tenant nonaktif (langganan berakhir / ditangguhkan / nonaktif; tanpa frame layar, pakai komponen DS Layar Error Jenis = Tenant nonaktif); tidak membocorkan alasan internal

### 3.7 Email · [produk](../produk.md) 8.1

- [x] **W** Template email struk digital: ringkasan di isi email (nama tenant, kode pesanan, meja, item + catatan, total, metode, status, waktu; tautan ke C-09) + lampiran PDF struk berisi data yang sama (KT-96); dipakai juga untuk kirim ulang struk
- [x] **W** Template email tautan akses riwayat (berlaku 15 menit; acuan teks: frame `Simulasi · Email Tautan Akses`)

### Selesai Sprint 3

- [ ] Uji di ponsel asli dan di desktop (frame ponsel)
- [x] Semua state C-01 s.d. C-13 dicek terhadap frame Figma (termasuk bottom sheet dan alert)
- [x] Teks di layar cocok dengan Figma; teks buatan sendiri berpenanda, ringkas, dan memakai "kamu"

---

## Sprint 4: Kirim ke POS, Pemantauan, Laporan, Super Admin

### 4.1 Pemantauan pesanan · T-02, T-03, T-10 · [pesanan](../modul/owner/pesanan.md) · Figma OW

- [x] **W** T-02 tabel pesanan: tab Semua, Aktif, Gagal Terkirim, Selesai (dengan jumlah), pencarian kode, filter meja dan status POS, kolom Status (badge) dan Terkirim ke POS (teks), pembaruan otomatis (data baru ke halaman 1, tidak pindah halaman sendiri)
- [x] **W** T-02 penanda baris: pesanan baru bergaris kiri primary, baris gagal bergaris kiri merah
- [x] **W** T-02 banner B-03 (gagal terkirim) dengan tautan ke tab Gagal Terkirim
- [x] **W** T-02 empty state: belum ada pesanan, dan tab Gagal Terkirim kosong
- [x] **W** Menu titik tiga: Lihat detail; Kirim ulang ke POS (hanya baris Gagal Terkirim) + toast, baris diperbarui (Mengirim… lalu Berhasil atau Gagal), banner hilang bila tidak ada gagal lain
- [x] **W** Pesanan tunai Gagal terkirim tampil di tab Gagal Terkirim dengan badge "Belum dibayar" (tidak digambar, teks sendiri; KT-105)
- [x] **W** T-03 panel samping detail (hanya baca): kode, badge status, meja, waktu, email, pembayaran, Terkirim ke POS, item + opsi + catatan, total, timeline status; tombol Kirim ulang pada baris Gagal
- [x] **W** T-10 riwayat: filter rentang tanggal, pencarian, kolom Waktu/Meja/Total/Metode/Status/Terkirim ke POS, Ekspor CSV (seluruh hasil filter), pagination 7, state kosong

### 4.2 Notifikasi · T-15 · [pesanan](../modul/owner/pesanan.md)

- [x] **P** `notification-panel` dari ikon lonceng: ada notifikasi (judul, keterangan, waktu; belum dibaca bertanda titik primary; tiap item ke halaman terkait; maksimal 5 terbaru tanpa "Lihat semua", KT-53) dan belum ada notifikasi ("Belum ada notifikasi")
- [x] **P** Dot notifikasi di `notification-button` bila ada yang belum dibaca; tandai sudah dibaca
- [x] **P** Suara saat pesanan baru
- [x] **P** Jenis notifikasi sesuai frame Figma: pesanan baru, gagal terkirim, langganan akan berakhir / masa tenggang, menu belum punya produk POS

### 4.3 Dashboard dan laporan · T-01, T-09 · [ringkasan-laporan](../modul/owner/ringkasan-laporan.md) · Figma OW

- [x] **W** T-01: blok Perlu tindakan (maksimal 3 baris urut prioritas, bukan banner, warna tema status: pesanan Gagal Terkirim, POS belum terhubung atau terputus, menu tanpa produk POS, langganan akan berakhir / Masa Tenggang; saat tidak ada kondisi pakai varian Kosong "Semua beres. Tidak ada yang perlu ditindak."), 4 KPI, 5 pesanan terbaru, 5 menu terlaris, grafik pendapatan 7 hari (batang hari ini primary), status sistem dan pemakaian paket
- [x] **W** T-01 state: ada data, belum ada pesanan (KPI nol + empty state per blok), setup belum selesai (kartu progres menggantikan Perlu tindakan)
- [x] **W** T-09: pilihan periode Harian, Mingguan, Bulanan (segmented kiri) dan pemilih tanggal (kanan, sejajar Ekspor); KPI (pendapatan, jumlah pesanan dengan rincian QRIS dan tunai, rata-rata per pesanan, item terjual); grafik pendapatan per hari; state belum ada data (pemilih tanggal memakai input tanggal/bulan bawaan browser, lihat keputusan-terbuka log 10 Des 2026)
- [x] **P** T-09 menu terlaris dan penjualan per kategori (maksimal 5 baris)
- [x] **P** T-09 dropdown Ekspor (CSV atau Excel) + toast "Laporan {periode} berhasil diunduh" (teks Figma)
- [x] **P** Fitur yang tidak termasuk paket tenant disembunyikan (KT-10): menu Laporan di sidebar, tombol Ekspor T-09, Ekspor CSV T-10
- [x] **W** Drawer paket S-04 tanpa toggle Integrasi POS (selalu termasuk, KT-10); toggle hanya Laporan penjualan dan Ekspor

### 4.4 Masa tenggang · [langganan](../modul/owner/langganan.md)

- [x] **P** Pengingat di blok Perlu tindakan T-01
- [x] **P** T-13 state masa tenggang: chip Tenggang (warning, label KT-80), "Berakhir … · masa tenggang sampai …", banner B-08 dengan teks dari frame Figma, tombol Perpanjang dan Ubah Paket
- [x] **P** T-13 state langganan berakhir (tidak digambar, teks sendiri; Owner hanya bisa membuka T-13): chip Berakhir (error), hanya Perpanjang Sekarang (KT-80)
- [x] **P** Template email pengingat jatuh tempo dan masuk masa tenggang

### 4.5 Super Admin · S-01 s.d. S-04 · [tenant](../modul/super-admin/tenant.md), [paket](../modul/super-admin/paket.md) · Figma SA

- [x] **W** S-02 tabel tenant: tab Semua, Aktif, Ditangguhkan, Nonaktif (dengan jumlah), pencarian, filter paket, kolom Tenant (logo + nama + email), Paket, Status, Langganan berakhir, menu aksi (sesuai status); pagination 7; state kosong; tanpa kolom pesanan dan Integrasi POS
- [x] **W** S-02 dialog Tangguhkan dan Nonaktifkan (konfirmasi + alasan), toast, baris berubah (Ditangguhkan warning, Nonaktif netral); Aktifkan kembali
- [x] **W** S-03 detail tenant: kartu Profil usaha dan Langganan, ringkasan pesanan, tombol aksi sesuai status (Aktif, Ditangguhkan, Nonaktif), dialog yang sama dengan S-02, toast "Tenant diaktifkan"
- [x] **W** S-04 daftar paket sebagai kartu sesuai frame Figma (komponen Baris Paket: jumlah tenant pemakai, badge Aktif/Nonaktif, menu titik tiga Nonaktifkan / Aktifkan kembali + toast teks sendiri) + drawer Buat Paket (kosong dan terisi) dan Ubah Paket; toast "Paket dibuat" dan "Paket diubah"; state kosong dengan ajakan Buat Paket; pagination hanya bila > 7
- [x] **P** S-01 dashboard platform: 4 KPI (tenant aktif, tenant baru, pendapatan langganan, pesanan), grafik pesanan per hari, kartu Daftar tenant dan Pendaftaran terbaru (maksimal 4 item, "Lihat semua"), filter periode, state kosong

### Selesai Sprint 4

- [x] Status di halaman Customer dan Owner ikut berubah saat POS mengonfirmasi atau menghapus pesanan
- [ ] Semua halaman dan state di semua file modul sudah dicek terhadap frame Figma (tidak ada frame non-bantu yang belum di-slice) (belum: perlu pengecekan visual di browser terhadap semua frame; yang sudah dicek lewat teks dan struktur frame ada di log keputusan-terbuka 10 Des 2026)
- [x] Teks di layar cocok dengan Figma; teks buatan sendiri berpenanda dan ringkas
