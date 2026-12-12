# AGENTS.md — Ordexa

Pintu masuk untuk semua agent (dan developer) yang bekerja di repo ini. Baca file ini dulu, lalu buka **hanya** dokumen yang relevan dengan tugas.

Ordexa adalah platform SaaS multi-tenant untuk pemesanan mandiri F&B lewat QR meja. Customer memesan dan membayar dari ponsel, pesanan diteruskan ke POS tenant (Pawoon), Owner memantau dari dasbor, Super Admin mengelola tenant dan paket. Stack: Laravel 12 (PHP 8.2), Blade, Tailwind CSS, MySQL, Midtrans (QRIS), Pawoon Open API.

---

## 1. Aturan wajib

Aturan ini berlaku di semua modul. Bila dokumen modul tampak bertentangan dengan aturan di bawah, aturan ini yang menang, dan catat konfliknya di [docs/keputusan-terbuka.md](docs/keputusan-terbuka.md).

### 1.1 Cara kerja

1. **Cek [docs/keputusan-terbuka.md](docs/keputusan-terbuka.md) sebelum mengerjakan fitur.** Bila fitur menyentuh hal yang masih TBD, pakai usulan yang tertulis di sana dan beri komentar `// TBD: <ringkas>` di kode. Jangan memutuskan sendiri secara diam-diam.
2. **Satu sumber kebenaran per jenis informasi.** Nama tabel, kolom, dan nilai status hanya diambil dari [docs/data-dan-status.md](docs/data-dan-status.md). Token warna, ukuran, dan komponen hanya dari [docs/design.md](docs/design.md). Letak file kode hanya dari [docs/struktur-kode.md](docs/struktur-kode.md).
3. **Jangan membaca `docs/_arsip/`.** Isinya enam dokumen asli yang sudah dipecah ke struktur ini. Hanya dibuka bila perlu menelusuri asal sebuah kalimat.
4. **Bila menemukan keputusan baru**, perbarui dokumen sumbernya (bukan menambah catatan di tempat lain) dan pindahkan item terkait di `keputusan-terbuka.md` ke bagian "Sudah diputuskan" beserta tanggalnya.
5. **Ikuti dan perbarui checklist.** Ambil tugas dari [docs/sprint/checklist-backend.md](docs/sprint/checklist-backend.md) atau [docs/sprint/checklist-frontend.md](docs/sprint/checklist-frontend.md) sesuai urutan. Setelah selesai, ubah `[ ]` jadi `[x]`. Bila ruang lingkup sprint berubah, perbarui `docs/sprint/rencana.md` dulu, lalu checklist.
6. **Beri kode halaman sebagai komentar** di setiap controller, route, dan file Blade (misalnya `{{-- T-05 Manajemen Menu --}}`), supaya kode bisa ditelusuri balik ke dokumen modul.
7. **Beri komentar penjelas per bagian** (diminta pemilik proyek, 3 Des 2026) di semua kode yang dibuat atau diubah: tampilan Customer, Owner, dan Super Admin, controller, model, service, job, route, migrasi, dan test. Tujuannya pemilik proyek paham fungsi tiap bagian.
   - Sintaks: `//` di PHP, blok `@php`, JavaScript, dan Alpine; `{{-- --}}` di markup Blade (`//` di markup akan tampil di halaman).
   - Letak: satu komentar pendek di atas tiap blok halaman (misalnya header, tabel, modal) dan tiap method atau relasi. Tidak per baris.
   - Gaya: bahasa Indonesia sehari-hari, satu kalimat, menjelaskan bagian itu untuk apa atau kenapa dibuat begitu. Jangan mengulang isi kode, jangan paragraf panjang, jangan kata basa-basi, jangan emoji, garis hias, atau tanda pisah panjang.

### 1.2 Prinsip produk (tidak boleh dilanggar)

