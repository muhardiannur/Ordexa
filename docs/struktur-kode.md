# Struktur Kode

Letak controller, service, job, middleware, route, dan view untuk implementasi Ordexa di Laravel 12. Struktur mengikuti konvensi Laravel standar, ditambah **pengelompokan per aktor** (Auth, SuperAdmin, Owner, Customer) supaya kode tiga POV tidak tercampur.

Status saat ini (27 Nov 2026): skeleton Laravel 12 ditambah hasil checklist frontend 1.1 s.d. 1.7 (`resources/css/`, `resources/svg/icons/`, 80 file di `resources/views/components/` termasuk `icon.blade.php`, `resources/views/{layouts,errors,auth,owner}/`, `app/Support/{Format,Banners}.php`, `app/Enums/SubscriptionStatus.php`, `resources/views/{emails,vendor/mail}/`, `lang/id/{auth,passwords}.php`, `public/images/logo-*.png`). View P-01 s.d. P-05, P-07, dan T-13 sudah tersambung. Dari backend 1.1 sudah ada: migrasi, model, enum, isolasi tenant, seeder, `config/{midtrans,pawoon,ordexa}.php`, `lang/id/`, penyaring log, `app/Services/Pawoon/{PawoonClient,PawoonException}.php` (dasar; OAuth2, pagination, klasifikasi galat, dan respons tiruan menyusul di 2.2). Dari backend 1.2 s.d. 1.5: middleware `IdentifyTenant`, `EnsureRole`, `EnsureTenantIsActive`; `Auth\{Login,PasswordReset}Controller` beserta FormRequest; `Owner\RegistrationController@landing`; `Mail\PasswordResetMail`; `Support\LoginAccess`; `View\Composers\DashboardComposer`; `routes/{auth,owner,super_admin,customer}.php`; `resources/views/placeholder.blade.php` (sementara untuk `/dashboard` dan `/admin`). Dari backend 1.6 dan 1.7: `Owner\{Registration,Subscription}Controller`, `WebhookController`, `PaymentStatusController`, `Requests\Owner\RegisterRequest`, `Mail\ActivationMail`, `app/Services/{Billing,Midtrans,QrCode/QrisQrRenderer,Report/InvoicePdf}`, command `ordexa:midtrans`, `tests/Fixtures/midtrans/`. Dari backend 2.1 dan 2.2 (5 Des 2026): `Owner\{BusinessProfile,PosConnection}Controller`, `Requests\Owner\{UpdateBusinessProfile,StorePosCredentials,StorePosSettings}Request`, `app/Services/Pawoon/{PawoonAuth,PawoonOutlet,PawoonSalesType,PawoonPaymentMethod,PawoonProduct}Service.php` dan `PawoonFake.php`, `Support\JamOperasional`, command `ordexa:perpanjang-token-pos` (`RefreshPosTokens`), `tests/Fixtures/pawoon/`, serta view `owner/profile` dan `owner/pos/connection`. Dari backend 2.3 s.d. 2.7 (5 Des 2026): `Owner\{Menu,MenuImport,PosMapping,Table,Onboarding}Controller`, middleware `EnsurePosConnected`, `Requests\Owner\{SaveMenu,ImportMenu,SaveMapping,StoreTables,UpdateTable,PrintTables}Request`, `app/Services/Menu/`, `Services/QrCode/TableQrGenerator`, `Support\{KuotaPaket,SetupAwal}`, serta view Sprint 2. Perbaikan animasi (5 Des 2026): `Support\GerakHalaman`. T-16 Akun Saya (7 Des 2026): `Owner\AccountController`, `Requests\Owner\{UpdateAccount,UpdatePassword}Request`, `Requests\Concerns\ChecksCurrentPassword` (cek kata sandi saat ini dengan batas percobaan), `Mail\{AccountEmailChanged,PasswordChanged}Mail`, view `owner/account` dan `emails/{account-email-changed,password-changed}`. Dari frontend 2.1 s.d. 2.7 (5 Des 2026): view `owner/{onboarding,profile}`, `owner/pos/{connection,mapping}`, `owner/menu/{index,form,import-modal}`, `owner/tables/{index,print-qr}` sudah diiris dari Figma beserta 11 komponen `owner/` baru (setup-progress-card, setup-step-card, pos-connection-header, credentials-card, order-recording-card, mapping-row, table-qr-card, table-add-preview, import-product-row, menu-header-actions, menu-empty-state; plan-usage-card dan active-plan-card sudah ada sejak T-13). Dari frontend Sprint 4 (10 Des 2026): view `owner/{dashboard,reports/index}`, `owner/orders/{index,detail,history,_banner,_tab,_tabel}`, `owner/partials/notifikasi-daftar`, `super-admin/{dashboard,tenants/{index,show},plans/{index,_form}}`, komponen `owner/{action-item,action-block}` dan `super-admin/{tenant-row,tenant-attention-item,plan-row}`, ikon `pause`, `power`, `play`, `trending-up`, `trending-down` (juga sudah ditambahkan ke DS/04 Ikon di Figma, 10 Des 2026). File lain di bawah **belum dibuat**.

---

## 1. Root folder

```text
ordexa/
├── AGENTS.md
├── app/
│   ├── Console/Commands/
│   ├── Events/              # PesananLunas (dikirim sekali saat pesanan lunas lewat webhook)
│   ├── Http/
│   │   ├── Controllers/{Auth,SuperAdmin,Owner,Customer}/
│   │   ├── Middleware/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Jobs/
│   ├── Listeners/           # SisipkanLogoEmail (logo email sebagai gambar sisipan), KirimStrukPesanan (antrekan struk saat PesananLunas), KirimPesananKePos (antrekan SendOrderToPos saat PesananLunas)
│   ├── Mail/
│   ├── Models/
│   ├── Notifications/
│   ├── Policies/
│   ├── Providers/
│   ├── Services/{Pawoon,Midtrans,Billing,Menu,Order,QrCode,Report}/
│   ├── Enums/               # enum status (nilai database, label(), color()), lihat data-dan-status 2
│   ├── Logging/             # SaringRahasia: menyamarkan kredensial dan token di semua channel log
│   └── Support/             # Format.php (Rupiah, jam, tanggal; dipakai semua view), Banners.php (urutan dan batas banner dasbor), PemberitahuanHarga.php (nama menu yang harganya berubah, untuk banner T-05 dan T-14), GerakHalaman.php (kapan isi halaman dianimasikan), StatusToko.php (boleh memesan atau C-10), SesiPelanggan.php (meja, keranjang, dan pesanan di sesi per tenant), AksesPesanan.php (hak buka pesanan, KT-102), PelacakPesanan.php (pelacak 3 langkah C-07 dan label B-09), StrukPesanan.php (isi struk untuk C-09, email, dan PDF), FiturPaket.php (fitur paket tenant aktif), MasaLangganan.php (tanggal tenggang, sisa hari, status menurut tanggal), PenandaLangganan.php (penanda sisa masa aktif, masa coba atau paket berbayar, di top bar), NotifikasiOwner.php (kirim notifikasi T-15 ke Owner tenant aktif, cegah pengingat ganda)
├── config/                 # + pawoon.php, midtrans.php
├── database/{factories,migrations,seeders}/
├── docs/
├── resources/{css,js,views}/
├── routes/                 # web, auth, console, super_admin, owner, customer
├── storage/app/            # logo, foto menu, file QR
└── tests/{Feature,Unit}/
```

---

## 2. Peta halaman → rute → controller → view

Rute adalah **usulan**. Format identitas tenant di URL (path atau subdomain) masih **[TBD]**, ditulis `{tenant}`.

