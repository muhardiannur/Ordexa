# Data dan Status

Sumber tunggal untuk **model data, urutan migrasi, dan semua nilai status**. Label UI di dokumen ini dipakai persis seperti tertulis di semua layar. Bila modul lain menyebut status, nilainya harus sama dengan di sini.

Warna badge per status ada di [design.md](design.md) bagian Badge status.

---

## 1. Model data

Nama kolom di migrasi **persis sama** dengan nama field di tabel ini (`id_tenant`, `status_sinkron_pos`, `application_id_terenkripsi`, ...) supaya dokumen dan database tidak perlu diterjemahkan ulang.

| Entitas | Model Laravel | Field utama | Keterangan |
| --- | --- | --- | --- |
| tenant | `Tenant` | id_tenant, nama_usaha, logo, alamat, jam_operasional, status, id_paket | Usaha F&B yang berlangganan. `status`: lihat 2.5 |
| pengguna | `User` | id_pengguna, id_tenant, nama, email, kata_sandi_hash, peran | Akun Super Admin dan Owner (`peran`: `super-admin` / `owner`). Customer tidak punya akun |
| paket_langganan | `SubscriptionPlan` | id_paket, nama_paket, harga, batas_fitur, durasi, status_paket | Paket yang disediakan platform. `status_paket`: `aktif` / `nonaktif` (paket nonaktif tidak bisa dipilih tenant baru). `batas_fitur` memuat maks. menu, maks. meja (atau tanpa batas), dan fitur yang disertakan |
| langganan | `Subscription` | id_langganan, id_tenant, id_paket, tanggal_mulai, tanggal_berakhir, status, masa_coba, outlet_coba | Riwayat dan status langganan. `status`: `aktif`, `masa_tenggang`, `berakhir` (2.4) |
| menu | `Menu` | id_menu, id_tenant, nama_menu, deskripsi, kategori, harga, foto, tersedia | Kategori disimpan sebagai teks di menu; daftar kategori ada di tabel `menu_categories` |
| opsi_menu | `MenuOption` | id_opsi, id_menu, nama_opsi, tambahan_harga | Varian atau tambahan. **Belum cukup untuk grup opsi** di T-06 (lihat 1.2) |
| meja | `Table` | id_meja, id_tenant, nomor_meja, kode_qr | `nomor_meja` unik per tenant; meja baru diberi nomor lanjutan dari nomor tertinggi milik tenant |
| pesanan | `Order` | id_pesanan, id_tenant, id_meja, kode_pesanan, status_pesanan, status_sinkron_pos, id_pesanan_pos, status_struk, email_customer, total_harga, catatan, waktu_dibuat | Pesanan Customer, termasuk status dan referensi di POS serta status struk digital |
| item_pesanan | `OrderItem` | id_item_pesanan, id_pesanan, id_menu, jumlah, harga_satuan, catatan_item | Rincian item. **Belum menyimpan opsi terpilih** (lihat 1.2) |
| pembayaran | `Payment` | id_pembayaran, id_pesanan_atau_langganan, jenis_pembayaran, metode, status_pembayaran, jumlah, referensi_gateway, waktu_kedaluwarsa, waktu_bayar | Pembayaran pesanan Customer (`qris` / `tunai`) dan langganan (`qris`). `jenis_pembayaran`: `pesanan` / `langganan`. **Satu baris per percobaan bayar**; `referensi_gateway` = order ID Midtrans (unik) |
| integrasi_pos | `PosIntegration` | id_integrasi, id_tenant, penyedia_pos, application_id_terenkripsi, secret_key_terenkripsi, access_token_terenkripsi, token_kedaluwarsa, id_outlet_pos, nama_outlet_pos, id_tipe_penjualan_pos, id_metode_bayar_qris_pos, status_koneksi, terakhir_sinkron | Koneksi tenant ke POS. Kredensial dan access token memakai cast `encrypted`; token disimpan di sini (bukan cache) supaya T-04 bisa menampilkan masa berlakunya |
| kategori_menu | `MenuCategory` | id_kategori, id_tenant, nama, created_at, updated_at | Daftar kategori menu per tenant (unik per tenant). Dibuat saat Owner menambah kategori di modal Kelola Kategori, saat menu disimpan dengan kategori baru, dan lewat impor Pawoon. Menu menyimpan nama kategorinya sebagai teks, jadi ubah nama ikut memperbarui menu. Hapus hanya bila tidak ada menu. TBD: KT-116 |
| produk_pos (cache) | `PosProduct` | id_produk_pos, id_induk_pos, id_tenant, nama, deskripsi, url_foto, sku, harga, id_kategori_pos, nama_kategori, punya_varian, punya_opsi, stok_membatasi, stok, stok_dibaca, produk_baru, diperbarui_pos, waktu_impor | Cache produk Pawoon per tenant (`id_produk_pos` = `id` Pawoon, unik per tenant), dipakai bersama modal Impor Menu (MNU-7) dan T-14. Hanya produk `sellable`. Varian menyimpan `id_induk_pos`; yang tampil dan dipetakan hanya induknya. `sku` tampil sebagai "kode" di T-14; `nama_kategori` dari `GET /products/categories`; `produk_baru` menandai produk yang muncul saat Perbarui Produk |
| pemetaan_menu_pos | `MenuPosMapping` | id_pemetaan, id_menu, id_produk_pos | Satu menu ↔ satu produk POS (unik di kedua kolom). Menu hasil impor langsung punya baris pemetaan |
| log_sinkronisasi | `SyncLog` | id_log, id_pesanan, jenis_aksi, status, jumlah_percobaan, pesan_galat, waktu | Riwayat pengiriman ke POS (POS-8). `jenis_aksi`: `kirim_pesanan`, `kirim_pembayaran`, `baca_status`. Hanya dicatat, tanpa controller atau halaman |
| [ulasan] | — | [id_ulasan, id_pesanan, rating, komentar] | Fase lanjutan |
| [promo] | — | [id_promo, id_tenant, kode_promo, potongan, masa_berlaku] | Fase lanjutan |

