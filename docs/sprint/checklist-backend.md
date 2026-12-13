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
- [x] **W** `config/pawoon.php` dari `.env` (`PAWOON_BASE_URL`, `PAWOON_TIMEOUT`, `PAWOON_RETRY_DELAYS`, `PAWOON_RETRY_DEADLINE`, `PAWOON_POLL_INTERVAL_DITERIMA`, `PAWOON_FAKE`), dibaca lewat `config()`; base URL `https://open-api.pawoon.com` (Pawoon tanpa sandbox), akun uji `// TBD:` KT-61, jeda retry `// TBD:` KT-42, interval polling `// TBD:` KT-44 (usulan adaptif 5 detik). Kredensial Pawoon milik tenant **tidak** di `.env` (lihat [struktur-kode](../struktur-kode.md) 11)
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

> Tanpa tunnel, notifikasi diganti `php artisan ordexa:midtrans --tunggu` (menunggu dibayar di simulator lalu memprosesnya) atau `--kirim` (sekali proses); status tetap ditanyakan ke Midtrans. Tunnel yang dipakai: `cloudflared tunnel --url http://127.0.0.1:8000` (alamatnya berganti tiap dijalankan ulang, jadi Payment Notification URL ikut diisi ulang). Selama tunnel aktif, `APP_DEBUG=false`.

- [x] **W** P-02: validasi data, email unik, simpan Owner + tenant status menunggu pembayaran
- [x] **W** P-02: kode verifikasi email 6 angka (10 menit, 5 kali salah, jeda kirim ulang), P-03 terkunci sebelum terverifikasi (ditambahkan 12 Des 2026)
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
- [x] **W** Riwayat tagihan (`paginate(7)`)
- [x] **W** Perpanjang dan ganti paket memakai alur QRIS + webhook yang sama
- [x] **P** Unduh bukti pembayaran per tagihan (T-13, toast "Bukti diunduh"); format file `// TBD:` usulan PDF sederhana

### Selesai Sprint 1

- [x] Uji alur: daftar → bayar QRIS sandbox lewat **Midtrans QRIS Simulator** → webhook (via tunnel) → login → reset sandi; ulangi dengan membiarkan kedaluwarsa → Coba Lagi (order ID baru)
  - 27 Nov 2026: lulus. Login, reset sandi, dan kedaluwarsa → Coba Lagi diuji di browser dengan sandbox asli; daftar → bayar → webhook yang dikirim Midtrans lewat tunnel diuji pemilik proyek (`LGN-0007-4`)

---

## Sprint 2: Setup Owner sampai Siap Jualan

Urutan wajib: **koneksi POS dulu**, karena impor menu dan pemetaan bergantung pada autentikasi Pawoon.

### 2.1 Profil usaha · T-12 · [onboarding-profil](../modul/owner/onboarding-profil.md)

- [x] **W** Ubah nama usaha, logo (PNG atau JPG maks. 1 MB, disimpan di storage publik), alamat, jam operasional per hari (JSON per hari: `buka`, `mulai`, `selesai`; `buka: false` = libur, bentuk di data-dan-status 1) yang nanti dibaca C-10 tenant tutup; tanpa field kontak (I-19)
- [x] **W** Tautan halaman menu dari `tenants.slug`; slug **tidak berubah** saat nama usaha diubah supaya QR yang sudah tercetak tetap berlaku (KT-100)

### 2.2 Koneksi POS · T-04 · [pengaturan-pos](../modul/owner/pengaturan-pos.md)