| Kode | Halaman | Tipe | Rute | Controller | View | Modul |
| --- | --- | --- | --- | --- | --- | --- |
| P-01 | Landing Page | Halaman penuh | `/` | `Owner\RegistrationController` | `owner/landing` | [landing-registrasi](modul/publik/landing-registrasi.md) |
| P-02 | Registrasi: Akun & Usaha | Halaman (langkah 1/2) | `/daftar` | `Owner\RegistrationController` | `owner/register/account` | [landing-registrasi](modul/publik/landing-registrasi.md) |
| P-03 | Registrasi: Paket & Pembayaran | Halaman (langkah 2/2) + modal QRIS | `/daftar/paket` | `Owner\RegistrationController` | `owner/register/plan` | [landing-registrasi](modul/publik/landing-registrasi.md) |
| P-04 | Login | Halaman penuh | `/masuk` | `Auth\LoginController` | `auth/login` | [login-sandi](modul/publik/login-sandi.md) |
| P-05 | Lupa Kata Sandi | Halaman (2 state) | `/lupa-sandi` | `Auth\PasswordResetController` | `auth/forgot-password` | [login-sandi](modul/publik/login-sandi.md) |
| P-07 | Atur Kata Sandi Baru | Halaman (3 state) | `/reset-sandi/{token}` | `Auth\PasswordResetController` | `auth/reset-password` | [login-sandi](modul/publik/login-sandi.md) |
| P-06 | Setup Awal (Onboarding) | Halaman, berbagi rute dengan T-01 | `/dashboard` | `Owner\OnboardingController` | `owner/onboarding` | [onboarding-profil](modul/owner/onboarding-profil.md) |
| T-01 | Dashboard Owner | Halaman penuh | `/dashboard` | `Owner\DashboardController` | `owner/dashboard` | [ringkasan-laporan](modul/owner/ringkasan-laporan.md) |
| T-02 | Pesanan Masuk | Halaman penuh | `/dashboard/pesanan` | `Owner\OrderController@index` | `owner/orders/index` | [pesanan](modul/owner/pesanan.md) |
| T-03 | Detail Pesanan | Panel samping di atas T-02 | `/dashboard/pesanan/{id}` | `Owner\OrderController@show` | `owner/orders/detail` | [pesanan](modul/owner/pesanan.md) |
| T-04 | Pengaturan POS: Koneksi | Tab 1/2 | `/dashboard/pos` | `Owner\PosConnectionController` | `owner/pos/connection` | [pengaturan-pos](modul/owner/pengaturan-pos.md) |
| T-05 | Manajemen Menu | Halaman + modal Impor + modal Kelola Kategori | `/dashboard/menu`, `/dashboard/menu/kategori` (POST), `/dashboard/menu/kategori/{id}` (PUT, DELETE) | `Owner\MenuController`, `Owner\MenuImportController`, `Owner\MenuCategoryController` | `owner/menu/index`, `owner/menu/import-modal`, `owner/menu/category-modal` | [menu](modul/owner/menu.md) |
| T-06 | Form Item Menu | Drawer di atas T-05 | `/dashboard/menu/baru`, `/dashboard/menu/{id}/ubah`, `/dashboard/menu/produk-pos/{id}` (JSON) | `Owner\MenuController` | `owner/menu/form` | [menu](modul/owner/menu.md) |
| T-07 | Meja & QR | Halaman penuh | `/dashboard/meja` | `Owner\TableController` | `owner/tables/index` | [meja-qr](modul/owner/meja-qr.md) |
| T-08 | Cetak Kode QR | Modal di atas T-07 | tanpa rute sendiri | `Owner\TableController` | `owner/tables/print-qr` | [meja-qr](modul/owner/meja-qr.md) |
| T-09 | Laporan Penjualan | Halaman penuh | `/dashboard/laporan` | `Owner\ReportController` | `owner/reports/index` | [ringkasan-laporan](modul/owner/ringkasan-laporan.md) |
| T-11 | *(tidak dipakai)* | — | — | — | — | Log Sinkronisasi dihapus 10 Nov 2026 |
| T-12 | Profil Usaha | Halaman penuh | `/dashboard/profil` | `Owner\BusinessProfileController` | `owner/profile` | [onboarding-profil](modul/owner/onboarding-profil.md) |
| T-13 | Langganan & Tagihan | Halaman + modal QRIS | `/dashboard/langganan` | `Owner\SubscriptionController` | `owner/subscription` | [langganan](modul/owner/langganan.md) |
| T-14 | Pengaturan POS: Pemetaan Menu | Tab 2/2 | `/dashboard/pos/pemetaan` | `Owner\PosMappingController` | `owner/pos/mapping` | [pengaturan-pos](modul/owner/pengaturan-pos.md) |
| T-15 | Panel Notifikasi | Overlay dari lonceng | tanpa rute sendiri | `Owner\NotificationController` | `components/overlay/notification-panel` | [pesanan](modul/owner/pesanan.md) |
| T-16 | Akun Saya | Halaman penuh + dialog | `/dashboard/akun` (GET, PUT), `/dashboard/akun/sandi` (PUT), `/dashboard/akun/email` (DELETE batal), `/dashboard/akun/email/kirim-ulang` (POST), `/dashboard/akun/email/{pengguna}/{hash}` (GET, signed URL konfirmasi) | `Owner\AccountController` | `owner/account` | [onboarding-profil](modul/owner/onboarding-profil.md) |
| S-01 | Dashboard Platform | Halaman penuh | `/admin` | `SuperAdmin\DashboardController` | `super-admin/dashboard` | [tenant](modul/super-admin/tenant.md) |
| S-02 | Daftar Tenant | Halaman + dialog | `/admin/tenant` | `SuperAdmin\TenantController@index` | `super-admin/tenants/index` | [tenant](modul/super-admin/tenant.md) |
| S-03 | Detail Tenant | Halaman penuh | `/admin/tenant/{id}` | `SuperAdmin\TenantController@show` | `super-admin/tenants/show` | [tenant](modul/super-admin/tenant.md) |
| S-04 | Paket Langganan | Halaman + drawer | `/admin/paket` | `SuperAdmin\SubscriptionPlanController` | `super-admin/plans/index` | [paket](modul/super-admin/paket.md) |
| C-01 | Menu | Halaman penuh (target QR) | `/{tenant}/meja/{kode_meja}` | `Customer\MenuController` | `customer/menu` | [pemesanan](modul/customer/pemesanan.md) |
| C-02 | Detail Item Menu | Bottom sheet di atas C-01 | tanpa rute sendiri | `Customer\MenuController` | komponen di `customer/menu` | [pemesanan](modul/customer/pemesanan.md) |
| C-03 | Keranjang | Halaman penuh | `/{tenant}/keranjang` | `Customer\CartController` | `customer/cart` | [pemesanan](modul/customer/pemesanan.md) |
| C-04 | Checkout | Halaman penuh | `/{tenant}/checkout` | `Customer\CheckoutController` | `customer/checkout` | [pemesanan](modul/customer/pemesanan.md) |
| C-05 | Pembayaran QRIS | Halaman penuh | `/{tenant}/bayar/{kode_pesanan}/qris` | `Customer\PaymentController` | `customer/payment/qris` | [pembayaran](modul/customer/pembayaran.md) |
| C-06 | Instruksi Bayar di Kasir | Halaman penuh | `/{tenant}/bayar/{kode_pesanan}/kasir` | `Customer\PaymentController` | `customer/payment/cash` | [pembayaran](modul/customer/pembayaran.md) |
| C-07 | Status Pesanan | Halaman penuh | `/{tenant}/pesanan/{kode_pesanan}` | `Customer\OrderStatusController` | `customer/order-status` | [pemesanan](modul/customer/pemesanan.md) |
| C-08 | Pembayaran Gagal / Kedaluwarsa | Halaman (state dari pembayaran) | `/{tenant}/bayar/{kode_pesanan}/gagal` | `Customer\PaymentController` | `customer/payment/failed` | [pembayaran](modul/customer/pembayaran.md) |
| C-09 | Struk Digital & Detail Transaksi | Halaman (2 state) | `/{tenant}/riwayat/{kode_pesanan}` | `Customer\ReceiptController` | `customer/receipt` | [pemesanan](modul/customer/pemesanan.md) |
| C-10 | Halaman Error | Respons error dari C-01 (3 varian) | — | `Customer\MenuController` | `customer/error` | [pemesanan](modul/customer/pemesanan.md) |
| C-11 | Riwayat Transaksi | Halaman penuh | `/{tenant}/riwayat` | `Customer\TransactionHistoryController` | `customer/history/index` | [pemesanan](modul/customer/pemesanan.md) |
| C-12 | Akses Riwayat lewat Email | Halaman (3 state) | `/{tenant}/riwayat/akses` | `Customer\TransactionHistoryController` | `customer/history/access` | [pemesanan](modul/customer/pemesanan.md) |
| C-13 | Tampilan Desktop Customer | Varian tampilan C-01 | sama dengan C-01 | — | layout `customer` | [pemesanan](modul/customer/pemesanan.md) |

Catatan rute:
- **P-06 dan T-01 berbagi `/dashboard`.** Selama lima langkah setup belum selesai tampil P-06; setelah selesai tampil T-01.
- **Konflik rute:** `/{tenant}/riwayat/akses` (C-12) dan `/{tenant}/riwayat/{kode_pesanan}` (C-09) bisa bentrok. Daftarkan rute `akses` **sebelum** rute berparameter, atau batasi `{kode_pesanan}` dengan `where('kode_pesanan', 'ODX-[0-9]+')`.
- Webhook Midtrans butuh rute tanpa CSRF dan tanpa auth (misalnya `POST /webhook/midtrans`). Nama rute final **[TBD]**.

---

## 3. Navigasi (sitemap)

### 3.1 Login dan akun (bersama)

```text
/masuk (P-04)
├── /lupa-sandi (P-05)
│   └── email → /reset-sandi/{token} (P-07) → kembali ke P-04
├── Owner       → /dashboard (P-06 atau T-01)
└── Super Admin → /admin (S-01)
```

### 3.2 Super Admin

```text
Sidebar: Ringkasan Penggunaan (S-01) · Tenant (S-02 → S-03, dialog Tangguhkan/Nonaktifkan) · Paket Langganan (S-04, drawer)
Top bar: info akun (nama & avatar, tanpa dropdown, tanpa lonceng)
Sidebar bawah: tombol Keluar
```

### 3.3 Owner

```text
Sebelum login: / (P-01) → /daftar (P-02) → /daftar/paket (P-03, modal QRIS) → /dashboard (P-06)

Sidebar: Ringkasan (T-01 atau P-06) · Pesanan (T-02 → panel T-03)
         · Menu (T-05 → drawer T-06, modal Impor) · Meja & QR (T-07 → modal T-08)
         · Laporan (T-09) · Pengaturan POS Kasir (tab T-04 | T-14)
         · Profil Usaha (T-12) · Langganan (T-13, modal QRIS)
Top bar: lonceng → T-15 (ke T-02, T-13, T-14); info akun (nama & avatar, tanpa dropdown)
Sidebar bawah: Akun Saya (T-16) · garis · tombol Keluar
```

### 3.4 Customer

```text
QR meja → /{tenant}/meja/{kode_meja}
├── C-01 Menu
│   ├── C-02 Detail Item (bottom sheet)
│   ├── C-03 Keranjang → C-04 Checkout
│   │       ├── C-05 QRIS ──► C-07 (atau C-08 bila gagal)
│   │       └── C-06 Kasir ──► C-07
│   └── ikon riwayat → C-11 (atau C-12 bila sesi tidak ada) → C-09
├── C-07 Status ──► C-09 Struk, C-01 (Tambah Pesanan)
└── C-10 Error (QR tidak dikenali / tenant tutup / tenant nonaktif)
```

---

## 4. `app/Http/Controllers/`

```text
app/Http/Controllers/
├── Auth/                                # dipakai bersama Owner & Super Admin
│   ├── LoginController.php              # P-04
│   └── PasswordResetController.php      # P-05, P-07; satu controller untuk kedua peran
├── SuperAdmin/
│   ├── DashboardController.php          # S-01
│   ├── TenantController.php             # S-02, S-03
│   └── SubscriptionPlanController.php   # S-04
├── Owner/
│   ├── RegistrationController.php       # P-01, P-02, P-03
│   ├── OnboardingController.php         # P-06
│   ├── DashboardController.php          # T-01
│   ├── OrderController.php              # T-02, T-03 (baca + kirim ulang ke POS saja)
│   ├── MenuController.php               # T-05, T-06
│   ├── MenuImportController.php         # modal Impor Menu dari Pawoon (MNU-7)
│   ├── MenuCategoryController.php       # modal Kelola Kategori T-05 (tambah, ubah nama, hapus)
│   ├── TableController.php              # T-07, T-08
│   ├── ReportController.php             # T-09
│   ├── PosConnectionController.php      # T-04
│   ├── PosMappingController.php         # T-14
│   ├── BusinessProfileController.php    # T-12
│   ├── SubscriptionController.php       # T-13
│   ├── NotificationController.php       # T-15
│   └── AccountController.php            # T-16 (nama, email masuk, kata sandi Owner)
└── Customer/                            # tanpa akun
    ├── CustomerController.php           # dasar: tenant, sesi, dan alamat menu meja
    ├── MenuController.php               # C-01, C-02, C-10 (hanya menu terpetakan, MNU-6)
    ├── CartController.php               # C-03
    ├── CheckoutController.php           # C-04
    ├── PaymentController.php            # C-05, C-06, C-08 (QRIS dan Bayar di Kasir)
    ├── OrderStatusController.php        # C-07
    ├── ReceiptController.php            # C-09
    └── TransactionHistoryController.php # C-11, C-12
```

