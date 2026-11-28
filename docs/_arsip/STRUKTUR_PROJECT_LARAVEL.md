# STRUKTUR PROJECT LARAVEL — Ordexa

> Gambaran struktur folder untuk implementasi platform Ordexa di Laravel (lihat `PRD_VER_7.md` Bab 10 untuk tech stack, dan `ARSITEKTUR_HALAMAN.md` untuk kode halaman T-xx/C-xx/S-xx/P-xx yang dipakai sebagai acuan penamaan di sini).
> Struktur ini mengikuti konvensi Laravel standar, ditambah pengelompokan per aktor (Super Admin, Owner, Customer) supaya kode tidak saling campur mengingat aplikasi ini multi-tenant dengan 3 POV berbeda.

---

## 1. Gambaran Root Folder

```text
ordexa/
├── app/
│   ├── Console/
│   │   └── Commands/
│   ├── Exceptions/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Jobs/
│   ├── Listeners/
│   ├── Mail/
│   ├── Models/
│   ├── Notifications/
│   ├── Policies/
│   ├── Providers/
│   └── Services/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
│   └── app/
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env
├── composer.json
└── package.json
```

Bagian di bawah menjelaskan isi tiap folder yang paling sering disentuh selama development (`app/`, `routes/`, `resources/views/`, `database/`), karena itu yang menentukan rapi atau tidaknya project.

---

## 2. `app/Http/Controllers/` — dikelompokkan per aktor

Karena ada 3 POV (Super Admin, Owner, Customer) dengan rute dan middleware berbeda, controller dipecah per sub-folder, bukan ditumpuk rata di satu folder:

```text
app/Http/Controllers/
├── Auth/                          # P-04, P-05, P-07 — dipakai bersama Owner & Super Admin
│   ├── LoginController.php
│   └── PasswordResetController.php    # satu controller untuk kedua peran; hanya email tujuan yang berbeda
├── SuperAdmin/                    # Prefiks S-xx
│   ├── DashboardController.php        # S-01
│   ├── TenantController.php           # S-02, S-03
│   └── SubscriptionPlanController.php # S-04
├── Owner/                         # Prefiks P-01..P-06, T-xx
│   ├── RegistrationController.php     # P-01, P-02, P-03
│   ├── OnboardingController.php       # P-06 (urutan langkah: profil, koneksi POS, menu, pemetaan, meja; langkah pemetaan otomatis selesai bila semua menu terhubung)
│   ├── DashboardController.php        # T-01
│   ├── OrderController.php            # T-02, T-03, T-10 (hanya baca + kirim ulang ke POS; tanpa ubah status/batal)
│   ├── MenuController.php             # T-05, T-06
│   ├── MenuImportController.php       # T-05 modal Impor Menu dari Pawoon (MNU-7): ambil daftar produk, simpan menu terpilih
│   ├── TableController.php            # T-07, T-08 (tambah meja berdasarkan jumlah, nomor lanjut dari nomor tertinggi)
│   ├── ReportController.php           # T-09
│   ├── PosConnectionController.php    # T-04 (Koneksi)
│   ├── PosMappingController.php       # T-14 (Pemetaan Menu)
│   ├── BusinessProfileController.php  # T-12
│   ├── SubscriptionController.php     # T-13 (perpanjang/ganti paket, bayar QRIS)
│   └── NotificationController.php     # T-15 (Panel Notifikasi)
└── Customer/                      # Prefiks C-xx, tanpa akun
    ├── MenuController.php             # C-01, C-02 (hanya menu yang sudah dipetakan ke produk POS, MNU-6)
    ├── CartController.php             # C-03
    ├── CheckoutController.php         # C-04
    ├── PaymentController.php          # C-05, C-06, C-08 (hanya QRIS dan Bayar di Kasir)
    ├── OrderStatusController.php      # C-07
    ├── ReceiptController.php          # C-09
    └── TransactionHistoryController.php # C-11, C-12
```

