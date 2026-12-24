# Modul Owner: Pengaturan POS Kasir (T-04, T-14)

Satu halaman dengan dua tab: **Koneksi (T-04)** dan **Pemetaan Menu (T-14)**. MVP hanya terintegrasi dengan POS Pawoon. Owner menghubungkan akun Pawoon, memilih outlet dan pengaturan pencatatan pesanan, lalu memetakan produk Pawoon ke menu Ordexa.

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| T-04 | Pengaturan POS Kasir: Koneksi | Tab 1 dari 2 | Desktop | Owner | `/dashboard/pos` |
| T-14 | Pengaturan POS Kasir: Pemetaan Menu | Tab 2 dari 2 | Desktop | Owner | `/dashboard/pos/pemetaan` |

Tidak ada tab Log Sinkronisasi (T-11 dihapus 10 Nov 2026; lihat [sinkron-pos.md](../sistem/sinkron-pos.md)).

Sprint: 2 (koneksi dikerjakan paling dulu). Kode: `Owner\PosConnectionController`, `Owner\PosMappingController`, `Services\Pawoon\*`, model `PosIntegration`, `PosProduct`, `MenuPosMapping`; view `owner/pos/connection`, `owner/pos/mapping`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| POS-1 | Owner dapat membuka menu Pengaturan POS Kasir (MVP: khusus Pawoon) | Wajib |
| POS-2 | Owner memasukkan Application ID dan Secret Key Pawoon; sistem menyimpannya terenkripsi dan mengautentikasi lewat OAuth2 client credentials | Wajib |
| POS-3 | Setelah autentikasi berhasil, sistem mengambil daftar outlet, tipe penjualan, dan metode bayar dari akun Pawoon; Owner memilih outlet tujuan, tipe penjualan, dan metode bayar untuk mencatat pesanan Ordexa di Pawoon | Wajib |
| POS-4 | Status koneksi (terhubung atau gagal) tampil otomatis berdasarkan hasil autentikasi, dengan pesan galat jelas, **tanpa aksi "uji koneksi"** | Wajib |
| POS-5 | Owner mengimpor daftar produk dari POS lewat API, lalu menghubungkan setiap produk dengan item menu, otomatis (kemiripan nama) atau manual. Daftar produk bisa diperbarui kapan saja tanpa menghapus pemetaan yang ada | Wajib |
| POS-11 | Owner dapat memutus/menonaktifkan integrasi, atau mengganti Application ID dan Secret Key (hubungkan ulang) kapan saja | Penting |
| POS-13 | Di halaman pemetaan: ringkasan jumlah produk POS dan menu terhubung, peringatan bila ada menu Ordexa tanpa produk POS, produk baru tampil sebagai baris baru saat diperbarui. Produk POS tanpa menu bukan kesalahan | Penting |
| MNU-6 | (teks lengkap di [menu.md](menu.md)) satu menu ↔ satu produk POS; menu tanpa produk POS tidak tampil di Customer | Wajib |

Kebutuhan pengiriman pesanan ke POS (POS-6 s.d. POS-10, POS-12) ada di [sinkron-pos.md](../sistem/sinkron-pos.md).

---

## 2. T-04 Koneksi

