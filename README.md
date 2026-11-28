# Ordexa

Sistem pemesanan makanan dan minuman digital berbasis QR Code.

Ordexa adalah platform SaaS multi-tenant untuk pemesanan mandiri F&B lewat QR meja. Pelanggan memesan dan membayar dari ponsel, pesanan diteruskan ke POS tenant (Pawoon), Owner memantau dari dasbor, dan Super Admin mengelola tenant serta paket.

Teknologi: Laravel 12 (PHP 8.2), Blade, Tailwind CSS, Alpine.js, MySQL/MariaDB, Midtrans (QRIS), Pawoon Open API.

## Menjalankan di lokal

Yang dibutuhkan: PHP 8.2, Composer, Node.js, dan MySQL atau MariaDB (misalnya dari XAMPP).

1. Ambil kode:

   ```bash
   git clone https://github.com/muhardiannur/Ordexa.git
   cd Ordexa
   ```

2. Pasang dependensi PHP, lalu salin pengaturan:

   ```bash
   composer install
   cp .env.example .env
   ```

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

Bawaan `.env.example` memakai respons tiruan Midtrans dan Pawoon (`MIDTRANS_FAKE=true`, `PAWOON_FAKE=true`) serta menulis email ke log. Untuk QRIS sandbox dan pengiriman email, ikuti [panduan-lokal.md](panduan-lokal.md). Jangan pernah meng-commit `.env`.

Menjalankan test:

```bash
php artisan test
```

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

| Nama | Peran |
| --- | --- |
| Ardian | Frontend |
| Indra | Backend |