- [x] **W** Simpan Application ID dan Secret Key terenkripsi (cast `encrypted`, tidak pernah dikirim utuh ke view)
- [x] **W** Respons tiruan Pawoon dari contoh respons di `docs/referensi/pawoon-openapi.postman_collection.json`, disalin ke `tests/Fixtures/pawoon/`, dipasang lewat `Http::fake` saat `PAWOON_FAKE=true` dan di test, supaya pengembangan tidak menunggu akun uji (KT-61). Karena Pawoon tanpa sandbox, `PAWOON_FAKE=true` adalah bawaan lokal; panggilan asli hanya ke akun Pawoon khusus uji
- [x] **W** `PawoonClient`: HTTP client dasar (base URL dan timeout dari `config/pawoon.php`, OAuth2 client_credentials) + helper baca semua halaman (`meta.total`, `page`, `per_page`)
- [x] **W** Klasifikasi galat di `PawoonClient`: 401/403 = kredensial tidak valid (status koneksi Gagal, tidak diulang); timeout, 429, 5xx = boleh diulang; 4xx lain = gagal dengan pesan galat Pawoon
- [x] **W** `PawoonAuthService`: tukar kredensial jadi access token, simpan terenkripsi di `integrasi_pos` (`access_token_terenkripsi`, `token_kedaluwarsa`)
- [x] **W** Perpanjang token otomatis: Command harian `RefreshPosTokens` untuk token yang mendekati kedaluwarsa, dan sekali coba ulang saat API membalas 401; bila gagal → status koneksi Gagal dan tampil di Perlu tindakan T-01 (tampil di T-01 dikerjakan bersama T-01)
- [x] **W** Ambil outlet, tipe penjualan, metode bayar: `PawoonOutletService`, `PawoonSalesTypeService`, `PawoonPaymentMethodService`; simpan id dan `nama_outlet_pos` di `integrasi_pos`
- [x] **W** Migrasi tambahan Sprint 2 (data-dan-status 1, KT-88 dan KT-101): `pos_integrations.nama_tipe_penjualan_pos`, `nama_metode_bayar_qris_pos`, `tenants.setup_selesai_pada`; nama disimpan bersama ID saat Owner memilih
- [x] **W** Status Terhubung baru diberikan setelah outlet, tipe penjualan, dan metode bayar tersimpan (sama dengan kriteria langkah 2 P-06); Ganti Kredensial mengulang verifikasi dan pilihan outlet
- [x] **W** Metode bayar QRIS wajib dipilih sebelum integrasi Terhubung (validasi FormRequest); kirim penanda daftar kosong ke view bila daftar metode bayar kosong (jenis `custom` atau `others`), dan aksi muat ulang daftar (`// TBD:` KT-98)
- [x] **W** Status koneksi otomatis dan pesan galat
- [x] **W** Ganti kredensial; putus koneksi **mengosongkan** `application_id_terenkripsi`, `secret_key_terenkripsi`, `access_token_terenkripsi`, dan `token_kedaluwarsa` (status Nonaktif), tanpa menghapus outlet, produk POS, dan pemetaan; `RefreshPosTokens` melewati integrasi Nonaktif (`PollPosTransactions` menyusul di Sprint 4)
- [x] **W** `PawoonProductService`: `GET /products?outlet_id=` (wajib outlet tenant, hanya `sellable`) + `GET /products/categories` untuk nama kategori, semua halaman; simpan ke `produk_pos` (dipakai bersama impor dan pemetaan)

### 2.3 Menu · T-05, T-06 · [menu](../modul/owner/menu.md)

- [x] **W** CRUD item menu: nama, deskripsi, harga, foto (`// TBD:` KT-72, usulan maks. 2 MB), kategori (nilai string, I-27), pemetaan produk POS opsional; hapus menu melepas pemetaannya
- [x] **W** Toggle tersedia / habis
- [x] **W** Urutan per kategori lalu nama, pencarian dan filter (kategori, status) sebelum `paginate(7)`; ringkasan jumlah menu dan habis dihitung dari total
- [x] **W** Batas jumlah menu sesuai kuota paket (semua menu dihitung, termasuk yang habis, KT-93); kuota penuh: tambah ditolak di server (`// TBD:` KT-26)
- [x] **P** Opsi dan varian lewat `menu_option_groups` (nama grup, wajib, min/maks pilih) dan `menu_options` (tambahan harga)
- [x] **W** Kelola Kategori T-05 (6 Des 2026, KT-116): tabel `menu_categories` (`MenuCategory`, `BelongsToTenant`, backfill dari kategori menu yang ada), `KategoriMenu` (tambah, ubah nama (nama kembar ditolak), hapus bila tanpa menu), `MenuCategoryController` dan rute `menu.categories.*`; menu yang disimpan otomatis mendaftarkan kategorinya; filter T-05, dropdown T-06, dan impor Pawoon membaca daftar itu; test `MenuKategoriTest`

### 2.4 Impor menu dari Pawoon · [menu](../modul/owner/menu.md)

