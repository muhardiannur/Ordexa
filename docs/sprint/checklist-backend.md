# Checklist Backend

Urutan kerja backend per sprint, dari atas ke bawah. Ruang lingkup fitur tetap mengikuti [rencana.md](rencana.md); file ini hanya memecahnya jadi langkah yang bisa dicentang. Pasangannya: [checklist-frontend.md](checklist-frontend.md).

**Cara pakai**

- Kerjakan berurutan. Langkah di bawah bergantung pada langkah di atasnya kecuali diberi tanda ∥ (boleh paralel).
- Selesai satu langkah: ganti `[ ]` jadi `[x]`. Bila ditunda, biarkan kosong dan tambahkan `(ditunda ke Sprint n)`.
- Sebelum mulai, buka file modul di kurung siku dan cek [keputusan-terbuka.md](../keputusan-terbuka.md).
- Label: **W** = Wajib, **P** = Penting (boleh digeser bila waktu mepet, lihat catatan sprint).
- **Definisi selesai sebuah fitur:** semua hasil di tabel state file modulnya sudah dikirim dari backend: toast berhasil/gagal (flash `toast`, teks sesuai tabel state), data banner (dihitung dari data, [design](../design.md) 9.4), nilai status ([data-dan-status](../data-dan-status.md)), galat validasi, dan notifikasi T-15 bila modul memintanya. Daftar toast dan banner tidak ditulis ulang di checklist; sumbernya tetap file modul.

---

## Sprint 1: Fondasi, Akun, Registrasi, Langganan

### 1.1 Fondasi proyek · [data-dan-status](../data-dan-status.md), [struktur-kode](../struktur-kode.md)