Field dalam [kurung siku] adalah fitur fase lanjutan.

**Nama tabel database** berbahasa Inggris (kolom tetap seperti di atas), diputuskan 27 Nov 2026: `tenants`, `users` (pengguna), `subscription_plans`, `subscriptions`, `menus`, `menu_categories`, `menu_option_groups`, `menu_options`, `tables` (meja), `orders`, `order_items`, `payments`, `pos_integrations`, `pos_products`, `menu_pos_mappings`, `sync_logs`, `notifications`.

**Kolom tambahan** di luar tabel di atas (migrasi 27 Nov 2026):

| Tabel | Kolom | Alasan |
| --- | --- | --- |
| tenants | `slug` | Identitas tenant di URL `/{tenant}`. Dibuat saat registrasi dan **tidak berubah** saat nama usaha diubah, supaya QR tercetak tetap berlaku (KT-100) |
| tenants | `catatan` | Alasan tangguhkan/nonaktifkan, opsional (KT-16) |
| tenants | `nomor_pesanan_terakhir` | Penomoran `ODX-NNNN` per tenant |
| subscription_plans | `deskripsi`, `populer` | Kartu harga P-01 dan S-04 |
| users | `terakhir_buka_pesanan` | Penanda pesanan baru T-02 |
| users | `email_terverifikasi_pada` (nullable) | Diisi saat kode verifikasi P-02 benar; kosong berarti P-03 terkunci. Dikosongkan bila email pendaftar diganti. Akun sebelum 12 Des 2026 diisi saat migrasi |
| menu_option_groups | seluruh tabel (`nama_grup`, `wajib`, `min_pilih`, `maks_pilih`) | Grup opsi T-06 dan C-02; `menu_options` mendapat `id_grup`. `id_grup_pos` dan `id_opsi_pos` (boleh kosong) menyimpan nomor asal Opsi Tambahan Pawoon. `dari_varian` menandai grup Varian (`id_grup_pos` = produk induk), dan `menu_options.id_produk_pos` = produk varian yang diwakili pilihan |
| order_items | `nama_menu`, `opsi_terpilih` (JSON `{nama_grup, nama_opsi, tambahan_harga}`, ditambah `id_produk_pos` atau `id_opsi_pos` bila opsi berasal dari Pawoon) | Salinan saat dipesan; struk lama tetap benar. `harga_satuan` sudah termasuk tambahan opsi |
| orders | `nomor_meja` | Salinan nama meja; `id_meja` boleh kosong bila meja dihapus |
| menu_pos_mappings | `id_tenant` | Produk POS unik per tenant |
| pos_products | `id` | Kunci utama; `id_produk_pos` unik per tenant |