- [x] **P** Rute impor di balik middleware `pos.connected`; `GET /dashboard/menu/impor/produk` memperbarui cache `produk_pos` lalu mengirim daftar dengan alasan nonaktif per produk (sudah jadi menu, harga Rp0, nama sama dengan menu manual belum terhubung `// TBD:` KT-25); galat Pawoon dikirim sebagai pesan aman untuk modal
- [x] **P** `MenuImporter`: buat menu dari produk terpilih (nama, kategori, harga), status tersedia, langsung terpetakan
- [x] **P** `PelengkapMenu`: deskripsi dan foto Pawoon ikut diimpor; Perbarui Produk mengisi yang masih kosong
- [x] **P** Opsi Tambahan Pawoon diimpor sebagai grup opsi; daftar varian diminta dengan `outlet_id`
- [x] **P** `VarianMenu`: produk bervarian menjadi satu menu dengan grup Varian; varian baru menyusul, yang hilang ditandai (KT-21)
- [x] **P** `HargaMenu`: harga menu terpetakan mengikuti Pawoon; pemetaan baru juga melengkapi foto, deskripsi, dan opsi
- [x] **P** `PratinjauMenu` dan rute JSON Opsi Tambahan produk; simpan form memakai data Pawoon dari sesi server
- [x] **P** Satu produk dibaca ulang dari Pawoon saat dipilih di T-06
- [x] **P** Buat kategori baru otomatis bila belum ada; produk tanpa kategori masuk "Lainnya" (`// TBD:` KT-24); produk bervarian `// TBD:` KT-21
- [x] **P** Tolak produk yang sudah jadi menu dan produk Rp0
- [x] **P** Batasi sesuai sisa kuota, simpan sekaligus (transaksi DB)

### 2.5 Pemetaan menu · T-14 · [pengaturan-pos](../modul/owner/pengaturan-pos.md)

- [x] **W** Simpan produk Pawoon hasil impor; daftar diurutkan Tidak dihubungkan di atas, `paginate(7)`, ringkasan menghitung total
- [x] **W** Cocokkan otomatis (kemiripan nama, ambang `// TBD:` KT-29) atas **semua halaman**, nama sama persis mengikuti produk Pawoon, nama mirip hanya mengisi yang kosong, hanya mengembalikan usulan (belum disimpan); manual lewat dropdown dengan data menu + penanda "sudah terpakai"
- [x] **W** Simpan Pemetaan menerima perubahan dari semua halaman sekaligus, validasi 1:1 (unik per menu dan per produk) dalam satu transaksi; pemetaan dari T-06 memakai tabel yang sama
- [x] **W** Perbarui produk tanpa menghapus pemetaan lama, tandai produk baru
- [x] **P** Ringkasan jumlah terhubung dan peringatan menu tanpa produk POS (sumber yang sama dengan badge "Belum terhubung" dan B-04 di T-05)
- [x] **P** Produk terhubung yang tidak ada lagi di Pawoon saat Perbarui Produk (`// TBD:` KT-22): tandai, menu terkait dianggap belum terhubung

### 2.6 Meja dan QR · T-07, T-08 · [meja-qr](../modul/owner/meja-qr.md)

- [x] **W** Tambah meja berdasarkan jumlah (bulat >= 1), nama "Meja NN" lanjut dari nomor tertinggi berpola "Meja <angka>" (nomor kosong tidak diisi ulang, cek ulang bentrok), simpan sekaligus
- [x] **W** Batas kuota meja dari paket; paket tanpa batas maksimal 50 sekali tambah (`// TBD:` KT-27)
- [x] **W** Ubah nama (unik per tenant) dan hapus meja
- [x] **W** Kode QR unik per meja lewat `TableQrGenerator` mengarah ke `/{tenant}/meja/{kode_meja}`; unduh satu QR dan PDF cetak semua meja (layout `// TBD:` KT-58); hapus meja membuat QR lama tidak valid
- [x] **W** Grid `paginate(12)` dengan pencarian sebelum paginate; meja yang baru dibuat ditandai untuk badge Baru

### 2.7 Onboarding · P-06 · [onboarding-profil](../modul/owner/onboarding-profil.md)

Dikerjakan terakhir karena membaca status semua langkah di atas.