- Satu controller boleh menangani beberapa kode halaman bila alurnya menyatu (`OrderController` untuk T-02 dan T-03).
- Nama folder dan controller mengikuti kelompok kebutuhan PRD supaya mudah ditelusuri ke ID (POS-x, MNU-x).
- `Owner\SubscriptionController` dan `Customer\PaymentController` **sengaja terpisah** walau sama-sama memanggil `app/Services/Midtrans/`: yang pertama untuk QRIS langganan (AKN-4), yang kedua untuk QRIS dan tunai pesanan (PAY-1, PAY-2). `RegistrationController` (P-03) memakai jalur pembayaran langganan yang sama.
- `app/Http/Controllers/WebhookController.php` tipis, hanya meneruskan ke `MidtransWebhookHandler` (`POST /webhook/midtrans`, nama rute `webhook.midtrans`, tanpa auth dan CSRF) **[Usulan]**.
- `app/Http/Controllers/PaymentStatusController.php`: status pembayaran langganan untuk modal QRIS (`GET /pembayaran/{payment}/status`), dipakai P-03 dan T-13, hanya untuk pemiliknya.
- Data yang dikirim controller Customer ke view (kontrak untuk frontend; tenant selalu `$tenant`):
  - `customer/menu`: `meja`, `kategori` (nama kategori → daftar `id_menu, nama_menu, deskripsi, harga, foto_url, tersedia, grup[id_grup, nama_grup, wajib, min, maks, opsi[id_opsi, nama_opsi, tambahan_harga]]`), `keranjang` (`jumlah_item, total`), `pesananAktif` (`kode, lalu, label, url` atau null), `urlRiwayat`, `logoUrl`, `bukaHingga`; tiap menu juga `di_keranjang` dan `kunci_baris` (terisi bila menu itu hanya satu baris di keranjang).
  - `customer/cart`: `items` (`kunci, nama_menu, foto, jumlah, catatan, opsi, harga_satuan, subtotal, galat`), `ringkasan`, `urlMenu`, `namaMeja`. `customer/checkout`: `items`, `ringkasan`, `email`, `namaMeja`. Ubah dan hapus dengan `dari=menu` kembali ke C-01.
  - `customer/payment/qris`: `order`, `payment` (`total, referensi, sisa_detik, qr_svg, qr_url, status_url, unduh_url`). `status_url` membalas `{status, tujuan}`; bila `tujuan` terisi, pindah ke sana. `cash`: `order`. `failed`: `order`, `jenis` (`gagal` atau `kedaluwarsa`). Ketiganya juga menerima `urlMenu`.
  - `customer/error`: `jenis` (`qr`, `tutup`, `nonaktif`), untuk `tutup` juga `namaUsaha` dan `bukaLagi`.
  - Isian: tambah ke keranjang `id_menu, opsi[], jumlah, catatan`; ubah baris `jumlah, catatan`; checkout `email, metode (qris|tunai), catatan`. Galat: `keranjang`, `baris.{kunci}`, `bayar`.
  - `customer/order-status`: `order`, `pelacak` (`judul, langkah_aktif 0-4 atau null, langkah[label, waktu], metode, status_bayar, tercatat_di_pos, lunas, diterima_kasir, selesai`), `jumlahItem`, `statusUrl`, `urlBayar`, `urlStruk`, `urlMenu`, `urlRiwayat`. `statusUrl` membalas data yang sama ditambah `jam` per langkah; berhenti memeriksa bila `selesai`. Jeda tampil 5 detik sebelum langkah 3 dikerjakan di controller (waktu pertama tampil disimpan di sesi); halaman hanya memuat ulang saat langkah berubah. `customer/receipt` dengan `?dari=email` tanpa akses diarahkan ke C-12. Email struk menerima `struk` dan `url`.
  - `customer/receipt`: `order`, `struk` (`nama_usaha, alamat, kode_pesanan, meja, waktu, metode, lunas, status_bayar, items[jumlah, nama_menu, opsi, catatan, subtotal], total, catatan`), `statusStruk`, `urlRiwayat`.
  - `customer/history/index`: `transaksi` (`kode_pesanan, waktu, total, metode, status lunas|dibatalkan, url`), `email` (null bila belum lewat tautan), `filter` (`status, periode hari_ini|7|30, dari, sampai`), `urlMenu`, `urlAkses`. `history/access`: `state` (`awal|terkirim|kedaluwarsa`), `email`, `jeda` (detik), `urlMenu`.
- Data pesanan Owner (`Owner\OrderController`): baris = `id_pesanan, kode_pesanan, waktu, meja, jumlah_item, ringkasan_item, total, metode, lunas, status, sinkron, gagal`, di T-02 ditambah `baru`; T-02 juga `tab, tabs, filter (q, meja, pos, dari, sampai), daftarMeja`. Penanda baru memakai patokan saat T-02 dibuka tanpa query, jadi tautan ke T-02 dari menu jangan membawa query.

---

## 5. `app/Http/Middleware/`

```text
app/Http/Middleware/
├── IdentifyTenant.php            # alias tenant: resolve tenant dari sesi Owner atau {tenant} di URL Customer
├── EnsureTenantIsActive.php      # tolak / arahkan bila tenant Ditangguhkan atau Nonaktif
├── EnsureSubscriptionActive.php  # alias subscription.active
├── EnsurePlanFeature.php         # alias fitur:<nama>: 404 bila fitur tidak ada di paket tenant (KT-10)
├── EnsurePosConnected.php        # alias pos.connected: tolak impor menu bila POS belum terhubung
├── EnsureRole.php                # alias role:super-admin / role:owner
└── PertahankanPesanSekali.php    # grup web: fetch JSON di latar tidak menghabiskan toast, banner, dan galat
```

- Isolasi tenant tidak hanya dari middleware: model memakai global scope `BelongsToTenant` ([data-dan-status.md](data-dan-status.md) 1.1). Middleware adalah lapisan tambahan di level request.
- `EnsurePlanFeature` (`fitur:laporan_penjualan`, `fitur:ekspor`) membaca `batas_fitur` paket langganan terkini lewat `Support\FiturPaket`.
- `EnsureSubscriptionActive` membaca `langganan.status`: `aktif` dan `masa_tenggang` lolos (saat tenggang, dasbor menampilkan pengingat di Perlu tindakan T-01 dan notifikasi); `berakhir` mengalihkan semua rute selain `/dashboard/langganan` ke T-13.
- Untuk sisi Customer, `EnsureTenantIsActive` + cek langganan menghasilkan C-10 varian tenant nonaktif; cek jam operasional menghasilkan varian tenant tutup.

---

## 6. `app/Services/`

```text
app/Services/
├── Pawoon/
│   ├── PawoonException.php            # pesan galat bebas rahasia + status HTTP
│   ├── PawoonClient.php               # HTTP client dasar + OAuth2 client_credentials + klasifikasi galat (kredensial / bisa diulang / lainnya)
│   ├── PawoonFake.php                 # respons tiruan dari tests/Fixtures/pawoon/ (PAWOON_FAKE=true; ditolak di production)
│   ├── PawoonAuthService.php          # ambil access token (expires_in ±1 tahun), simpan terenkripsi di integrasi_pos, perpanjang otomatis
│   ├── PawoonOutletService.php        # GET /outlets
│   ├── PawoonSalesTypeService.php     # GET /company-sales-types
│   ├── PawoonPaymentMethodService.php # GET /company-payment-methods
│   ├── PawoonProductService.php       # cache produk: GET /products, /products/{id}/variants, /products/categories (impor menu dan pemetaan); baca Opsi Tambahan (modifier-groups)
│   ├── PawoonOrderService.php         # POST /orders (Submit Order)
│   └── PawoonTransactionService.php   # GET /transactions untuk polling status (POS-12)
├── Auth/
│   └── KodeVerifikasiEmail.php        # P-02: kode 6 angka verifikasi email (hash di cache, batas salah dan kirim)
├── Billing/
│   └── SubscriptionBilling.php        # P-03 dan T-13: buat percobaan bayar, data modal QRIS, aktivasi setelah lunas
├── Midtrans/
│   ├── MidtransException.php          # galat bebas kredensial + status_code
│   ├── MidtransFake.php               # respons tiruan dari tests/Fixtures/midtrans/ (MIDTRANS_FAKE=true dan test)
│   ├── MidtransSignature.php          # signature_key notifikasi
│   ├── MidtransClient.php             # Laravel Http client (tanpa SDK); charge QRIS (custom_expiry) dan cek status; Customer dan langganan
│   ├── QrisTagihan.php                # satu tagihan QRIS: order ID LGN/PSN, kedaluwarsa, simpan QR di cache
│   └── MidtransWebhookHandler.php     # satu handler; signature, cek ulang status, cocokkan gross_amount, idempoten; bedakan lewat awalan order ID
├── Order/                             # pesanan Customer
│   ├── DaftarMenu.php                 # menu yang dilihat Customer dan aturan pilihannya, harga dari database
│   ├── Keranjang.php                  # C-02, C-03: keranjang di sesi
│   ├── PembuatPesanan.php             # C-04: periksa ulang lalu buat pesanan
│   ├── BatasTunai.php                 # C-04, C-05, C-08: batas pesanan tunai belum dibayar (KT-124)
│   └── PenandaHalaman.php             # sidik isi C-01, C-03, C-04 untuk muat ulang otomatis (KT-126)
│   └── PembayaranPesanan.php          # C-05, C-06, C-08: QRIS, tunai, batal, lunas, batal otomatis; dari POS: konfirmasi tunai, dihapus kasir, selesai
├── Menu/
│   ├── MenuImporter.php               # MNU-7: buat menu dari produk Pawoon terpilih, langsung petakan, cek kuota, satu transaksi DB
│   ├── PelengkapMenu.php              # isi deskripsi, foto, dan grup opsi Pawoon ke menu yang masih kosong (impor dan Perbarui Produk)
│   ├── PemetaanMenu.php               # satu-satunya penulis pemetaan dari form (T-06, T-14), aturan 1:1
│   ├── VarianMenu.php                 # menjaga grup Varian menu sesuai varian produk induk pasangannya
│   ├── HargaMenu.php                  # menyamakan harga menu terpetakan dengan Pawoon
│   ├── PratinjauMenu.php              # data produk Pawoon yang tampil di T-06 saat produknya dipilih
│   ├── KategoriMenu.php               # daftar kategori menu tenant: tambah, ubah nama (gabung), hapus (T-05 Kelola Kategori)
│   └── PencocokMenu.php               # Cocokkan Otomatis T-14: usulan dari kemiripan nama
├── QrCode/
│   ├── TableQrGenerator.php           # kode, alamat, SVG, PNG, dan PDF cetak QR meja (MJA-2, MJA-3)
│   └── QrisQrRenderer.php             # qr_string Midtrans → SVG untuk x-data.qr-code (Jenis QRIS)
└── Report/
    ├── InvoicePdf.php                 # bukti pembayaran langganan T-13 (PDF sederhana, KT-92)
    ├── ReceiptPdf.php                 # lampiran PDF struk digital di email Customer (KT-96)
    ├── SalesReport.php                # hitungan penjualan T-09 dan T-01: hanya pesanan lunas, periode harian/mingguan/bulanan, menu terlaris, kategori
    └── SalesReportExporter.php        # ekspor CSV/Excel (LAP-4), hanya T-09; Excel ditulis langsung dengan ZipArchive tanpa pustaka tambahan
```

Dipisah per penyedia supaya fase lanjutan (POS lain, metode bayar tambahan) cukup menambah folder atau service baru tanpa membongkar Pawoon atau jalur QRIS yang sudah berjalan.

---

## 7. `app/Models/`