Kolom tambahan Sprint 2 (diputuskan 2 Des 2026, migrasi baru karena tabel sudah ada):

| Tabel | Kolom | Alasan |
| --- | --- | --- |
| pos_integrations | `nama_tipe_penjualan_pos`, `nama_metode_bayar_qris_pos` | Nama yang tampil di kartu Terhubung T-04, disimpan saat Owner memilih supaya tetap terisi walau koneksi Gagal atau Nonaktif (KT-88) |
| tenants | `setup_selesai_pada` (nullable) | Diisi sekali saat lima langkah onboarding pertama kali selesai; sejak terisi `/dashboard` selalu T-01 (KT-101) |
| pos_products | `hilang_sejak` (nullable) | Diisi saat Pawoon tidak mengirim produk itu lagi, dikosongkan bila muncul lagi. Barisnya dan pemetaannya tidak dihapus; menu terkait dianggap belum terpetakan **[Usulan]** (KT-22) |

Kolom tambahan T-16 Akun Saya (diputuskan 7 Des 2026):

| Tabel | Kolom | Alasan |
| --- | --- | --- |
| users | `email_tertunda` (nullable) | Email masuk baru yang menunggu konfirmasi lewat tautan. `email` baru diganti setelah tautan dibuka oleh pemilik akun yang sedang masuk; dikosongkan saat dikonfirmasi atau dibatalkan (KT-118) |

Bentuk JSON `tenants.jam_operasional` (selalu tujuh hari, dibaca lewat `App\Support\JamOperasional`): `{"senin": {"buka": true, "mulai": "08:00", "selesai": "22:00"}, ... "minggu": {...}}`. `buka: false` berarti libur. `selesai` lebih awal dari `mulai` berarti tutup keesokan harinya (KT-108).

`subscription_plans.batas_fitur` (JSON): `maks_menu`, `maks_meja` (`null` = tanpa batas), `integrasi_pos` (selalu `true`, tidak bisa diubah di S-04, KT-10), `laporan_penjualan`, `ekspor`. `durasi` dalam bulan (KT-89).

### 1.1 Aturan data lintas tabel

- **Isolasi tenant:** setiap model berkolom `id_tenant` (`Menu`, `Table`, `Order`, `PosIntegration`, `PosProduct`, `Subscription`, `MenuPosMapping`) memakai trait `BelongsToTenant`; model anak tanpa kolom itu (`MenuOptionGroup`, `MenuOption`, `OrderItem`, `SyncLog`) memakai `BelongsToTenantThrough`; `Payment` mengikuti pesanan atau langganan yang dirujuk. Tenant aktif dipegang `App\Support\TenantContext`; **tanpa tenant aktif query tidak mengembalikan data apa pun**, dan menulis ke tenant lain melempar galat. `User`, `Tenant`, dan `SubscriptionPlan` tidak di-scope. Perhatian: aturan `exists`/`unique` bawaan Laravel dan `DB::table()` tidak melewati scope.
- **Kredensial POS:** `application_id_terenkripsi`, `secret_key_terenkripsi`, dan `access_token_terenkripsi` memakai cast `encrypted`; tidak pernah dikirim ke view dalam bentuk utuh. Ketiganya juga masuk `$hidden` di model `PosIntegration`, dan **tidak pernah dicatat** di log mana pun (`log_sinkronisasi`, log Laravel, pesan galat, header `Authorization`). Kunci enkripsinya `APP_KEY`: dicadangkan di luar repo dan server, tidak diganti di production (bila hilang, tenant harus memasukkan ulang kredensial).
- **Konteks tenant di luar request:** Job, Command terjadwal, dan webhook tidak punya sesi, sehingga global scope `BelongsToTenant` tidak tahu tenant aktif. Aturannya: (1) setiap Job yang terikat tenant menerima `id_tenant` dan memasang tenant aktif di awal `handle()`; (2) Command yang bekerja untuk semua tenant melakukan perulangan per tenant dan men-dispatch Job per tenant; (3) webhook mencari tenant dari pesanan atau langganan yang dirujuk, lalu memasang tenant aktif; (4) query lintas tenant (Super Admin, Command) memakai `withoutGlobalScope` secara eksplisit, tidak pernah diam-diam.
- **Kode pesanan:** format `ODX-NNNN` (contoh `ODX-0427`), **berurutan per tenant** (diputuskan 27 Nov 2026; `Tenant::kodePesananBerikutnya()`), unik pada `(id_tenant, kode_pesanan)`. Order ID Midtrans memakai kunci database (`id_pesanan`), bukan kode ini, supaya unik di seluruh platform.
- **Pemetaan 1:1:** `menu_pos_mappings` unik per `id_menu` dan per `id_produk_pos`. Menghapus menu melepas pemetaannya **[Usulan]**.
- **Order ID Midtrans:** format `{jenis}-{id}-{percobaan}`, awalan `PSN` untuk pesanan dan `LGN` untuk langganan (mis. `PSN-0427-2`). Midtrans menolak order ID yang sama, jadi setiap "Coba Lagi" membuat baris `pembayaran` dan order ID baru. Webhook membaca awalan untuk menentukan `jenis_pembayaran`.
- **Simpan sekaligus:** impor menu (MNU-7) dan tambah meja (MJA-1) dibuat dalam satu transaksi DB; gagal satu, batal semua.

