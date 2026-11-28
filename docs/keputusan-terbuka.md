# Keputusan Terbuka

Semua hal yang belum diputuskan, inkonsistensi antardokumen, dan log keputusan yang sudah diambil. **Cek file ini sebelum mengerjakan fitur.**

Cara pakai:
- Bila fitur menyentuh item **Terbuka**, pakai kolom **Usulan / dipakai sementara** dan tandai kode dengan `// TBD: KT-xx`.
- Bila sebuah item diputuskan, pindahkan ke bagian 3 (log) dengan tanggal, lalu perbarui dokumen sumbernya.
- Bagian 2 berisi inkonsistensi antara enam dokumen asal (di `_arsip/`). Kolom **Dipakai di docs baru** menunjukkan versi yang sudah ditulis di struktur dokumen sekarang; tetap perlu dikonfirmasi bila bertanda ⚠.

---

## 1. Masih terbuka

### 1.1 Bisnis dan harga

| ID | Pertanyaan | Dampak | Usulan / dipakai sementara |
| --- | --- | --- | --- |
| KT-01 | Harga dan batas fitur tiap paket (maks. menu, maks. meja)? Integrasi POS termasuk di semua paket? | S-04, P-03, T-13, kuota T-05/T-07 | Nilai wireframe hanya contoh (Basic 15 meja, 50 menu; Pro) |
| KT-02 | Ada free trial untuk tenant baru? | P-03, langganan | Tidak ada (belum dirancang) |
| KT-04 | Platform memungut komisi per transaksi, atau hanya langganan? | Model bisnis | Hanya langganan |
| KT-05 | Alur pencairan dana QRIS Customer ke tenant, dan pencatatannya di POS agar kas tidak selisih? | Pembayaran, POS-7 | Metode bayar kustom "QRIS Ordexa" di Pawoon |
| KT-06 | Pajak dan service charge perlu tampil di pesanan? Bagaimana selaras dengan pajak di POS? | C-03, C-04, struk, T-09 | Tidak ditampilkan di MVP |
| KT-07 | Kebijakan pembatalan dan refund | C-08, T-02, status | Refund mengikuti kebijakan tenant, di luar platform |
| KT-08 | Efek perubahan paket oleh Super Admin ke tenant yang sedang berlangganan paket itu | S-04, T-13 | Berlaku pada pembayaran berikutnya |
| KT-09 | Ganti paket di tengah periode: prorata atau periode baru? Downgrade di bawah pemakaian saat ini? | T-13 | Periode baru mulai hari bayar, tanpa prorata; paket yang batasnya di bawah pemakaian tidak bisa dipilih |
| KT-10 | Hapus atau arsipkan paket? Fitur paket yang mati (mis. Ekspor) disembunyikan atau dikunci? | S-04, T-09 | — |

### 1.2 Langganan

| ID | Pertanyaan | Dampak | Usulan / dipakai sementara |
| --- | --- | --- | --- |
| KT-11 | **Durasi masa tenggang** sebelum langganan Berakhir | T-13, C-10, `CheckSubscriptionStatus` | Wireframe: "beberapa hari" |
| KT-12 | Berapa hari sebelum jatuh tempo pengingat dikirim / dianggap "akan berakhir" (T-01) | T-01, T-15, email | — |
| KT-13 | Teks banner B-08 (tagihan belum dibayar) | T-13 | — |
| KT-14 | Kriteria "akan berakhir" di kartu Daftar tenant S-01 | S-01 | 30 hari **[Usulan]** |

### 1.3 Tenant dan akses

| ID | Pertanyaan | Dampak | Usulan / dipakai sementara |
| --- | --- | --- | --- |
| KT-15 | Akses dasbor Owner saat tenant **Ditangguhkan** atau **Nonaktif** (oleh Super Admin) | Semua T-, P-04 | Hanya pesan penangguhan. Sprint 1 menulis "tolak login"; lihat I-08 |
| KT-16 | Alasan di dialog Tangguhkan/Nonaktifkan wajib diisi? Disimpan di mana? | S-02, S-03, model data | Opsional, kolom catatan di `tenant` |
| KT-17 | Keamanan tambahan Super Admin (2FA, pembatasan IP) | P-04 | Login identik dengan Owner |
| KT-18 | Masa berlaku token reset kata sandi | P-07 | Default Laravel (60 menit) |
| KT-20 | Perilaku calon tenant yang meninggalkan P-03 tanpa bayar | P-02, P-03 | Akun disimpan. Masuk dengan sandi yang benar diteruskan ke P-03 tanpa sesi masuk. Belum ada penghapusan otomatis |

### 1.4 Menu dan pemetaan POS

| ID | Pertanyaan | Dampak | Usulan / dipakai sementara |
| --- | --- | --- | --- |
| KT-21 | Produk Pawoon bervarian (`has_variant`) saat impor | Modal impor, T-14 | Tiap varian jadi baris dan menu tersendiri ("Susu Segar - Strawberry"); induk tanpa harga tidak ditampilkan |
| KT-22 | Produk POS terhubung lalu dihapus atau diganti nama di Pawoon | T-14 | Tandai "Produk tidak ditemukan di POS"; menu dianggap belum terhubung |
| KT-23 | Satu menu ke banyak produk POS (varian ukuran) | T-14, MNU-6 | Tetap 1:1 di MVP |
| KT-24 | Produk tanpa kategori di Pawoon saat impor | Modal impor | Masuk "Lainnya" |
| KT-25 | Nama produk sama dengan menu manual belum terhubung | Modal impor | Nonaktif, "Nama sudah dipakai menu Ordexa" |
| KT-26 | Perilaku tombol Tambah saat kuota menu/meja penuh | T-05, T-07, T-13 | Nonaktif + tautan Ubah Paket |
| KT-27 | Batas sekali tambah meja pada paket tanpa batas | T-07 | 50 |
| KT-29 | Ambang "kemiripan nama" untuk Cocokkan Otomatis | T-14 | — |
| KT-30 | Kriteria selesai tiap langkah onboarding | P-06 | Tabel di [onboarding-profil.md](modul/owner/onboarding-profil.md) 3.1 |

### 1.5 Pesanan dan pembayaran Customer