1. **Ordexa tidak menggantikan POS.** POS Pawoon tetap sistem utama kasir dan pencetakan struk. Ordexa meneruskan pesanan ke POS dan memantaunya.
2. **Tidak ada layar kasir, dapur, atau akun staf.** Dapur bekerja dari struk cetak POS. Platform tidak punya status Diproses atau Siap Disajikan.
3. **Tab Pesanan Owner murni pemantauan.** Aksi Owner hanya **Lihat detail** dan **Kirim ulang ke POS** (khusus baris Gagal Terkirim). Tidak ada ubah status, batalkan, atau tandai dibayar.
4. **Pembatalan hanya oleh kasir** (menghapus pesanan di POS sebelum dibayar). Pesanan QRIS yang sudah lunas tidak bisa dibatalkan dari platform.
5. **Semua pesanan yang tampil di sisi Owner sudah lunas** (QRIS berhasil, atau tunai yang sudah dikonfirmasi kasir di POS). Satu pengecualian (KT-105, 2 Des 2026): pesanan tunai yang Gagal terkirim ke POS tampil hanya di tab Gagal Terkirim T-02 (badge "Belum dibayar"), blok Perlu tindakan T-01, dan notifikasi, supaya bisa dikirim ulang; tidak dihitung di KPI dan T-09.
6. **Metode bayar:** Customer hanya **QRIS** dan **Bayar di Kasir (tunai)**. Langganan tenant hanya **QRIS**. Tidak ada Virtual Account, e-wallet terpisah, atau auto-debit di MVP.
7. **Transisi pembayaran sukses selalu dari webhook Midtrans.** Tidak ada tombol "Simulasi" di produk.
8. **Customer tidak punya akun.** Identitasnya: kode QR meja, kode pesanan, dan email (wajib) saat checkout.
9. **Menu yang belum dipetakan ke produk POS tidak tampil di menu Customer.**
10. **Isolasi data tenant.** Setiap model yang terikat tenant memakai global scope (trait `BelongsToTenant`). Jangan bergantung pada `where('id_tenant', ...)` manual.
11. **Kredensial POS** (Application ID, Secret Key) disimpan terenkripsi, tidak pernah ditampilkan utuh setelah disimpan, termasuk ke Super Admin. Kredensial dan token tidak pernah masuk log, pesan galat, atau respons JSON (model memakai `$hidden`).
12. **Super Admin tidak melihat status integrasi POS tenant** dan tidak mengganti paket tenant.

### 1.3 Konvensi kode

- Panggilan ke API eksternal (Pawoon, Midtrans), pembuat QR, dan ekspor laporan **selalu lewat `app/Services/`**, tidak langsung dari controller.
- Pekerjaan yang perlu diulang otomatis (kirim ke POS, kirim ulang struk) memakai **Job**. Evaluasi berkala yang bukan retry (transisi status langganan) memakai **Command terjadwal**.
- Controller, view, dan route dipisah per aktor: `Auth/`, `SuperAdmin/`, `Owner/`, `Customer/`.
- Tabel dan daftar panjang di dasbor: `paginate(7)`; grid meja T-07: `paginate(12)`; ringkasan T-01: `limit(5)`, S-01: `limit(4)`. Filter dan pencarian diterapkan sebelum paginate. Sisi Customer tidak dipaginasi.
- Teks UI berbahasa Indonesia. Customer disapa "kamu", dasbor netral.
- Teks yang dibaca pengguna lugas dan langsung ke inti. **Jangan memakai tanda pisah panjang** (— atau –), walaupun Figma memakainya: dalam kalimat pakai koma atau titik; untuk rentang (tanggal, nomor) dan nilai kosong pakai tanda hubung "-". Di halaman publik jangan menyebut nama penyedia pembayaran dan jangan menulis klaim angka yang belum terbukti.
- Harga `Rp22.000`, jam `10.42`, tanggal `6 Nov 2026`, angka `tabular-nums`, kode pesanan `ODX-xxxx` memakai JetBrains Mono.
- Kredensial platform (Midtrans server key, dsb.) di `.env`, dibaca lewat `config()`.
- Interaktivitas di browser memakai **Alpine.js** (npm, dibundel Vite, tanpa CDN) lewat atribut di komponen Blade; polling dengan `fetch`; tanpa framework SPA.

### 1.4 Frontend: wajib membaca Figma

Setiap kali mengerjakan tampilan (Blade, Tailwind, komponen, slicing halaman), **baca desainnya di Figma lewat Figma MCP** sebelum menulis kode. Jangan menebak tata letak dari teks dokumen saja.

