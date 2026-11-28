# Modul Sistem: Sinkronisasi POS (tanpa halaman)

Proses otomatis yang meneruskan pesanan Customer ke POS Pawoon, mengulang pengiriman yang gagal, membaca status transaksi dari POS, dan menjaga token akses. Hasilnya hanya terlihat lewat status di T-01, T-02, T-03, T-10, T-15, dan C-07.

Sprint: 4 (dahulukan pengiriman dan polling, karena alur bayar tunai baru tuntas setelah ini). Kode: `Jobs\SendOrderToPos`, `Jobs\SyncOrderStatusFromPos`, `Console\Commands\PollPosTransactions`, `Console\Commands\RefreshPosTokens`, `Services\Pawoon\*`, model `SyncLog`, `Order`, `PosIntegration`, notifikasi `OrderSyncFailedNotification`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| POS-6 | Sistem otomatis mengirim setiap pesanan Customer yang sah (sudah dibayar, atau bayar tunai) ke POS beserta nomor meja, item, jumlah, dan catatan, sehingga POS mencetak struk untuk dapur | Wajib |
| POS-7 | Sistem mengirim data pembayaran digital yang berhasil ke POS agar pencatatan penjualan selaras | Wajib |
| POS-8 | Sistem mencatat log sinkronisasi tiap pesanan (berhasil, gagal, jumlah percobaan, pesan galat) di database. Log **tidak ditampilkan** di antarmuka; Owner melihat hasil per pesanan lewat kolom "Terkirim ke POS" | Wajib |
| POS-9 | Bila gagal, sistem mengulang otomatis dengan jeda bertahap sampai batas waktu (**[TBD]**), memberi notifikasi Owner bila tetap gagal (status Gagal), dan menyediakan tombol kirim ulang manual | Wajib |
| POS-10 | Sistem mencegah pesanan terkirim ganda ke POS saat pengiriman diulang | Wajib |
| POS-12 | Sistem membaca data pesanan dari POS (konfirmasi bayar tunai oleh kasir, pesanan dihapus atau di-void kasir) lewat polling atau webhook bila tersedia. POS tidak menyediakan status dapur | Penting |

---

## 2. Fakta Pawoon Open API

