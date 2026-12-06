# Panduan Menjalankan Ordexa di Laptop

Semua perintah dijalankan di terminal VS Code, di folder `Ordexa`.

## 1. Menyalakan aplikasi

1. Start **MySQL** di XAMPP dan pastikan internet tersambung.
2. Terminal 1:

   ```powershell
   php artisan serve
   ```

3. Terminal 2 (pengirim email):

   ```powershell
   php artisan queue:work
   ```

4. Buka http://127.0.0.1:8000

Biarkan kedua terminal terbuka. Untuk mematikan, tekan **Ctrl+C**.

## 2. Membayar QRIS (sandbox)

1. Tampilkan QR di aplikasi dan biarkan halamannya terbuka. QR berlaku 10 menit.
   - Akun baru: **Daftar**, isi data, pilih paket, **Bayar & Aktifkan Akun**.
   - Akun lama: **Langganan**, lalu **Perpanjang** atau **Ubah Paket**.
2. Terminal 3:

   ```powershell
   php artisan ordexa:midtrans --tunggu
   ```

3. Salin alamat di baris **Tempel alamat**.
4. Tempel di https://simulator.sandbox.midtrans.com/v2/qris/index, lalu bayar sampai muncul **PAID**.
5. Halaman Ordexa otomatis berubah jadi berhasil.

## 3. Email

Email dikirim lewat Gmail yang sudah diatur di `.env`. Pastikan `php artisan queue:work` (terminal 2) berjalan, karena email hanya terkirim saat perintah itu aktif. Setelah muncul `DONE` di terminal 2, cek inbox atau folder Spam.

Tombol di email hanya bisa dibuka di laptop ini saat aplikasi menyala.

## 4. Setelah ada perubahan

| Yang berubah | Lakukan |
| --- | --- |
| CSS atau JavaScript | `npm run build`, lalu **Ctrl+F5** di browser |
| Email | Restart terminal 2 |
| File `.env` | Restart terminal 1 dan 2 |

Jangan jalankan `php artisan key:generate` karena data terenkripsi tidak akan bisa dibaca lagi. Jangan bagikan isi `.env`.
