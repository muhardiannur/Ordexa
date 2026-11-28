# Modul Owner: Menu (T-05, T-06, Impor dari Pawoon)

Owner mengelola item menu: menambah manual lewat drawer (T-06) atau mengimpor produk Pawoon menjadi menu (modal impor). Kategori hanya atribut item. Menu yang belum dipetakan ke produk POS tidak tampil ke Customer.

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| T-05 | Manajemen Menu | Halaman penuh + modal Impor Menu dari Pawoon | Desktop | Owner | `/dashboard/menu` |
| T-06 | Form Item Menu | Drawer di atas T-05 | Desktop | Owner | `/dashboard/menu/baru`, `/dashboard/menu/{id}/ubah` |
| — | Modal Impor Menu dari Pawoon | Modal di atas T-05 | Desktop | Owner | `GET /dashboard/menu/impor/produk`, `POST /dashboard/menu/impor` (middleware `pos.connected`) |

Sprint: 2 (impor menu dan varian Penting, boleh digeser). Kode: `Owner\MenuController`, `Owner\MenuImportController`, `Services\Menu\MenuImporter`, `Services\Pawoon\PawoonProductService`, model `Menu`, `MenuOption`, `PosProduct`, `MenuPosMapping`; view `owner/menu/index`, `owner/menu/form`, `owner/menu/import-modal`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| MNU-1 | Owner menentukan kategori pada setiap item menu (makanan, minuman, camilan, ...) saat menambah atau mengubah item | Wajib |
| MNU-2 | Owner menambah, mengubah, dan menghapus item menu (nama, deskripsi, harga, foto) | Wajib |
| MNU-3 | Owner menandai item menu tersedia atau habis | Wajib |
| MNU-4 | Owner menambahkan opsi atau varian (ukuran, tingkat kepedasan, topping) | Penting |
| MNU-5 | Item menu ditampilkan dikelompokkan per kategori dan diurutkan berdasarkan nama | Penting |
| MNU-6 | Owner menghubungkan setiap item menu dengan produk POS agar pesanan terbaca benar oleh POS (lihat POS-5). Satu item menu ↔ satu produk POS; item yang belum punya produk POS **tidak ditampilkan di menu Customer** sampai dipetakan | Wajib |
| MNU-7 | Owner mengimpor produk Pawoon menjadi item menu tanpa input ulang. Owner memilih produk; sistem mengambil **nama, kategori, dan harga**, membuat item baru berstatus tersedia, tanpa foto, deskripsi, dan opsi, lalu **langsung menghubungkannya ke produk asal**. Hanya setelah POS terhubung, mengikuti sisa kuota menu paket, tidak mengubah menu yang ada. Tambah manual (MNU-2) tetap tersedia | Penting |

Halaman pemetaan (T-14) ada di [pengaturan-pos.md](pengaturan-pos.md).

---

## 2. Aturan menu umum

- Kategori hanya atribut pada item (Kopi, Non-Kopi, Makanan, Camilan, ...). **Tidak ada halaman kelola kategori.**
- Daftar dikelompokkan per kategori (dengan jumlah menu) dan diurutkan berdasarkan nama. Urutan sama dipakai di C-01.
- Item **Habis** tetap tampil di menu Customer tetapi tidak bisa dipesan.
- Kolom **Pemetaan POS** menampilkan badge **Terpetakan** atau **Belum dipetakan** (warning).
- Bila ada menu belum dipetakan, banner B-04 menjelaskan bahwa menu itu belum tampil ke pelanggan, dengan tautan **Petakan di Pengaturan POS** ke T-14.
- Batas jumlah menu mengikuti paket langganan, termasuk menu hasil impor.
- Dua cara membuat menu: **Tambah Menu** (manual, T-06) dan **Impor dari Pawoon**. Keduanya menghasilkan data menu yang sama; tidak ada penanda asal menu di tabel **[Usulan]**.
- Pagination 5 item per halaman; judul kategori tampil lagi di tiap halaman **[Usulan]**; ringkasan "menu" dan "habis" menghitung total.