| ID | Pertanyaan | Dampak | Usulan / dipakai sementara |
| --- | --- | --- | --- |
| KT-31 | **Batas waktu pembayaran QRIS** sebelum pesanan dibatalkan otomatis | C-05, C-08 | 10 menit (contoh wireframe) |
| KT-32 | QRIS dibayar setelah kedaluwarsa | C-08 | Tolak atau refund lewat Midtrans |
| KT-33 | Pembayaran sebelum pesanan ke dapur, atau boleh setelah makan? | Alur pesanan | QRIS sebelum; tunai pesanan masuk POS dulu, dibayar di kasir |
| KT-34 | Pesanan susulan di meja yang sama digabung ke satu tagihan? | C-07, POS | Tidak; pesanan baru dengan kode baru |
| KT-36 | Customer perlu mengisi nama atau nomor telepon? | C-04 | Tidak; hanya email |
| KT-37 | Lama penyimpanan riwayat transaksi | C-11 | — |
| KT-38 | Riwayat hanya tenant yang dibuka atau lintas tenant? | C-11 | Hanya tenant yang dibuka |
| KT-39 | Maksimal percobaan kirim ulang struk email | PAY-7 | — |
| KT-40 | Penyimpanan keranjang (sesi server atau browser) | C-01–C-04 | Sesi server |
| KT-41 | Status C-07 bila pesanan tunai dihapus kasir | C-07 | Dibatalkan |

### 1.6 Integrasi POS

| ID | Pertanyaan | Dampak | Usulan / dipakai sementara |
| --- | --- | --- | --- |
| KT-42 | **Jeda dan batas waktu retry** kirim ke POS sebelum Gagal | `SendOrderToPos` | 1, 5, 15 menit; batas 1 jam |
| KT-43 | Cara tahu kasir mengonfirmasi atau menghapus pesanan tunai | POS-12, C-07, T-02 | Polling `GET /transactions` per jendela waktu, cocokkan `id` dengan `id_pesanan_pos`; konfirmasi bayar = ada baris di `GET /transactions/{id}/payments`; hapus = `deleted_at` / `void_id` (verifikasi dengan akun uji) |
| KT-44 | Interval polling `GET /transactions`; field pemicu status Selesai | POS-12 | — |
| KT-46 | Pesanan QRIS lunas lalu di-void kasir | T-02, C-07 | Belum ada status refund; tidak tampil tab Dibatalkan |
| KT-47 | Pembatalan atau perubahan pesanan yang sudah terkirim ke POS dan struknya tercetak | Alur pesanan | — |
| KT-48 | Perilaku menu Customer saat POS terputus/nonaktif | C-01 | Menu tetap tampil, Owner diperingatkan |
| KT-49 | Nilai `feature_flags.order_accepted_type` (`auto` / `manual`) untuk QRIS dan tunai | `PawoonOrderService` | QRIS `auto` + blok `payment` (`others`, metode "QRIS Ordexa"); tunai `manual` tanpa `payment` (masuk `SUBMITTED` = bayar di kasir). Dasar: dokumentasi Update Order Status di collection; verifikasi dengan akun uji |
| KT-50 | Pencetakan struk otomatis di kasir saat pesanan masuk (asumsi belum terverifikasi) | Alur dapur | Verifikasi dengan akun uji Pawoon |
| KT-61 | Akun Pawoon khusus uji (outlet dan produk dummy) untuk uji alur dengan API asli. Pawoon **tidak punya sandbox**, jadi akun ini berjalan di production | Uji alur Sprint 2 dan 4 | Akun Pawoon terpisah milik tim, bukan akun tenant sungguhan; sebelum tersedia pakai `PAWOON_FAKE=true` |

### 1.7 Teknis dan tampilan