Catatan:
- Satu controller boleh menangani lebih dari satu kode halaman kalau alurnya menyatu (misalnya `OrderController` menangani T-02, T-03, T-10 karena satu modul "Pesanan").
- Nama controller dan folder sengaja dibuat mirror dengan kelompok Bab 6 PRD (`Owner — Pengaturan Integrasi POS Kasir`, dst.) supaya gampang ditelusuri balik ke kebutuhan fungsional (POS-1, POS-2, dst.).
- Pagination: tabel dan daftar panjang di dasbor Owner dan Super Admin memakai `paginate(5)` (maks 5 data per halaman). Pengecualian grid kartu meja (T-07, `TableController@index`) memakai `paginate(12)`. Pencarian, filter, dan tab diterapkan sebelum `paginate()`; ringkasan T-01 dan S-01 memakai `limit(5)` tanpa pagination. Sisi Customer tidak dipaginasi.
- `Owner\SubscriptionController` dan `Customer\PaymentController` **sengaja terpisah**: keduanya memanggil `app/Services/Midtrans/` yang sama, tetapi `SubscriptionController` menangani pembayaran langganan lewat QRIS (AKN-4), sedangkan `PaymentController` Customer menangani QRIS dan tunai (PAY-1, PAY-2) — lihat juga `RegistrationController` untuk P-03 yang memakai jalur pembayaran langganan yang sama.

---

## 3. `app/Http/Middleware/`

```text
app/Http/Middleware/
├── IdentifyTenant.php      # resolve tenant dari sesi Owner atau dari {tenant} di URL Customer
├── EnsureTenantIsActive.php
├── EnsureSubscriptionActive.php   # izinkan akses penuh saat aktif ATAU masa_tenggang; batasi ke /dashboard/langganan saja saat berakhir
├── EnsurePosConnected.php  # alias pos.connected: tolak impor menu bila POS belum terhubung
└── EnsureRole.php          # cek peran: super-admin / owner
```

Isolasi data tenant (lihat PRD Bab 9, "Isolasi Data Tenant") sebaiknya tidak hanya mengandalkan `where('id_tenant', ...)` manual di tiap query — pakai **global scope** di Model (lihat Bab 5) plus middleware ini sebagai lapisan tambahan di level request.

`EnsureSubscriptionActive` membaca status langganan tenant (`aktif` / `masa_tenggang` / `berakhir`, lihat `Subscription.php`): saat `masa_tenggang`, request tetap lolos tetapi dasbor menampilkan pengingat di blok Perlu tindakan (T-01) dan notifikasi; saat `berakhir`, request ke rute selain `/dashboard/langganan` dialihkan kembali ke T-13.

---

## 4. `app/Services/` — logika integrasi pihak ketiga

Supaya `Controller` tetap tipis, semua panggilan ke API eksternal (Pawoon, Midtrans) dan logika yang dipakai berkali-kali ditaruh di sini, bukan langsung di controller:

```text
app/Services/
├── Pawoon/
│   ├── PawoonClient.php        # HTTP client dasar + auth OAuth2 client_credentials
│   ├── PawoonAuthService.php   # ambil & simpan access token (expires_in 1 tahun)
│   ├── PawoonOutletService.php # GET /outlets
│   ├── PawoonSalesTypeService.php    # GET /company-sales-types
│   ├── PawoonPaymentMethodService.php # GET /company-payment-methods
│   ├── PawoonProductService.php # GET /products dan GET /products/categories; dipakai bersama oleh impor menu (MNU-7) dan pemetaan (POS-5)
│   ├── PawoonOrderService.php  # POST /orders (Submit Order)
│   └── PawoonTransactionService.php # GET /transactions untuk polling status (POS-12)
├── Midtrans/
│   ├── MidtransClient.php         # dipakai untuk QRIS Customer dan QRIS langganan tenant (registrasi, perpanjangan, ganti paket)
│   └── MidtransWebhookHandler.php # satu handler, membedakan jenis transaksi (pesanan Customer vs langganan tenant) lewat field `jenis_pembayaran` pada order_id/subscription_id yang dikirim ke Midtrans
├── Menu/
│   └── MenuImporter.php        # buat menu dari produk Pawoon terpilih: nama, kategori, harga; langsung buat pemetaan; cek kuota, tolak produk Rp0 dan yang sudah jadi menu; simpan dalam satu transaksi DB
├── QrCode/
│   └── TableQrGenerator.php    # pakai simplesoftwareio/simple-qrcode (MJA-2)
└── Report/
    └── SalesReportExporter.php # ekspor CSV/Excel (LAP-4)
```