```mermaid
flowchart TD
  T05["T-05 Menu"] -->|"+ Tambah Menu atau Ubah"| T06["T-06 Form Item Menu"]
  T05 -->|"Impor dari Pawoon (POS terhubung)"| IMP0(["Modal Impor: pilih produk, Impor n Menu"])
  IMP0 -->|"menu baru tersedia dan langsung terhubung"| T05
  T06 -->|"isi kategori, opsi, pemetaan POS, Simpan"| T05
  T05 -->|"toggle Tersedia"| TOG(["Menu tersedia atau habis"])
  T05 -->|"badge Belum dipetakan"| T14["T-14 Pemetaan Menu"]
```

---

## 3. T-05 Manajemen Menu

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada menu | `T-05 · Menu` | Ada menu | Tombol Impor dari Pawoon dan Tambah Menu di header, ringkasan "12 menu · 1 habis", pencarian, filter kategori dan status, banner B-04, tabel per kategori (Menu, Kategori, Harga, Opsi, Pemetaan POS, Tersedia, Aksi) | Impor: modal. Tambah Menu: T-06 tambah. Ubah: T-06 ubah. Hapus: konfirmasi. Toggle Tersedia. Petakan di Pengaturan POS: T-14 |
| Ditandai habis | `T-05 · Menu (Latte ditandai habis)` | Toggle dimatikan | Baris redup, jumlah "habis" bertambah, toast | |
| Belum ada menu | `T-05 · Menu (belum ada menu)` | Belum ada menu, POS terhubung | Empty state "Impor produk dari Pawoon atau tambah menu sendiri." dengan primary **Impor dari Pawoon** dan secondary **Tambah Manual** | Impor: modal (memuat produk). Tambah Manual: T-06 |
| Belum ada menu, POS belum terhubung | `T-05 · Menu (belum ada menu, POS belum terhubung)` | Belum ada menu dan POS belum terhubung | Deskripsi "Tambah menu sendiri, atau hubungkan POS Kasir untuk impor dari Pawoon.", satu tombol primary **Tambah Manual** (tombol Impor dari Pawoon **tidak ditampilkan**), tautan **Hubungkan POS Kasir →** | Tambah Manual: T-06. Tautan: T-04 |
| Setelah tambah | `T-05 · Menu (setelah tambah)` | Simpan di T-06 tambah | Menu baru, toast Menu ditambahkan | |
| Setelah ubah | `T-05 · Menu (setelah ubah)` | Simpan di T-06 ubah | Perubahan tampil, toast Perubahan disimpan | |
| Konfirmasi hapus | `T-05 · Hapus Menu (konfirmasi)` | Hapus | Dialog konfirmasi | Hapus atau Batal |
| Setelah hapus | `T-05 · Menu (setelah hapus)` | Dikonfirmasi | Menu hilang, toast Menu dihapus | |
| Toast | `Toast · Latte habis`, `Toast · Menu ditambahkan`, `Toast · Perubahan disimpan`, `Toast · Menu dihapus`, `Toast · 5 menu diimpor`, `Toast · 2 menu diimpor` | Setelah aksi | Pesan singkat | Hilang otomatis |
| Setup (menu manual pertama) | `T-05 · Menu (setup, menu pertama ditambahkan)` | Onboarding langkah 3 lewat Tambah Manual | Satu menu berstatus Belum dipetakan, banner "Langkah 3 selesai · Berikutnya: Petakan menu ke produk POS" | Lanjut ke langkah 4: T-14 |
| Setup (menu diimpor) | `T-05 · Menu (setup, menu diimpor)` | Onboarding langkah 3 lewat impor | Menu hasil impor (deskripsi "Belum ada deskripsi", opsi kosong, semua Terpetakan), tanpa B-04, banner "Langkah 3 dan 4 selesai · Berikutnya: Atur meja dan unduh kode QR", toast "5 menu diimpor dari Pawoon" | Lanjut ke langkah 5: T-07 |
| Setelah impor | `T-05 · Menu (setelah impor)` | Impor dari daftar yang sudah berisi menu | Menu baru masuk kategori masing-masing, jumlah bertambah, toast "2 menu diimpor dari Pawoon". B-04 tetap bila masih ada menu manual belum terhubung | |

---

## 4. Modal Impor Menu dari Pawoon (MNU-7, PRD 7.4c)