```text
app/Models/
├── Concerns/             # BelongsToTenant, BelongsToTenantThrough
├── Scopes/TenantScope.php
├── MenuOptionGroup.php
├── Tenant.php
├── User.php              # Super Admin & Owner (kolom peran)
├── SubscriptionPlan.php
├── Subscription.php      # status aktif | masa_tenggang | berakhir
├── Menu.php
├── MenuCategory.php      # daftar kategori menu per tenant
├── MenuOption.php
├── Table.php             # "meja"
├── Order.php             # "pesanan"
├── OrderItem.php
├── Payment.php           # metode qris | tunai; jenis_pembayaran pesanan | langganan
├── PosIntegration.php    # cast encrypted untuk kredensial
├── PosProduct.php        # cache produk Pawoon per tenant
├── MenuPosMapping.php
└── SyncLog.php           # log_sinkronisasi (POS-8), tanpa controller atau halaman
```

Field dan status: [data-dan-status.md](data-dan-status.md).

---

## 8. `app/Jobs/`, `app/Notifications/`, `app/Console/Commands/`

```text
app/Jobs/
├── Middleware/UseTenant.php    # memasang tenant aktif selama job (Job menyimpan id_tenant)
├── SendOrderToPos.php          # POS-6, POS-7; retry berjeda bertahap sampai batas waktu (POS-9); idempoten (POS-10). `antrekan()` menandai Mengirim lalu dispatch; `sekali` untuk kirim ulang manual
├── ResendDigitalReceipt.php    # PAY-6, PAY-7: kirim struk pertama, ulangan otomatis, dan permintaan dari C-09
├── SyncOrderStatusFromPos.php  # POS-12: per tenant, di-dispatch PollPosTransactions; GET /transactions (konfirmasi tunai, dihapus kasir, selesai)
├── LengkapiFotoMenu.php        # MNU-7: foto menu yang tidak selesai diunduh dalam permintaan impor atau Perbarui Produk
└── SyncProductStockFromPos.php # KT-117 dan KT-126: per tenant; GET /products lalu salin stok dan harga ke pos_products, menu terpetakan ikut harga baru (varian dan opsi tambahan tiap 1 menit); dipicu PollProductStock dan sesudah pesanan terkirim atau tunai dikonfirmasi

app/Notifications/
├── NewOrderNotification.php              # T-15 "Pesanan baru"
├── OrderSyncFailedNotification.php       # T-15 "Gagal terkirim ke POS"
├── OrderRejectedNotification.php         # T-15 pesanan lunas dibatalkan kasir, perlu refund manual (KT-46)
├── SubscriptionReminderNotification.php  # T-15 + email: pengingat jatuh tempo & masuk Masa Tenggang (AKN-6)
└── MenuUnmappedNotification.php          # T-15 "Menu belum punya produk POS" [Usulan: tidak ada di dokumen asal]

app/Console/Commands/
├── UjiEmail.php                 # ordexa:uji-email, memeriksa pengaturan MAIL_*
├── UjiMidtrans.php              # ordexa:midtrans, alat uji sandbox (status, alamat QR, pengganti notifikasi; --tunggu menunggu dibayar di simulator lalu memprosesnya); ditolak di production
├── CancelExpiredOrders.php      # ordexa:batalkan-pesanan, tiap menit; pesanan QRIS yang lewat batas menjadi Dibatalkan
├── CheckSubscriptionStatus.php  # ordexa:periksa-langganan, harian 01:00; transisi aktif → masa_tenggang → berakhir, memicu SubscriptionReminderNotification (satu kali per langganan dan tahap)
├── NotifyUnmappedMenus.php      # ordexa:ingatkan-menu-belum-terhubung, harian 09:00; MenuUnmappedNotification bila ada menu tanpa produk POS
├── PollProductStock.php         # ordexa:baca-stok-pos, terjadwal tiap 15 detik (KT-117); dispatch SyncProductStockFromPos per tenant terhubung yang punya menu terpetakan
├── PollPosTransactions.php      # ordexa:baca-transaksi-pos, terjadwal tiap 5 detik; dispatch SyncOrderStatusFromPos per tenant terhubung sesuai interval adaptif; menandai pengiriman POS yang terhenti Gagal
└── RefreshPosTokens.php         # harian; perpanjang token Pawoon yang mendekati kedaluwarsa; gagal → status koneksi Gagal
```

- **Job** untuk apa pun yang harus bisa diulang otomatis, supaya gagal kirim tidak memblokir respons ke Customer.
- **Notification** untuk mengisi T-15 (dan email bila perlu).
- **Command terjadwal** untuk evaluasi berkala yang bukan retry.
- Interval `PollPosTransactions`: jadwal tiap 5 detik, lalu per tenant `config('pawoon.poll_interval_aktif')` (5 detik, ada pesanan tunai menunggu bayar) atau `config('pawoon.poll_interval_diterima')` (5 detik, hanya menunggu konfirmasi kasir), KT-44. Butuh `schedule:work` atau cron `schedule:run` tiap menit.
- Job dan Command yang terikat tenant memasang konteks tenant sendiri karena tidak ada sesi; aturannya di [data-dan-status.md](data-dan-status.md) 1.1.
- Mailable (`app/Mail/`) untuk email kode verifikasi (dikirim langsung), aktivasi, reset kata sandi, konfirmasi email baru serta pemberitahuan ganti email dan ganti kata sandi (T-16), struk digital (juga kirim ulang), tautan akses riwayat, dan pengingat langganan; templatenya di `resources/views/emails/` memakai Markdown Mail dengan tema tunggal (10.2 aturan 12).

---

## 9. `routes/`

```text
routes/
├── web.php          # require file di bawah + rute publik (P-01, P-02, P-03)
├── auth.php         # P-04, P-05, P-07
├── console.php      # jadwal: ordexa:periksa-langganan (01:00), ordexa:ingatkan-menu-belum-terhubung (09:00), polling POS, dan lainnya
├── super_admin.php  # S-01..S-04, prefix /admin, middleware ['auth','role:super-admin']
├── owner.php        # P-06, T-01..T-16, prefix /dashboard, middleware ['auth','role:owner']
└── customer.php     # C-01..C-13, prefix /{tenant}, middleware ['tenant']; GET /{tenant} tanpa meja → C-10 QR tidak dikenali (KT-100)
```

`/{tenant}` tanpa meja sengaja **tidak** didaftarkan sebagai rute, karena akan menelan alamat lain. C-10-nya ditampilkan dari penanganan 404 di `bootstrap/app.php`, hanya bila slug itu milik tenant.

Dokumen asal menaruh P-02 dan P-03 di `owner.php` dengan middleware `auth`, padahal calon tenant belum login. Lihat [keputusan-terbuka.md](keputusan-terbuka.md).

**Middleware** (alias di `bootstrap/app.php`): `role:owner|super-admin`, `tenant.active`, `tenant` (`IdentifyTenant`, diurutkan sebelum route model binding). `web.php` memuat `customer.php` paling akhir.

**Umpan balik aksi** (semua controller): hasil aksi lewat `->with('toast', ['variant' => 'success|error|warning|info', 'message' => '…'])`, satu per permintaan, teks dari tabel state modul; galat isian lewat FormRequest (`$errors`), bukan toast; banner dihitung dari data saat halaman dirender (`banners`, 10.5).

Contoh `routes/owner.php`:

```php
Route::prefix('dashboard')->middleware(['auth', 'role:owner'])->group(function () {
    // langganan tetap bisa dibuka saat status berakhir
    Route::prefix('langganan')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index']);         // T-13
        Route::post('/bayar/qris', [SubscriptionController::class, 'payWithQris']);
    });

    // rute lain dibatasi saat langganan berakhir
    Route::middleware(['subscription.active'])->group(function () {
        Route::get('/', [DashboardController::class, 'index']);                       // T-01 / P-06
        Route::get('/pesanan', [OrderController::class, 'index']);                    // T-02
        Route::post('/pesanan/{id}/kirim-ulang', [OrderController::class, 'resend']); // PSN-3, POS-9
        Route::prefix('pos')->group(function () {
            Route::get('/', [PosConnectionController::class, 'index']);      // T-04
            Route::get('/pemetaan', [PosMappingController::class, 'index']); // T-14
        });
        Route::prefix('menu/impor')->middleware(['pos.connected'])->group(function () {
            Route::get('/produk', [MenuImportController::class, 'products']); // daftar produk Pawoon
            Route::post('/', [MenuImportController::class, 'store']);         // MNU-7
        });
        // ...
    });
});
```

Catatan: `/pesanan/riwayat` harus didaftarkan **sebelum** `/pesanan/{id}`.

---

## 10. `resources/`

View dan komponen (10, 10.1), fondasi CSS (10.2), ikon (10.3).

Mirror folder controller. Setiap file Blade diberi komentar kode halaman.

```text
resources/views/
├── layouts/
│   ├── base.blade.php         # kerangka HTML bersama + toast; tidak di-extend langsung oleh halaman
│   ├── public.blade.php       # P-01 landing (navbar publik + footer)
│   ├── auth.blade.php         # authVariant split (P-02, P-03) atau centered (P-04, P-05, P-07, error) (KT-76)
│   ├── dashboard.blade.php    # shell Owner dan Super Admin (sidebar + top bar sesuai peran), termasuk P-06
│   └── customer.blade.php     # shell mobile Customer (frame 480px)
├── components/                # 116 komponen dalam subfolder per section Figma, rincian di 10.1
├── emails/                    # template email (Markdown Mail + tema tunggal, 10.2 aturan 12): registration-code, activation, password-reset, new-email-verification, account-email-changed, password-changed (T-16), receipt, history-access, subscription-reminder
├── errors/                    # 404, 403, 419, 429, 500 + page.blade.php (kerangka): layout auth centered + empty-state
├── auth/
│   ├── login.blade.php            # P-04
│   ├── forgot-password.blade.php  # P-05
│   └── reset-password.blade.php   # P-07
├── super-admin/
│   ├── dashboard.blade.php        # S-01
│   ├── tenants/{index,show}.blade.php   # S-02, S-03
│   └── plans/index.blade.php      # S-04
├── owner/
│   ├── landing.blade.php          # P-01
│   ├── register/{account,plan}.blade.php  # P-02, P-03
│   ├── onboarding.blade.php       # P-06
│   ├── dashboard.blade.php        # T-01
│   ├── orders/{index,detail}.blade.php  # T-02, T-03 (partial _banner, _tab, _tabel)
│   ├── menu/{index,form,import-modal,category-modal}.blade.php # T-05, T-06, modal impor, modal Kelola Kategori
│   ├── tables/{index,print-qr}.blade.php        # T-07, T-08
│   ├── reports/index.blade.php    # T-09
│   ├── pos/{connection,mapping}.blade.php       # T-04, T-14
│   ├── profile.blade.php          # T-12
│   ├── subscription.blade.php     # T-13
│   └── account.blade.php          # T-16
└── customer/
    ├── menu.blade.php             # C-01 (+ C-02 bottom sheet)
    ├── cart.blade.php             # C-03
    ├── checkout.blade.php         # C-04
    ├── payment/{qris,cash,failed}.blade.php     # C-05, C-06, C-08
    ├── order-status.blade.php     # C-07
    ├── receipt.blade.php          # C-09
    ├── error.blade.php            # C-10
    └── history/{index,access}.blade.php         # C-11, C-12
```