Kenapa dipisah per sub-folder penyedia (`Pawoon/`, `Midtrans/`): kalau nanti ada Fase Lanjutan "Integrasi Penyedia POS Lain" (PRD Bab 12), tinggal tambah folder baru `app/Services/<PenyediaBaru>/` tanpa bongkar kode Pawoon yang sudah ada. Begitu juga bila kelak ada metode bayar tambahan (e-wallet atau Virtual Account untuk Customer maupun langganan, Fase Lanjutan), tinggal tambah service baru di `Midtrans/` tanpa mengubah jalur QRIS yang sudah berjalan.

---

## 5. `app/Models/`

```text
app/Models/
├── Tenant.php
├── User.php                # Super Admin & Owner (peran via kolom `peran`)
├── SubscriptionPlan.php
├── Subscription.php        # status: aktif | masa_tenggang | berakhir (lihat PRD Bab 8, AKN-6)
├── Menu.php
├── MenuOption.php
├── Table.php                # "meja"
├── Order.php                # "pesanan"
├── OrderItem.php
├── Payment.php              # metode: qris | tunai (langganan selalu qris); kolom jenis_pembayaran: pesanan | langganan
├── PosIntegration.php       # id_outlet_pos, id_tipe_penjualan_pos, id_metode_bayar_qris_pos, dst.
├── PosProduct.php           # cache produk Pawoon per tenant (id_produk_pos, nama, kategori, harga), dipakai modal impor dan T-14
├── MenuPosMapping.php
└── SyncLog.php                    # tabel log_sinkronisasi (POS-8), hanya dicatat, tanpa controller atau halaman
```

Setiap Model yang datanya terikat tenant (`Menu`, `Table`, `Order`, `PosIntegration`, dst.) sebaiknya pakai **global scope** otomatis (lewat trait `BelongsToTenant`) supaya query apa pun otomatis ter-filter `id_tenant` milik tenant yang sedang login — ini satu-satunya cara realistis menjamin isolasi data tenant tanpa bergantung pada disiplin developer menulis `where()` manual di setiap query.

---

## 6. `app/Jobs/`, `app/Notifications/`, dan `app/Console/Commands/`

```text
app/Jobs/
├── SendOrderToPos.php        # POS-6, retry otomatis berjeda bertahap sampai batas waktu (POS-9); gagal bila batas waktu tercapai
├── ResendDigitalReceipt.php  # PAY-7
└── SyncOrderStatusFromPos.php # POS-12 (polling GET /transactions atau webhook bila tersedia: konfirmasi bayar tunai dan pesanan dihapus kasir)

app/Notifications/
├── OrderSyncFailedNotification.php      # notif Gagal (T-15)
├── NewOrderNotification.php             # notif Baru (T-15)
└── SubscriptionReminderNotification.php # notif Langganan: pengingat sebelum jatuh tempo & saat masuk Masa Tenggang (T-15, AKN-6)

app/Console/Commands/
└── CheckSubscriptionStatus.php  # dijadwalkan harian (routes/console.php); evaluasi tanggal_berakhir tiap langganan → transisi status aktif → masa_tenggang → berakhir, dan memicu SubscriptionReminderNotification
```

`Job` dipakai untuk apa pun yang harus bisa diulang otomatis (kirim ke POS, kirim ulang struk) supaya gagal kirim tidak memblokir response ke Customer. `Notification` dipakai khusus untuk mengisi Panel Notifikasi (T-15) di dasbor Owner. `Command` terjadwal dipakai khusus untuk evaluasi berkala yang bukan tugas retry — transisi status langganan dan masa tenggang dicek oleh `CheckSubscriptionStatus`, bukan dikerjakan sebagai `Job`, karena sifatnya cek terjadwal harian, bukan reaksi atas satu event.

---

## 7. `routes/`