Alur: belum terhubung → form kredensial → memverifikasi → pilih outlet dan pengaturan pesanan → terhubung → (nonaktif / diputus).

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Belum terhubung | `T-04 · Koneksi POS (belum terhubung)` | Belum pernah mengisi kredensial | Form Application ID dan Secret Key kosong, tautan Cara mendapatkan Application ID & Secret Key | Hubungkan (nonaktif sampai keduanya terisi) |
| Form terisi | `T-04 · Koneksi POS (form terisi)` | Kredensial diisi | Field terisi, Secret Key tersamar | Hubungkan: memverifikasi |
| Form terisi, pertama kali | `T-04 · Koneksi POS (form terisi, pertama kali)` | Onboarding langkah 2 | Sama, dengan banner B-01 | Hubungkan |
| Panduan kredensial | `T-04 · Panduan Kredensial Pawoon (modal)` | Tautan panduan | Langkah mendapatkan Application ID dan Secret Key di dasbor Pawoon (Aplikasi > Marketplace > Open API) | Tutup |
| Memverifikasi | `T-04 · Koneksi POS (menghubungkan)` | Setelah Hubungkan | Loading pada tombol | Otomatis ke pilih outlet bila valid |
| Gagal **[Usulan]** | tidak digambar | Autentikasi gagal | Status Gagal dengan pesan galat jelas | Perbaiki kredensial |
| Pilih outlet dan pesanan | `T-04 · Hubungkan POS: Outlet & Pesanan` | Autentikasi berhasil | Outlet tujuan (`GET /outlets`), Tipe penjualan (`GET /company-sales-types`), Metode bayar QRIS (`GET /company-payment-methods`) | Simpan dan Mulai Sinkron: terhubung. Kembali |
| Baru terhubung | `T-04 · Koneksi POS (baru terhubung)` | Setelah Simpan dan Mulai Sinkron | Ringkasan read-only, toast POS terhubung, banner B-06. Onboarding: hanya banner setup "Langkah 2 selesai · Berikutnya: Tambah menu beserta kategorinya", tanpa B-06 | Impor Menu: T-05 (modal). Lanjut ke langkah 3: T-05 |
| Terhubung | `T-04 · Koneksi POS` | Koneksi aktif | Pill status Terhubung + outlet, "Token akses aktif sampai ...", Application ID dan Secret Key read-only tersamar, ringkasan pencatatan pesanan di Pawoon (tiga baris data: Outlet tujuan, Tipe penjualan, Metode bayar untuk QRIS; tanpa teks petunjuk), tombol Ganti Kredensial dan Putuskan Integrasi | Ganti Kredensial: form. Putuskan: konfirmasi |
| Konfirmasi putus | `T-04 · Putuskan Integrasi (konfirmasi)` | Putuskan Integrasi | Dialog konfirmasi (tombol danger) | Putuskan: nonaktif, dan Application ID, Secret Key, serta access token **dihapus dari database**. Batal |
| Nonaktif | `T-04 · Koneksi POS (nonaktif)` | Integrasi diputus | Pill status Nonaktif, banner B-07, ajakan hubungkan ulang; kartu Kredensial berisi isian Application ID dan Secret Key kosong dengan tombol **Hubungkan** | Hubungkan dari kartu: lanjut pilih outlet. Hubungkan Lagi di banner: form |
| Toast | `Toast · POS terhubung` (memutus integrasi tanpa toast) | Setelah aksi | Pesan singkat | |

Aturan:
- Verifikasi **otomatis** saat kredensial disimpan (`POST /oauth/token`). **Tidak ada tombol Uji Koneksi.** Hasil langsung Terhubung atau Gagal.
- Kredensial disimpan terenkripsi dan tidak pernah ditampilkan utuh lagi (boleh 4 karakter akhir).
- **Putuskan Integrasi menghapus kredensial**, bukan hanya mengubah status: Application ID, Secret Key, dan access token dikosongkan dari `integrasi_pos`. Pilihan outlet, tipe penjualan, metode bayar, produk POS, dan pemetaan menu **tidak dihapus**. Hubungkan ulang berarti memasukkan kredensial lagi lewat form. Command `RefreshPosTokens` dan `PollPosTransactions` melewati integrasi Nonaktif.
- ID dan nama outlet, tipe penjualan, serta metode bayar disimpan saat Owner memilih (KT-88), jadi kartu Terhubung tidak memanggil Pawoon dan tetap terisi saat koneksi Gagal atau Nonaktif.
- Outlet, tipe penjualan, dan metode bayar **tidak bisa diedit** di tampilan Terhubung. Untuk mengubahnya, perbarui data di dasbor Pawoon lalu Ganti Kredensial.
- Token akses diperpanjang otomatis oleh Ordexa (lihat [sinkron-pos.md](../sistem/sinkron-pos.md)).
- Pembayaran QRIS dicatat di Pawoon memakai satu metode bayar kustom (misalnya "QRIS Ordexa") yang dibuat tenant di akun Pawoon-nya. Pilihan di T-04 tidak memuat "Kartu" dan "Tunai" bawaan Pawoon (disaring dari namanya, 6 Des 2026).
- Memutus integrasi menghentikan pengiriman pesanan ke POS. Selama integrasi Nonaktif atau Belum terhubung, Customer melihat C-10 varian tenant nonaktif; saat Gagal, menu tetap tampil dan pesanan diulang lewat retry (KT-48, diputuskan 2 Des 2026).
- B-06 teks bergantung kondisi: belum ada menu → ajakan impor; ada menu belum terhubung → ajakan memetakan. Selama banner setup tampil, B-06 disembunyikan. Bila semua menu sudah terhubung, B-06 juga tidak tampil; cukup toast.
- Status koneksi: Belum terhubung, Terhubung, Gagal, Nonaktif ([data-dan-status.md](../../data-dan-status.md) 2.6).

