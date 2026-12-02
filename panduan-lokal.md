# Panduan Menjalankan Ordexa di Laptop

Untuk mencoba pendaftaran, pembayaran QRIS sandbox, dan email di komputer sendiri. **Tidak perlu tunnel dan tidak perlu mengganti alamat apa pun di Midtrans.**

Semua perintah diketik di terminal VS Code (menu **Terminal → New Terminal**) pada folder `Ordexa`.

---

## 1. Menyalakan aplikasi (setiap habis menyalakan laptop)

1. Buka **XAMPP Control Panel**, klik **Start** pada **MySQL**.
2. Pastikan laptop tersambung **internet** (dibutuhkan untuk Midtrans dan Gmail).
3. **Terminal 1**, biarkan terbuka:

   ```powershell
   php artisan serve
   ```

4. **Terminal 2**, biarkan terbuka (ini yang mengirim email):

   ```powershell
   php artisan queue:work
   ```

5. Buka http://127.0.0.1:8000

Untuk mematikan: klik terminalnya, tekan **Ctrl+C**.

---

## 2. Membayar QRIS (simulasi sandbox)

QR berlaku **10 menit**.

1. Di aplikasi, tampilkan QR dan **biarkan halamannya terbuka**:
   - **Pendaftaran baru:** klik **Daftar**, isi data, pilih paket, klik **Bayar & Aktifkan Akun**.
   - **Akun yang sudah ada:** masuk, buka **Langganan**, klik **Perpanjang** atau **Ubah Paket**.
2. **Terminal 3**, ketik:

   ```powershell
   php artisan ordexa:midtrans --tunggu
   ```

3. Salin alamat di baris **Tempel alamat**.
4. Buka https://simulator.sandbox.midtrans.com/v2/qris/index, tempel alamat tadi, lanjutkan sampai bayar. Tanda berhasil: **PAID**.
5. Selesai. Dalam beberapa detik terminal 3 menulis `Webhook : HTTP 200` dan halaman Ordexa berubah sendiri menjadi **berhasil**.

> Selama menunggu, perintah menanyakan status ke Midtrans tiap 3 detik, lalu menggantikan pemberitahuan dari Midtrans begitu statusnya dibayar. Pembayaran yang belum dibayar di simulator tidak akan dianggap lunas. Perintah berhenti sendiri bila QR kedaluwarsa; untuk berhenti lebih awal tekan **Ctrl+C**.

Alamat tunnel lama di Midtrans (**Payment Notification URL**) boleh dibiarkan. Paling Midtrans mengirim email bahwa pemberitahuan gagal, dan itu bisa diabaikan.

### Memeriksa satu pembayaran tertentu

Perintah di atas memakai pembayaran **paling baru**. Untuk yang lain, tambahkan kode referensi yang tampil di bawah QR:

```powershell
php artisan ordexa:midtrans LGN-0007-4 --tunggu
```

Pilihan lain:
- `php artisan ordexa:midtrans` saja: hanya menampilkan status dan alamat, tanpa menunggu.
- `php artisan ordexa:midtrans --kirim`: bila sudah terlanjur bayar di simulator tanpa `--tunggu`, ini memproses pembayarannya sekali.

---

## 3. Email

Email aktivasi dan reset kata sandi dikirim lewat Gmail yang sudah diatur di file `.env`. Pengaturan ini tersimpan, tidak perlu diisi ulang.

1. Pastikan `php artisan queue:work` berjalan (terminal 2).
2. Lakukan aksinya (daftar lalu bayar, atau **Lupa kata sandi?**).
3. Tunggu tulisan `DONE` di terminal 2, lalu buka Gmail (periksa juga folder **Spam**).

Menguji pengiriman email saja:

```powershell
php artisan ordexa:uji-email alamat-anda@gmail.com
```

Yang perlu diingat:
- `queue:work` mati: email tidak hilang, menunggu sampai perintah itu dijalankan.
- Tombol di email mengarah ke `127.0.0.1`, jadi hanya bisa dibuka **di laptop ini** saat `serve` berjalan.
- Reset kata sandi: email harus terdaftar, tautan berlaku 60 menit dan sekali pakai, dan baru bisa diminta lagi setelah 1 menit.

---

## 4. Akun

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Super Admin | `admin@ordexa.test` | `password` |

Untuk masuk sebagai **Owner**, pakai akun yang Anda daftarkan sendiri (bagian 2). Akun Owner contoh sudah dihapus.

Email berakhiran `.test` tidak nyata, jadi tidak bisa menerima email. Halaman Ringkasan dan panel Super Admin masih "sedang disiapkan".

---

## 5. Setelah ada perubahan kode

| Yang berubah | Lakukan |
| --- | --- |
| Tampilan halaman (CSS atau JavaScript) | `npm run build`, lalu tekan **Ctrl+F5** di browser |
| Isi atau tampilan email, atau kode pengirimannya | Ctrl+C di terminal 2, lalu `php artisan queue:work` lagi |
| File `.env` | Ctrl+C di terminal 1 dan 2, lalu jalankan lagi |

---

## 6. Kalau ada masalah

| Gejala | Penyebab dan jalan keluar |
| --- | --- |
| Halaman galat soal koneksi database | MySQL di XAMPP belum menyala |
| `php artisan serve` memakai port selain 8000 | Masih ada server lama. Tutup terminalnya, lalu jalankan lagi |
| Sudah **PAID**, halaman tetap menunggu | Perintah `--tunggu` belum dijalankan atau sudah dihentikan. Jalankan `php artisan ordexa:midtrans --kirim` |
| QR habis atau **Batas Waktu Habis** | Klik **Coba Lagi**, lalu ulangi dari langkah 2 bagian 2 |
| Tidak ada baris **Tempel alamat** | Pembayaran itu sudah tidak menunggu. Buat QR baru |
| Muncul "Layanan pembayaran sedang tidak bisa dihubungi" | Periksa internet, lalu coba lagi |
| Email tidak datang | Periksa `queue:work` dan folder Spam. Cek kegagalan: `php artisan queue:failed`, kirim ulang: `php artisan queue:retry all` |
| Gmail menolak masuk | Kata sandi akun Google diganti atau sandi aplikasi dihapus. Buat sandi aplikasi baru, isi ke `MAIL_PASSWORD` di `.env` |
| Huruf judul tampil sangat tebal | Jalankan `npm run build`, lalu **Ctrl+F5** |

Jangan menjalankan `php artisan key:generate` (kunci enkripsi akan berganti), dan jangan membagikan isi file `.env`.

---

## 7. Opsional: menerima pemberitahuan asli Midtrans

Hanya bila ingin menguji tanpa `--kirim`. Alamatnya berganti setiap kali dijalankan.

1. Di `.env`, ubah `APP_DEBUG=true` menjadi `APP_DEBUG=false`.
2. Di terminal baru:

   ```powershell
   & "$HOME\cloudflared.exe" tunnel --url http://127.0.0.1:8000
   ```

3. Salin alamat `https://....trycloudflare.com` yang muncul.
4. Di dasbor Midtrans **sandbox**: **Settings → Configuration → Payment Notification URL**, isi alamat itu ditambah `/webhook/midtrans`, lalu simpan.
5. Bayar seperti bagian 2, tetapi jalankan `php artisan ordexa:midtrans` tanpa `--tunggu` (hanya untuk mengambil alamat).
6. Selesai: Ctrl+C pada tunnel, kembalikan `APP_DEBUG=true`.