Layout diputuskan 23 Nov 2026 (I-03): `public`, `auth`, `dashboard`, `customer` (halaman memakai `@extends`; cara mengisinya di 10.5). Owner dan Super Admin berbagi `dashboard` karena Sidebar dan Top Bar di Figma hanya berbeda lewat varian `Peran`; perbedaan menu diatur prop `role`.

SVG ikon Lucide (64 buah) disimpan di `resources/svg/icons/` (lihat 10.3).

**JavaScript:** `resources/js/app.js` memuat Alpine.js (npm, dibundel Vite, tanpa CDN) untuk modal, dropdown, tab, bottom sheet, toast otomatis hilang, hitung mundur, dan salin tautan. Polling status memakai `fetch`. Tanpa framework SPA. Perilaku interaktif ditulis di komponen Blade lewat atribut Alpine (`x-data`, `x-show`), tidak di file JS per halaman. Diputuskan 24 Nov 2026.

**Halaman error** (404, 403, 419, 429, 500) di `resources/views/errors/`: layout auth/publik + `empty-state`, tanpa komponen baru. Tidak digambar di Figma, jadi teksnya singkat dan buatan sendiri. Diputuskan 24 Nov 2026.

### 10.1 `resources/views/components/`

Diputuskan 23 Nov 2026. Daftar ini dicocokkan dengan **118 set komponen + 64 ikon** di page Design System Figma (DS/04 s.d. DS/14) dan spesifikasi [design.md](design.md) bagian 8. Visual tiap komponen tetap mengikuti design.md; bagian ini hanya mengatur **letak file, nama tag, dan padanan Figma**.

**Struktur folder**

```text
resources/views/components/
├── icon.blade.php      # DS/04, 64 ikon (SVG di resources/svg/icons/)
├── action/        4    # DS/05  <x-action.button>
├── form/         13    # DS/06  <x-form.input>
├── feedback/     10    # DS/07  <x-feedback.badge>
├── navigation/   13    # DS/08  <x-navigation.tabs>, <x-navigation.tabs.item>
├── data/         14    # DS/09  <x-data.table>, <x-data.table.row>
├── overlay/       6    # DS/10  <x-overlay.modal>
├── shared/        4    # pola lintas aktor (Panel QRIS, Hasil Pembayaran, modal QRIS, Opsi Paket)
├── customer/     18    # DS/11
├── owner/        17    # DS/12
├── super-admin/   3    # DS/13
└── public/       14    # DS/14
```

Angka = jumlah file di folder itu. Isi tiap folder ada di tabel "Daftar komponen" di bawah.

**Aturan penataan**

1. **Satu subfolder per section Figma.** DS/05 `action/`, DS/06 `form/`, DS/07 `feedback/`, DS/08 `navigation/`, DS/09 `data/`, DS/10 `overlay/`, DS/11 `customer/`, DS/12 `owner/`, DS/13 `super-admin/`, DS/14 `public/`. Dari nama komponen Figma langsung ketemu folder kodenya, dan sebaliknya.
2. **Pola yang dipakai lebih dari satu aktor masuk `shared/`**, bukan ke folder aktor (Panel QRIS, Hasil Pembayaran, modal QRIS langganan, Opsi Paket).
3. **Satu-satunya file di akar adalah `icon.blade.php`** (DS/04), karena dipakai hampir di semua komponen lain.
4. **Komponen induk-anak memakai folder + `index.blade.php`**: `data/table/index.blade.php` dipanggil `<x-data.table>`, anaknya `<x-data.table.row>`. Dipakai untuk table, tabs, segmented, dropdown, order-tracker.
5. **Bagian yang tidak pernah dipakai sendiri tidak dibuat file terpisah**: Batang Grafik ada di dalam `bar-chart`; Tombol Halaman dan Navigasi Halaman ada di dalam `pagination`; Count Pill di tab memakai `feedback/count-pill`.
6. **Nama file bahasa Inggris, kebab-case** (konvensi Laravel); nama Figma dicatat di tabel.
7. **Semua komponen anonymous** (tanpa class di `app/View/Components/`). Komponen tidak memanggil service atau query: QR dibuat di `app/Services/QrCode/` lalu dikirim sebagai prop `svg`; pemetaan status → warna badge ada di enum status (metode `label()` dan `color()`), bukan di Blade.
8. **Pola satu halaman yang tidak ada di Figma sebagai komponen** (misalnya option sheet C-02, form kredensial T-04, panel detail T-03, modal impor menu) tetap di file view halamannya, disusun dari komponen di bawah.
9. **Ikon:** 69 SVG Lucide disimpan di `resources/svg/icons/<nama-lucide>.svg` (nama sama dengan `Ikon/<nama>` di Figma), dirender `<x-icon name="plus" />`. Tanpa paket tambahan.

**Pemetaan properti varian Figma → prop Blade**

| Figma | Prop | Catatan |
|---|---|---|
| `Jenis` | `variant` | Mis. `primary`, `secondary`, `ghost`, `danger`, `danger-outline`, `success` |
| `Ukuran` | `size` | Nilai px dari Figma (`40`, `52`, `44`, `28`, `440`, ...) |
| `Warna` | `color` | `neutral`, `neutral-dashed` (Badge), `primary`, `info`, `success`, `warning`, `error` |
| `Platform` | `platform` | `dashboard` / `customer` |
| `Terpilih` / `Nilai` | `selected` / `checked` | |
| `Aktif` | `active` | |
| `Status` | `status` | Nilai dari [data-dan-status.md](data-dan-status.md) |
| `Letak` | `placement` | `page` / `card` |
| `Isi` | tidak jadi prop | Diturunkan dari nilai/slot (kosong vs terisi) |
| `State` | tidak jadi prop | Hover/Focus/Pressed lewat CSS; `disabled`, `loading`, dan `error` (dari `$errors`) sebagai prop/atribut |

**Daftar komponen (116 file)**