File Figma "Ordexa", `fileKey` = `2EoaEXCcuTK32QX1dPUOKM`:

| Page Figma | Isi | Node ID | Tautan |
| --- | --- | --- | --- |
| Design System | Variables, text style, ikon, 118 komponen (DS/00 s.d. DS/14) | `263:2` | [buka](https://www.figma.com/design/2EoaEXCcuTK32QX1dPUOKM/Ordexa?node-id=263-2) |
| Super Admin | Halaman S-, login Super Admin | `88:2` | [buka](https://www.figma.com/design/2EoaEXCcuTK32QX1dPUOKM/Ordexa?node-id=88-2) |
| Admin Tenant / Owner | Halaman T-, onboarding P-06, login Owner | `0:1` | [buka](https://www.figma.com/design/2EoaEXCcuTK32QX1dPUOKM/Ordexa?node-id=0-1) |
| Customer | Halaman C- (mobile 390x844) | `12:2` | [buka](https://www.figma.com/design/2EoaEXCcuTK32QX1dPUOKM/Ordexa?node-id=12-2) |

Halaman publik (P-01 s.d. P-05, P-07) dicari lewat nama frame di page Owner dan Super Admin.

Alur kerja:

1. Buka file modul halaman yang dikerjakan, lalu ambil **nama frame** dari kolom "Frame Figma" di tabel state (misalnya `T-14 · Pemetaan Menu (baru diimpor)`).
2. Panggil `get_metadata` pada page peran terkait untuk menemukan node ID frame tersebut. Jangan memanggil `get_design_context` pada seluruh page karena hasilnya terlalu besar.
3. Panggil `get_design_context` dan `get_screenshot` pada node frame itu. Kerjakan **semua state** yang ada (normal, kosong, gagal, toast), bukan hanya state utama.
4. Untuk komponen, token warna, tipografi, dan ikon, pakai page **Design System** (`get_variable_defs`, `search_design_system`) dan [docs/design.md](docs/design.md).
5. Hasil `get_design_context` hanya **referensi**, bukan kode final. Terjemahkan ke Blade + Tailwind v4 proyek ini, pakai komponen `x-…` dan token yang sudah ada.

Pembagian peran:

- Wireframe (grayscale, font Inter) menjadi acuan **struktur, ukuran, spacing, nama menu, dan isi layar**.
- Design System dan [docs/design.md](docs/design.md) menjadi acuan **visual**. Warna wireframe dipetakan ke token lewat tabel di `design.md` bagian 13.3. Jangan menyalin hex abu-abu atau font Inter dari wireframe.
- Frame bantu (`· bantu buka` / `· bantu tutup`) dan frame `Simulasi ·` bukan fitur; jangan di-slice.
- Bila Figma berbeda dengan dokumen (label, alur, aturan bisnis), **dokumen yang menang**, lalu catat perbedaannya di [docs/keputusan-terbuka.md](docs/keputusan-terbuka.md).
- **Microcopy:** teks di layar (judul, label tombol, pesan, empty state, toast) disamakan dengan frame Figma, tidak mengarang. Hanya untuk state yang **tidak digambar** di Figma (galat validasi, tautan tidak valid, halaman error, dan sejenisnya) boleh menulis sendiri, dengan bahasa Indonesia yang jelas, ringkas, dan ramah (UX friendly), dan diberi komentar `{{-- teks sendiri: tidak ada di Figma --}}`.
- **Samakan Figma tanpa bertanya** (diminta pemilik proyek, 28 Nov 2026). Bila pemilik proyek meminta perubahan teks atau tampilan di aplikasi, ubah sekaligus aplikasi, dokumen di `docs/`, dan frame serta komponen Figma yang terkait, lalu laporkan hasilnya. Jangan bertanya "mau disamakan juga di Figma?". Berlaku hanya untuk menyamakan perubahan yang diminta; perubahan lain di Figma tetap perlu persetujuan. Perubahan yang berbeda dari Figma sebelumnya tetap dicatat di [docs/keputusan-terbuka.md](docs/keputusan-terbuka.md).
- **Pengecualian: komponen Design System.** Bila saat implementasi frontend komponen di page Design System Figma (DS/04 s.d. DS/14) tidak cocok dengan dokumentasi komponen di repo, **Figma yang menang** dan dokumentasinya disinkronkan ke Figma sebelum komponen ditulis. Yang termasuk: komponen yang ada di Figma tetapi tidak ada di daftar, atau sebaliknya; nama; varian dan propertinya; ukuran; warna/token; isi komponen. Dokumen yang diperbarui: daftar dan letak file di [docs/struktur-kode.md](docs/struktur-kode.md) 10.1, spesifikasi visual di [docs/design.md](docs/design.md) bagian 8 (beserta riwayat revisinya), dan checklist bila jumlah komponen berubah. Catat perubahannya di log `keputusan-terbuka.md`. Pengecualian ini **tidak** berlaku untuk label, alur, atau aturan bisnis di dalam komponen (misalnya metode bayar, aksi Owner, status); untuk itu tetap dokumen yang menang.

Larangan saat implementasi tampilan (Design System bersifat reusable; halaman memanggil, bukan membuat ulang):

1. **Halaman hanya memanggil komponen** dari `resources/views/components/` dan class token. Dilarang menulis CSS sendiri, nilai arbitrer Tailwind (`w-[248px]`, `bg-[#…]`, `text-[13px]`), atau atribut `style="…"` di Blade.
2. **Bila komponen yang dibutuhkan belum ada filenya**, buat sesuai daftar di [docs/struktur-kode.md](docs/struktur-kode.md) 10.1 dan komponen Figma DS-nya. Dilarang membuat komponen di luar daftar itu.
3. **Bila Figma DS tidak punya komponen yang dibutuhkan**, jangan mengarang komponen atau gaya baru. Catat di [docs/keputusan-terbuka.md](docs/keputusan-terbuka.md) dan tanyakan dulu.
4. **CSS hanya ditulis di `resources/css/tokens/` dan `resources/css/base.css`** ([docs/struktur-kode.md](docs/struktur-kode.md) 10.2), tidak di file lain. Satu-satunya pengecualian: tema email tunggal (Markdown Mail) di `resources/views/vendor/mail/html/themes/`, karena email client tidak membaca Tailwind; isinya hanya hex dari token Figma.

---

## 2. Peta dokumen

### 2.1 Dokumen inti

| File | Isi | Baca bila |
| --- | --- | --- |
| [docs/produk.md](docs/produk.md) | Tujuan, peran dan hak akses, scope MVP, asumsi, NFR, tech stack, integrasi pihak ketiga, email, fase lanjutan, glosarium, indeks ID kebutuhan | Butuh konteks produk atau mencari ID kebutuhan (AKN-x, POS-x, ...) |
| [docs/data-dan-status.md](docs/data-dan-status.md) | Model data, urutan migrasi, **semua status** (sumber tunggal), siklus status, matriks kondisi lintas peran | Membuat migrasi, model, enum, atau logika status |
| [docs/struktur-kode.md](docs/struktur-kode.md) | Letak controller, service, job, middleware, route, view; peta halaman → rute → controller → view | Membuat file baru atau mencari letak kode |
| [docs/design.md](docs/design.md) | Token, komponen, aturan tampilan, pagination, banner, toast, konvensi Figma | Mengerjakan tampilan (Blade, Tailwind) |
| [docs/sprint/rencana.md](docs/sprint/rencana.md) | Pembagian tugas mingguan backend dan frontend (ruang lingkup tiap sprint) | Menentukan urutan kerja |
| [docs/sprint/checklist-backend.md](docs/sprint/checklist-backend.md) | Langkah backend berurutan per sprint, bisa dicentang | Memilih tugas backend berikutnya; centang setelah selesai |
| [docs/sprint/checklist-frontend.md](docs/sprint/checklist-frontend.md) | Langkah frontend berurutan per sprint, bisa dicentang | Memilih tugas frontend berikutnya; centang setelah selesai |
| [docs/keputusan-terbuka.md](docs/keputusan-terbuka.md) | Semua TBD, usulan, inkonsistensi antardokumen, dan log keputusan | **Selalu**, sebelum mengerjakan fitur |

### 2.2 Dokumen modul

Setiap file modul berisi: kode halaman, kebutuhan fungsional (ID PRD), alur, tabel state, aturan bisnis, komponen UI yang dipakai, file kode terkait, dan TBD modul itu.

| Modul | File | Halaman |
| --- | --- | --- |
| Publik | [modul/publik/landing-registrasi.md](docs/modul/publik/landing-registrasi.md) | P-01 Landing, P-02 dan P-03 Registrasi |
| | [modul/publik/login-sandi.md](docs/modul/publik/login-sandi.md) | P-04 Login, P-05 Lupa Sandi, P-07 Sandi Baru |
| Owner | [modul/owner/onboarding-profil.md](docs/modul/owner/onboarding-profil.md) | P-06 Setup Awal, T-12 Profil Usaha, T-16 Akun Saya |
| | [modul/owner/meja-qr.md](docs/modul/owner/meja-qr.md) | T-07 Meja & QR, T-08 Cetak QR |
| | [modul/owner/menu.md](docs/modul/owner/menu.md) | T-05 Menu, T-06 Form Menu, modal Impor dari Pawoon |
| | [modul/owner/pengaturan-pos.md](docs/modul/owner/pengaturan-pos.md) | T-04 Koneksi POS, T-14 Pemetaan Menu |
| | [modul/owner/pesanan.md](docs/modul/owner/pesanan.md) | T-02 Pesanan (sudah memuat fungsi bekas T-10 Riwayat), T-03 Detail, T-15 Notifikasi |
| | [modul/owner/ringkasan-laporan.md](docs/modul/owner/ringkasan-laporan.md) | T-01 Ringkasan, T-09 Laporan |
| | [modul/owner/langganan.md](docs/modul/owner/langganan.md) | T-13 Langganan & Tagihan, masa tenggang |
| Customer | [modul/customer/pemesanan.md](docs/modul/customer/pemesanan.md) | C-01 s.d. C-04, C-07, C-09, C-10 s.d. C-13 |
| | [modul/customer/pembayaran.md](docs/modul/customer/pembayaran.md) | C-05, C-06, C-08, webhook Midtrans, struk email |
| Super Admin | [modul/super-admin/tenant.md](docs/modul/super-admin/tenant.md) | S-01 Ringkasan, S-02 Daftar, S-03 Detail Tenant |
| | [modul/super-admin/paket.md](docs/modul/super-admin/paket.md) | S-04 Paket Langganan |
| Sistem | [modul/sistem/sinkron-pos.md](docs/modul/sistem/sinkron-pos.md) | Kirim pesanan ke POS, retry, polling, token (tanpa halaman) |

### 2.3 Kode halaman

| Awalan | Arti |
| --- | --- |
| **P-** | Publik dan bersama (landing, registrasi, login, onboarding) |
| **T-** | Dasbor Owner / Admin Tenant. **T-11 tidak dipakai** (Log Sinkronisasi dihapus 10 Nov 2026) dan **T-10 tidak dipakai** (Riwayat Pesanan digabung ke T-02 pada 10 Des 2026); keduanya jangan dipakai ulang |
| **C-** | Customer (mobile, tanpa akun) |
| **S-** | Super Admin |

### 2.4 Penanda status keputusan di semua dokumen

| Penanda | Arti |
| --- | --- |
| *(tanpa penanda)* | Sudah diputuskan |
| **[Usulan]** | Disimpulkan dari alur dan dipakai di wireframe, belum tertulis di PRD. Boleh diimplementasikan, tandai dengan komentar |
| **[TBD]** | Belum diputuskan. Lihat usulan di `keputusan-terbuka.md` |

---

## 3. Urutan baca yang disarankan

1. File ini.
2. `docs/keputusan-terbuka.md` bagian modul yang akan dikerjakan.
3. File modul terkait.
4. `docs/data-dan-status.md` (bila menyentuh data atau status) dan `docs/struktur-kode.md` (bila membuat file).
5. `docs/design.md` dan frame Figma halaman terkait lewat Figma MCP (bila mengerjakan tampilan, lihat 1.4).