- [x] **W** Setup Laravel 12, `.env`, koneksi MySQL
- [x] **W** `config/midtrans.php` dari `.env` (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=false` untuk sandbox, `MIDTRANS_QRIS_EXPIRY`, `MIDTRANS_FAKE`), dibaca lewat `config()`; batas waktu QRIS `// TBD:` KT-31, usulan 10 menit
- [x] **W** `config/pawoon.php` dari `.env` (`PAWOON_BASE_URL`, `PAWOON_TIMEOUT`, `PAWOON_RETRY_DELAYS`, `PAWOON_RETRY_DEADLINE`, `PAWOON_POLL_INTERVAL`, `PAWOON_FAKE`), dibaca lewat `config()`; base URL `https://open-api.pawoon.com` (Pawoon tanpa sandbox), akun uji `// TBD:` KT-61, jeda retry `// TBD:` KT-42, interval polling `// TBD:` KT-44. Kredensial Pawoon milik tenant **tidak** di `.env` (lihat [struktur-kode](../struktur-kode.md) 11)
- [x] **W** Semua key di atas ditulis di `.env.example` tanpa nilai rahasia (`PAWOON_BASE_URL=https://open-api.pawoon.com` dan `PAWOON_FAKE=true` boleh diisi karena bukan rahasia)
- [x] **W** Putuskan skema yang masih TBD **sebelum** migrasi, catat di keputusan-terbuka: konvensi nama tabel (I-05), grup opsi menu dan opsi terpilih per item pesanan (data-dan-status 1.2), aturan nomor `ODX-xxxx` (skema `produk_pos` sudah ditetapkan 24 Nov 2026)
- [x] **W** Migrasi semua tabel sesuai urutan migrasi di data-dan-status (termasuk `notifications`)
- [x] **W** Model, relasi, cast, dan enum status
- [x] **W** Trait `BelongsToTenant` (global scope) dipasang di semua model tenant
- [x] **W** Konteks tenant di luar request (Job, Command, webhook): Job menerima `id_tenant` dan memasang tenant aktif di awal `handle()`; Command lintas tenant melakukan perulangan per tenant; uji bahwa tanpa konteks tidak ada data lintas tenant (data-dan-status 1.1)
- [x] **W** Seeder: paket, akun Super Admin, tenant dan data dummy
- [x] **W** ∥ Queue worker (driver database) dan scheduler
- [x] **W** ∥ Konfigurasi email (SMTP) dan storage publik (logo, foto menu, QR)
  - 27 Nov 2026: storage publik (`storage:link`) dan SMTP lokal berjalan (Gmail, port 587), dikonfirmasi pemilik proyek lewat `php artisan ordexa:uji-email`. Penyedia email production masih KT-54.
- [x] **W** ∥ Locale `id` dan zona waktu `Asia/Jakarta` di `config/app.php`; teks galat validasi bahasa Indonesia di `lang/id/` (dipakai semua FormRequest), jelas dan ringkas
- [x] **W** Pengamanan rahasia (data-dan-status 1.1): `APP_KEY` dibuat sekali, dicadangkan di tempat aman di luar repo dan server aplikasi (pengelola kata sandi atau brankas), dan **tidak diganti di production** (bila hilang atau berganti, semua kredensial POS tenant tidak bisa didekripsi dan tenant harus memasukkannya ulang); `.env` tidak masuk git dan akses file di server dibatasi
  - 27 Nov 2026: `.env` dan salinannya diabaikan git; `.htaccess` menutup akses web ke folder proyek kecuali `public/`; `composer setup` tidak mengganti `APP_KEY`; perintah database yang merusak ditolak di production; `APP_KEY` lokal diganti lalu disimpan pemilik proyek di Google Password Manager. **Saat server production disiapkan:** buat `APP_KEY` baru di sana dan cadangkan terpisah.
- [x] **W** `PosIntegration` memakai `$hidden` untuk `application_id_terenkripsi`, `secret_key_terenkripsi`, dan `access_token_terenkripsi`; tidak ada endpoint atau view yang mengembalikan nilainya utuh (T-04 hanya menampilkan 4 karakter terakhir)
- [x] **W** Log bebas rahasia: Secret Key, access token, dan header `Authorization` tidak pernah masuk `log_sinkronisasi`, log Laravel, atau pesan galat; `PawoonClient` menyaring header dan body (kredensial, token) sebelum mencatat; ada test yang memastikannya
  - 27 Nov 2026: penyaring semua channel log (`App\Logging\SaringRahasia`) dan `PawoonClient` dasar (tidak mencatat header atau isi permintaan, menyaring balasan galat, `#[SensitiveParameter]`), diuji. Langkah 2.2 melanjutkan klien ini; `pesan_galat` di `log_sinkronisasi` diisi dari pesan `PawoonException`.

### 1.2 Middleware · [struktur-kode](../struktur-kode.md)

- [x] **W** Middleware peran (Owner, Super Admin)
- [x] **W** Middleware konteks tenant untuk area Owner
- [x] **W** Kerangka route per aktor (`Auth/`, `Owner/`, `SuperAdmin/`, `Customer/`) dengan komentar kode halaman
- [x] **W** Konvensi umpan balik aksi untuk semua controller: toast lewat `->with('toast', ['variant' => 'success|error|warning|info', 'message' => '…'])` (satu toast per request, teks dari tabel state modul); galat validasi lewat FormRequest (`$errors`), bukan toast; banner tidak memakai flash, dihitung dari data saat halaman dirender

### 1.3 Login · P-04 · [login-sandi](../modul/publik/login-sandi.md)

- [x] **W** Satu form login, redirect sesuai peran
- [x] **W** Logout
- [x] **W** Batas percobaan login (rate limit)
- [x] **W** Tolak login tenant ditangguhkan atau nonaktif (bedakan dengan status langganan, lihat catatan Perhatian sprint 1)

### 1.4 Lupa dan atur sandi · P-05, P-07 · [login-sandi](../modul/publik/login-sandi.md)

> Email dikirim lewat antrean: `php artisan queue:work` harus berjalan.

- [x] **P** Token reset dan email tautan reset
- [x] **P** Validasi token kedaluwarsa atau sudah dipakai, simpan sandi baru

### 1.5 Landing · P-01 · [landing-registrasi](../modul/publik/landing-registrasi.md)

- [x] **W** Data paket dan harga dari tabel paket (hanya paket berstatus Aktif)

### 1.6 Registrasi · P-02, P-03 · [landing-registrasi](../modul/publik/landing-registrasi.md)

> Tanpa tunnel, notifikasi diganti `php artisan ordexa:midtrans {kode} --kirim` (status tetap ditanyakan ke Midtrans). Tunnel yang dipakai: `cloudflared tunnel --url http://127.0.0.1:8000` (alamatnya berganti tiap dijalankan ulang, jadi Payment Notification URL ikut diisi ulang). Selama tunnel aktif, `APP_DEBUG=false`.

- [x] **W** P-02: validasi data, email unik, simpan Owner + tenant status menunggu pembayaran
- [x] **W** Respons tiruan Midtrans di `tests/Fixtures/midtrans/` (charge QRIS, status, notifikasi), dipasang lewat `Http::fake` saat `MIDTRANS_FAKE=true` dan di test
- [x] **W** `MidtransClient` (Laravel Http client, tanpa SDK `midtrans-php`): charge QRIS langganan dengan `custom_expiry` dari `config('midtrans.qris_expiry')`, dan cek status transaksi lewat API status
- [x] **W** Order ID Midtrans `{jenis}-{id}-{percobaan}` (mis. `LGN-0012-1`, `PSN-0427-2`), satu baris `pembayaran` per percobaan; "Coba Lagi" selalu membuat order ID baru (data-dan-status 1.1)
- [x] **W** Ubah `qr_string` dari Midtrans jadi SVG lewat `QrisQrRenderer` untuk komponen `x-data.qr-code` (tidak memakai gambar QR bawaan Midtrans)
- [x] **W** Endpoint cek status pembayaran (untuk polling modal QRIS)
- [x] **W** Rute webhook Midtrans dikecualikan dari CSRF di `bootstrap/app.php` dan tanpa auth (struktur-kode 9)
- [x] **W** Pengembangan lokal: jalankan tunnel (mis. ngrok) dan isi **Payment Notification URL** di dasbor Midtrans sandbox (Settings → Configuration) dengan URL webhook
- [x] **W** `MidtransWebhookHandler` tunggal + verifikasi signature, bedakan lewat awalan order ID (`jenis_pembayaran`), tenant diambil dari pesanan / langganan yang dirujuk · [pembayaran](../modul/customer/pembayaran.md)
- [x] **W** Webhook aman: cek ulang status lewat API status Midtrans, cocokkan `gross_amount` dengan jumlah di `pembayaran`, idempoten (notifikasi yang sama diproses sekali; struk dan `SendOrderToPos` tidak terpicu dua kali)
- [x] **W** Pemetaan status Midtrans: `settlement` (dan `capture`) → Dibayar; `pending` → Menunggu; `expire` → Kedaluwarsa; `deny`, `cancel`, `failure` → Gagal
- [x] **W** Webhook sukses: aktifkan tenant dan langganan
- [x] **W** Status bayar menunggu, dibayar, gagal, kedaluwarsa
- [x] **W** Email aktivasi akun (lewat queue)

### 1.7 Langganan · T-13 · [langganan](../modul/owner/langganan.md)

- [x] **W** Data paket aktif dan masa berlaku
- [x] **W** Riwayat tagihan (`paginate(5)`)
- [x] **W** Perpanjang dan ganti paket memakai alur QRIS + webhook yang sama
- [x] **P** Unduh bukti pembayaran per tagihan (T-13, toast "Bukti diunduh"); format file `// TBD:` usulan PDF sederhana

### Selesai Sprint 1

- [x] Uji alur: daftar → bayar QRIS sandbox lewat **Midtrans QRIS Simulator** → webhook (via tunnel) → login → reset sandi; ulangi dengan membiarkan kedaluwarsa → Coba Lagi (order ID baru)
  - 27 Nov 2026: lulus. Login, reset sandi, dan kedaluwarsa → Coba Lagi diuji di browser dengan sandbox asli; daftar → bayar → webhook yang dikirim Midtrans lewat tunnel diuji pemilik proyek (`LGN-0007-4`)

---

## Sprint 2: Setup Owner sampai Siap Jualan

Urutan wajib: **koneksi POS dulu**, karena impor menu dan pemetaan bergantung pada autentikasi Pawoon.

### 2.1 Profil usaha · T-12 · [onboarding-profil](../modul/owner/onboarding-profil.md)

- [ ] **W** Ubah nama usaha, logo (upload), alamat, jam operasional

### 2.2 Koneksi POS · T-04 · [pengaturan-pos](../modul/owner/pengaturan-pos.md)

- [ ] **W** Simpan Application ID dan Secret Key terenkripsi (cast `encrypted`, tidak pernah dikirim utuh ke view)
- [ ] **W** Respons tiruan Pawoon dari contoh respons di `docs/referensi/pawoon-openapi.postman_collection.json`, disalin ke `tests/Fixtures/pawoon/`, dipasang lewat `Http::fake` saat `PAWOON_FAKE=true` dan di test, supaya pengembangan tidak menunggu akun uji (KT-61). Karena Pawoon tanpa sandbox, `PAWOON_FAKE=true` adalah bawaan lokal; panggilan asli hanya ke akun Pawoon khusus uji
- [ ] **W** `PawoonClient`: HTTP client dasar (base URL dan timeout dari `config/pawoon.php`, OAuth2 client_credentials) + helper baca semua halaman (`meta.total`, `page`, `per_page`)
- [ ] **W** Klasifikasi galat di `PawoonClient`: 401/403 = kredensial tidak valid (status koneksi Gagal, tidak diulang); timeout, 429, 5xx = boleh diulang; 4xx lain = gagal dengan pesan galat Pawoon
- [ ] **W** `PawoonAuthService`: tukar kredensial jadi access token, simpan terenkripsi di `integrasi_pos` (`access_token_terenkripsi`, `token_kedaluwarsa`)
- [ ] **W** Perpanjang token otomatis: Command harian `RefreshPosTokens` untuk token yang mendekati kedaluwarsa, dan sekali coba ulang saat API membalas 401; bila gagal → status koneksi Gagal dan tampil di Perlu tindakan T-01
- [ ] **W** Ambil outlet, tipe penjualan, metode bayar: `PawoonOutletService`, `PawoonSalesTypeService`, `PawoonPaymentMethodService`; simpan id dan `nama_outlet_pos` di `integrasi_pos`
- [ ] **W** Status koneksi otomatis dan pesan galat
- [ ] **W** Ganti kredensial; putus koneksi **mengosongkan** `application_id_terenkripsi`, `secret_key_terenkripsi`, `access_token_terenkripsi`, dan `token_kedaluwarsa` (status Nonaktif), tanpa menghapus outlet, produk POS, dan pemetaan; `RefreshPosTokens` dan `PollPosTransactions` melewati integrasi Nonaktif
- [ ] **W** `PawoonProductService`: `GET /products?outlet_id=` (wajib outlet tenant, hanya `sellable`) + `GET /products/categories` untuk nama kategori, semua halaman; simpan ke `produk_pos` (dipakai bersama impor dan pemetaan)

### 2.3 Menu · T-05, T-06 · [menu](../modul/owner/menu.md)

- [ ] **W** CRUD item menu: nama, deskripsi, harga, foto, kategori
- [ ] **W** Toggle tersedia / habis
- [ ] **W** Urutan per kategori lalu nama, `paginate(5)`
- [ ] **W** Batas jumlah menu sesuai kuota paket
- [ ] **P** Opsi dan varian (ukuran, level pedas, topping)

### 2.4 Impor menu dari Pawoon · [menu](../modul/owner/menu.md)

- [ ] **P** `MenuImporter`: buat menu dari produk terpilih (nama, kategori, harga), status tersedia, langsung terpetakan
- [ ] **P** Buat kategori baru otomatis bila belum ada
- [ ] **P** Tolak produk yang sudah jadi menu dan produk Rp0
- [ ] **P** Batasi sesuai sisa kuota, simpan sekaligus (transaksi DB)

### 2.5 Pemetaan menu · T-14 · [pengaturan-pos](../modul/owner/pengaturan-pos.md)

- [ ] **W** Simpan produk Pawoon hasil impor
- [ ] **W** Cocokkan otomatis (kemiripan nama) dan manual
- [ ] **W** Perbarui produk tanpa menghapus pemetaan lama, tandai produk baru
- [ ] **P** Ringkasan jumlah terhubung dan peringatan menu tanpa produk POS

### 2.6 Meja dan QR · T-07, T-08 · [meja-qr](../modul/owner/meja-qr.md)

- [ ] **W** Tambah meja berdasarkan jumlah, nomor lanjut dari nomor tertinggi, simpan sekaligus
- [ ] **W** Batas kuota meja dari paket
- [ ] **W** Ubah nama (unik per tenant) dan hapus meja
- [ ] **W** Kode QR unik per meja lewat service QR, file untuk diunduh dan dicetak
- [ ] **W** Grid `paginate(12)`

### 2.7 Onboarding · P-06 · [onboarding-profil](../modul/owner/onboarding-profil.md)

Dikerjakan terakhir karena membaca status semua langkah di atas.

- [ ] **W** Hitung status 5 langkah: profil, koneksi POS, menu, pemetaan, meja dan QR
- [ ] **W** Langkah pemetaan otomatis selesai bila semua menu berasal dari impor
- [ ] **W** `/dashboard` menampilkan onboarding sampai setup selesai, lalu T-01

### Selesai Sprint 2

- [ ] Uji alur: Owner baru → profil → hubungkan akun Pawoon khusus uji (production, KT-61) → impor menu → pemetaan → tambah meja → unduh QR

---

## Sprint 3: Customer Pesan dan Bayar

### 3.1 Menu dari QR · C-01, C-10 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** Validasi kode meja dan tenant
- [ ] **W** Cek tenant aktif, jam operasional, status langganan → C-10 bila gagal
- [ ] **W** Hanya menu tersedia **dan sudah dipetakan**, dikelompokkan per kategori (tanpa paginate)

### 3.2 Keranjang dan checkout · C-02, C-03, C-04 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** Keranjang di sesi, harga dihitung ulang di server
- [ ] **W** Simpan opsi terpilih per item pesanan (skema diputuskan di 1.1)
- [ ] **W** Validasi email wajib, buat pesanan dan kode `ODX-xxxx`
- [ ] **W** Pilihan metode: QRIS atau bayar di kasir

### 3.3 Pembayaran · C-05, C-06, C-08 · [pembayaran](../modul/customer/pembayaran.md)

- [ ] **W** Transaksi QRIS Midtrans untuk pesanan (pakai ulang `MidtransClient`, order ID `PSN-…`, QR lewat `QrisQrRenderer`)
- [ ] **W** Webhook memperbarui status bayar pesanan
- [ ] **W** Batas waktu bayar dikirim ke Midtrans (`custom_expiry`), hitung mundur C-05 membaca waktu kedaluwarsa dari transaksi, bukan timer sendiri (`// TBD:` KT-31, usulan 10 menit)
- [ ] **W** Status "Menunggu Pembayaran Tunai" dan pindah dari QRIS ke bayar di kasir
- [ ] **P** Gagal / kedaluwarsa: coba bayar lagi atau batalkan

### 3.4 Status pesanan · C-07 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** Endpoint status pesanan (untuk polling)
- [ ] **P** Pesanan susulan di meja yang sama

### 3.5 Struk digital · C-09 · [pembayaran](../modul/customer/pembayaran.md)

- [ ] **W** Job kirim email struk setelah bayar sukses
- [ ] **W** Status kirim struk + kirim ulang otomatis bila gagal
- [ ] **P** Kirim ulang struk atas permintaan Customer

### 3.6 Riwayat Customer · C-11, C-12 · [pemesanan](../modul/customer/pemesanan.md)

- [ ] **W** Riwayat per email, terbaru di atas
- [ ] **W** Tautan akses sementara (signed route 15 menit) lewat email
- [ ] **P** Filter tanggal dan status

### 3.7 Data pesanan untuk Owner · T-02, T-03, T-10 · [pesanan](../modul/owner/pesanan.md)

Frontend-nya baru di Sprint 4; backend disiapkan sekarang.

- [ ] **W** Daftar pesanan lunas, tab Semua, Aktif, Gagal Terkirim, Selesai, `paginate(5)`
- [ ] **W** Filter meja dan status kirim ke POS (sebelum paginate)
- [ ] **W** Detail pesanan (hanya baca)
- [ ] **W** Riwayat pesanan dengan filter tanggal

### Selesai Sprint 3

- [ ] Uji alur: scan QR → pesan → bayar QRIS sandbox lewat **Midtrans QRIS Simulator** → webhook → status → struk email → riwayat; ulangi kirim notifikasi yang sama dari dasbor Midtrans → tidak ada struk atau kirim POS ganda

---

## Sprint 4: Kirim ke POS, Pemantauan, Laporan, Super Admin

Urutan wajib: **kirim ke POS dan polling dulu**, karena alur bayar di kasir baru tuntas setelah itu.

### 4.1 Kirim pesanan ke POS · [sinkron-pos](../modul/sistem/sinkron-pos.md)

- [ ] **W** Job `SendOrderToPos` lewat `PawoonOrderService`: kirim pesanan lunas / tunai ke Pawoon (meja, item, jumlah, catatan) dengan `receipt_code` = `kode_pesanan`; simpan `data.id` ke `id_pesanan_pos`; `order_accepted_type` QRIS `auto` + `payment`, tunai `manual` (`// TBD:` KT-49)
- [ ] **W** Kirim data pembayaran digital ke POS
- [ ] **W** Log setiap aksi di `log_sinkronisasi` dengan `jenis_aksi` (`kirim_pesanan`, `kirim_pembayaran`, `baca_status`)
- [ ] **W** Retry berjeda dari `config('pawoon.retry_delays')` sampai `retry_deadline`, lalu status Gagal (`// TBD:` KT-42, usulan 1, 5, 15 menit, batas 1 jam); galat kredensial tidak diulang
- [ ] **W** Cegah pesanan terkirim ganda (idempotensi)

### 4.2 Baca data dari POS · [sinkron-pos](../modul/sistem/sinkron-pos.md)

- [ ] **P** Command terjadwal `PollPosTransactions` (interval `config('pawoon.poll_interval')`, `// TBD:` KT-44) men-dispatch Job `SyncOrderStatusFromPos` per tenant yang terhubung; Job membaca `GET /transactions` per jendela waktu (`outlet_id` + `start/end_device_timestamp`, semua halaman) lewat `PawoonTransactionService`, cocokkan `id` dengan `id_pesanan_pos`; konfirmasi tunai lewat `GET /transactions/{id}/payments` (`// TBD:` KT-43)
- [ ] **P** Konfirmasi bayar tunai, pesanan dihapus kasir, transaksi selesai → perbarui status

### 4.3 Pemantauan pesanan · T-02, T-03, T-15 · [pesanan](../modul/owner/pesanan.md)

- [ ] **W** Kirim ulang manual untuk baris Gagal Terkirim
- [ ] **W** Endpoint pembaruan otomatis tabel pesanan
- [ ] **P** Notifikasi: pesanan baru, gagal terkirim, masa tenggang
- [ ] **P** Tandai notifikasi sudah dibaca

### 4.4 Laporan dan dashboard · T-01, T-09 · [ringkasan-laporan](../modul/owner/ringkasan-laporan.md)

- [ ] **W** Ringkasan harian, mingguan, bulanan (jumlah pesanan, pendapatan)
- [ ] **P** Menu terlaris per periode
- [ ] **P** Ekspor CSV / Excel lewat service
- [ ] **W** Dashboard T-01: perlu tindakan, 4 KPI, 5 pesanan terbaru, 5 menu terlaris, pendapatan 7 hari, status sistem (`limit(5)`)

### 4.5 Masa tenggang langganan · [langganan](../modul/owner/langganan.md)

- [ ] **P** Command terjadwal: cek jatuh tempo, kirim email pengingat
- [ ] **P** Transisi Aktif → Masa Tenggang → Berakhir
- [ ] **P** Saat Berakhir: Owner hanya bisa membuka T-13, Customer melihat C-10

### 4.6 Super Admin · S-01 s.d. S-04 · [tenant](../modul/super-admin/tenant.md), [paket](../modul/super-admin/paket.md)

- [ ] **W** S-02: daftar tenant dan status langganan, `paginate(5)`
- [ ] **W** S-03: detail tenant (tanpa status integrasi POS, tanpa ganti paket)
- [ ] **W** Aktifkan, tangguhkan, nonaktifkan tenant
- [ ] **W** S-04: buat dan ubah paket (nama, harga, batas fitur, kuota meja); jumlah tenant pemakai per paket
- [ ] **W** S-04: nonaktifkan dan aktifkan kembali paket (`status_paket`); paket Nonaktif disaring dari P-01, P-03, dan Ubah Paket T-13, tenant pemakainya tetap bisa memperpanjang
- [ ] **P** S-01: tenant aktif, tenant baru, pendapatan langganan, pesanan per periode (`limit(4)`)

### Selesai Sprint 4

- [ ] Uji alur: pesanan QRIS → terkirim ke POS; pesanan tunai → dikonfirmasi kasir lewat polling; POS mati → retry → Gagal → kirim ulang manual