| File (di `components/`) | Tag | Figma | Catatan |
|---|---|---|---|
| `icon.blade.php` | `<x-icon>` | DS/04 `Ikon/*` (64) | Prop `name`, `size` (16/20/24) |
| **`action/` (DS/05)** | | | |
| `action/button.blade.php` | `<x-action.button>` | Tombol, Tombol Besar, Tombol Kecil | `size` 40 / 52 / 44 / 28; `variant`; `loading` (spinner, `aria-busy`); `href` menjadi `<a>` |
| `action/icon-button.blade.php` | `<x-action.icon-button>` | Tombol Ikon | 32 / 40; varian ubah dan hapus; `label` wajib (aria-label) |
| `action/link.blade.php` | `<x-action.link>` | Tautan | Hover bergaris bawah |
| `action/button-group.blade.php` | `<x-action.button-group>` | Grup Tombol | Dasbor rata kanan; Customer berdampingan penuh lebar |
| **`form/` (DS/06)** | | | |
| `form/field.blade.php` | `<x-form.field>` | bagian dari Input | Label, tag "(opsional)" / "Wajib · pilih 1", helper, pesan error; dipakai semua kontrol form |
| `form/input.blade.php` | `<x-form.input>` | Input | 44 / 40 / 52; prefix "Rp", suffix satuan ("meja") |
| `form/search-input.blade.php` | `<x-form.search-input>` | Input Pencarian | 320x40 |
| `form/secret-input.blade.php` | `<x-form.secret-input>` | Input Rahasia | Tersamar setelah disimpan, tanpa tombol intip |
| `form/select.blade.php` | `<x-form.select>` | Select | `variant` `labeled` (44) / `plain` (40) |
| `form/textarea.blade.php` | `<x-form.textarea>` | Textarea | Counter `n/100`; `keep-old` false bila satu halaman punya banyak isian bernama sama |
| `form/checkbox.blade.php` | `<x-form.checkbox>` | Checkbox | Termasuk indeterminate |
| `form/radio.blade.php` | `<x-form.radio>` | Radio | |
| `form/toggle.blade.php` | `<x-form.toggle>` | Toggle | Selalu dengan label |
| `form/option-row.blade.php` | `<x-form.option-row>` | Opsi Baris | Radio-row / checkbox-row C-02, harga tambahan kanan |
| `form/stepper.blade.php` | `<x-form.stepper>` | Stepper | 104x32 / 120x48; minus jadi trash saat qty 1 |
| `form/image-upload.blade.php` | `<x-form.image-upload>` | Unggah Gambar | Logo T-12, foto menu T-06 |
| `form/chip.blade.php` | `<x-form.chip>` | Chip | Kategori C-01 |
| **`feedback/` (DS/07)** | | | |
| `feedback/badge.blade.php` | `<x-feedback.badge>` | Badge | Satu komponen untuk semua badge status (menggantikan `status-badge`); warna dari enum; `color` netral, netral putus-putus (Tidak dihubungkan), primary, info, success, warning, error |
| `feedback/status-pill-pos.blade.php` | `<x-feedback.status-pill-pos>` | Status Pill POS | 4 status koneksi; `since` untuk "Nonaktif sejak ..." |
| `feedback/count-pill.blade.php` | `<x-feedback.count-pill>` | Count Pill | Di tab |
| `feedback/alert.blade.php` | `<x-feedback.alert>` | Alert | |
| `feedback/banner.blade.php` | `<x-feedback.banner>` | Banner | B-03 s.d. B-09; `color` neutral / primary / success / warning / error (tanpa info: tingkat Info memakai neutral); aksi warna default |
| `feedback/setup-banner.blade.php` | `<x-feedback.setup-banner>` | Setup Banner | B-01 (primary) dan B-02 (success) |
| `feedback/toast.blade.php` | `<x-feedback.toast>` | Toast | Dirender di layout dari flash `session('toast')` = `['variant' => success\|error\|warning\|info, 'message' => …]`; halaman tidak memanggilnya langsung |
| `feedback/spinner.blade.php` | `<x-feedback.spinner>` | Spinner | `size` 16 / 20 / 24 / 32; `color` primary / neutral |
| `feedback/progress-bar.blade.php` | `<x-feedback.progress-bar>` | Progress Bar | Progres setup (KT-81: kartu pemakaian paket di DS tanpa bar) |
| `feedback/empty-state.blade.php` | `<x-feedback.empty-state>` | Empty State | `placement` page / card |
| **`navigation/` (DS/08)** | | | |
| `navigation/logo.blade.php` | `<x-navigation.logo>` | Logo Ordexa | `variant` lockup (tinggi 32) / mark |
| `navigation/nav-item.blade.php` | `<x-navigation.nav-item>` | Nav Item | Menggantikan `sidebar-nav-item` |
| `navigation/tabs/index.blade.php` | `<x-navigation.tabs>` | Grup Tab | |
| `navigation/tabs/item.blade.php` | `<x-navigation.tabs.item>` | Tab | Dengan count pill |
| `navigation/segmented/index.blade.php` | `<x-navigation.segmented>` | Segmented | Periode T-09 |
| `navigation/segmented/item.blade.php` | `<x-navigation.segmented.item>` | Segmented Item | |
| `navigation/pagination.blade.php` | `<x-navigation.pagination>` | Pagination, Tombol Halaman, Navigasi Halaman | Prop `paginator` + `label` ("pesanan") untuk "Menampilkan 1–5 dari N …"; tersembunyi bila ≤ 1 halaman |
| `navigation/dropdown/index.blade.php` | `<x-navigation.dropdown>` | Dropdown Menu | Menu titik tiga, ekspor |
| `navigation/dropdown/item.blade.php` | `<x-navigation.dropdown.item>` | Dropdown Item | `variant` danger |
| `navigation/notification-button.blade.php` | `<x-navigation.notification-button>` | Tombol Notifikasi | Dot bila ada baru |
| `navigation/sidebar.blade.php` | `<x-navigation.sidebar>` | Sidebar | `role` owner / super-admin; bagian bawah Owner: Akun Saya (T-16), garis, lalu Keluar |
| `navigation/top-bar.blade.php` | `<x-navigation.top-bar>` | Top Bar | `role` owner / super-admin; `penanda` sisa masa aktif langganan di sisi kiri (Owner) |
| `navigation/public-navbar.blade.php` | `<x-navigation.public-navbar>` | Navbar Publik | |
| **`data/` (DS/09)** | | | |
| `data/avatar.blade.php` | `<x-data.avatar>` | Avatar | `variant` inisial / logo; `size` 32 / 40 / 48 |
| `data/card.blade.php` | `<x-data.card>` | Kartu | Header + tautan "Lihat semua" |
| `data/kpi.blade.php` | `<x-data.kpi>` | KPI | 270x112 |
| `data/menu-photo.blade.php` | `<x-data.menu-photo>` | Foto Menu | `size` 40 / 64 / 80; placeholder bila kosong |
| `data/table/index.blade.php` | `<x-data.table>` | Tabel | Container + slot pagination |
| `data/table/header-cell.blade.php` | `<x-data.table.header-cell>` | Sel Header | |
| `data/table/cell.blade.php` | `<x-data.table.cell>` | Sel Tabel | `variant` sesuai Figma: teks, teks ganda, menu (thumbnail + nama), angka, badge, POS berhasil, POS gagal, POS mengirim, toggle, aksi ikon, aksi menu, checkbox, kode (mono) |
| `data/table/row.blade.php` | `<x-data.table.row>` | Baris Tabel | Penanda pesanan baru / gagal terkirim |
| `data/table/group-row.blade.php` | `<x-data.table.group-row>` | Baris Grup | "Kopi · 4 menu" |
| `data/bar-chart.blade.php` | `<x-data.bar-chart>` | Bar Chart, Batang Grafik | Batang hari ini primary-500 |
| `data/list-item-card.blade.php` | `<x-data.list-item-card>` | Item Daftar Kartu | Daftar ringkas di kartu dasbor |
| `data/notification-item.blade.php` | `<x-data.notification-item>` | Item Notifikasi | Dibaca / belum |
| `data/info-row.blade.php` | `<x-data.info-row>` | Baris Info | Label muted / nilai |
| `data/qr-code.blade.php` | `<x-data.qr-code>` | Kode QR | `variant` qris (250) / table (96); prop `svg` dari service |
| **`overlay/` (DS/10)** | | | |
| `overlay/scrim.blade.php` | `<x-overlay.scrim>` | Scrim | Dipakai modal, panel samping, bottom sheet, dialog |
| `overlay/modal.blade.php` | `<x-overlay.modal>` | Modal | `size` 440 / 600 / 720 |
| `overlay/confirm-dialog.blade.php` | `<x-overlay.confirm-dialog>` | Dialog Konfirmasi | `variant` neutral (440) / danger (480); slot alasan |
| `overlay/side-panel.blade.php` | `<x-overlay.side-panel>` | Panel Samping | `variant` form (640, ada footer; menggantikan `x-drawer`) / detail (560, tanpa footer) |
| `overlay/bottom-sheet.blade.php` | `<x-overlay.bottom-sheet>` | Bottom Sheet | ±272 / ±488 / ±760; atribut slot `footer` diteruskan |
| `overlay/notification-panel.blade.php` | `<x-overlay.notification-panel>` | Panel Notifikasi | T-15 |
| **`shared/` (dipakai lebih dari satu aktor)** | | | |
| `shared/qris-panel.blade.php` | `<x-shared.qris-panel>` | Panel QRIS (DS/11) | C-05 dan modal QRIS langganan |
| `shared/payment-result.blade.php` | `<x-shared.payment-result>` | Hasil Pembayaran (DS/11) | Berhasil / gagal / kedaluwarsa |
| `shared/qris-modal.blade.php` | `<x-shared.qris-modal>` | (subscription-qris-modal) | P-03 dan T-13; isi `qris-panel` |
| `shared/plan-option.blade.php` | `<x-shared.plan-option>` | Opsi Paket (DS/12) | P-03 dan ganti paket T-13 |
| **`customer/` (DS/11)** | | | |
| `customer/header.blade.php` | `<x-customer.header>` | Customer Header | C-01 |
| `customer/app-bar.blade.php` | `<x-customer.app-bar>` | App Bar | |
| `customer/menu-row.blade.php` | `<x-customer.menu-row>` | Menu Row | Normal / di keranjang / habis |
| `customer/cart-bar.blade.php` | `<x-customer.cart-bar>` | Cart Bar | |
| `customer/bottom-bar.blade.php` | `<x-customer.bottom-bar>` | Bottom Bar | `variant` keranjang / satu tombol / dua tombol |
| `customer/cart-item.blade.php` | `<x-customer.cart-item>` | Cart Item | |
| `customer/table-info.blade.php` | `<x-customer.table-info>` | Info Meja | |
| `customer/add-more.blade.php` | `<x-customer.add-more>` | Tambah Menu Lain | |
| `customer/order-summary.blade.php` | `<x-customer.order-summary>` | Ringkasan Pesanan | |
| `customer/payment-method-option.blade.php` | `<x-customer.payment-method-option>` | Opsi Metode Bayar | QRIS / Bayar di Kasir |
| `customer/cash-instruction.blade.php` | `<x-customer.cash-instruction>` | Instruksi Tunai | C-06, hanya kartu kode pesanan (label, kode, meja) |
| `customer/order-status-hero.blade.php` | `<x-customer.order-status-hero>` | Status Pesanan Hero | Figma: 4 varian Status (Belum Dibayar, Meneruskan Pesanan, Pembayaran Berhasil, Pesanan Diterima), tanpa Selesai |
| `customer/order-tracker/index.blade.php` | `<x-customer.order-tracker>` | Order Tracker | Figma: component set Langkah aktif 0/1/2/3 |
| `customer/order-tracker/step.blade.php` | `<x-customer.order-tracker.step>` | Langkah Tracker | Figma: Status Selesai/Sekarang/Belum, Langkah terakhir, Label, Waktu, Tampilkan waktu |
| `customer/status-summary-row.blade.php` | `<x-customer.status-summary-row>` | Baris Ringkasan Status | |
| `customer/receipt-card.blade.php` | `<x-customer.receipt-card>` | Kartu Struk | C-09 |
| `customer/history-item.blade.php` | `<x-customer.history-item>` | Item Riwayat | C-11 |
| `customer/error-screen.blade.php` | `<x-customer.error-screen>` | Layar Error | C-10; `variant` QR tidak dikenali / tenant tutup / tenant nonaktif |
| **`owner/` (DS/12)** | | | |
| `owner/action-item.blade.php` | `<x-owner.action-item>` | Item Perlu Tindakan | T-01 |
| `owner/action-block.blade.php` | `<x-owner.action-block>` | Blok Perlu Tindakan | T-01; terisi (maks 3 item) / kosong ("Semua beres") |
| `owner/setup-progress-card.blade.php` | `<x-owner.setup-progress-card>` | Kartu Progres Setup | T-01 dan P-06 |
| `owner/setup-step-card.blade.php` | `<x-owner.setup-step-card>` | Kartu Langkah Setup | P-06 |
| `owner/system-status.blade.php` | `<x-owner.system-status>` | Status Sistem | T-01 |
| `owner/pos-connection-header.blade.php` | `<x-owner.pos-connection-header>` | Header Koneksi POS | T-04 |
| `owner/credentials-card.blade.php` | `<x-owner.credentials-card>` | Kartu Kredensial | T-04 |
| `owner/order-recording-card.blade.php` | `<x-owner.order-recording-card>` | Kartu Pencatatan Pesanan | T-04 |
| `owner/mapping-row.blade.php` | `<x-owner.mapping-row>` | Baris Pemetaan | T-14 |
| `owner/category-row.blade.php` | `<x-owner.category-row>` | Baris Kategori | Modal Kelola Kategori T-05; nama, jumlah menu, ubah nama, hapus (aktif hanya bila 0 menu, redup bila masih punya menu); isian ubah nama dengan Simpan mati bila kosong, tidak berubah, atau nama sudah dipakai |
| `owner/table-qr-card.blade.php` | `<x-owner.table-qr-card>` | Kartu QR | T-07 |
| `owner/import-product-row.blade.php` | `<x-owner.import-product-row>` | Baris Impor Produk | Modal impor T-05; `status` bisa diimpor / sudah jadi menu / harga Rp0 (keterangan "Nama sudah dipakai menu Ordexa" memakai gaya baris nonaktif yang sama) |
| `owner/table-add-preview.blade.php` | `<x-owner.table-add-preview>` | Pratinjau Tambah Meja | Modal Tambah Meja T-07 |
| `owner/menu-header-actions.blade.php` | `<x-owner.menu-header-actions>` | Aksi Header Menu | T-05 |
| `owner/menu-empty-state.blade.php` | `<x-owner.menu-empty-state>` | Empty State Menu | T-05, POS terhubung / belum |
| `owner/active-plan-card.blade.php` | `<x-owner.active-plan-card>` | Kartu Paket Aktif | T-13 |
| `owner/plan-usage-card.blade.php` | `<x-owner.plan-usage-card>` | Kartu Pemakaian Paket | T-01 dan T-13 |
| **`super-admin/` (DS/13)** | | | |
| `super-admin/tenant-row.blade.php` | `<x-super-admin.tenant-row>` | Baris Tenant | S-02 |
| `super-admin/tenant-attention-item.blade.php` | `<x-super-admin.tenant-attention-item>` | Item Tenant Perhatian | S-01 kartu Daftar tenant |
| `super-admin/plan-row.blade.php` | `<x-super-admin.plan-row>` | Baris Paket | S-04; `status` aktif / nonaktif, jumlah tenant pemakai, menu titik tiga Nonaktifkan / Aktifkan kembali |
| **`public/` (DS/14)** | | | |
| `public/hero-label.blade.php` | `<x-public.hero-label>` | Label Hero | P-01 |
| `public/check-point.blade.php` | `<x-public.check-point>` | Poin Check | P-01 dan panel auth |
| `public/section-header.blade.php` | `<x-public.section-header>` | Header Section | |
| `public/how-it-works-card.blade.php` | `<x-public.how-it-works-card>` | Kartu Cara Kerja | |
| `public/numbered-item.blade.php` | `<x-public.numbered-item>` | Item Nomor | P-01 Integrasi POS dan blok Fitur kedua |
| `public/icon-point.blade.php` | `<x-public.icon-point>` | Poin Ikon | P-01 blok Fitur ketiga; `icon`, lingkaran 32 `surface-hover` bergaris `border-default`, ikon 16 `icon-primary` |
| `public/flow-node.blade.php` | `<x-public.flow-node>` | Node Alur | Bagian Integrasi POS |
| `public/pricing-card.blade.php` | `<x-public.pricing-card>` | Kartu Harga | Populer / biasa |
| `public/faq-item.blade.php` | `<x-public.faq-item>` | Item FAQ | Terbuka / tertutup |
| `public/dark-cta.blade.php` | `<x-public.dark-cta>` | CTA Gelap | |
| `public/footer.blade.php` | `<x-public.footer>` | Footer Publik | |
| `public/auth-panel.blade.php` | `<x-public.auth-panel>` | Panel Auth | Panel kiri 560 |
| `public/registration-stepper.blade.php` | `<x-public.registration-stepper>` | Stepper Registrasi | P-02, P-03; juga langkah T-04 lewat prop `steps` dan `label` |
| `public/auth-card.blade.php` | `<x-public.auth-card>` | Kartu Auth | P-04, P-05, P-07 |