---

## 3. T-14 Pemetaan Menu

Tujuan: menghubungkan produk POS (hasil impor) dengan item menu Ordexa agar pesanan terbaca benar oleh POS.

Menu dari **Impor dari Pawoon** sudah terhubung otomatis, jadi T-14 terutama dipakai untuk **menu yang ditambah manual** dan untuk menghubungkan produk baru. Daftar produk di T-14 dan modal impor berasal dari **cache yang sama** (`PosProduct`).

**Arah pemetaan:** baris tabel = **produk Pawoon**, dropdown = **menu Ordexa**. Satu produk POS ↔ satu menu. Kolom: Produk Pawoon (nama, kode, kategori), Harga, Menu Ordexa, Status. Ringkasan di atas tabel, misalnya "64 produk Pawoon · 10 dari 12 menu Ordexa terhubung · 6 Nov 2026, 08.05".

### 3.1 Alur (PRD 7.4b)

1. Owner membuka tab Pemetaan Menu. Bila daftar produk kosong, Owner menekan "Impor Produk dari POS". Sistem menampilkan proses impor, lalu semua produk berstatus "Tidak dihubungkan" dan peringatan bahwa menu Ordexa belum punya produk POS.
2. Owner menekan "Cocokkan Otomatis". Sistem mengisi pasangan berdasarkan kemiripan nama; baris yang cocok jadi "Terhubung". Produk tanpa padanan tetap "Tidak dihubungkan" (normal).
3. Owner memeriksa, bisa mengganti pilihan lewat dropdown (menu yang sudah dipakai ditandai "sudah terpakai"), lalu "Simpan Pemetaan". Berlaku setelah disimpan.
4. Saat produk di Pawoon bertambah, Owner menekan "Perbarui Produk dari POS". Produk baru muncul sebagai baris baru "Tidak dihubungkan"; pemetaan lama tidak berubah.
5. Peringatan hanya muncul bila ada menu Ordexa tanpa produk POS.

```mermaid
flowchart TD
  T14["T-14 Pemetaan Menu"] -->|"Impor Produk dari POS (daftar kosong)"| IMP(["Mengimpor produk"])
  IMP --> T14B["T-14 baru diimpor, semua Tidak dihubungkan"]
  T14B -->|"Cocokkan Otomatis"| T14C["T-14 hasil pencocokan, Terhubung (belum tersimpan)"]
  T14C -->|"Simpan Pemetaan"| T05["T-05 Menu"]
  T14 -->|"Perbarui Produk dari POS"| T14D["T-14 produk baru sebagai baris baru"]
```