### 4.1 Alur

1. Owner membuka T-05 dan menekan "Impor dari Pawoon" (header, atau empty state). Tombol nonaktif bila POS belum terhubung, dengan tautan ke Pengaturan POS Kasir.
2. Sistem mengambil daftar produk dan kategori dari akun Pawoon tenant (outlet yang dipilih saat koneksi), menampilkannya dengan kotak pilih, pencarian, dan filter kategori. Daftar yang sama dipakai sebagai cache produk di T-14.
3. Produk yang sudah terhubung ke menu, produk Rp0, dan produk tidak dijual (bahan resep) tidak bisa dipilih dan diberi keterangan.
4. Owner memilih produk lalu "Impor n Menu". Jumlah tidak boleh melebihi sisa kuota menu.
5. Sistem membuat item menu dari setiap produk: nama, kategori (dibuat bila belum ada; tanpa kategori masuk "Lainnya"), harga dari Pawoon; status tersedia; foto, deskripsi, opsi kosong; pemetaan langsung ke produk asal. Disimpan sekaligus, atau tidak sama sekali bila gagal.
6. Pesan hasil, misalnya "5 menu diimpor dari Pawoon". Owner melengkapi foto, deskripsi, opsi lewat Ubah Menu.
7. Impor adalah salinan sekali ambil. Perubahan nama atau harga di Pawoon setelahnya tidak tersinkron; Owner mengubahnya di platform.

### 4.2 State

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Memuat produk | `T-05 · Impor Menu dari Pawoon (memuat produk)` | Modal baru dibuka | Loading "Mengambil produk dari Pawoon…", tombol Impor nonaktif | Otomatis lanjut. Batal atau tutup |
| Pilih produk | `T-05 · Impor Menu dari Pawoon (pilih produk)` | Produk berhasil diambil, belum ada menu | Deskripsi "Pilih produk Pawoon yang ingin dijual lewat Ordexa.", pencarian, filter kategori, jumlah produk, tabel bergulir (kotak pilih, Produk Pawoon + kode, Kategori, Harga, Keterangan), ringkasan "n produk dipilih · Sisa kuota", tombol **Impor n Menu** | Impor: T-05 setup (menu diimpor) atau T-05 setelah impor. Batal |
| Sebagian sudah jadi menu | `T-05 · Impor Menu dari Pawoon (sebagian sudah jadi menu)` | Dibuka dari daftar yang sudah berisi menu | Sama; produk yang sudah terhubung nonaktif dengan keterangan "Sudah jadi menu: nama menu" | Sama |
| Gagal mengambil produk **[Usulan]** | tidak ada frame | Token Pawoon tidak valid atau Pawoon tidak bisa dihubungi | Pesan galat di modal, tombol Coba Lagi | Coba Lagi. Kredensial tidak valid: tautan ke T-04 |
| Melebihi kuota **[Usulan]** | tidak ada frame | Jumlah dipilih > sisa kuota | Ringkasan kuota berwarna peringatan, Impor nonaktif, tautan Ubah paket ke T-13 | Kurangi pilihan atau ubah paket |

### 4.3 Aturan impor