### 1.2 Celah model data PRD (sudah diputuskan)

Diputuskan 27 Nov 2026 sebelum migrasi: grup opsi menjadi tabel `menu_option_groups`; opsi terpilih per item disimpan sebagai salinan JSON di `order_items.opsi_terpilih`; tenant berstatus `menunggu_pembayaran` sebelum bayar **[Usulan]** (I-08); langganan berstatus `menunggu` sebelum bayar; penanda pesanan baru di `users.terakhir_buka_pesanan`; notifikasi memakai tabel `notifications` bawaan Laravel.

---

## 2. Kamus status

**Nilai database** (enum di `app/Enums/`; label UI mengikuti tabel di bawah):

| Kolom | Nilai |
| --- | --- |
| orders.status_pesanan | `menunggu_pembayaran`, `menunggu_pembayaran_tunai`, `pesanan_diterima`, `selesai`, `dibatalkan` **[Usulan]** |
| payments.status_pembayaran | `menunggu`, `dibayar`, `gagal`, `kedaluwarsa` **[Usulan]** (KT-85) |
| orders.status_sinkron_pos, sync_logs.status | `mengirim`, `berhasil`, `gagal` **[Usulan]** |
| orders.status_struk | `menunggu`, `terkirim`, `gagal` **[Usulan]** |
| subscriptions.status | `menunggu`, `aktif`, `masa_tenggang`, `berakhir` |
| tenants.status | `aktif`, `ditangguhkan`, `nonaktif`, `menunggu_pembayaran` **[Usulan]** |
| subscription_plans.status_paket | `aktif`, `nonaktif` |
| pos_integrations.status_koneksi | `belum_terhubung`, `terhubung`, `gagal`, `nonaktif` **[Usulan]** (KT-70) |
| users.peran | `super-admin`, `owner` |
| payments.jenis_pembayaran / metode | `pesanan`, `langganan` / `qris`, `tunai` |
| sync_logs.jenis_aksi | `kirim_pesanan`, `kirim_pembayaran`, `baca_status` |

### 2.1 Status pesanan (`pesanan.status_pesanan`)