### 3.2 Tabel state

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Belum ada produk | `T-14 · Pemetaan Menu (belum ada produk)` | Koneksi baru berhasil, belum pernah ambil produk (baik lewat T-14 maupun Impor Menu di T-05) | Empty state menjelaskan perlunya impor | Impor Produk dari POS |
| Mengimpor | `T-14 · Pemetaan Menu (mengimpor produk)` | Setelah tombol impor | Loading penuh halaman, tanpa tabel | Otomatis lanjut |
| Baru diimpor | `T-14 · Pemetaan Menu (baru diimpor)` | Impor pertama selesai | "64 produk Pawoon berhasil diimpor · 0 dari 12 menu Ordexa terhubung". Banner warning "12 menu Ordexa belum punya produk POS". **Semua baris** Tidak dihubungkan, dropdown kosong ("Pilih menu Ordexa"). **Cocokkan Otomatis** (primary), Simpan Pemetaan nonaktif. Perbarui Produk **tidak** tampil | Cocokkan Otomatis. Isi dropdown manual |
| Hasil cocok otomatis | `T-14 · Pemetaan Menu (hasil pencocokan otomatis)` | Setelah Cocokkan Otomatis, belum disimpan | Baris yang cocok Terhubung (semua 12 menu). Produk tanpa padanan tetap Tidak dihubungkan. Banner sukses hasil cocok. Simpan aktif, Cocokkan tetap aktif | Ganti dropdown. Simpan Pemetaan |
| Semua terhubung | `T-14 · Pemetaan Menu (semua terhubung)` | Setelah Simpan | "12 dari 12 menu Ordexa terhubung", tanpa banner peringatan, toast Pemetaan disimpan. Onboarding: "Langkah 4 selesai · Berikutnya: Atur meja dan unduh kode QR" | Perbarui Produk dari POS |
| Ada menu belum terhubung | `T-14 · Pemetaan Menu` | Ada menu Ordexa tanpa produk POS | "10 dari 12". Banner warning menyebut nama menu. Baris belum terhubung di atas | Pilih menu, Cocokkan Otomatis, Simpan. Perbarui Produk: toast tanpa perubahan |
| Setelah diperbarui | `T-14 · Pemetaan Menu (setelah perbarui produk)` | Perbarui Produk dari kondisi semua terhubung | "66 produk Pawoon". Banner info "2 produk baru ditemukan di Pawoon: ...". Produk baru di atas sebagai Tidak dihubungkan. Pemetaan lama tetap | Hubungkan produk baru lalu Simpan |
| Harga mengikuti Pawoon | `T-14 · Pemetaan Menu (harga mengikuti Pawoon)` | Harga menu berubah sesudah Simpan Pemetaan atau Perbarui Produk | Banner peringatan "n menu mengikuti harga baru dari Pawoon: nama." Tampil sekali, juga di T-05 | |
| Belum ada menu Ordexa **[Usulan]** | tidak digambar | Belum ada menu sama sekali | Empty state "Belum ada menu di Ordexa", tombol **Impor dari Pawoon** (membuka modal di T-05) dan tautan Tambah Menu | |
| Toast | `Toast · Pemetaan disimpan`, `Toast · Produk diperbarui`, `Toast · Semua menu terhubung`, `Toast · Produk Pawoon tersisa`, `Toast · Tidak ada pasangan baru` | Setelah aksi | Pesan singkat. Cocokkan Otomatis yang menghasilkan perubahan memakai banner sukses, tanpa toast. Tanpa perubahan: hijau "Semua menu sudah terhubung" bila semua menu dan semua produk Pawoon terhubung; biru "Semua menu Ordexa sudah terhubung. 1 produk Pawoon belum ada di menu: nama produk." bila masih ada produk Pawoon tersisa (lebih dari 3 cukup angkanya); biru "Tidak ada pasangan baru. Pilih sisanya secara manual." bila masih ada menu belum terhubung | |

Ringkasan state (versi singkat): Belum ada produk → Mengimpor → Baru diimpor → Hasil Cocokkan Otomatis → Tersimpan (semua terhubung) / Ada menu belum terhubung → Setelah diperbarui.

### 3.3 Aturan inti