Jumlah per folder: akar 1, action 4, form 13, feedback 10, navigation 13, data 14, overlay 6, shared 4, customer 18, owner 17, super-admin 3, public 13 = **116**. Komponen Figma yang tidak jadi file sendiri: Batang Grafik, Tombol Halaman, Navigasi Halaman (digabung ke induknya).

Bila Figma menambah komponen baru, tambahkan barisnya di sini dulu sebelum membuat file.

### 10.2 `resources/css/`: fondasi (token)

Diputuskan 23 Nov 2026. Nilai token tetap mengikuti [design.md](design.md) bagian 3–7; bagian ini mengatur **letak file dan penamaan variabel CSS**. Nama variabel dicocokkan dengan *code syntax* Variables di page Design System Figma (dibaca lewat `get_variable_defs` pada section DS/01–DS/03).

**Struktur folder**

```text
resources/css/
├── app.css              # @import 'tailwindcss', @import semua file di bawah, @source
├── tokens/
│   ├── colors.css       # DS/01 Warna: primitif (primary-50…950, neutral, white, semantic) + alias (primary-default, bg-*, text-*, border-*, icon-*, chart-*, overlay, focus)
│   ├── typography.css   # DS/02 Tipografi: font-family + 17 text style
│   ├── spacing.css      # DS/03 Spacing & Layout: base 4px + token layout (sidebar, topbar, modal, toast, panel, ...)
│   ├── radius.css       # DS/03: sm 8, md 10, lg 12, xl 24, full
│   ├── shadows.css      # DS/03 Bayangan: xs, sm, md, lg, xl, focus
│   └── motion.css       # DS/03 Motion dan breakpoint: durasi, easing
└── base.css             # @layer base: body (bg-background, text-primary, font-sans, tracking body), heading, focus ring default, tabular-nums untuk angka
```

`app.css` hanya berisi import dan `@source`, tidak ada nilai token. Urutan import: `tailwindcss`, font, `tokens/*`, `base.css`.

**Aturan penamaan**

1. **Nama variabel = code syntax Figma**, tanpa diterjemahkan ulang. Bila token Figma berubah, cari nama yang sama di `tokens/`.
2. **Warna** memakai namespace Tailwind `--color-*` yang kebetulan sama dengan Figma, jadi langsung menjadi class: `--color-primary-default` → `bg-primary-default`, `--color-bg-surface` → `bg-bg-surface`, `--color-text-secondary` → `text-text-secondary`, `--color-border-default` → `border-border-default`, `--color-bg-hover` → `hover:bg-bg-hover` (semua hover netral), `--color-border-focus` → `focus:border-border-focus` (field saat focus). Awalan ganda (`bg-bg-…`, `text-text-…`) diterima demi kecocokan 1:1 dengan Figma.
3. **Primitif dan alias:** primitif berisi hex (`--color-primary-600: #d4450c`), alias merujuk primitif (`--color-primary-default: var(--color-primary-600)`). Alias dideklarasikan di `@theme inline` supaya class Tailwind memakai nilai akhirnya. Komponen hanya memakai **alias**; primitif dipakai langsung hanya bila tidak ada aliasnya (misalnya `primary-500` untuk aksen).
4. **Tipografi:** Figma memakai `--font-size-<style>` dan `--line-height-<style>` (bukan namespace Tailwind). Keduanya tetap ditulis dengan nama Figma, lalu dipetakan ke namespace Tailwind `--text-<style>` beserta `--line-height`, `--letter-spacing`, dan `--font-weight`-nya, sehingga satu class memasang seluruh text style: `text-h2`, `text-body-sm`, `text-caption-strong`. Tracking: heading `-0.04em`, body `-0.025em`, mono `0`.
5. **Text style mono** (`mono`, `mono-caption`, `mono-h4`, `mono-h1`) dibuat sebagai `@utility` di `typography.css` karena juga harus memasang `font-family` JetBrains Mono: class `text-mono-h1`.
6. **Font:** `--font-sans: 'Manrope Variable', …` dan `--font-mono: 'JetBrains Mono', …`. Font di-*self-host* lewat npm `@fontsource-variable/manrope` dan `@fontsource/jetbrains-mono` (weight 500 dan 700), di-import di `typography.css` dan dibundel Vite. Tanpa CDN (fonts.bunny.net bawaan Laravel dihapus).
7. **Radius dan bayangan** memakai namespace Tailwind yang sama dengan Figma: `--radius-lg` → `rounded-lg`, `--shadow-md` → `shadow-md`, `--shadow-focus` → `shadow-focus` (dari effect style `Bayangan/*`). Radius dan shadow bawaan Tailwind yang tidak ada di Figma direset (`--radius-*: initial`, `--shadow-*: initial`) supaya tidak terpakai tanpa sengaja.
8. **Spacing:** base `--spacing: 4px` (sama dengan bawaan Tailwind 0.25rem), jadi `p-5` = 20px. Token layout memakai code syntax Figma `--layout-<nama>` (koleksi Layout), lalu dipetakan ke `--spacing-<nama>`: `--layout-sidebar-width: 248px` → `w-sidebar-width`, `--layout-topbar-height` → `h-topbar-height`, `--layout-modal-width` (juga `-destructive`, `-md`, `-lg`) → `max-w-modal-width`, `--layout-customer-max-width` → `max-w-customer-max-width`, dst. Tidak memakai nilai arbitrer seperti `w-[248px]`.
9. **Motion:** `--duration-fast: 150ms`, `--duration-base: 200ms`, `--duration-slow: 300ms`, `--duration-spinner: 800ms`, `--duration-toast: 3000ms`, `--duration-toast-long: 6000ms`, `--duration-loading-min: 300ms`, `--ease-standard: cubic-bezier(0.4, 0, 0.2, 1)` (→ `ease-standard`). Breakpoint sama dengan bawaan Tailwind (640/768/1024/1280/1536), jadi tidak di-override; cukup dicatat di `motion.css`. Dua tambahan di `spacing.css`: `--breakpoint-frame` 481px (`frame:border-x`, garis tepi frame Customer) dan `--breakpoint-xs` 400px (logo lengkap di navbar publik), serta utility `max-w-qr-fit` (kotak QR tetap utuh di layar pendek).
10. **Tidak ada hex di Blade atau komponen.** Semua warna, ukuran, dan bayangan lewat class token. Hex hanya ada di `tokens/colors.css` dan `tokens/shadows.css`.
11. Semua koleksi Variables (termasuk Spacing, Layout, Motion) sudah dicocokkan dengan Figma pada 27 Nov 2026. Bila Figma berubah, berlaku [AGENTS.md](../AGENTS.md) 1.4: Figma yang menang, dokumen ini disinkronkan. Selain warna, radius, dan bayangan, bawaan Tailwind untuk ukuran teks, font, easing, dan animasi juga direset (`--text-*`, `--font-*`, `--ease-*`, `--animate-*`): class seperti `text-sm` atau `animate-spin` tidak ada; pakai text style Figma dan `animate-spinner`. Nilai Figma yang belum menjadi variabel ditulis sebagai token tambahan `rounded-bar` (4), `rounded-checkbox` (6), dan utility `border-control` (1,5px) (KT-69), serta `stroke-strong` (garis ikon 2,5 pada Hasil Pembayaran).

12. **Pengecualian email:** template email tidak bisa memakai class Tailwind (email client tidak membacanya). Semua email memakai Laravel Markdown Mail dengan **satu** tema `resources/views/vendor/mail/html/themes/ordexa.css`, dipilih lewat `config/mail.php` (`markdown.theme`, `markdown.paths`). Isinya hanya nilai hex dari token Figma (warna primary, teks, latar, garis), tanpa warna lain. Ini satu-satunya tempat di luar `tokens/` yang boleh memuat hex. Diputuskan 24 Nov 2026.

### 10.3 `resources/svg/icons/`

64 SVG Lucide, satu file per ikon, nama file = nama Lucide (sama dengan `Ikon/<nama>` di Figma DS/04), `stroke-width` 1,5, warna `currentColor`. Dirender oleh `components/icon.blade.php`. File disalin dari `lucide-static` 0.544.0 (bukan dependensi proyek). `base.css` memasang `vector-effect: non-scaling-stroke` supaya tebal garis tetap 1,5px di semua ukuran, sama dengan Figma.

Aset logo (dari komponen Figma Logo Ordexa) ada di `public/images/logo-lockup.png` dan `logo-mark.png`. Logo QRIS untuk `shared/qris-panel` ada di `public/images/logo-qris.png` (dari pemilik proyek, diperkecil ke 640x103, latar transparan); hanya untuk kode QR pembayaran, tidak untuk QR meja. Logo Pawoon untuk `owner/pos-connection-header` dan kotak "POS Pawoon" di `public/flow-node` (P-01) ada di `public/images/logo-pawoon.png` (dari pemilik proyek, 384x84, latar transparan).

### 10.4 Cara memanggil komponen interaktif