| Label UI | Arti | Terjadi saat | Tampil di |
| --- | --- | --- | --- |
| Belum Dibayar (QRIS) | Pesanan QRIS dibuat, belum dibayar | Customer menekan Bayar di C-04 dengan QRIS | C-05, C-07 |
| Belum Dibayar (tunai) | Pesanan tunai dibuat, menunggu kasir menerima uang. Di layar labelnya "Belum Dibayar", sama dengan QRIS; nilai terpisah di database menandai saluran bayar (11 Des 2026) | Customer memilih Bayar di Kasir | C-06, C-07 |
| Pesanan Diterima | Pembayaran sudah tercatat | Webhook Midtrans sukses (QRIS), atau kasir mengonfirmasi bayar di POS (tunai) | C-07, C-09, C-11, T-02 (kolom Status), T-03 |
| Selesai | Pesanan selesai | Transaksi ditutup di POS; untuk QRIS cukup kasir menekan terima (dibaca lewat polling `GET /transactions`, KT-43, KT-44) | C-11 (badge Lunas), T-02 (kolom Status dan tab Selesai) |
| Dibatalkan | Pesanan batal | QRIS: Customer membatalkan di C-08 atau batas waktu habis. Tunai: kasir membatalkan atau menghapus pesanan di POS sebelum transaksinya selesai, termasuk di layar isi nominal | C-07, C-11. **Tidak tampil di Owner** (tidak masuk T-02, T-09) |

Tidak ada status Diproses dan Siap Disajikan (dihapus 10 Nov 2026).

```mermaid
stateDiagram-v2
  state "Belum Dibayar" as MP
  state "Belum Dibayar (tunai)" as MT
  state "Pesanan Diterima" as PD
  state "Selesai" as SL
  state "Dibatalkan" as DB
  [*] --> MP: checkout QRIS
  [*] --> MT: checkout Bayar di Kasir
  MP --> PD: webhook Midtrans sukses
  MP --> MT: pindah ke Bayar di Kasir
  MP --> DB: batal atau batas waktu
  MT --> PD: kasir konfirmasi bayar di POS
  MT --> DB: dibatalkan kasir di POS
  PD --> SL: kasir menutup transaksi di POS
  SL --> [*]
  DB --> [*]
```

### 2.2 Status pembayaran (`pembayaran.status_pembayaran`)

Berlaku untuk pesanan Customer dan langganan tenant.

| Label UI | Arti | Tampil di (pesanan) | Tampil di (langganan) |
| --- | --- | --- | --- |
| Menunggu | Belum dibayar | C-05, C-07 | P-03, T-13 |
| Dibayar / Lunas | Pembayaran diterima (webhook Midtrans, atau kasir untuk tunai) | C-07, C-09, T-03 | P-03, T-13 |
| Gagal | Pembayaran gagal | C-08 | P-03, T-13 |
| Kedaluwarsa | Waktu bayar habis | C-08 | P-03, T-13 |

Badge "Dikembalikan" ada di design system tetapi tidak dipakai oleh alur mana pun di MVP (refund **[TBD]**). Pesanan lunas yang dibatalkan kasir memakai badge **Dibatalkan** (tampilan saja, status database tetap; dibaca dari catatan `log_sinkronisasi`, KT-46).

### 2.3 Status sinkron ke POS (`pesanan.status_sinkron_pos`, kolom UI "Terkirim ke POS")

| Label UI | Arti | Tampil di |
| --- | --- | --- |
| Mengirim… | **Sementara**: sedang dikirim atau dicoba ulang otomatis. Bukan status tetap | T-02, T-03 |
| Berhasil | POS menerima pesanan (ada `id_pesanan_pos`) | T-01, T-02, T-03 |
| Gagal | Gagal setelah semua percobaan ulang otomatis habis (batas waktu tercapai) | T-01 (Perlu tindakan), T-02 (tab Gagal Terkirim, banner B-03), T-03, T-15 |

Nilai tetap hanya **Berhasil** dan **Gagal**. Nama tab di T-02 untuk status Gagal adalah "Gagal Terkirim". Tampilan (teks tanpa badge di tabel, badge di T-01) diatur di [design.md](design.md).

### 2.6 Pelacak C-07 (turunan, bukan status baru)

Pelacak 4 langkah di C-07 **tidak punya kolom sendiri**. Ia dihitung dari kolom yang sudah ada (diputuskan 2 Des 2026). Langkah keempat, Selesai, ditambahkan 12 Des 2026 atas permintaan pemilik proyek. Waktu langkah Selesai diambil dari catatan baca status terakhir di `log_sinkronisasi`.