1. **Yang diperingatkan hanya menu Ordexa tanpa produk POS**, karena menu itu tidak tampil di C-01 sampai terhubung (mencegah pesanan yang tidak bisa diteruskan, POS-6). Produk POS tanpa menu **bukan kesalahan**; status netral "Tidak dihubungkan" (garis putus-putus, tanpa warna peringatan).
2. **Jumlah produk POS dan menu Ordexa tidak harus sama** (contoh 64 vs 12). Ringkasan membuat selisih terlihat.
3. **Cocokkan Otomatis** mengikuti nama produk Pawoon: nama yang sama persis dipasangkan, walaupun sedang terpasang atau dipilih ke yang lain. Nama yang hanya mirip cuma mengisi yang masih kosong, jadi pilihan manual bernama beda tidak ditimpa. Nama kembar dibiarkan. Tombolnya selalu aktif, dan hasilnya baru berlaku setelah **Simpan Pemetaan**. Berlaku untuk **semua halaman** pagination.
4. Dropdown berisi menu Ordexa; menu yang sudah dipakai produk lain ditandai "sudah terpakai".
5. Setelah Cocokkan Otomatis, baris yang cocok **seragam Terhubung**. Tidak ada status perantara seperti "disarankan".
6. **Perbarui Produk dari POS** hanya menambah produk baru, **tidak menghapus** pemetaan, dan mengisi deskripsi serta foto menu terpetakan yang masih kosong ([menu.md](menu.md) 4.3). Tombol hanya tampil bila daftar produk sudah ada (tidak di state Baru diimpor dan Hasil cocok otomatis). Harga menu terpetakan juga disamakan, saat Perbarui Produk maupun saat Simpan Pemetaan ([menu.md](menu.md) 4.3 aturan 14).
7. Produk POS yang terhubung lalu dihapus atau diganti nama di Pawoon **[TBD]**: usulan baris ditandai "Tidak ada di POS" dan menu terkait dianggap belum terhubung sampai dipilih ulang. Pengecualian: bila Pawoon memberi id baru untuk produk yang diedit dan SKU-nya sama (atau bila SKU ikut berganti, namanya sama), terisi, serta tunggal di kedua sisi, pasangan menu pindah otomatis ke produk baru saat "Perbarui Produk dari POS". Perpindahan itu berjalan diam-diam (tanpa banner) dan nama grup serta pilihan Varian yang diubah Owner ikut dibawa ke grup baru. Bila Pawoon membalas tanpa satu pun produk padahal cache berisi, pembaruan dianggap gagal (toast galat) dan cache tidak diubah, supaya gangguan Pawoon tidak menyembunyikan semua menu dari pelanggan. Produk hanya diperbarui saat Owner menekan tombolnya; tidak ada sinkron terjadwal (TBD: KT-22).
8. Satu menu hanya ke satu produk POS. Produk bervarian diwakili **induknya**: baris induk memuat "n varian" di samping kode, baris varian tidak ditampilkan dan tidak bisa dipetakan, dan menu mendapat grup Varian ([menu.md](menu.md) 4.3 aturan 11) **[Usulan]** (KT-21).
9. Badge "Belum terhubung" di T-05 = sumber yang sama dengan peringatan T-14.
10. Pagination 7 baris; produk Tidak dihubungkan di atas; **pilihan dropdown yang belum disimpan bertahan antarhalaman**; Simpan Pemetaan menyimpan perubahan dari semua halaman; ringkasan menghitung total.

Pintu masuk T-14: kartu langkah 4 di P-06, banner dan badge di T-05 ("Petakan di Pengaturan POS"), notifikasi T-15 ("menu belum punya produk POS"), dan tab langsung.

---

## 4. Komponen UI

`connection-header`, `credentials-form`, `credentials-card`, `connect-step`, `connected-card`, `status-pill-pos` (4 status, menggantikan `connection-badge`), `secret-input`, `mapping-table`, banner B-05, B-06, B-07, `confirm-dialog` (danger). Lihat [design.md](../../design.md) 8.2, 8.7, 8.10, 9.4.

---

## 5. TBD modul ini

- Produk POS dihapus atau diganti nama di Pawoon.
- Pemetaan satu menu ke banyak produk (tetap 1:1 untuk MVP).
- Algoritma "kemiripan nama" (ambang kecocokan).
- Skema tabel cache produk POS.
- Endpoint `GET /products` dan `GET /products/categories` belum termasuk daftar endpoint yang "terverifikasi" di PRD (yang terverifikasi hanya outlets, sales types, payment methods, orders); konfirmasi saat implementasi.