| ID | Pertanyaan | Dampak | Usulan / dipakai sementara |
| --- | --- | --- | --- |
| KT-52 | Pembaruan real-time: polling berkala atau WebSocket? | T-02, C-07, T-15 | Polling berkala |
| KT-53 | Batas item panel notifikasi T-15 | T-15 | 5 terbaru + "Lihat semua" |
| KT-54 | Penyedia layanan email | Semua email | SMTP |
| KT-55 | Paket hosting Rumahweb; domain khusus atau subdomain per tenant | Deploy | URL tenant sudah diputuskan berbentuk path |
| KT-56 | Target waktu muat menu, waktu kirim ke POS, ketersediaan | NFR | — |
| KT-57 | Nama rute webhook Midtrans | Rute | `POST /webhook/midtrans` |
| KT-58 | Pilihan layout cetak QR (T-08) | T-08 | — |
| KT-69 | Radius 4 (batang grafik), radius 6 (checkbox), dan garis 1,5px (radio, titik status) dipakai komponen Figma tanpa variabel. Dijadikan variabel di Figma? | `tokens/radius.css` | Token tambahan `radius-bar`, `radius-checkbox`, utility `border-control` |
| KT-70 | Nilai database `integrasi_pos.status_koneksi` belum ditulis di data-dan-status (hanya label UI) | `status-pill-pos`, migrasi, enum | `belum_terhubung`, `terhubung`, `gagal`, `nonaktif` |
| KT-71 | Teks komponen Figma berbeda dengan dokumen: (a) Status Pill POS "Gagal terhubung" vs label "Gagal"; (b) Setup Banner tahap terakhir hanya "Semua langkah setup selesai" vs modul onboarding "Langkah 5 selesai · Semua langkah setup selesai" (design.md 8.8 mengikuti Figma) | T-01, T-04, T-07 | Mengikuti data-dan-status dan modul onboarding; Figma atau dokumen perlu disamakan |
| KT-72 | Batas unggah foto menu belum ditulis di dokumen; Figma Unggah Gambar menulis "JPG/PNG, maks 2 MB", sedangkan logo T-12 maks 1 MB | T-06, validasi backend | Komponen mewajibkan teks batas dari halaman; usulan foto menu 2 MB |
| KT-73 | Singkatan bulan Agustus pada tanggal: "Agt" (bawaan locale `id` Carbon) atau "Agu" | `Format::tanggal` | "Agt" |
| KT-74 | Navbar publik di bawah `lg` tidak digambar di Figma | P-01 | Tautan bagian disembunyikan, tombol Masuk dan Daftar tetap tampil; tanpa menu burger |
| KT-75 | Posisi banner. Dokumen (design 9.4, onboarding 3.3): di bawah page header, di atas tab, toolbar, konten. Wireframe: banner setup di **atas** page header (T-04 baru terhubung, T-05 setup, T-12 setup); B-04, B-05, B-06 di bawah toolbar atau tab; hanya B-03 (T-02) yang sesuai dokumen. Urutan banner sukses juga belum ditulis | `layouts/dashboard`, `Banners` | Mengikuti dokumen; sukses setingkat info |
| KT-76 | Layout P-04, P-05, P-07. Dokumen (design 5, login-sandi, struktur-kode) menulis split; wireframe menggambar kartu di tengah + "Kembali ke beranda", dan DS punya komponen Kartu Auth. P-02 dan P-03 split di keduanya | Frontend 1.3 | Mengikuti wireframe (acuan struktur, AGENTS 1.4); `layouts/auth` mendukung keduanya lewat `authVariant`. Konfirmasi sebelum 1.3 |
| KT-77 | Halaman Syarat & Ketentuan dan Kebijakan Privasi belum ada di daftar halaman, padahal ditautkan di footer (dan checkbox setuju P-02) | P-01, P-02 | Teks tanpa tautan |
| KT-78 | Komponen DS Navbar Publik memakai padding samping 80, Footer Publik 120 (wireframe 120 untuk keduanya), jadi logo atas dan bawah tidak sejajar | P-01 | Mengikuti DS apa adanya; sebaiknya disamakan di Figma |
| KT-79 | Lebar modal QRIS langganan: design 8.11 menulis 600, wireframe P-03 dan T-13 menggambar 440 | `shared/qris-modal` | 600 (spesifikasi komponen) |
| KT-80 | Kartu paket T-13: (a) saat tenggang DS hanya menampilkan "Perpanjang Sekarang", wireframe juga "Ubah Paket"; (b) badge wireframe "Tenggang", kamus status "Masa Tenggang"; (c) saat Berakhir bolehkah ganti paket | T-13 | Tenggang: dua tombol, label "Masa Tenggang"; Berakhir: hanya Perpanjang Sekarang |
| KT-81 | Pemakaian paket: wireframe memakai progress bar, komponen DS Kartu Pemakaian Paket tanpa bar | T-13, T-01 | Mengikuti DS |
| KT-82 | Gambar landing (mockup hero, 4 ilustrasi cara kerja, 3 ilustrasi fitur) belum ada | P-01 | Kotak pengganti berikon; perlu aset sebelum rilis |
| KT-83 | Landing: (a) paket "populer" dan deskripsi paket tidak punya kolom di `paket_langganan`; (b) label frame "Paling banyak dipakai" vs komponen "Paling populer"; (c) kotak "Ordexa" gelap di Integrasi POS tidak ada variannya di DS; (d) pertanyaan FAQ ke-4 tertimpa di wireframe | P-01, S-04, migrasi | Data `populer` dan `deskripsi` dikirim backend; teks frame; prop `highlighted`; keenam pertanyaan ditampilkan |
| KT-84 | Teks Figma menyatakan hal yang belum diputuskan atau berbeda dengan dokumen: "tagihan baru terbit otomatis 7 hari sebelum berakhir" (KT-12, tidak ada fitur terbit tagihan; sapaan "Anda" di dasbor), "masa aktif 1 bulan sejak tanggal bayar" dan Starter tidak bisa dipilih (KT-09) | P-01, T-13 | Teks mengikuti Figma; **perlu disetujui pemilik produk sebelum rilis** |
| KT-85 | Nilai database `pembayaran.status_pembayaran` belum ditulis (hanya label) | Cek status QRIS, enum | `menunggu`, `dibayar`, `gagal`, `kedaluwarsa` |
| KT-86 | Aksesibilitas dan ukuran DS: (a) deskripsi CTA gelap `text-muted` di latar gelap berkontras di bawah WCAG AA; (b) tombol auth dan registrasi setinggi 48 di Figma, bukan ukuran tombol DS | P-01, P-02, P-04 | (a) sudah diputuskan 27 Nov 2026: putih 60%; (b) memakai ukuran 44 |
| KT-87 | Email aktivasi dan reset tidak digambar di Figma: teks dan subjek buatan sendiri (sapaan "kamu", mengikuti halaman publik dan frame email Customer). Isi aktivasi perlu rincian paket dan masa aktif? | Email, backend 1.4 dan 1.6 | Teks seperti di `resources/views/emails/`, tanpa rincian paket |
| KT-90 | `/dashboard` (P-06, T-01) dan `/admin` (S-01) belum ada di Sprint 1, padahal login mengarah ke sana | Backend 1.3 | Halaman sementara "Halaman ini sedang disiapkan" |
| KT-88 | T-04 menampilkan nama tipe penjualan dan metode bayar ("Dine In", "QRIS Ordexa"), tetapi model data hanya menyimpan ID-nya | T-04, migrasi | Ambil nama dari API Pawoon saat halaman dibuka, atau tambah dua kolom nama sebelum Sprint 2 |
| KT-91 | Dua pembayaran lunas untuk satu pembelian (QR lama dibayar setelah "Coba Lagi" juga dibayar) | Webhook, T-13 | Menambah satu periode lagi dan dicatat di log; refund manual bila diminta |
| KT-92 | Format berkas bukti pembayaran | T-13 | PDF satu halaman berisi referensi, usaha, paket, periode, nominal, metode, waktu, status |
| KT-93 | Catatan di kartu pemakaian: kapan kuota "hampir penuh", apakah menu habis memakai kuota, kapan "Semua batas paket … berlaku sampai …" tampil? | T-13, T-05, T-07 | Mulai 80% pemakaian; semua menu dihitung; catatan batas paket tampil selama periode hasil ganti paket |
| KT-94 | Apakah pembayaran gagal atau kedaluwarsa tampil di riwayat tagihan? | T-13 | Hanya yang lunas |
| KT-95 | QR paket lain yang masih berlaku tidak dibatalkan di Midtrans saat Owner memilih paket berbeda | P-03, T-13 | Dibiarkan kedaluwarsa; bila dibayar, paket itu yang aktif |
| KT-89 | Satuan `paket_langganan.durasi` tidak tertulis | Perhitungan periode langganan | Bulan |

### 1.8 Proyek

| ID | Pertanyaan | Usulan |
| --- | --- | --- |
| KT-59 | Ada mitra usaha nyata selain klien acuan (Kedai Rimbun) untuk uji coba? | — |
| KT-60 | Target waktu pengerjaan dan tenggat pengumpulan proyek mata kuliah | — |

---

## 2. Inkonsistensi antardokumen

Ditemukan saat memecah enam dokumen asal. ⚠ = perlu konfirmasi pemilik produk; ✓ = sudah jelas dari dokumen yang lebih baru atau dari kode.