| Langkah QRIS | Terisi bila |
| --- | --- |
| Belum Dibayar | Pesanan dibuat |
| Pembayaran Berhasil | `status_pembayaran` = Dibayar |
| Pesanan Diterima | `status_sinkron_pos` = Berhasil (ada `id_pesanan_pos`), paling cepat 5 detik setelah langkah Pembayaran Berhasil tampil |
| Selesai | `status_pesanan` = Selesai (kasir menekan terima di POS) |

| Langkah tunai (urutan kasir Pawoon: terima dulu, baru dibayar; 12 Des 2026) | Terisi bila |
| --- | --- |
| Belum Dibayar (judul kartu "Meneruskan Pesanan" selama `status_sinkron_pos` belum Berhasil, tanpa langkah aktif) | Pesanan dibuat |
| Pesanan Diterima | Kasir menekan terima di POS (tercatat sekali di `log_sinkronisasi`); `status_pesanan` masih Menunggu Pembayaran Tunai |
| Pembayaran Berhasil | `status_pembayaran` = Dibayar (kasir menyelesaikan transaksi, terbaca lewat polling) |
| Selesai | `status_pesanan` = Selesai (bersamaan dengan pembayaran tercatat), tampil paling cepat 2 detik setelah Pembayaran Berhasil (QRIS tetap 5 detik) |

Endpoint status C-07 mengirim penanda boolean "tercatat di POS", tanpa pesan galat dan tanpa isi `log_sinkronisasi`. `status_pesanan` (Pesanan Diterima, Selesai, dst.) dipakai untuk langkah Selesai di C-07, C-11, dan sisi Owner. Judul kartu C-07 mengikuti label langkah aktif pelacak, bukan `status_pesanan`.

### 2.4 Status langganan tenant (`langganan.status`)

| Nilai DB | Label UI | Arti | Akibat bagi Owner | Akibat bagi Customer |
| --- | --- | --- | --- | --- |
| `menunggu` | *(tidak ditampilkan)* | Pembelian (daftar, perpanjang, ganti paket) belum dibayar; tanggal masih kosong. Webhook sukses mengubahnya jadi `aktif` | — | — |
| `aktif` | Aktif | Langganan berlaku | Akses penuh | Menu normal |
| `masa_tenggang` | Masa Tenggang | Jatuh tempo terlewati, belum diperpanjang (durasi **[TBD]**) | Akses dasbor tetap penuh; pengingat di blok Perlu tindakan T-01, banner B-08 di T-13, notifikasi T-15 | Menu normal |
| `berakhir` | Berakhir / Nonaktif | Masa tenggang habis tanpa pembayaran | Akses dasbor dibatasi hanya ke T-13 sampai bayar | C-10 varian "tenant nonaktif" |

```mermaid
stateDiagram-v2
  state "Aktif" as AK
  state "Masa Tenggang" as MTG
  state "Berakhir / Nonaktif" as BR
  [*] --> AK: pembayaran langganan sukses (webhook), atau masa coba gratis dimulai
  AK --> MTG: jatuh tempo terlewati tanpa perpanjangan
  MTG --> AK: dibayar selama masa tenggang
  MTG --> BR: masa tenggang habis tanpa pembayaran
  BR --> AK: dibayar (diaktifkan kembali)
  AK --> [*]
```

**Masa coba gratis** (14 hari, `config('ordexa.langganan.coba_hari')`): satu baris langganan ber-`masa_coba` benar, langsung `aktif` tanpa pembayaran, memakai paket yang direkomendasikan (Basic). `tanggal_berakhir` langsung diisi 14 hari ke depan sejak akun aktif; `outlet_coba` mencatat outlet Pawoon-nya supaya satu outlet hanya bisa mencoba sekali. Sesudah itu langsung Berakhir, tanpa Masa Tenggang.

Transisi dijalankan oleh command terjadwal `CheckSubscriptionStatus` (harian) dan webhook pembayaran. Lihat [modul/owner/langganan.md](modul/owner/langganan.md).

### 2.5 Status tenant (`tenant.status`, diubah manual oleh Super Admin)