Pisah per aktor, bukan ditumpuk semua di `web.php`, supaya gampang dicari kode halamannya:

```text
routes/
├── web.php          # hanya daftar require ke file di bawah + rute publik (P-01)
├── auth.php         # P-04, P-05, P-07
├── console.php      # penjadwalan Command (CheckSubscriptionStatus, dst.)
├── super_admin.php  # S-01..S-04, prefix /admin, middleware ['auth','role:super-admin']
├── owner.php         # P-02,P-03,P-06,T-01..T-15, prefix /dashboard, middleware ['auth','role:owner']
└── customer.php      # C-01..C-13, prefix /{tenant}, middleware ['tenant']
```

Contoh isi `routes/owner.php` secukupnya:

```php
Route::prefix('dashboard')->middleware(['auth', 'role:owner'])->group(function () {
    // langganan tetap bisa dibuka saat status berakhir
    Route::prefix('langganan')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index']);         // T-13
        Route::post('/bayar/qris', [SubscriptionController::class, 'payWithQris']);
    });

    // rute lain dibatasi saat langganan berakhir
    Route::middleware(['subscription.active'])->group(function () {
        Route::get('/', [DashboardController::class, 'index']);           // T-01 / P-06
        Route::get('/pesanan', [OrderController::class, 'index']);        // T-02
        Route::get('/pesanan/riwayat', [OrderController::class, 'history']); // T-10
        Route::post('/pesanan/{id}/kirim-ulang', [OrderController::class, 'resend']); // PSN-3, POS-9
        Route::prefix('pos')->group(function () {
            Route::get('/', [PosConnectionController::class, 'index']);       // T-04
            Route::get('/pemetaan', [PosMappingController::class, 'index']);  // T-14
        });
        Route::prefix('menu/impor')->middleware(['pos.connected'])->group(function () {
            Route::get('/produk', [MenuImportController::class, 'products']); // daftar produk Pawoon untuk modal impor
            Route::post('/', [MenuImportController::class, 'store']);          // MNU-7
        });
        // ...
    });
});
```

Contoh isi `routes/console.php` secukupnya:

```php
Schedule::command(CheckSubscriptionStatus::class)->dailyAt('01:00');
```

---

## 8. `resources/views/`

Mirror langsung ke folder controller, dan **nama file Blade diberi kode halaman sebagai komentar/prefix** supaya saat buka folder langsung tahu itu T-xx yang mana tanpa buka `ARSITEKTUR_HALAMAN.md` dulu:

```text
resources/views/
├── layouts/
│   ├── app.blade.php          # shell Owner (sidebar + top bar)
│   ├── admin.blade.php        # shell Super Admin
│   └── customer.blade.php     # shell mobile Customer
├── components/                # komponen Blade dipakai ulang
│   ├── sidebar-nav-item.blade.php
│   ├── status-badge.blade.php
│   ├── notification-panel.blade.php   # T-15
│   ├── qris-modal.blade.php
├── auth/
│   ├── login.blade.php            # P-04
│   ├── forgot-password.blade.php  # P-05 (bersama Owner & Super Admin)
│   └── reset-password.blade.php   # P-07 (bersama Owner & Super Admin)
├── super-admin/
│   ├── dashboard.blade.php        # S-01
│   ├── tenants/
│   │   ├── index.blade.php        # S-02
│   │   └── show.blade.php         # S-03
│   └── plans/index.blade.php      # S-04
├── owner/
│   ├── landing.blade.php          # P-01
│   ├── register/
│   │   ├── account.blade.php      # P-02
│   │   └── plan.blade.php         # P-03 (modal QRIS)
│   ├── onboarding.blade.php       # P-06
│   ├── dashboard.blade.php        # T-01
│   ├── orders/
│   │   ├── index.blade.php        # T-02
│   │   ├── detail.blade.php       # T-03 (panel)
│   │   └── history.blade.php      # T-10
│   ├── menu/
│   │   ├── index.blade.php        # T-05
│   │   ├── form.blade.php         # T-06 (drawer)
│   │   └── import-modal.blade.php # T-05 modal Impor Menu dari Pawoon (MNU-7)
│   ├── tables/
│   │   ├── index.blade.php        # T-07
│   │   └── print-qr.blade.php     # T-08 (modal)
│   ├── reports/index.blade.php    # T-09
│   ├── pos/
│   │   ├── connection.blade.php   # T-04
│   │   └── mapping.blade.php      # T-14
│   ├── profile.blade.php          # T-12
│   └── subscription.blade.php     # T-13 (modal QRIS, pengingat Masa Tenggang)
└── customer/
    ├── menu.blade.php             # C-01 (+ C-02 bottom sheet via komponen)
    ├── cart.blade.php             # C-03
    ├── checkout.blade.php         # C-04
    ├── payment/
    │   ├── qris.blade.php         # C-05
    │   ├── cash.blade.php         # C-06
    │   └── failed.blade.php       # C-08
    ├── order-status.blade.php     # C-07
    ├── receipt.blade.php          # C-09
    ├── error.blade.php            # C-10
    └── history/
        ├── index.blade.php        # C-11
        └── access.blade.php       # C-12
```