- [x] **W** Hitung status 5 langkah sesuai kriteria onboarding-profil 3.1 (`// TBD:` KT-30): profil, koneksi POS, menu, pemetaan (minimal satu menu dan tidak ada menu tanpa produk POS), meja dan QR
- [x] **W** Langkah pemetaan otomatis selesai bila semua menu berasal dari impor
- [x] **W** `/dashboard` menampilkan onboarding sampai setup selesai, lalu T-01; setup yang sudah tuntas tidak kembali ke P-06 walau kemudian ada menu manual belum terhubung (isi `tenants.setup_selesai_pada` sekali saat lima langkah pertama kali selesai, KT-101)
- [x] **W** Data banner untuk halaman tujuan: langkah dari parameter URL kartu P-06, B-01 bila belum selesai, B-02 dengan langkah berikutnya yang belum selesai, varian "Langkah 3 dan 4 selesai" dan "Semua langkah setup selesai"

### 2.8 Akun Saya · T-16 · [onboarding-profil](../modul/owner/onboarding-profil.md) 5

Tambahan 7 Des 2026 (AKN-7). Satu migrasi: kolom `users.email_tertunda` untuk verifikasi email baru (KT-118).

- [x] **P** Rute `/dashboard/akun` (GET, PUT) dan `/dashboard/akun/sandi` (PUT), `Owner\AccountController`, batas `throttle:akun`
- [x] **P** Ubah nama dan email (huruf kecil, unik); ganti email wajib kata sandi saat ini, beda huruf besar saja bukan ganti email
- [x] **P** Verifikasi email baru: migrasi `email_tertunda`; email baru disimpan tertunda dan `NewEmailVerificationMail` (signed URL 60 menit, APP_URL) dikirim ke email baru; rute konfirmasi hanya untuk pemilik akun yang sedang masuk; kirim ulang (sekali per menit) dan batalkan; saat dikonfirmasi email diganti, tautan reset email lama dihapus, `AccountEmailChangedMail` ke email lama
- [x] **P** Ganti kata sandi (minimal 8, beda dari yang lama, ulangi sama); `remember_token` diganti, sesi lain di tabel `sessions` dihapus, sesi ini tetap masuk; tautan reset dihapus; `PasswordChangedMail`
- [x] **P** Salah kata sandi saat ini dibatasi 5 kali per menit per akun (bersama untuk kedua form), pesan tampil di isian; isian kata sandi tidak ikut tersimpan di sesi (`dontFlash`)
- [x] **P** Test `AccountTest` dan `EmailTest` (isi email pemberitahuan)

### Selesai Sprint 2

- [x] Uji alur: Owner baru → profil → hubungkan akun Pawoon khusus uji (production, KT-61) → impor menu → pemetaan → tambah meja → unduh QR (diuji manual pemilik proyek, 6 Des 2026, hasil aman)
- [x] Test isolasi tenant untuk semua model Sprint 2, dan kredensial serta token Pawoon tidak muncul di view, respons JSON, maupun log

---

## Sprint 3: Customer Pesan dan Bayar

### 3.1 Menu dari QR · C-01, C-10 · [pemesanan](../modul/customer/pemesanan.md)

Tahap 1 (3.1 s.d. 3.3) selesai 8 Des 2026. Tampilan Customer masih kerangka sementara, slicing sesuai Figma ada di checklist frontend. Dua sambungan webhook lewat event `PesananLunas`: email struk (3.5) dan `SendOrderToPos` (4.1, selesai 10 Des 2026).

- [x] **W** Validasi kode meja dan tenant; simpan konteks meja di sesi sampai pesanan dibuat
- [x] **W** Cek tenant aktif, jam operasional, status langganan → C-10 bila gagal; `GET /{tenant}` tanpa meja → C-10 QR tidak dikenali (KT-100)
- [x] **W** Hanya menu yang **sudah dipetakan** (yang habis tetap dikirim dengan penanda), dikelompokkan per kategori lalu nama (tanpa paginate)
- [x] **W** POS tenant Nonaktif atau Belum terhubung → C-10 tenant nonaktif; Gagal → menu tetap tampil (KT-48)
- [x] **W** Data banner B-09: pesanan terbaru dari sesi ini di tenant ini yang belum Selesai atau Dibatalkan, dengan label langkah pelacak

### 3.2 Keranjang dan checkout · C-02, C-03, C-04 · [pemesanan](../modul/customer/pemesanan.md)

