# Ordexa

Sistem pemesanan makanan dan minuman digital berbasis QR Code.

Ordexa adalah platform SaaS multi-tenant untuk pemesanan mandiri F&B lewat QR meja. Pelanggan memesan dan membayar dari ponsel, pesanan diteruskan ke POS tenant (Pawoon), Owner memantau dari dasbor, dan Super Admin mengelola tenant serta paket.

## Fitur Utama

| Aktor | Fitur | Keterangan |
|---|---|---|
| **Super Admin** | Manajemen Tenant | Lihat, aktifkan, tangguhkan tenant |
| | Paket Langganan | Atur harga dan batas paket |
| | Ringkasan Platform | Statistik tenant dan pendapatan |
| **Owner** | Akun & Profil Usaha | Registrasi, login, profil usaha |
| | Setup Awal | Panduan 5 langkah persiapan |
| | Manajemen Menu | CRUD menu, impor dari Pawoon |
| | Meja & Kode QR | Tambah meja, cetak QR |
| | Integrasi POS | Koneksi dan pemetaan POS Pawoon |
| | Pemantauan Pesanan | Pantau pesanan, kirim ulang |
| | Laporan Penjualan | Rekap, menu terlaris, ekspor |
| | Langganan | Perpanjang paket via QRIS |
| **Customer** | Pemesanan | Pindai QR, pilih menu |
| | Pembayaran | QRIS atau tunai di kasir |
| | Status & Struk | Lacak pesanan, struk email |
| | Riwayat Transaksi | Akses riwayat via email |

## Tech Stack

| Layer | Teknologi |
|---|---|
| **Backend** | PHP, Laravel 10/11, Laravel Breeze |
| **Frontend** | Laravel Blade, Tailwind CSS |
| **Database** | MySQL, Eloquent ORM |
| **Payment** | Midtrans (QRIS) |
| **POS** | Pawoon Open API |
| **QR Code** | simplesoftwareio/simple-qrcode |
| **Ekspor Laporan** | Library Excel |
| **Email** | Laravel Mail (SMTP) |
| **Tools** | Composer, Laragon/XAMPP, Git, VS Code/Antigravity, Figma |
| **Hosting** | Rumahweb |

## Cara menjalankan di lokal

Yang dibutuhkan: PHP 8.2, Composer, Node.js, dan MySQL atau MariaDB (misalnya dari XAMPP).

1. Ambil kode:

   ```bash
   git clone https://github.com/muhardiannur/Ordexa.git
   cd Ordexa
   ```

2. Pasang dependensi PHP, lalu salin pengaturan bawaan env:

   ```bash
   composer install
   cp .env.example .env
   ```
   template `.env.example` memakai respons tiruan midtrans dan pawoon (FAKE=TRUE), serta menulis email ke log.

3. Buat kunci aplikasi. Jalankan **hanya sekali** pada pemasangan baru, karena mengganti kunci membuat data terenkripsi tidak bisa dibaca.

   ```bash
   php artisan key:generate
   ```

4. Buat database bernama `ordexa`, sesuaikan `DB_*` di `.env`, lalu isi tabel dan data awal:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. Pasang dependensi tampilan:

   ```bash
   npm install
   npm run build
   ```

   Saat mengubah tampilan, pakai `npm run dev`.

6. Jalankan di dua terminal:

   ```bash
   php artisan serve
   php artisan queue:work
   ```

   Buka http://127.0.0.1:8000

Untuk cara kerja pembayaran (QRIS sandbox) dan pengiriman email, ikuti [panduan-lokal.md](panduan-lokal.md).      <-- **WAJIB DIBACA DULU N0 2 & 3**

## Data User

| Nama | Peran | Email | Kata Sandi |
| --- | --- | --- | --- |
| Superadmin | Super Admin | admin@ordexa.test | password |
| Muhammad Ardian Nurfauzan | Owner Tenant | muhardiannurfauzan@gmail.com | _Tanya sama orangnya_ |

## Alur Git tim

1. Setiap sprint punya dua branch yang dibuat dari `main`: `s{n}-be` untuk backend dan `s{n}-fe` untuk frontend (misalnya `s1-be` dan `s1-fe`).
2. Commit dibuat per modul, satu commit satu hal, dengan awalan kode halaman: `T-05 Menu: tampilan daftar menu dan state kosong`.
3. Satu commit tidak mencampur berkas backend dan frontend.
4. Perubahan digabung ke `main` lewat pull request setelah teruji, **backend lebih dulu**.

## Dokumentasi

- [AGENTS.md](AGENTS.md): aturan kerja dan peta dokumen
- [docs/](docs/): produk, data dan status, struktur kode, desain, dan keputusan
- [docs/modul/](docs/modul/): spesifikasi per modul
- [docs/sprint/](docs/sprint/): rencana dan checklist sprint

## Anggota tim

| Nama | NIM | Peran |
| --- | --- | --- |
| Ardian | 24.12.3296 | Frontend & UI/UX |
| Indra | 24.12.3286 | Backend |
| Malik | 24.12.3292 | PM |