1. **Hanya bila POS terhubung** (middleware `pos.connected`). Bila belum: di T-05 yang masih kosong tombol impor **tidak ditampilkan** dan diganti tautan ke T-04; di header T-05 yang sudah berisi menu, tombol Impor dari Pawoon nonaktif dengan keterangan dan tautan ke T-04.
2. **Data yang diambil hanya nama, kategori, harga.** Foto, deskripsi, opsi kosong; menu langsung **Tersedia**.
3. **Menu hasil impor langsung terhubung** ke produk asal (pemetaan 1:1, sama dengan T-14).
4. **Kategori** mengikuti Pawoon; kategori baru dibuat otomatis; produk tanpa kategori masuk "Lainnya" **[Usulan]**.
5. **Tidak bisa dipilih** (baris redup, kotak nonaktif, keterangan): sudah terhubung ke menu ("Sudah jadi menu: nama menu"), harga Rp0 ("Harga Rp0 di Pawoon", karena pelanggan bisa memesan gratis). Produk yang tidak dijual di Pawoon (bahan resep) **tidak ditampilkan sama sekali**.
6. **Nama sama dengan menu manual yang belum terhubung:** kotak nonaktif dengan keterangan "Nama sudah dipakai menu Ordexa" (gaya baris sama dengan "Sudah jadi menu"); Owner menghubungkannya di T-14 **[Usulan]**.
7. **Kuota:** footer "n produk dipilih · Sisa kuota: x menu".
8. **Simpan sekaligus** dalam satu transaksi DB.
9. **Salinan sekali ambil** (sinkronisasi dari POS adalah fase lanjutan).
10. **Daftar produk = cache T-14.** Impor memperbarui cache, sehingga produk hasil impor tampil Terhubung di T-14.
11. **Produk bervarian di Pawoon (`has_variant`)** **[TBD]**: usulan tiap varian jadi baris tersendiri (misalnya "Susu Segar - Strawberry"); induk tanpa harga tidak ditampilkan.
12. Menu hasil impor yang dihapus melepaskan pemetaannya, sehingga produk bisa diimpor lagi.
13. Daftar di modal **digulir, bukan dipaginasi**. Kotak pilih di header memilih/melepas semua produk yang bisa dipilih pada hasil pencarian dan filter. Pilihan tetap tersimpan saat mencari atau memfilter **[Usulan]**.

---

## 5. T-06 Form Item Menu (drawer)

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Tambah, form kosong | `T-06 · Tambah Menu (form kosong)` | Tambah dari daftar kosong | Semua field kosong | Mengisi |
| Tambah, terisi | `T-06 · Tambah Menu` | Form diisi | Field terisi | Simpan: T-05 setelah tambah |
| Tambah (setup) | `T-06 · Tambah Menu (setup, terisi)` | Onboarding langkah 3 lewat Tambah Manual | Form terisi | Simpan: T-05 setup |
| Ubah | `T-06 · Ubah Menu` | Ubah pada baris | Data menu terisi | Simpan Perubahan: T-05 setelah ubah |
| Tambah grup opsi | `T-06 · Ubah Menu + Tambah Grup Opsi (modal)` | Tambah grup opsi | Modal grup opsi | Simpan: grup bertambah |
| Grup opsi bertambah | `T-06 · Ubah Menu (grup opsi bertambah)` | Setelah simpan modal | Grup baru terdaftar | Simpan Perubahan |
| Animasi | frame "bantu buka" / "bantu tutup" | Transisi drawer | Bantuan animasi | Jangan dihapus |

Isi form: foto (Ganti foto), nama menu, kategori, harga (awalan Rp), deskripsi (opsional), **Pemetaan produk POS** (pilih produk Pawoon, boleh dikosongkan dan diisi nanti di T-14), ketersediaan (Tersedia untuk dipesan), dan **Opsi dan varian** (grup opsi seperti ukuran, tingkat manis, topping; tiap grup punya aturan Wajib atau tidak, jumlah pilihan, dan tambahan harga per pilihan).

Aturan:
- Pemetaan di T-06 dan T-14 memakai **sumber data yang sama** (`menu_pos_mappings`). Mengubah di salah satu otomatis tampak di yang lain **[Usulan]**.
- Menghapus menu melepas pemetaan; produk POS kembali Tidak dihubungkan **[Usulan]**.
- Model data `opsi_menu` belum menampung grup opsi (Wajib, jumlah pilihan). Lihat [data-dan-status.md](../../data-dan-status.md) 1.2.

---

## 6. Komponen UI

`menu-header-actions`, `menu-empty-state`, `menu-import-modal`, `data-table` (group-row per kategori), `toggle`, `drawer` 640, `modal` 440 (grup opsi), banner B-04, badge pemetaan. Lihat [design.md](../../design.md) 8.8, 8.10, 9.4.

---

## 7. TBD modul ini

- Produk bervarian Pawoon saat impor.
- Foto dan deskripsi dari Pawoon tidak diimpor (keputusan MVP: hanya nama, kategori, harga).
- Satu menu ke banyak produk POS (varian ukuran): MVP tetap 1:1.
- Skema grup opsi di database.
- Kuota menu penuh: tombol Tambah nonaktif atau diarahkan ke Ubah Paket **[Usulan]**.