| Label UI | Arti | Akibat |
| --- | --- | --- |
| Aktif | Berjalan normal | Normal |
| Ditangguhkan | Dihentikan sementara oleh Super Admin | Customer melihat C-10 varian tenant nonaktif. Dasbor Owner **[TBD]** |
| Nonaktif | Dinonaktifkan oleh Super Admin | Customer melihat C-10 varian tenant nonaktif. Dasbor Owner **[TBD]** |
| *(menunggu pembayaran)* **[Usulan]** | Akun dibuat di P-02, langganan belum dibayar | Belum bisa memakai dasbor. Tidak tampil di label UI mana pun di wireframe |

**Status tenant berbeda dengan status langganan.** Status langganan berubah otomatis mengikuti pembayaran; status tenant diubah manual oleh Super Admin. Jangan menyamakan "Nonaktif" (tenant) dengan "Berakhir" (langganan); lihat inkonsistensi di [keputusan-terbuka.md](keputusan-terbuka.md).

### 2.6 Status koneksi POS (`integrasi_pos.status_koneksi`)

| Label UI | Arti | Tampil di |
| --- | --- | --- |
| Belum terhubung | Belum pernah mengisi kredensial | T-01 (Perlu tindakan), T-04 |
| Terhubung | Autentikasi ke Pawoon berhasil (terdeteksi otomatis) | T-01, T-04 |
| Gagal | Autentikasi gagal (kredensial tidak valid, jaringan, token tidak bisa diperbarui) | T-01, T-04 |
| Nonaktif | Integrasi diputus oleh Owner; kredensial dan token dihapus dari database (outlet dan pemetaan tetap) | T-04 |

Tidak ada tombol "Uji Koneksi"; status diperoleh dari hasil autentikasi saat kredensial disimpan.

### 2.7 Status pemetaan menu ke produk POS

| Label UI | Berlaku pada | Arti | Peringatan? |
| --- | --- | --- | --- |
| Terhubung | Baris produk POS di T-14 | Sudah dipasangkan dengan satu menu Ordexa | Tidak |
| Tidak dihubungkan | Baris produk POS di T-14 | Belum dipasangkan dengan menu mana pun | **Tidak.** Wajar, tidak semua produk kasir dijual lewat Ordexa |
| Terhubung | Badge menu di T-05 | Menu Ordexa sudah punya produk POS | Tidak |
| Belum terhubung | Badge menu di T-05 | Menu Ordexa belum punya produk POS | **Ya.** Menu ini tidak tampil di C-01 sampai terhubung |

Peringatan hanya untuk **menu Ordexa tanpa produk POS**, bukan untuk produk POS tanpa menu.

### 2.8 Status lain

| Jenis | Nilai | Tampil di |
| --- | --- | --- |
| Struk digital (`pesanan.status_struk`) | Menunggu, Terkirim, Gagal | C-09 (alert bila gagal), email |
| Ketersediaan menu (`menu.tersedia`) | Tersedia, Habis | T-05 (toggle), C-01 (baris redup, badge Habis, tidak bisa dipesan) |
| Paket langganan (`paket_langganan.status_paket`) | Aktif, Nonaktif. Nonaktif tidak tampil di P-01, P-03, dan Ubah Paket T-13; tenant yang memakainya tetap berjalan | S-04 (badge), P-01, P-03, T-13 |
| Notifikasi Owner | Belum dibaca (dot primary), Sudah dibaca | T-15 |

### 2.9 Status dan halaman tempat tampilnya (ringkas)

| Status | Nilai | Tampil di |
| --- | --- | --- |
| Pembayaran pesanan | Menunggu, Dibayar, Gagal, Kedaluwarsa | C-05, C-08, C-09, T-03 |
| Pembayaran langganan | Menunggu, Dibayar, Gagal, Kedaluwarsa | P-03, T-13 |
| Langganan tenant | Aktif, Masa Tenggang, Berakhir | T-01 (Perlu tindakan dan Status sistem), T-13, S-01, S-02, S-03 |
| Sinkron POS | Mengirim…, Berhasil, Gagal | T-01, T-02, T-03 |
| Struk digital | Menunggu, Terkirim, Gagal | C-09, email |
| Koneksi POS | Belum terhubung, Terhubung, Gagal, Nonaktif | T-01, T-04 |
| Tenant | Aktif, Ditangguhkan, Nonaktif | S-02, S-03 |

---