- [x] **W** Keranjang di sesi server (`// TBD:` KT-40), harga dihitung ulang di server
- [x] **W** Simpan opsi terpilih per item pesanan (skema diputuskan di 1.1)
- [x] **W** Validasi email wajib, buat pesanan dan kode `ODX-xxxx` (`Tenant::kodePesananBerikutnya()`), salin `nama_menu`, `opsi_terpilih`, `nomor_meja`
- [x] **W** Validasi ulang saat Bayar: tenant buka dan aktif, item tersedia dan terpetakan, opsi wajib terisi; bila berubah, pesanan tidak dibuat dan kembali ke C-03 dengan galat
- [x] **W** Simpan email dan pesanan di sesi perangkat (dipakai B-09, C-11, dan hak akses KT-102)
- [x] **W** Pilihan metode: QRIS atau bayar di kasir; tunai membuat baris `payments` metode `tunai` berstatus Menunggu (diubah Dibayar oleh polling POS di Sprint 4)
- [x] **W** Hak akses C-05 s.d. C-09 dan endpoint status: hanya sesi pembuat pesanan atau sesi riwayat dengan email yang sama, selain itu 404 (KT-102)

### 3.3 Pembayaran · C-05, C-06, C-08 · [pembayaran](../modul/customer/pembayaran.md)

- [x] **W** Transaksi QRIS Midtrans untuk pesanan (pakai ulang `MidtransClient`, order ID `PSN-…`, QR lewat `QrisQrRenderer`)
- [x] **W** Webhook memperbarui status bayar pesanan (awalan `PSN`, pakai ulang `MidtransWebhookHandler`): Dibayar → `status_pesanan` Pesanan Diterima → kirim struk → dispatch `SendOrderToPos` (job dibuat di Sprint 4); idempoten per pesanan; pembayaran kedua untuk pesanan yang sama hanya dicatat di log untuk refund manual (KT-103)
- [x] **W** Endpoint cek status bayar untuk C-05 (pakai ulang pola `PaymentStatusController`), mengarahkan ke C-07 atau C-08
- [x] **W** Batas waktu bayar dikirim ke Midtrans (`custom_expiry`), hitung mundur C-05 membaca waktu kedaluwarsa dari transaksi, bukan timer sendiri (`// TBD:` KT-31, usulan 10 menit)
- [x] **W** Status "Menunggu Pembayaran Tunai" dan pindah dari QRIS ke bayar di kasir (dari C-05 atau C-08; QRIS yang masih berlaku dibiarkan kedaluwarsa)
- [x] **P** Gagal / kedaluwarsa: Coba Lagi membuat baris `payments` dan order ID baru (`PSN-{id}-{percobaan}`); Batalkan → Dibatalkan; pesanan tanpa tindakan sampai batas waktu → Dibatalkan otomatis (`// TBD:` KT-31); QRIS dibayar setelah pesanan Dibatalkan `// TBD:` KT-32

### 3.4 Status pesanan · C-07 · [pemesanan](../modul/customer/pemesanan.md)

Tahap 2 (3.4 s.d. 3.7) selesai 8 Des 2026 dengan tampilan kerangka sementara. Endpoint status mengirim penanda `tercatat_di_pos`, bukan nilai mentah `status_sinkron_pos` (mengikuti data-dan-status 2.6, supaya Customer tidak melihat Gagal).

- [x] **W** Endpoint status pesanan (untuk polling C-07 tiap 3-5 detik): kirim status bayar, `status_sinkron_pos`, waktu tiap langkah, dan langkah pelacak turunan (data-dan-status 2.6) termasuk kondisi "Meneruskan Pesanan" (tunai, sinkron belum Berhasil); jeda 5 detik sebelum Pesanan Diterima dihitung di tampilan dari waktu langkah Pembayaran Berhasil
- [x] **P** Pesanan susulan di meja yang sama

### 3.5 Struk digital · C-09 · [pembayaran](../modul/customer/pembayaran.md)

- [x] **W** Job kirim email struk setelah bayar sukses, dengan lampiran PDF struk dari `Services/Report/ReceiptPdf` (pakai ulang cara `InvoicePdf`, KT-96)
  - Listener `KirimStrukPesanan` pada event `App\Events\PesananLunas`. Butuh `php artisan queue:work`. Sprint 4: konfirmasi tunai dari polling harus mengirim event yang sama supaya struk tunai ikut terkirim
- [x] **W** Status kirim struk (`status_struk` Menunggu, Terkirim, Gagal) + kirim ulang otomatis lewat `ResendDigitalReceipt` bila gagal (batas percobaan `// TBD:` KT-39)
- [x] **P** Kirim ulang struk atas permintaan Customer, hanya ke email pesanan, dengan batas permintaan (throttle)