| Kebutuhan | Cara |
|---|---|
| Buka / tutup modal, dialog, panel, sheet | `$dispatch('open-modal', 'nama')` / `$dispatch('close-modal', 'nama')`; terbuka saat halaman dimuat: prop `show` |
| Isi dialog punya field `autofocus` | `:focus-panel="false"` pada modal, panel, atau sheet |
| Toast dari browser | `$dispatch('toast', { variant: 'success', message: 'Tautan disalin' })` |
| Spinner saat form dikirim | prop `submit-loading` pada `x-action.button`; dari variabel Alpine: `loading-when` |
| Panel notifikasi | slot `notifications` pada `x-navigation.top-bar` berisi `x-overlay.notification-panel` |
| Drawer sidebar di bawah `lg` (sudah ada di `layouts.dashboard`) | top bar mengirim event `toggle-sidebar` |
| Tombol nonaktif menurut isian | prop `disabled-when` pada `x-action.button` (`disabled` = keadaan awal server) |
| Modal tanpa baris judul (hasil pembayaran) | prop `bare` pada `x-overlay.modal`; judul di isi ber-id `{name}-title` |
| QR mengikuti lebar pembungkus | prop `fluid` pada `x-data.qr-code` |
| Ajakan "Belum punya akun? Daftar" | prop `prompt` pada `x-action.link` (kalimat berwarna teks biasa, hanya isi slot yang menjadi tautan) |
| Tautan di baris label input | prop `action-label` dan `action-href` pada `x-form.input` |
| Filter ikut terbawa di pagination | controller memakai `->withQueryString()` |

Nilai prop `status` pada `status-pill-pos`: `belum_terhubung`, `terhubung`, `gagal`, `nonaktif` (KT-70).

Sel `x-data.table` satu baris (`whitespace-nowrap`, sesuai Figma); di layar sempit tabel digulir. Teks panjang dipotong halaman dengan `block max-w-… truncate`.

### 10.5 Cara memakai layout

| Layout | Section | Data view (opsional) |
|---|---|---|
| `layouts.public` | `title`, `content` | — |
| `layouts.auth` | `title`, `content`, `auth-top` (hanya split) | `authVariant`: `split` (bawaan) / `centered` |
| `layouts.dashboard` | `title`, `subtitle`, `actions`, `content`, `notifications` | `role`, `userName`, `infoName`, `infoDescription`, `hasNewNotification`, `markAllNotificationsAction`, `banners` |
| `layouts.customer` | `title`, `content` | — |

- Super Admin: `@extends('layouts.dashboard', ['role' => 'super-admin'])`. Tanpa `role`, dipakai `peran` pengguna yang masuk, lalu `owner`.
- Kartu info sidebar Owner (`infoName` nama usaha, `infoDescription` paket) diisi backend, misalnya lewat view composer.
- Toast: controller cukup `->with('toast', ['variant' => 'success', 'message' => '…'])`. Halaman tidak merender toast.
- Banner: controller mengirim `banners`; `App\Support\Banners` mengurutkan (setup, error, peringatan, info/sukses) dan membatasi dua. Nilai `null` dilewati.

```php
'banners' => [
    $setup ? ['jenis' => 'setup', 'stage' => 'progress', 'step' => 3, 'stepName' => 'Tambah menu beserta kategorinya'] : null,
    $gagal > 0 ? ['jenis' => 'error', 'message' => "…", 'actionLabel' => 'Lihat pesanan', 'actionHref' => $url] : null,
],
```

`jenis`: `setup` (kunci lain: `stage`, `step`, `stepName`, `nextStep`, `nextStepName`, `actionHref`, `guideHref`), `error`, `warning`, `info`, `success`. Aksi banner berupa tautan (`actionHref`) atau tombol yang mengirim form (`actionForm` = id form, dipakai B-08).

---

### 10.6 Data halaman Sprint 1 dari backend

Daftar lengkap kunci data ada di komentar kepala tiap view. Nama kunci mengikuti kolom di [data-dan-status.md](data-dan-status.md) bila ada.

| Halaman | View | Data dan flash | Form (POST) | Galat |
|---|---|---|---|---|
| P-01 | `owner.landing` | `plans` (hanya paket aktif) | — | — |
| P-02 | `owner.register.account` | `verifikasi` (null atau `email`, `jeda`, `galat`, `info`) | `/daftar`: `nama_usaha`, `nama`, `email`, `password`, `setuju`; `/daftar/verifikasi`: `kode`; `/daftar/verifikasi/kirim-ulang` | per field, `kode` |
| P-03 | `owner.register.plan` | `plans`, `selected`, `payment`, `success` | `/daftar/paket`: `id_paket` | `id_paket`, `payment` |
| P-04 | `auth.login` | — | `/masuk`: `email`, `password` | `auth` (alert), `email`, `password` |
| P-05 | `auth.forgot-password` | flash `reset_email` | `/lupa-sandi`: `email` | `email`, `reset_gagal`, `reset_ditunda` |
| P-07 | `auth.reset-password` | `token`, `email`, `tokenValid`; flash `reset_done` | `/reset-sandi`: `token`, `email`, `password`, `password_confirmation` | `password`, `email` |
| T-13 | `owner.subscription` | `businessName`, `subscription`, `usage`, `usageNote`, `invoices`, `plans`, `payment`, `success` | `/dashboard/langganan/bayar/qris`: `aksi` (`perpanjang` / `ganti`), `id_paket` | `id_paket`, `payment` |

Teks galat login dan sandi ada di `lang/id/auth.php` dan `lang/id/passwords.php` (butuh locale `id`).

**Pembayaran QRIS langganan (`x-shared.qris-modal`)**

1. Form di atas membuat baris `pembayaran`, lalu mengalihkan kembali ke halaman dengan flash `bayar` sehingga `payment` terisi sekali (modal terbuka sendiri). Pembayaran yang masih menunggu untuk paket yang sama dipakai ulang; `qr_string` disimpan di cache sampai kedaluwarsa (tidak ada kolomnya).
2. `payment.status_url` dipanggil tiap 5 detik selama modal terbuka dan membalas `{"status": "menunggu" | "dibayar" | "gagal" | "kedaluwarsa"}`. Rute ini wajib memeriksa pemilik pembayaran. Nilai status mengikuti usulan KT-85.
3. Saat `dibayar`, halaman memuat `success-url`: P-03 memakai URL sendiri (server memasukkan Owner bila sesi itu yang membayar, maksimal 30 menit sesudah lunas), T-13 memakai `?lunas={id_pembayaran}` (`payment.success_url`).
4. Coba Lagi mengirim form yang sama; server membuat order ID baru.
5. `qr_svg` hanya dari `QrisQrRenderer` (dirender mentah); `sisa_detik` dihitung server.
6. `payment.qr_url` (diteruskan ke `copy-url`) hanya terisi di Midtrans sandbox: klik gambar QR menyalinnya untuk Midtrans QRIS Simulator.

Unduh bukti (T-13): `invoices[].unduh_url` membalas berkas dengan `Content-Disposition`; balasan HTML atau status galat ditampilkan sebagai toast gagal.

---

### 10.7 Email

| Email | View | Data | Subjek (diatur Mailable) |
|---|---|---|---|
| Aktivasi akun (AKN-1) | `emails.activation` | `ownerName`, `businessName`, `url` (dasbor) | "Akun Ordexa kamu sudah aktif" |
| Reset kata sandi (AKN-5) | `emails.password-reset` | `url` (P-07 + token), `expiresInMinutes` | "Atur ulang kata sandi Ordexa" |
| Kode verifikasi email (AKN-1) | `emails.registration-code` | `ownerName`, `code`, `expiresInMinutes` | "Kode verifikasi Ordexa" |
| Konfirmasi email baru (AKN-7), ke email baru | `emails.new-email-verification` | `ownerName`, `newEmail`, `url` (signed URL T-16), `expiresInMinutes` | "Konfirmasi email masuk Ordexa" |
| Email masuk diganti (AKN-7), ke email lama | `emails.account-email-changed` | `ownerName`, `oldEmail`, `newEmail`, `changedAt` | "Email masuk Ordexa kamu diganti" |
| Kata sandi diganti (AKN-7) | `emails.password-changed` | `ownerName`, `changedAt`, `resetUrl` (P-05) | "Kata sandi Ordexa kamu diganti" |

- Dipakai lewat `->markdown('emails.…', [...])`; versi teks dibuat otomatis.
- Komponen yang diubah: `vendor/mail/html/{layout,header,message}` dan `vendor/mail/text/message`; sisanya bawaan Laravel dengan tema `ordexa`.
- `AppServiceProvider` mengaktifkan `Markdown::withSecuredEncoding()` supaya nama usaha atau nama orang tidak berubah menjadi tautan di email. Jangan dihapus.
- Logo dikirim sebagai gambar sisipan (`cid`) oleh `app/Listeners/SisipkanLogoEmail.php` saat email dikirim, jadi tidak bergantung pada alamat aplikasi (hasil render tanpa kirim tetap memakai URL gambar). Tautan di email memakai `APP_URL`: harus alamat publik di production. Nama pengirim dari `MAIL_FROM_NAME` (bawaan skeleton "Laravel", isi "Ordexa").
- Data contoh untuk test tampilan semua state: `tests/Support/halaman-contoh.php` (bukan rute aplikasi).

---

## 11. `config/` tambahan

```text
config/
├── ordexa.php     # akun awal seeder (SEED_ADMIN_EMAIL, SEED_PASSWORD)
├── pawoon.php     # base_url (PAWOON_BASE_URL = https://open-api.pawoon.com; tanpa sandbox), timeout (PAWOON_TIMEOUT), retry_delays dan retry_deadline (PAWOON_RETRY_DELAYS, PAWOON_RETRY_DEADLINE, TBD KT-42), poll_interval_diterima, poll_interval_aktif, poll_jendela_jam, status_batal, dan status_selesai (PAWOON_POLL_INTERVAL_DITERIMA, PAWOON_POLL_INTERVAL_AKTIF, PAWOON_POLL_JENDELA_JAM, PAWOON_STATUS_SELESAI, PAWOON_STATUS_BATAL, TBD KT-44), fake (PAWOON_FAKE: pakai respons tiruan tests/Fixtures/pawoon/); kredensial dan token tenant ada di tabel integrasi_pos, bukan di sini
└── midtrans.php   # server_key, client_key, is_production (MIDTRANS_SERVER_KEY, MIDTRANS_CLIENT_KEY, MIDTRANS_IS_PRODUCTION; false = sandbox), qris_expiry dalam menit (MIDTRANS_QRIS_EXPIRY, TBD KT-31), fake (MIDTRANS_FAKE: respons tiruan tests/Fixtures/midtrans/)
```

Kredensial milik platform (Midtrans server key) di `.env`, dibaca lewat `config()`. Kredensial milik tenant (Application ID, Secret Key Pawoon) disimpan terenkripsi di tabel `pos_integrations`, bukan di `.env`.

---

## 12. Prinsip penataan

- **Satu folder per aktor** di `Controllers/` dan `views/`.
- **Logika pihak ketiga selalu lewat `Services/`**. Satu `MidtransClient` melayani dua jalur pembayaran agar logika webhook tidak terduplikasi.
- **Retry otomatis = Job; evaluasi berkala = Command terjadwal.**
- **Nama file dan kolom mengikuti istilah PRD**, memudahkan penelusuran dari dokumen ke kode.
- **Kode halaman sebagai komentar penanda** di setiap Blade dan controller.
