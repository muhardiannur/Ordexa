# Panduan Menjalankan Ordexa di Laptop

Semua perintah dijalankan di terminal VS Code, di folder `Ordexa`.

## 1. Menyalakan aplikasi

1. Start **MySQL** di XAMPP dan pastikan internet tersambung.
2. Terminal 1:

   ```powershell
   php artisan serve
   ```

3. Terminal 2 (pengirim email dan pesanan ke POS):

   ```powershell
   php artisan queue:work
   ```

4. Terminal 3 (penjadwal):

   ```powershell
   php artisan schedule:work
   ```

   Tanpa terminal ini status pesanan tidak berubah walau kasir sudah memproses. Penjadwal juga membaca stok dari POS, membatalkan pesanan yang lewat batas bayar, dan memeriksa masa langganan.

5. Buka http://127.0.0.1:8000

Biarkan ketiga terminal terbuka. Untuk mematikan, tekan **Ctrl+C**.

## 2. Membayar QRIS (sandbox)

1. Tampilkan QR (**Daftar** akun baru, atau menu **Langganan**).
2. Klik gambar QR untuk menyalin alamatnya (tanpa pemberitahuan).
3. Tempel di https://simulator.sandbox.midtrans.com/v2/qris/index, bayar sampai **PAID**.
4. Terminal 4:

   ```powershell
   php artisan ordexa:midtrans --kirim
   ```

**Di hosting:** langkah 4 tidak perlu, asalkan **Payment Notification URL** di Midtrans diisi `https://domain-kamu/webhook/midtrans`.

## 3. Email

Email dikirim lewat Gmail yang sudah diatur di `.env`. Pastikan `php artisan queue:work` (terminal 2) berjalan, karena email hanya terkirim saat perintah itu aktif, kecuali kode verifikasi pendaftaran yang langsung terkirim. Setelah muncul `DONE` di terminal 2, cek inbox atau folder Spam.

Tombol di email hanya bisa dibuka di laptop ini saat aplikasi menyala.

## 4. Setelah ada perubahan

| Yang berubah | Lakukan |
| --- | --- |
| CSS atau JavaScript | `npm run build`, lalu **Ctrl+F5** di browser |
| Email | Restart terminal 2 |
| Kode PHP (pesanan, POS, email) | Restart terminal 2 |
| File `.env` | Restart terminal 1, 2, dan 3 |
| Ada migrasi database baru | `php artisan migrate` |
| Perubahan tidak terbaca | `php artisan optimize:clear`, lalu restart terminal 1 dan 2 |

Jangan jalankan `php artisan optimize` atau `php artisan config:cache` di laptop, karena perubahan setelahnya tidak terbaca. Perintah itu untuk server.

Jangan jalankan `php artisan key:generate` karena data terenkripsi tidak akan bisa dibaca lagi. Jangan bagikan isi `.env`.