Sumber: Postman collection resmi Pawoon OpenAPI (v1.1.1), disimpan di [docs/referensi/pawoon-openapi.postman_collection.json](../../referensi/pawoon-openapi.postman_collection.json). Contoh respons di dalamnya menjadi sumber respons tiruan `tests/Fixtures/pawoon/`. Base URL (`{{url-openapi}}` di collection) = **`https://open-api.pawoon.com`**, tanpa garis miring di akhir (sumber: dokumentasi resmi Pawoon di Postman, environment "Open API": https://documenter.getpostman.com/view/2468476/UVRGF4ms).

**Tidak ada sandbox.** Pawoon hanya punya server production, sehingga setiap panggilan asli membuat data sungguhan di akun Pawoon yang dipakai (pesanan masuk ke kasir outlet itu). Aturannya:

- Pengembangan lokal dan test otomatis memakai respons tiruan (`PAWOON_FAKE=true`, `tests/Fixtures/pawoon/`).
- Uji alur dengan API asli hanya memakai **akun Pawoon khusus uji** (outlet dan produk dummy), tidak pernah akun tenant sungguhan (KT-61).
- Respons galat `POST /oauth/token` saat kredensial salah berupa JSON berisi stack trace, bukan format `{message, code}`; `PawoonClient` menilai dari status HTTP (`401` = kredensial tidak valid), bukan dari isi pesan.

**[Terverifikasi]** dari collection:

- Open API bisa dipakai pihak ketiga **tanpa persetujuan atau kemitraan khusus** dari Pawoon. Tenant membuat aplikasi di dasbor Pawoon (Application → Create new App) untuk mendapatkan **Application ID** dan **Secret Key**.
- **Token:** `POST /oauth/token` dengan body JSON `grant_type=client_credentials`, `client_id` (Application ID), `client_secret` (Secret Key). Respons: `token_type` Bearer, `expires_in` 31536000 (1 tahun), `access_token`. **Tidak ada `refresh_token`**: memperpanjang = meminta token baru dengan kredensial yang tersimpan.
- **Pagination:** semua endpoint daftar mengembalikan `meta: {count, total, page, per_page}` (default 25 per halaman, parameter `page` dan `per_page`). Klien wajib membaca semua halaman.

| Endpoint | Dipakai untuk | Catatan |
| --- | --- | --- |
| `GET /outlets` | Pilih outlet (T-04) | Memuat `tax_and_services` per outlet |
| `GET /company-sales-types` | Pilih tipe penjualan (T-04) | Ada tipe bawaan **"Open API"** (`mode: online-order`), dipakai sebagai pilihan default **[Usulan]** |
| `GET /company-payment-methods` | Pilih metode bayar QRIS (T-04) | Metode kustom bertipe `others`; Owner membuat metode "QRIS Ordexa" di dasbor Pawoon |
| `GET /products?outlet_id=` | Impor menu, T-14 | `outlet_id` **wajib**. Field: `id`, `name`, `sku`, `price`, `product_category_id`, `sellable`, `has_variant`, `has_modifier`, `updated_at`. Mendukung `is_sellable`, `start_updated_at` |
| `GET /products/categories` | Nama kategori | Produk hanya membawa `product_category_id`; nama diambil dari sini |
| `GET /products/{id}/variants`, `/products/{id}/modifier-groups`, `/modifier-groups/{id}/modifiers` | Belum dipakai di MVP | Lihat TBD opsi menu |
| `POST /orders` (Submit Order) | Kirim pesanan (POS-6, POS-7) | Wajib: `receipt_code` (**dibuat Ordexa**), `outlet_id`, `order_time`, `company_sales_type_id`, `items[]` (`product_id`, `qty`, `price`, `notes`, opsional `modifiers[]`). Opsional: `taxes[]`, `services[]`, `payment` (`amount`, `method` `cash`/`card`/`others`, `company_payment_method_id` wajib bila `others`), `feature_flags.order_accepted_type` (`auto` / `manual`). Respons `data.id` = id transaksi |
| `PUT /orders/status` | Tidak dipakai | Hanya status pengiriman/kurir; **tidak ada status dapur** |
| `GET /transactions` | Polling (POS-12) | Filter: `outlet_id`, `start_device_timestamp`, `end_device_timestamp`, `void_id`, `page`. Field: `id`, `receipt_code`, `void_id`, `void_receipt_code`, `online_order_status`, `deleted_at`. **Tanpa filter `receipt_code` atau `id`** |
| `GET /transactions/{id}/payments` | Konfirmasi bayar tunai | Ada baris pembayaran = kasir sudah menerima pembayaran |

- **Tidak ada webhook.**
- Arti `order_accepted_type` dari dokumentasi Update Order Status: `SUBMITTED` = pesanan masuk POS dan menunggu diterima/ditolak (**Pay at Cashier**); `ACCEPTED` = pesanan masuk dan sudah dibayar sebelumnya.

**[Asumsi]** belum diverifikasi dengan akun uji:
- Pencetakan struk otomatis di kasir saat pesanan masuk.
- Penghapusan pesanan oleh kasir terbaca lewat `deleted_at` atau `void_id` di `GET /transactions`.
- Field pemicu status Selesai (kasir menutup transaksi).
- Pawoon menolak `receipt_code` ganda (dasar idempotensi POS-10).

**[Batasan]** bila kemampuan API ternyata berbeda dari dokumentasi (khususnya cetak struk otomatis dan pembacaan status), alur integrasi disesuaikan. Integrasi hanya mengirim pesanan dan pembayaran serta membaca produk dan status; tidak mengubah data atau konfigurasi POS di luar itu.

---

## 3. Alur di balik layar

```mermaid
sequenceDiagram
  participant C as Customer
  participant P as Platform
  participant M as Midtrans
  participant S as POS Pawoon
  participant K as Kasir dan Dapur
  participant E as Email
  participant O as Owner
  C->>P: Checkout (email, metode QRIS)
  P-->>C: Pesanan Menunggu Pembayaran, tampil QRIS
  C->>M: Bayar QRIS
  M->>P: Webhook pembayaran sukses
  P-->>C: Status Pesanan Diterima
  P->>E: Kirim struk digital
  P->>S: Kirim pesanan dan pembayaran (cegah kirim ganda)
  alt Pengiriman berhasil
    S->>K: Cetak struk nota
    S-->>P: Data transaksi dari POS (polling)
    P-->>C: Status diperbarui
  else Pengiriman gagal
    P->>S: Coba kirim ulang otomatis (jeda bertahap sampai batas waktu)
    P-->>O: Notifikasi di T-02 bila tetap gagal
    O->>P: Kirim Ulang atau input manual di POS
  end
```

### 3.1 Pemrosesan di POS dan dapur (PRD 7.5)

1. Pesanan sah masuk ke POS lewat API.
2. POS mencetak struk nota di kasir.
3. Struk diteruskan ke dapur dan langsung diproses.
4. Dapur menyiapkan, pesanan disajikan ke meja.
5. Kasir menutup transaksi di POS. Status **Selesai** dibaca lewat polling `GET /transactions` (field pemicu dikonfirmasi saat implementasi). Owner tidak memperbarui status manual.
6. Owner memantau pesanan, status sinkron, dan laporan di dasbor.

---

## 4. Kapan pesanan dikirim ke POS

| Jenis | Saat pengiriman |
| --- | --- |
| QRIS | Setelah webhook Midtrans sukses (pesanan lunas), beserta data pembayaran (POS-7) memakai metode bayar kustom tenant (misalnya "QRIS Ordexa") |
| Tunai | Langsung setelah pesanan dibuat, sebagai pesanan **belum dibayar**. Setelah kasir mengonfirmasi, Ordexa membaca statusnya (log "Kirim pembayaran" atau "Baca status") dan pesanan tampil di T-02 |

Pesanan QRIS yang belum lunas **tidak** diteruskan (termasuk selama di C-08).

Data yang dikirim: outlet, tipe penjualan (dari `integrasi_pos`), nomor meja, item (via `id_produk_pos` dari pemetaan), jumlah, catatan. Pemetaan menu wajib ada; menu tanpa pemetaan tidak bisa dipesan sehingga tidak ada pesanan yang tertahan karena belum dipetakan.

`receipt_code` = `kode_pesanan` Ordexa (`ODX-xxxx`), dibuat Ordexa sesuai dokumentasi Submit Order. `feature_flags.order_accepted_type` **[Usulan]** (KT-49, verifikasi dengan akun uji): **QRIS** = `auto` dengan blok `payment` (`method: others`, `company_payment_method_id` = metode "QRIS Ordexa" tenant, `amount` = total dibayar); **tunai** = `manual` tanpa blok `payment`, sehingga masuk POS sebagai `SUBMITTED` (bayar di kasir).

---

## 5. Pengiriman gagal dan percobaan ulang (PRD 7.6)

1. Pesanan sah dibuat tetapi pengiriman ke POS gagal (koneksi terputus, kredensial tidak valid).
2. `SendOrderToPos` mencoba ulang otomatis dengan **jeda bertahap** sampai batas waktu. Selama itu kolom Terkirim ke POS menampilkan **Mengirim…**. Usulan jeda 1, 5, 15 menit, batas 1 jam **[TBD]**.
3. Batas waktu tercapai dan masih gagal: status sinkron **Gagal** → tab Gagal Terkirim T-02, blok Perlu tindakan T-01, banner B-03 di T-02, notifikasi T-15 (`OrderSyncFailedNotification`), supaya pesanan tidak terlewat dapur.
4. Owner memperbaiki penyebab (misalnya kredensial di T-04) lalu **Kirim ulang** dari T-02, atau menginput pesanan manual di POS.
5. **Idempotensi (POS-10):** sistem mencocokkan pesanan yang sama sebelum mengirim ulang; tidak boleh membuat pesanan ganda di POS. Pencocokan memakai `receipt_code` = `kode_pesanan` yang sama di setiap percobaan, dan `id_pesanan_pos` disimpan dari respons `data.id`; bila `id_pesanan_pos` sudah ada, pesanan tidak dikirim lagi. Perilaku Pawoon terhadap `receipt_code` ganda belum diverifikasi.
6. Semua percobaan tercatat di `log_sinkronisasi` (status, jumlah percobaan, pesan galat dari Pawoon, waktu) untuk penelusuran pengembang. **Tidak ada halaman log** (T-11 dihapus 10 Nov 2026; kode T-11 tidak dipakai ulang).

Customer tetap melihat **Pesanan Diterima** walau kirim ke POS gagal, karena sudah bayar.

Keandalan (NFR): pesanan sah tidak boleh hilang saat POS tidak bisa dihubungi. Job dipakai agar gagal kirim tidak memblokir respons ke Customer.

---

## 6. Sinkronisasi dari POS (polling)

- Command terjadwal `PollPosTransactions` men-dispatch Job `SyncOrderStatusFromPos` per tenant yang terhubung; Job membaca `GET /transactions` (interval `config('pawoon.poll_interval')`, **[TBD]**).
- Dipakai untuk: konfirmasi pembayaran tunai oleh kasir (→ Pesanan Diterima, tampil di T-02, kirim struk email), pesanan dihapus kasir (→ Dibatalkan untuk Customer, tidak pernah tampil di Owner), dan transaksi ditutup (→ Selesai).
- Karena `GET /transactions` tidak bisa difilter `receipt_code` atau `id`, Job membaca jendela waktu sejak polling terakhir (`outlet_id` + `start_device_timestamp` / `end_device_timestamp`, semua halaman), lalu mencocokkan `id` dengan `id_pesanan_pos`.
- Konfirmasi bayar tunai: transaksi punya baris di `GET /transactions/{id}/payments` **[Usulan]** (KT-43).
- Pawoon tidak punya status dapur; platform memang tidak memakai Diproses / Siap Disajikan.

---

## 7. Token dan kredensial

- Token akses disimpan terenkripsi di `integrasi_pos` (`access_token_terenkripsi`, `token_kedaluwarsa`), bukan di cache, supaya T-04 bisa menampilkan "Token akses aktif s.d. ...".
- Token diperpanjang otomatis oleh `PawoonAuthService`: Command harian `RefreshPosTokens` untuk token yang mendekati kedaluwarsa, dan sekali coba ulang saat API membalas 401.
- Bila token tidak bisa diperbarui (kredensial dicabut), status koneksi menjadi Gagal dan Owner diminta Ganti Kredensial di T-04 (muncul di Perlu tindakan T-01).
- Kredensial disimpan terenkripsi (`encrypted` cast) dan tidak pernah ditampilkan utuh.
- Kredensial, token, dan header `Authorization` **tidak pernah dicatat**: tidak di `log_sinkronisasi`, log Laravel, maupun pesan galat. `PawoonClient` menyaringnya sebelum mencatat, dan model `PosIntegration` memakai `$hidden` supaya nilainya tidak ikut saat model diubah jadi JSON.
- Saat Owner memutus integrasi (T-04), kredensial dan token **dihapus dari database**, tidak hanya diberi status Nonaktif. Command `RefreshPosTokens` dan `PollPosTransactions` melewati tenant Nonaktif.
- Enkripsi memakai `APP_KEY`. Bila `APP_KEY` hilang atau berganti, kredensial dan token tidak bisa didekripsi; status koneksi tenant menjadi Gagal dan Owner harus memasukkan ulang kredensial di T-04.
- `config/pawoon.php` menyimpan base URL, timeout, jeda retry, interval polling, dan saklar respons tiruan ([struktur-kode.md](../../struktur-kode.md) 11); kredensial dan token milik tenant ada di tabel `integrasi_pos`, bukan `.env`.
- Galat dari Pawoon diklasifikasi di `PawoonClient`: 401/403 = kredensial tidak valid (status koneksi Gagal, tidak diulang); timeout, 429, 5xx = diulang sesuai jeda retry; 4xx lain = Gagal dengan pesan galat Pawoon di `log_sinkronisasi`.

---

## 8. TBD modul ini

- Jeda dan batas waktu retry (usulan 1, 5, 15 menit, batas 1 jam).
- Interval polling `GET /transactions`.
- Field pemicu status Selesai.
- Perlakuan pesanan tunai yang dihapus kasir di sisi Customer (Dibatalkan atau tetap menunggu).
- Pesanan QRIS lunas lalu di-void kasir.
- Pembatalan atau perubahan pesanan yang sudah terkirim ke POS dan struknya sudah tercetak.
- Verifikasi usulan `order_accepted_type` (QRIS `auto`, tunai `manual`) dengan akun uji.
- Pajak dan service outlet (`tax_and_services`) terhadap harga Ordexa dan nominal QRIS.
- Opsi menu Ordexa dikirim sebagai `notes` item atau dipetakan ke modifier Pawoon.
- Perilaku saat integrasi diputus Owner: pesanan baru tidak dikirim ke POS; apakah Customer masih bisa memesan.
- Target waktu pengiriman ke POS (NFR performa).