### 3.6 Riwayat Customer · C-11, C-12 · [pemesanan](../modul/customer/pemesanan.md)

- [x] **W** Riwayat per email pada tenant yang dibuka, terbaru di atas, termasuk Dibatalkan; badge Lunas (Pesanan Diterima dan Selesai) atau Dibatalkan
- [x] **W** Tautan akses sementara (signed route 15 menit) lewat email; tampilan sama untuk email yang punya transaksi maupun tidak, dengan batas permintaan (jeda 45 detik sesuai hitung mundur C-12); tautan valid menyimpan email di sesi riwayat
- [x] **P** Filter tanggal dan status

### 3.7 Data pesanan untuk Owner · T-02, T-03, T-10 · [pesanan](../modul/owner/pesanan.md)

Frontend-nya baru di Sprint 4; backend disiapkan sekarang.

- [x] **W** Daftar pesanan lunas (Pesanan Diterima dan Selesai; tunai baru masuk setelah dikonfirmasi kasir), tab Semua, Aktif, Gagal Terkirim, Selesai dengan jumlah total, `paginate(7)`; penanda pesanan baru dari `users.terakhir_buka_pesanan`
- [x] **W** Pencarian kode, filter meja dan status kirim ke POS (sebelum paginate)
- [x] **W** Detail pesanan (hanya baca)
- [x] **W** Riwayat pesanan T-10 dengan filter rentang tanggal dan pencarian (ekspor CSV di Sprint 4)

### Selesai Sprint 3

- [ ] Uji alur: scan QR → pesan → bayar QRIS sandbox lewat **Midtrans QRIS Simulator** → webhook → status → struk email → riwayat; ulangi kirim notifikasi yang sama dari dasbor Midtrans → tidak ada struk atau kirim POS ganda
- [x] Test: harga dari klien diabaikan, isolasi tenant pada pesanan, kode pesanan orang lain tidak bisa dibuka (KT-102), menu belum terpetakan tidak bisa dipesan

---

## Sprint 4: Kirim ke POS, Pemantauan, Laporan, Super Admin

Urutan wajib: **kirim ke POS dan polling dulu**, karena alur bayar di kasir baru tuntas setelah itu.

### 4.1 Kirim pesanan ke POS · [sinkron-pos](../modul/sistem/sinkron-pos.md)

Selesai 10 Des 2026, diuji dengan Pawoon tiruan (belum dengan akun Pawoon asli, lihat "Selesai Sprint 4"). Butuh `php artisan queue:work` dan `schedule:work` (atau cron `schedule:run`) berjalan. Pemicu: `KirimPesananKePos` (listener `PesananLunas`) untuk QRIS dan tunai yang dikonfirmasi kasir, `PembuatPesanan` dan `PembayaranPesanan::pindahTunai` untuk tunai.

- [x] **W** Job `SendOrderToPos` lewat `PawoonOrderService`: kirim pesanan lunas / tunai ke Pawoon (meja, item, jumlah, catatan) dengan `receipt_code` = `kode_pesanan`; simpan `data.id` ke `id_pesanan_pos`; `order_accepted_type` QRIS dan tunai `manual` + `payment` (`// TBD:` KT-49)
  - Kait QRIS: listener event `App\Events\PesananLunas`; tunai di-dispatch saat pesanan dibuat atau pindah ke kasir. Pesanan tunai yang ternyata dibayar QRIS (sudah ada di POS) perlu ditangani di sini
- [x] **W** Kirim data pembayaran digital ke POS (blok `payment` `others` + `company_payment_method_id` dari `integrasi_pos`); opsi menu dikirim sebagai `notes` item (`// TBD:` sinkron-pos 8)
- [x] **W** Perbarui `integrasi_pos.terakhir_sinkron` setiap kirim atau baca berhasil (untuk blok Status sistem T-01)
- [x] **W** Log setiap aksi di `log_sinkronisasi` dengan `jenis_aksi` (`kirim_pesanan`, `kirim_pembayaran`, `baca_status`)
- [x] **W** Retry berjeda dari `config('pawoon.retry_delays')` sampai `retry_deadline`, lalu status Gagal (`// TBD:` KT-42, usulan 1, 5, 15 menit, batas 1 jam); galat kredensial tidak diulang
- [x] **W** Cegah pesanan terkirim ganda (idempotensi): tidak kirim bila `id_pesanan_pos` sudah ada, `receipt_code` sama di setiap percobaan
- [x] **W** Pesanan tunai Gagal terkirim (KT-105): tampil di tab Gagal Terkirim, Perlu tindakan, dan notifikasi tanpa masuk KPI, T-10, T-09
  - Sisi data selesai: status tunai tetap Menunggu Pembayaran Tunai dengan `status_sinkron_pos` Gagal, hanya tampil di tab Gagal Terkirim (Sprint 3.7). Blok Perlu tindakan T-01 dikerjakan di 4.4, notifikasi di 4.3