---

## 9. `database/migrations/` — urutan yang disarankan

Urutan ini mengikuti dependensi foreign key (entitas induk dibuat dulu), mengacu ke Bab 8 `PRD_VER_7.md`:

```text
1.  create_tenants_table
2.  create_users_table
3.  create_subscription_plans_table
4.  create_subscriptions_table         # kolom status: enum('aktif','masa_tenggang','berakhir')
5.  create_menus_table
6.  create_menu_options_table
7.  create_tables_table            # "meja"
8.  create_pos_integrations_table  # application_id/secret_key terenkripsi, outlet, tipe penjualan, metode bayar QRIS
9.  create_pos_products_table      # cache produk Pawoon per tenant
10. create_menu_pos_mappings_table # unik per id_menu dan per id_produk_pos (relasi 1:1)
11. create_orders_table
12. create_order_items_table
13. create_payments_table          # kolom jenis_pembayaran: enum('pesanan','langganan'); metode: enum('qris','tunai')
14. create_sync_logs_table
```

Nama kolom di migration sebaiknya persis sama dengan nama field di Bab 8 PRD (`id_tenant`, `status_sinkron_pos`, `application_id_terenkripsi`, dst.) supaya PRD dan database tidak perlu "diterjemahkan" ulang saat implementasi.

---

## 10. `config/` tambahan

```text
config/
├── pawoon.php     # base_url, application_id, secret_key (dari .env), token cache ttl
└── midtrans.php   # server_key, client_key, is_production
```

Kredensial asli (Application ID, Secret Key, Midtrans server key) **tidak ditaruh langsung di kode** — simpan di `.env`, dibaca lewat `config()`, dan untuk kredensial milik tenant (bukan milik platform) disimpan terenkripsi di tabel `pos_integrations` sesuai kebutuhan non-fungsional "Keamanan Kredensial POS" (PRD Bab 9).

---

## 11. Ringkasan Prinsip Penataan

- **Satu folder per aktor** di `Controllers/` dan `views/` (SuperAdmin / Owner / Customer) — mencegah campur aduk mengingat 3 POV punya middleware dan layout berbeda.
- **Logika pihak ketiga (Pawoon, Midtrans, QR, Export) selalu lewat `Services/`**, tidak pernah dipanggil langsung dari Controller. Satu `MidtransClient` melayani dua jalur pembayaran (pesanan Customer dan langganan tenant) agar logika webhook tidak terduplikasi.
- **Semua yang butuh retry otomatis jadi `Job`**; evaluasi berkala yang bukan retry (transisi status langganan/masa tenggang) jadi scheduled `Command`, bukan `Job`.
- **Nama file/kolom mengikuti istilah PRD**, bukan istilah teknis bebas — memudahkan Owner/dosen pembimbing menelusuri dari PRD ke kode.
- **Kode halaman (T-xx/C-xx/S-xx/P-xx) jadi komentar penanda** di tiap file Blade dan controller supaya `ARSITEKTUR_HALAMAN.md` tetap jadi peta rujukan yang valid sepanjang development.