## 3. Migrasi

### 3.1 Urutan migrasi

Urutan mengikuti foreign key (induk dulu). Paket dibuat sebelum tenant karena `tenants.id_paket`.

```text
0000_..._create_subscription_plans_table
0000_..._create_tenants_table
0001_..._create_users_table          # + password_reset_tokens, sessions
0001_..._create_cache_table, create_jobs_table
subscriptions → menus → menu_option_groups + menu_options → tables → pos_integrations
→ pos_products → menu_pos_mappings → orders → order_items → payments → sync_logs → notifications
```

### 3.2 Seeder

Paket langganan, akun Super Admin, tenant dan data dummy (Sprint 1): `PlanSeeder`, `SuperAdminSeeder` (di luar komputer pengembang wajib `SEED_ADMIN_EMAIL` dan `SEED_PASSWORD` ≥ 12 karakter), `DemoSeeder` (hanya local/testing). Aman dijalankan ulang.

---

## 4. Matriks kondisi lintas peran

Satu kondisi dan dampaknya di tiap peran. Pakai tabel ini untuk memeriksa konsistensi saat membuat fitur baru.

| Kondisi | Super Admin | Owner | Customer |
| --- | --- | --- | --- |
| Tenant **Ditangguhkan** | Status di S-02, bisa Aktifkan kembali | Akses dasbor **[TBD]**, usulan: hanya pesan penangguhan | C-10 tenant nonaktif |
| Tenant **Nonaktif** (oleh Super Admin) | Status di S-02 | **[TBD]** | C-10 tenant nonaktif |
| Langganan **Masa Tenggang** | Terlihat di S-01 (Daftar tenant), S-02, S-03 | Perlu tindakan di T-01, chip dan banner B-08 di T-13, notifikasi T-15 | Normal, bisa memesan |
| Langganan **Berakhir** | Terlihat di S-02, S-03 | Akses dibatasi ke T-13 | C-10 tenant nonaktif |
| POS **terputus** atau nonaktif | Tidak ada tampilan | T-04 Nonaktif/Gagal, Perlu tindakan dan Status sistem di T-01 | Nonaktif atau Belum terhubung → C-10 tenant nonaktif; Gagal → menu tetap tampil, pesanan diulang lewat retry (KT-48) |
| Kirim ke POS **gagal** | Tidak ada | Banner B-03, tab Gagal Terkirim, Perlu tindakan, notifikasi | Pelacak C-07: langkah "Pesanan Diterima" belum terisi sampai pengiriman berhasil (2.6). Judul kartu Pembayaran Berhasil (QRIS) atau Meneruskan Pesanan (tunai), tanpa pesan galat |
| Menu **habis** | Tidak ada | Toggle di T-05 | Tampil redup, tidak bisa dipesan |
| Menu **belum terhubung** ke produk POS | Tidak ada | Badge dan banner B-04 di T-05, banner B-05 di T-14, notifikasi | Tidak tampil di C-01 sampai terhubung |
| POS **belum terhubung** saat mengisi menu | Tidak ada | Impor dari Pawoon tidak tersedia (T-05 kosong: tombol tidak ditampilkan; T-05 berisi menu: tombol nonaktif), Tambah Manual tetap bisa | Menu belum tampil karena belum terhubung ke produk POS |
| Pesanan tunai **dibatalkan kasir** sebelum pembayaran tuntas | Tidak ada | Tidak pernah muncul | C-07 Dibatalkan **[Usulan]** (KT-41) |
| Pesanan **di-void kasir** setelah lunas | Tidak ada | Tidak ada tab Dibatalkan **[TBD]** | Status Dibatalkan **[TBD]** |
| QRIS dibayar **setelah kedaluwarsa** | Tidak ada | **[TBD]** | **[TBD]**, usulan ditolak atau refund |
| Di **luar jam operasional** | Tidak ada | Mengatur di T-12 | C-10 tenant tutup |
| Kuota paket **hampir penuh** | Batas paket di S-04 | Peringatan di T-13 dan tombol Tambah | Tidak ada |
| Paket **diubah** Super Admin | Edit di S-04 | Berlaku pada pembayaran berikutnya **[TBD]** | Tidak ada |