### 4.2 Baca data dari POS · [sinkron-pos](../modul/sistem/sinkron-pos.md)

Selesai 10 Des 2026, diuji dengan Pawoon tiruan. Command: `ordexa:baca-transaksi-pos` (`PollPosTransactions`, dijadwalkan tiap 5 detik; interval per tenant diatur di dalamnya). Arti `device_timestamp`, bentuk transaksi dihapus, dan field Selesai masih menunggu verifikasi akun uji.

- [x] **P** Command terjadwal `PollPosTransactions` (interval `config('pawoon.poll_interval_aktif')` dan `poll_interval_diterima`, `// TBD:` KT-44, usulan adaptif: 5 detik bila tenant punya pesanan tunai menunggu bayar, 5 detik bila tidak) men-dispatch Job `SyncOrderStatusFromPos` per tenant yang terhubung; Job membaca `GET /transactions` per jendela waktu (`outlet_id` + `start/end_device_timestamp`, semua halaman) lewat `PawoonTransactionService`, cocokkan `id` dengan `id_pesanan_pos`; konfirmasi tunai lewat `GET /transactions/{id}/payments`, dipanggil hanya untuk transaksi yang masih menunggu bayar (`// TBD:` KT-43)
- [x] **P** Jendela waktu polling mulai dari pesanan tertua yang masih menunggu bayar atau belum Selesai, maks. 24 jam (KT-106; arti `device_timestamp` diverifikasi dengan akun uji)
- [x] **P** Konfirmasi bayar tunai → `payments` Dibayar, Pesanan Diterima, kirim struk, notifikasi pesanan baru; pesanan dihapus kasir → Dibatalkan (KT-41); transaksi ditutup → Selesai (`// TBD:` KT-44)
  - Konfirmasi tunai mengirim event `PesananLunas` yang sama dengan webhook QRIS, jadi struk terkirim sekarang; `NewOrderNotification` tinggal dipasang sebagai pendengarnya di 4.3

### 4.3 Pemantauan pesanan · T-02, T-03, T-15 · [pesanan](../modul/owner/pesanan.md)

Selesai 10 Des 2026. Kirim ulang: `POST /dashboard/pesanan/{id}/kirim-ulang` (satu percobaan, baris diambil atomik Gagal → Mengirim). Pembaruan otomatis: `GET /dashboard/pesanan/pembaruan` (JSON, tidak mengubah penanda dilihat). Panel T-15: `GET /dashboard/notifikasi` (JSON 5 terbaru), `GET /dashboard/notifikasi/{id}` (tandai dibaca lalu menuju halaman terkait), `POST /dashboard/notifikasi/baca`. Command `ordexa:ingatkan-menu-belum-terhubung` harian 09:00. Teks notifikasi ditulis sendiri, belum dicocokkan dengan Figma.

- [x] **W** Kirim ulang manual untuk baris Gagal Terkirim: status jadi Mengirim…, satu kali kirim lewat `SendOrderToPos` dengan aturan idempotensi yang sama; galat kredensial menyarankan T-04
- [x] **W** Endpoint pembaruan otomatis tabel pesanan dan jumlah tab (polling, KT-52); simpan `users.terakhir_buka_pesanan` saat T-02 dibuka
- [x] **P** Notifikasi (`notifications` Laravel): `NewOrderNotification` saat pesanan lunas (webhook QRIS atau konfirmasi tunai), `OrderSyncFailedNotification` saat Gagal, `SubscriptionReminderNotification` dari `CheckSubscriptionStatus`, `MenuUnmappedNotification` sekali sehari selama ada menu tanpa produk POS setelah setup tuntas; panel mengambil 5 terbaru (KT-53)
- [x] **P** Tandai notifikasi sudah dibaca

### 4.4 Laporan dan dashboard · T-01, T-09 · [ringkasan-laporan](../modul/owner/ringkasan-laporan.md)