| ID | Inkonsistensi | Sumber yang bertentangan | Dipakai di docs baru |
| --- | --- | --- | --- |
| I-01 ✓ | Versi Laravel | PRD 10.1 "Laravel 10/11" vs `composer.json` `laravel/framework ^12.0` | Laravel 12 (yang terpasang). Perbarui PRD bila perlu |
| I-02 ✓ | Rujukan file yang tidak ada | STRUKTUR dan ATURAN merujuk `PRD_VER_7.md`; ARSITEKTUR merujuk `STITCH_SCREEN_PROMPTS.md` | Rujukan diganti ke file docs baru |
| I-03 ✓ | Nama layout Blade | design.md: `public`, `auth`, `customer`, `dashboard` vs STRUKTUR: `app`, `admin`, `customer` | Keduanya dicatat; STRUKTUR tidak punya layout landing/auth split. Diputuskan 23 Nov 2026: `public`, `auth`, `dashboard` (Owner dan Super Admin, prop `role`), `customer` |
| I-04 ✓ | Nama model integrasi POS | design.md `IntegrasiPos` vs STRUKTUR `PosIntegration` | `PosIntegration` |
| I-08 ⚠ | Status tenant "menunggu pembayaran" | Sprint 1 menyimpan tenant "menunggu pembayaran" vs kamus status tenant hanya Aktif/Ditangguhkan/Nonaktif | Ditambahkan sebagai **[Usulan]** di data-dan-status 2.5 |
| I-09 ⚠ | Tenant "Nonaktif" vs langganan "Berakhir" | ATURAN matriks: "Tenant Nonaktif (tenggang habis) → akses ke T-13"; ATURAN 2.5: status tenant diubah manual Super Admin; Sprint 1: "tolak login bila tenant nonaktif"; Sprint 4: "Aktif → Masa Tenggang → Nonaktif" | Dipisah: **langganan** `berakhir` (otomatis) → akses hanya T-13; **tenant** Nonaktif (manual) → tolak login / KT-15. Sprint 4 ditulis "Berakhir" |
| I-10 ✓ | Blok Perlu tindakan T-01 saat kosong | ARSITEKTUR: "blok tidak tampil" vs ATURAN 5.4: "tampil 'Semua beres'" | Diputuskan 25 Nov 2026: blok tetap tampil dengan varian Kosong DS Figma, "Semua beres. Tidak ada yang perlu ditindak." |
| I-11 ✓ | Pengingat Masa Tenggang di T-01 | ATURAN 2.4, ARSITEKTUR 6.2, Sprint 4: "banner di T-01" vs ATURAN 5.4 dan 1.6: "masuk blok Perlu tindakan, bukan banner" (lebih baru) | Blok Perlu tindakan |
| I-12 ✓ | Jumlah item ringkasan S-01 | PRD NFR, ARSITEKTUR 5.8b, STRUKTUR `limit(5)`: 5 item vs ATURAN 1.5/4.1 dan design 1.14.1: maks 4 | S-01 maks 4, T-01 maks 5 |
| I-13 ✓ | Nilai status koneksi POS | ARSITEKTUR 6.2: Terhubung, Gagal, Nonaktif vs ATURAN 2.6: + Belum terhubung | 4 nilai |
| I-14 ⚠ | Masa berlaku tautan akses riwayat | ATURAN 6.6 dan design: 15 menit vs PRD Bab 13 dan ARSITEKTUR 8: belum ada angka | 15 menit; konfirmasi dan hapus dari PRD Bab 13 |
| I-15 ✓ | Email checkout wajib | ATURAN dan ORD-6: wajib vs PRD Bab 13 masih bertanya | Wajib |
| I-17 ⚠ | Notifikasi "Menu belum punya produk POS" | ATURAN 5.12 dan ARSITEKTUR 5.6a mencantumkannya vs STRUKTUR hanya 3 class Notification dan Sprint 4 tidak mencantumkan | `MenuUnmappedNotification` **[Usulan]** |
| I-18 ✓ | Badge pembayaran "Dikembalikan" | design.md ada vs tidak ada status/alur refund | Dicatat "tidak dipakai di MVP" |
| I-19 ⚠ | Field "kontak" di Profil Usaha | design.md `profile-page` menyebut kontak vs PRD AKN-3 dan ATURAN 5.10 tidak | Tidak dibuat sampai diputuskan |
| I-20 ⚠ | Label sidebar Super Admin | design.md nav: "Ringkasan" vs ATURAN dan ARSITEKTUR: "Ringkasan Penggunaan" | Ikuti Figma; kedua label dicatat |
| I-21 ✓ | Durasi toast | ATURAN 10 / Figma: 2,5 detik vs design.md motion: ±3 detik, token `duration/toast` 3000 | Kode memakai 3000 ms |
| I-22 ✓ | Penomoran ganda | ARSITEKTUR punya dua bagian "5.8a" (T-14 dan T-01) | Dipisah ke modul masing-masing |
| I-23 ✓ | "Kartu Integrasi POS di T-01" | ATURAN 5 (intro) dan matriks menyebut kartu Integrasi POS vs ATURAN 5.4 dan design: blok "Status sistem" (lebih baru) | Status sistem |
| I-24 ⚠ | Konflik rute | `/{tenant}/riwayat/akses` (C-12) vs `/{tenant}/riwayat/{kode_pesanan}` (C-09); `/dashboard/pesanan/riwayat` vs `/dashboard/pesanan/{id}` | Daftarkan rute statis lebih dulu / batasi parameter dengan `where` |
| I-25 ⚠ | Controller untuk C-10 dan webhook | STRUKTUR tidak menetapkan controller C-10 maupun penerima webhook Midtrans | C-10 dari `Customer\MenuController`; `WebhookController` tipis **[Usulan]** |
| I-26 ✓ | Nama status sinkron | PRD 7.6 "Gagal Terkirim" sebagai status vs ATURAN 2.3: nilai "Gagal", tab "Gagal Terkirim" | Nilai `Gagal`, nama tab "Gagal Terkirim" |
| I-27 ✓ | "Kategori baru dibuat otomatis" | Sprint 2 dan ATURAN impor vs PRD: kategori hanya atribut menu, tanpa tabel | Kategori = nilai string; "dibuat" berarti nilai baru dipakai, bukan baris tabel |
| I-28 ✓ | Tanggal acuan design.md | Header design.md "PRD v0.7 (8 November 2026)" vs PRD v0.7 bertanggal 22 November 2026 | Tidak berdampak |
| I-29 ⚠ | Tailwind | design.md menulis `theme.extend.colors` (gaya Tailwind v3) vs proyek memakai Tailwind v4 (`@theme` di `resources/css/app.css`) | Pakai `@theme` (design.md 12 sudah diperbarui) |