Selesai 10 Des 2026. Dasar waktu laporan adalah `waktu_dibuat` (`// TBD:`). Excel ditulis langsung dengan ZipArchive, belum dibuka di aplikasi Excel sungguhan. View `owner/dashboard` dan `owner/reports/index` masih halaman sementara; data sudah dikirim controller.

- [x] **W** Ringkasan harian, mingguan, bulanan dari pesanan lunas saja (jumlah pesanan dengan rincian QRIS dan tunai, pendapatan, rata-rata, item terjual), zona waktu Asia/Jakarta, tanggal dari pemilih tanggal
- [x] **P** Menu terlaris per periode
- [x] **P** Ekspor CSV / Excel T-09 dan Ekspor CSV T-10 (seluruh hasil filter) lewat `SalesReportExporter` (library Excel `// TBD:` ringkasan-laporan 5)
- [x] **P** Gerbang fitur paket dari `batas_fitur`: tanpa `laporan_penjualan` rute T-09 404, tanpa `ekspor` rute ekspor T-09 dan T-10 404 (KT-10); kirim penanda fitur ke layout untuk sidebar
- [x] **W** Dashboard T-01: perlu tindakan, 4 KPI, 5 pesanan terbaru, 5 menu terlaris, pendapatan 7 hari, status sistem (`limit(5)`)

### 4.5 Masa tenggang langganan · [langganan](../modul/owner/langganan.md)

Selesai 10 Des 2026. Command `ordexa:periksa-langganan` (`CheckSubscriptionStatus`); `tanggal_berakhir` adalah hari terakhir yang masih tercakup, tenggang 3 hari sesudahnya (`config('ordexa.langganan')`). Middleware `subscription.active` membungkus seluruh rute dasbor kecuali T-13 dan notifikasi.

- [x] **P** Command terjadwal `CheckSubscriptionStatus` (harian 01.00): pengingat T-15 + email 7 hari sebelum jatuh tempo (KT-12) dan saat masuk masa tenggang
- [x] **P** Transisi Aktif → Masa Tenggang (3 hari, KT-11) → Berakhir; data untuk blok Perlu tindakan T-01 dan banner B-08
- [x] **P** Saat Berakhir: Owner hanya bisa membuka T-13, Customer melihat C-10

### 4.6 Super Admin · S-01 s.d. S-04 · [tenant](../modul/super-admin/tenant.md), [paket](../modul/super-admin/paket.md)

Selesai 10 Des 2026. View `super-admin/*` masih halaman sementara; data sudah dikirim controller. Tenant yang belum membayar (Menunggu Pembayaran) tidak punya aksi.

- [x] **W** S-02: daftar tenant dan status langganan, `paginate(7)`
- [x] **W** S-03: detail tenant (tanpa status integrasi POS, tanpa ganti paket)
- [x] **W** Aktifkan, tangguhkan, nonaktifkan tenant; alasan disimpan di `tenants.catatan` (`// TBD:` KT-16, opsional); aksi per status sesuai tabel tenant.md
- [x] **W** S-04: buat dan ubah paket (nama, harga, durasi, deskripsi, `batas_fitur` JSON termasuk "Tanpa batas" = `null`, `integrasi_pos` selalu `true`); jumlah tenant pemakai per paket; perubahan berlaku pada pembayaran berikutnya (`// TBD:` KT-08); batas di bawah pemakaian tenant tidak menghapus data
- [x] **W** S-04: nonaktifkan dan aktifkan kembali paket (`status_paket`); paket Nonaktif disaring dari P-01, P-03, dan Ubah Paket T-13, tenant pemakainya tetap bisa memperpanjang
- [x] **P** S-01: tenant aktif, tenant baru, pendapatan langganan, pesanan per periode (`limit(4)`)

### Selesai Sprint 4

- [x] Uji alur: pesanan QRIS → terkirim ke POS; pesanan tunai → dikonfirmasi kasir lewat polling; POS mati → retry → Gagal → kirim ulang manual (diuji otomatis dengan Pawoon tiruan, 10 Des 2026)
- [ ] Verifikasi dengan akun Pawoon uji dan catat hasilnya di keputusan-terbuka: interval dan batas request polling serta munculnya baris `payments` (KT-44); tiket tercetak otomatis di printer kasir (KT-50, termasuk meninjau ulang klaim "dapur" di Landing, T-01, T-02); metode bayar kustom tercatat sebagai QRIS di laporan Pawoon (KT-98)