---

## 3. Sudah diputuskan (log)

| Tanggal | Keputusan | Dokumen terdampak |
| --- | --- | --- |
| — | Platform tetap sumber utama menu; impor dari POS (MNU-7) hanya cara cepat membuat menu, salinan sekali ambil yang langsung terhubung ke produk asal | menu, pengaturan-pos |
| — | Foto dan deskripsi produk Pawoon **tidak** diimpor; hanya nama, kategori, harga | menu |
| — | Login dan lupa/atur ulang kata sandi dipakai bersama Owner dan Super Admin | login-sandi |
| — | Pembayaran tunai tidak dikonfirmasi dari dasbor Owner; kasir mengonfirmasi di POS | pembayaran, pesanan |
| 9 Nov 2026 | T-02/T-03 pemantauan murni: tanpa ubah status, batal, tandai dibayar; aksi lewat menu titik tiga | pesanan |
| 9 Nov 2026 | Pemetaan T-14: baris = produk Pawoon, dropdown = menu Ordexa | pengaturan-pos |
| 9 Nov 2026 | Pagination maksimal 5 data; T-07 12 kartu | design |
| 9 Nov 2026 | Pill status POS dihapus dari topbar Owner; T-01 disusun ulang (Perlu tindakan, Status sistem) | ringkasan-laporan, design |
| 10 Nov 2026 | **T-11 Log Sinkronisasi dihapus**; log tetap dicatat di DB; kode T-11 tidak dipakai ulang | sinkron-pos, struktur-kode |
| 10 Nov 2026 | **Status Diproses dan Siap Disajikan dihapus**; dapur bekerja dari struk cetak POS | data-dan-status, pemesanan |
| 10 Nov 2026 | Kolom "Terkirim ke POS" bernilai Berhasil/Gagal (Mengirim… sementara); retry berjeda sampai batas waktu (bukan 3 kali) | data-dan-status, sinkron-pos |
| 10 Nov 2026 | **Virtual Account dihapus** dari pembayaran langganan; P-03 dan T-13 langsung modal QRIS | landing-registrasi, langganan |
| 10 Nov 2026 | Pesanan dibatalkan kasir tidak tampil di Owner (tanpa tab Dibatalkan, tidak masuk T-02, T-10, T-09); Customer tetap melihat Dibatalkan | pesanan, data-dan-status |
| 10 Nov 2026 | Inventaris teks wireframe: tidak ada yang bertentangan dengan aturan; kartu T-09 "Pesanan dibatalkan" diganti "Item terjual" | ringkasan-laporan |
| 11 Nov 2026 | **Menu belum dipetakan tidak tampil di menu Customer** (MNU-6); T-02 dan T-10 punya kolom Status (badge), Terkirim ke POS berupa teks | menu, pemesanan, pesanan |
| 12 Nov 2026 | **PLT-6 dihapus**: Super Admin tidak memantau integrasi POS; S-02 tanpa kolom POS; S-03 tanpa kartu POS dan tanpa Ubah Paket | tenant |
| 12 Nov 2026 | Kartu S-01 "Perlu perhatian" jadi "Daftar tenant", maks 4 item | tenant |
| 20 Nov 2026 | Tambah meja lewat input jumlah, nomor lanjut dari tertinggi | meja-qr |
| 22 Nov 2026 | Impor menu dari Pawoon (MNU-7); urutan onboarding profil → POS → menu → pemetaan → meja | menu, onboarding-profil |
| 22 Nov 2026 | Dokumen dipecah ke struktur `AGENTS.md` + `docs/` + `docs/modul/`; enam file asli dipindah ke `docs/_arsip/` tanpa diubah | semua |
| 23 Nov 2026 | design.md v1.17.5: aksi banner memakai warna default di semua varian (membalik v1.17.1); koneksi POS hanya memakai `status-pill-pos` 4 status (Terhubung, Gagal, Nonaktif, Belum terhubung); tombol Tombol 40 / Tombol Besar 52/44 / Tombol Kecil 28; select dengan/tanpa label; modal 440/600/720 dan konfirmasi lewat confirm-dialog; section Figma DS/00 s.d. DS/14 | design, pengaturan-pos, ringkasan-laporan, checklist-frontend, AGENTS |
| 23 Nov 2026 | design.md v1.17.9: logo Lockup tinggi 32; banner progres setup B-01 bernada primary (bukan netral); ikon status C-07 dan pembayaran berhasil berupa lingkaran berwarna; komponen Kode QR (QRIS 250, Meja 96); komponen Figma reusable lewat properti | design, checklist-frontend |
| 23 Nov 2026 | **Komponen Blade**: 115 file dicocokkan dengan 117 set komponen + 64 ikon di Figma; subfolder per section Figma (`action`, `form`, `feedback`, `navigation`, `data`, `overlay`, `customer`, `owner`, `super-admin`, `public`) + `shared/` untuk pola lintas aktor + `icon.blade.php` di akar; semua anonymous; `status-badge` dilebur ke `feedback/badge`, `drawer` dan `side-panel` jadi `overlay/side-panel`. **Layout** (I-03): `public`, `auth`, `dashboard`, `customer` | struktur-kode, design, checklist-frontend |
| 23 Nov 2026 | Untuk **komponen Design System** (DS/04 s.d. DS/14), Figma menjadi acuan: bila tidak cocok dengan dokumentasi komponen di repo, dokumentasi disinkronkan ke Figma sebelum implementasi. Label, alur, dan aturan bisnis tetap mengikuti dokumen | AGENTS, struktur-kode, design |
| 23 Nov 2026 | **Fondasi CSS**: `resources/css/app.css` hanya import; token dipecah ke `resources/css/tokens/` (colors, typography, spacing, radius, shadows, motion) + `base.css`; nama variabel = code syntax Figma (mis. `--color-bg-surface`, `--font-size-h2`), dipetakan ke namespace Tailwind v4; font self-host lewat `@fontsource` | struktur-kode, design, checklist-frontend |
| 23 Nov 2026 | Larangan implementasi tampilan: halaman hanya memanggil komponen dan class token (tanpa CSS sendiri, nilai arbitrer, atau `style`); komponen hanya dari daftar struktur-kode 10.1; komponen yang tidak ada di Figma DS ditanyakan dulu; CSS hanya di `resources/css/tokens/` dan `base.css` | AGENTS |
| 24 Nov 2026 | Audit backend integrasi Pawoon: skema TBD diputuskan sebelum migrasi (Sprint 1.1); aturan konteks tenant untuk Job, Command, dan webhook; `notifications` masuk urutan migrasi; access token disimpan terenkripsi di `integrasi_pos` + `token_kedaluwarsa` + `nama_outlet_pos` (bukan cache); Command `RefreshPosTokens` dan `PollPosTransactions` (dispatch Job per tenant); `log_sinkronisasi.jenis_aksi`; klasifikasi galat `PawoonClient`; jeda retry, interval polling, dan respons tiruan lewat `config/pawoon.php`; pengecualian CSRF webhook Midtrans masuk checklist | checklist-backend, data-dan-status, struktur-kode, sinkron-pos |
| 24 Nov 2026 | Midtrans sandbox: Http client tanpa SDK + respons tiruan; order ID `{jenis}-{id}-{percobaan}` (`PSN`/`LGN`), satu baris `pembayaran` per percobaan + `waktu_kedaluwarsa`; `custom_expiry` dari config (nilai tetap KT-31); webhook: signature, cek ulang status, cocokkan `gross_amount`, idempoten, pemetaan status Midtrans; `qr_string` → SVG lewat `QrisQrRenderer`; uji sandbox lewat tunnel + Midtrans QRIS Simulator; nama service `MidtransClient` / `MidtransWebhookHandler` | checklist-backend, data-dan-status, struktur-kode, pembayaran |
| 24 Nov 2026 | Postman collection resmi Pawoon disimpan di `docs/referensi/`. **KT-45 ditutup:** `receipt_code` dibuat Ordexa (= `kode_pesanan`). **KT-51 ditutup:** `GET /products` (wajib `outlet_id`) dan `GET /products/categories` ada di dokumentasi resmi. Token tanpa `refresh_token` (perpanjang = minta token baru). Semua endpoint daftar berpaginasi. Skema `produk_pos` ditetapkan. Usulan KT-43 dan KT-49 diperbarui | sinkron-pos, data-dan-status, checklist-backend |
| 24 Nov 2026 | **Base URL Pawoon** = `https://open-api.pawoon.com` (sumber: dokumentasi resmi documenter.getpostman.com/view/2468476/UVRGF4ms, environment "Open API"; dicek juga: `/products` tanpa token → 401 meminta header `Authorization`, `/oauth/token` dengan kredensial salah → 401). Pawoon **tidak punya sandbox**; semua panggilan asli ke production. Pengembangan dan test otomatis memakai `PAWOON_FAKE=true`; uji alur dengan API asli hanya memakai akun Pawoon khusus uji. KT-61 dipersempit ke penyediaan akun uji | sinkron-pos, struktur-kode, checklist-backend |
| 24 Nov 2026 | Konvensi umpan balik aksi: toast lewat flash `toast` (`variant`, `message`) yang dirender sekali di layout; galat validasi lewat FormRequest; banner dihitung dari data. Definisi selesai fitur/halaman = semua toast, banner, status, dan state gagal di tabel state modul sudah jalan (daftarnya tetap di file modul) | checklist-backend, checklist-frontend, struktur-kode |
| 24 Nov 2026 | Nilai arbitrer di dokumen diganti token: frame Customer `max-w-[480px]` → `max-w-customer-max-width` (`--spacing-customer-max-width`), `bg-white` → `bg-bg-surface`, `border-[#e8e5df]` → `border-border-default` | design, checklist-frontend, struktur-kode |
| 24 Nov 2026 | `rencana.md` disinkronkan dengan checklist backend dan frontend: fondasi CSS dan 60 komponen dasar Sprint 1, Midtrans (respons tiruan, order ID, webhook aman), Pawoon (token, pagination, polling jendela waktu, `receipt_code`), akun Pawoon khusus uji sebagai prasyarat, definisi selesai (toast, banner, status) | rencana |
| 24 Nov 2026 | **Audit checklist frontend** terhadap semua tabel state di file modul: state yang tertinggal ditambahkan per halaman (banner B-03 s.d. B-09, empty state, dialog konfirmasi, toast, bottom sheet Konfirmasi Batal C-08, state P-03 berhasil, T-13 ubah paket, T-04 delapan state, T-14 tujuh state, S-02 dialog alasan, dst.); langkah baru: responsif dasbor (drawer sidebar), slot banner, paginator, helper format (`app/Support/Format.php`), template email, halaman error. **Aturan microcopy**: teks disamakan dengan Figma, hanya state yang tidak digambar boleh ditulis sendiri (jelas, ringkas, UX friendly, berpenanda komentar). Locale `id`, zona waktu, dan `lang/id` masuk checklist backend; unduh bukti T-13 masuk checklist backend. KT-62, KT-63, KT-64 ditambahkan | checklist-frontend, checklist-backend, AGENTS, struktur-kode |
| 24 Nov 2026 | **KT-62 ditutup:** interaktivitas memakai Alpine.js (npm, Vite, tanpa CDN), polling dengan `fetch`, tanpa framework SPA. **KT-63 ditutup:** halaman error umum di `resources/views/errors/` memakai layout auth/publik + `empty-state`, teks singkat buatan sendiri. **KT-64 ditutup:** email memakai Laravel Markdown Mail dengan satu tema `resources/views/vendor/mail/html/themes/ordexa.css` berisi hex dari token Figma; pengecualian tunggal aturan "CSS hanya di tokens/ dan base.css" | AGENTS, struktur-kode, design, checklist-frontend |
| 24 Nov 2026 | `rencana.md` disinkronkan ulang dengan checklist frontend (hasil audit) dan checklist backend (pengamanan rahasia, locale, unduh bukti, putus koneksi menghapus kredensial): state per halaman, banner, email, halaman error, dan aturan microcopy | rencana |
| 25 Nov 2026 | **Sinkron design.md v1.17.11, ATURAN v1.3, dan DS Figma.** Empty state menu saat POS belum terhubung: tombol impor tidak ditampilkan, tautan "Hubungkan POS Kasir →" (menu, data-dan-status, design, checklist). Disabled tombol bergaris memakai `text-disabled` + opacity 0,5. DS dicek ulang (117 set + 64 ikon, semuanya ada di struktur-kode 10.1): prop Banner (tanpa Info), Spinner, Avatar, Foto Menu 40/64/80, Sel Tabel, Bottom Bar, Layar Error tiga jenis, Blok Perlu Tindakan Kosong, Baris Impor Produk dan Baris Paket disinkronkan. KT-65 s.d. KT-68 dibuka; I-10 diberi usulan dari DS | design, menu, data-dan-status, pemesanan, ringkasan-laporan, struktur-kode, checklist-frontend, rencana |
| 25 Nov 2026 | **I-10 ditutup:** blok Perlu tindakan T-01 tetap tampil dengan varian Kosong ("Semua beres. Tidak ada yang perlu ditindak."). **KT-65 ditutup:** C-10 tiga jenis; Tenant tutup hanya di luar jam operasional, Tenant nonaktif ("Pemesanan belum tersedia") untuk langganan Berakhir, Ditangguhkan, Nonaktif. **KT-66 ditutup:** paket punya `status_paket` Aktif/Nonaktif; paket Nonaktif tidak tampil di P-01, P-03, Ubah Paket T-13, tenant pemakainya tetap berjalan dan bisa memperpanjang; aksi lewat menu titik tiga di S-04 + toast, tanpa dialog. **KT-67 ditutup:** hero C-07 Menunggu Pembayaran memakai gaya varian Menunggu Pembayaran Tunai. **KT-68 ditutup:** keterangan "Nama sudah dipakai menu Ordexa" memakai gaya baris nonaktif yang sama | ringkasan-laporan, pemesanan, paket, data-dan-status, design, struktur-kode, menu, checklist-backend, checklist-frontend, rencana |
| 25 Nov 2026 | Sinkron design.md v1.17.13 dan DS Figma: token `bg-hover` (`--color-bg-hover`, neutral-50) untuk semua hover netral, `surface-hover` tidak lagi untuk hover; token `border-focus` (`--color-border-focus`, primary-500) untuk border field saat focus (keduanya dicek di variable Figma). Struktur komponen DS tidak berubah (117 set + 64 ikon). Revisi sinkron dokumen sebelumnya digeser jadi 1.17.14 | design, struktur-kode |
| 24 Nov 2026 | Pengamanan kredensial POS tenant: `$hidden` di `PosIntegration`; kredensial, token, dan header `Authorization` tidak pernah masuk log, pesan galat, atau respons endpoint (disaring di `PawoonClient`, diuji); `APP_KEY` dicadangkan di luar repo dan server, tidak diganti di production, dan bila hilang tenant memasukkan ulang kredensial; `.env` tidak masuk git | checklist-backend, produk, data-dan-status, sinkron-pos, AGENTS |
| 24 Nov 2026 | Putuskan Integrasi di T-04 **menghapus** Application ID, Secret Key, access token, dan `token_kedaluwarsa` dari `integrasi_pos` (bukan hanya status Nonaktif); outlet, produk POS, dan pemetaan tetap; Command refresh token dan polling melewati integrasi Nonaktif | pengaturan-pos, data-dan-status, sinkron-pos, checklist-backend |
| 27 Nov 2026 | **Fondasi tampilan (frontend 1.1) dibuat dan disinkronkan dengan Figma:** token layout memakai nama `--layout-*` (dipetakan ke `--spacing-*`); ukuran teks, font, easing, dan animasi bawaan Tailwind ikut direset; Tautan bergaris bawah juga pada Default; tebal garis ikon tetap 1,5px; aset logo di `public/images/`; cara memanggil komponen interaktif di struktur-kode 10.4. KT-69 s.d. KT-74 dibuka | struktur-kode, design, checklist-frontend |
| 27 Nov 2026 | **Layout (frontend 1.2) dibuat:** `layouts/{base,public,auth,dashboard,customer}`, slot banner (`app/Support/Banners.php`), drawer sidebar, halaman error, komponen `public/` check-point, auth-panel, footer; sel tabel satu baris. KT-75 s.d. KT-78 dibuka | struktur-kode, design, checklist-frontend |
| 27 Nov 2026 | **Frontend 1.3–1.6 dibuat (data contoh):** P-04, P-05, P-07, P-01, P-02, P-03, T-13, modal QRIS langganan, 16 komponen pola; kontrak data di struktur-kode 10.6. Perbaikan: modal tidak bisa ditutup kini tahan Esc di Chromium. KT-79 s.d. KT-86 dibuka; KT-76 masih memakai usulan | struktur-kode, design, checklist-frontend |
| 27 Nov 2026 | **Frontend 1.7 dan audit responsivitas:** tema email `ordexa`, template aktivasi dan reset, pengamanan isian pengguna di email; perbaikan layar sempit (banner, opsi paket, logo navbar, QR, pagination, input dan area sentuh). KT-87 dibuka | struktur-kode, design, checklist-frontend |
| 27 Nov 2026 | Masukan pemilik produk: halaman error umum tanpa logo Ordexa; pada ajakan form auth hanya kata aksinya ("Daftar", "Masuk") yang berwarna tautan, sesuai komponen Figma Kartu Auth | struktur-kode, errors, auth |
| 27 Nov 2026 | **Skema database (backend 1.1), diputuskan pemilik produk:** nama tabel Inggris dengan kolom Indonesia (I-05); grup opsi di `menu_option_groups` dan opsi terpilih sebagai salinan JSON (I-06, I-07); kode `ODX-NNNN` per tenant (KT-35); kolom `tenants.slug` (URL path, KT-19) serta `deskripsi` dan `populer` paket (bagian KT-83); langganan berstatus `menunggu` sebelum dibayar. `batas_fitur` JSON mengikuti usulan (KT-28). Nilai status database dan kolom tambahan ditulis di data-dan-status | data-dan-status, struktur-kode, checklist-backend |
| 27 Nov 2026 | **Pengamanan folder proyek:** Apache XAMPP ternyata menyajikan `.env`, log, dan database (status 200). Ditutup dengan `.htaccess` di akar proyek (tolak semua) dan `public/.htaccess` (buka). Di production DocumentRoot tetap harus diarahkan ke `public/`. KT-54 (penyedia email) masih terbuka | checklist-backend, produk |
| 27 Nov 2026 | **Backend 1.1 selesai.** `PawoonClient` dasar dibuat lebih awal (jadwal 2.2) untuk memenuhi aturan log bebas rahasia; dalam mode tiruan klien menolak permintaan tanpa respons tiruan. Di server production set `zend.exception_ignore_args=On` | checklist-backend, struktur-kode |
| 27 Nov 2026 | **Backend 1.2–1.5 dibuat.** Autentikasi manual tanpa Breeze (I-30), karena view dan rute berbahasa Indonesia sudah ada. P-01 di `web.php` tanpa auth (I-16). Pilihan yang dipakai: batas masuk 5 per akun+IP dan 30 per IP per menit; tenant Ditangguhkan/Nonaktif/menunggu pembayaran ditolak dan dikeluarkan (KT-15, KT-20 masih terbuka); token reset 60 menit (KT-18 usulan); tautan email memakai `APP_URL` | checklist, struktur-kode |
| 27 Nov 2026 | **Backend 1.6 dan 1.7 dibuat.** P-03 mengenali akun lewat sesi `daftar.tenant` tanpa masuk (I-16); Owner dimasukkan otomatis hanya pada sesi yang membayar, maksimal 30 menit sesudah lunas. Perpanjangan paket yang sama menyambung dari akhir periode; pembayaran tidak mengaktifkan kembali tenant Ditangguhkan atau Nonaktif. Teks QRIS ganti paket disamakan dengan Figma ("Ganti ke Pro"). Symfony diperbarui ke 7.4.24 karena 5 advisory keamanan. Pilihan yang dipakai ada di KT-09, KT-20, KT-31, KT-89, KT-91 s.d. KT-95. Catatan untuk Sprint 4: sebelum `CheckSubscriptionStatus` ada, langganan yang lewat tanggal masih berstatus Aktif | checklist, struktur-kode |
| 27 Nov 2026 | **P-05:** tampilan konfirmasi tetap sama untuk email terdaftar maupun tidak, dengan teks "Jika {email} terdaftar, …" (menggantikan "Tautan reset sudah dikirim ke …" di Figma). Bagian "Tombol tidak berfungsi?" dihapus dari email aktivasi dan reset; logo email dikirim sebagai gambar sisipan | login-sandi, struktur-kode |
| 27 Nov 2026 | **P-05 diubah** (menggantikan keputusan teks "Jika {email} terdaftar"): email tidak terdaftar diberi alert "Email tidak ditemukan"; teks konfirmasi kembali seperti Figma dan hanya tampil bila tautan benar dikirim. Diterima bahwa keberadaan akun bisa diketahui (P-02 juga sudah menyebut email terdaftar); batas 5 permintaan per menit per IP | login-sandi, struktur-kode |
| 27 Nov 2026 | P-04: tautan "Lupa kata sandi?" tanpa garis bawah (berbeda dari Figma) | design 8.1 |
| 27 Nov 2026 | P-02 dan P-07: helper "Minimal 8 karakter." hanya tampil saat isian kata sandi aktif; di P-07 dipindah ke isian "Kata sandi baru" (berbeda dari Figma) | design |
| 27 Nov 2026 | **Microcopy P-01 ditulis ulang** (berbeda dari Figma): lugas, tanpa sebut Midtrans, klaim "kurang dari 15 menit" dihapus, label "Paling banyak dipakai" jadi "Rekomendasi" (tidak ada datanya), ekspor disebut sesuai paket, jawaban FAQ koneksi disamakan dengan alur retry. Aturan baru: tanpa tanda pisah panjang di teks pengguna. Rute `/pratinjau` dihapus; data contohnya pindah ke `tests/Support/` | AGENTS 1.3, struktur-kode, design |
| 27 Nov 2026 | Tanda pisah panjang diganti tanda hubung di semua layar (rentang periode, pagination, nilai kosong; juga bukti PDF), berbeda dari Figma | AGENTS 1.3, design |
| 27 Nov 2026 | Konten dasbor mengisi lebar area dengan jarak kiri-kanan, tidak dipusatkan (berlaku untuk semua halaman dasbor berikutnya). Label hero P-01 dipendekkan | design 5 |
| 27 Nov 2026 | Weight `display` 700 (sebelumnya 800) untuk heading hero P-01; text style Figma `Teks/display` ikut diubah ke Bold | design 4 |
| 27 Nov 2026 | **KT-03 diputuskan pemilik produk:** biaya transaksi QRIS (potongan penyedia pembayaran) ditanggung pemilik usaha. Pelanggan membayar sesuai total pesanan tanpa tambahan biaya; harga paket tidak mencakupnya | pembayaran, landing-registrasi |
| 27 Nov 2026 | P-01: semua kartu FAQ tertutup saat halaman dibuka (Figma membuka kartu pertama) | landing-registrasi |
| 27 Nov 2026 | KT-86 (a): deskripsi CTA gelap P-01 diterangkan menjadi putih 60% supaya terbaca | design |
| 27 Nov 2026 | Figma disamakan dengan teks P-01 di aplikasi: frame "P-01 · Landing Page" dan komponen DS/14 publik. Keenam kartu FAQ di frame kini berurutan (menyelesaikan KT-83 d); kartu pertama di frame masih digambar terbuka, aplikasi menutup semua | landing-registrasi |
| 27 Nov 2026 | P-02: judul "DATA USAHA" dan "AKUN OWNER" dihapus, empat isian dalam satu kelompok; kedua frame Figma P-02 disamakan | landing-registrasi |
| 27 Nov 2026 | P-02: label "Email" menjadi "Email Usaha"; frame Figma disamakan. Jarak sesudah isian kata sandi P-02 dan P-07 diperlebar | landing-registrasi, design |
| 27 Nov 2026 | P-02 dan P-03: "Sudah punya akun? Masuk" dipindah dari kanan atas ke bawah tombol, jarak 32px; keempat frame Figma P-02 dan P-03 disamakan | landing-registrasi |
| 28 Nov 2026 | P-01: kalimat "Harga paket belum termasuk potongan biaya dari setiap pembayaran QRIS pelanggan" dihapus karena membingungkan. Keputusan KT-03 (ditanggung pemilik usaha) tetap berlaku | landing-registrasi |
| 28 Nov 2026 | Judul tab P-01 hanya "Ordexa" dan ikon tab semua halaman memakai logo Mark | design |
| 28 Nov 2026 | P-01: butir hero "Pelanggan tanpa unduh aplikasi" menjadi "Tanpa unduh aplikasi"; frame Figma disamakan | landing-registrasi |
| 28 Nov 2026 | P-01: teks ajakan bawah menjadi "Daftar, pilih paket, bayar, dan ikuti panduan singkat untuk menerima pesanan pertama!" (diubah pemilik proyek di kode); frame dan komponen Figma disamakan | landing-registrasi |
| 28 Nov 2026 | P-01: butir hero "Tetap pakai kasir Pawoon" menjadi "Tetap pakai POS Pawoon"; frame dan komponen Figma disamakan | landing-registrasi |
| 28 Nov 2026 | P-01: judul "Kasir Pawoon-mu tetap dipakai" menjadi "POS Pawoon-mu tetap dipakai"; frame Figma disamakan | landing-registrasi |
