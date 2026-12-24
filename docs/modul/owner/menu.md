# Modul Owner: Menu (T-05, T-06, Impor dari Pawoon)

Owner mengelola item menu: menambah manual lewat drawer (T-06) atau mengimpor produk Pawoon menjadi menu (modal impor). Kategori punya daftar sendiri per tenant dan menu memilih salah satunya. Menu yang belum dipetakan ke produk POS tidak tampil ke Customer.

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
| MNU-6 | Owner menghubungkan setiap item menu dengan produk POS agar pesanan terbaca benar oleh POS (lihat POS-5). Satu item menu ↔ satu produk POS; item yang belum punya produk POS **tidak ditampilkan di menu Customer** sampai terhubung | Wajib |
| MNU-7 | Owner mengimpor produk Pawoon menjadi item menu tanpa input ulang. Owner memilih produk; sistem mengambil **nama, kategori, harga, serta deskripsi dan foto bila ada**, beserta **Opsi Tambahan** Pawoon sebagai grup opsi, membuat item baru berstatus tersedia, lalu **langsung menghubungkannya ke produk asal**. Hanya setelah POS terhubung, mengikuti sisa kuota menu paket, tidak mengubah menu yang ada. Tambah manual (MNU-2) tetap tersedia | Penting |

Halaman pemetaan (T-14) ada di [pengaturan-pos.md](pengaturan-pos.md).

---

## 2. Aturan menu umum

- Kategori punya daftar sendiri per tenant (tabel `menu_categories`), jadi bisa ada sebelum punya menu. Menu tetap menyimpan nama kategorinya sebagai teks. Dikelola lewat modal **Kelola Kategori** di T-05 (tombol di baris filter, satu baris dengan pencarian dan filter): **tambah**, **ubah nama** (menu ikut berganti; bila nama baru sudah dipakai kategori lain, menunya digabung), dan **hapus** (hanya bila tidak punya menu). Tidak ada halaman kategori terpisah. Jalur cepat tetap ada: pilihan "+ Tambah Kategori" di baris terakhir dropdown Kategori T-06, yang mengganti dropdown menjadi kotak isian berisi contoh "Nama kategori baru"; tautan "Batal, pilih dari daftar" (warna teks utama) mengembalikan dropdown. Kategori dari impor Pawoon ikut terdaftar dan boleh diubah namanya; perubahan hanya berlaku di Ordexa. Nama maksimal 100 karakter, beda huruf besar kecil dianggap sama. Maksimal 30 kategori per tenant untuk penambahan manual (modal dan form T-06); kategori dari impor Pawoon tidak dibatasi **[Usulan]** (KT-116).
- Daftar dikelompokkan per kategori (dengan jumlah menu) dan diurutkan berdasarkan nama. Urutan sama dipakai di C-01.
- Item **Habis** tetap tampil di menu Customer tetapi tidak bisa dipesan.
- **Kategori mengikuti Pawoon (12 Des 2026):** saat produk diperbarui dari Pawoon (T-14 Perbarui Produk atau T-06), menu terhubung ikut pindah kategori bila kategori produknya berubah di Pawoon. Produk yang kini tanpa kategori masuk "Lainnya" (KT-24). Hanya menu yang kategorinya masih sama dengan kategori lama di Pawoon yang dipindah; kategori yang sudah diganti Owner sendiri tidak ditimpa. Kategori yang kosong di Pawoon tetap tidak menghapus isian Owner saat memilih produk di form T-06.
- **Stok dari Pawoon (KT-117, 12 Des 2026):** bila stok produk dicatat di Pawoon (`stock_tracked`), stok itu membatasi penjualan di Ordexa walau Pawoon masih mengizinkan kasir menjualnya (diubah 13 Des 2026); stok 0 mengunci menu. Di T-05 baris redup, saklar Tersedia mati dan terkunci dengan teks biasa **stok habis di Pawoon** (gaya dan keredupan sama seperti kolom lain); di T-06 saklar mati dengan keterangan "Stok habis di Pawoon. Tambah stok di Pawoon supaya bisa dipesan lagi." Pilihan Owner di saklar tidak ditimpa: setelah stok terisi, nilai semula berlaku lagi. Menu habis stok ikut dihitung di ringkasan "habis", filter status Habis, dan T-01. Di sisi Customer menu tampil Habis, jumlah pesanan dibatasi sisa stok (tombol + mati dengan "Stok tinggal N", lihat [pemesanan.md](../customer/pemesanan.md) bagian 4), dan checkout menolak bila stok berkurang. Menu bervarian belum didukung. Teks ini tidak digambar di Figma (teks sendiri).
- Kolom **Produk POS** menampilkan badge **Terhubung** atau **Belum terhubung** (warning).
- Bila ada menu belum dipetakan, banner B-04 menjelaskan bahwa menu itu belum tampil ke pelanggan, dengan tautan **Petakan di Pengaturan POS** ke T-14.
- Batas jumlah menu mengikuti paket langganan, termasuk menu hasil impor.
- Dua cara membuat menu: **Tambah Menu** (manual, T-06) dan **Impor dari Pawoon**. Keduanya menghasilkan data menu yang sama; tidak ada penanda asal menu di tabel **[Usulan]**.
- Pagination 7 item per halaman; judul kategori tampil lagi di tiap halaman **[Usulan]**; ringkasan "menu" dan "habis" menghitung total.

```mermaid
flowchart TD
  T05["T-05 Menu"] -->|"+ Tambah Menu atau Ubah"| T06["T-06 Form Item Menu"]
  T05 -->|"Impor dari Pawoon (POS terhubung)"| IMP0(["Modal Impor: pilih produk, Impor n Menu"])
  IMP0 -->|"menu baru tersedia dan langsung terhubung"| T05
  T06 -->|"isi kategori, opsi, pemetaan POS, Simpan"| T05
  T05 -->|"toggle Tersedia"| TOG(["Menu tersedia atau habis"])
  T05 -->|"badge Belum terhubung"| T14["T-14 Pemetaan Menu"]
```

---

## 3. T-05 Manajemen Menu

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada menu | `T-05 · Menu` | Ada menu | Tombol Impor dari Pawoon dan Tambah Menu di header, ringkasan "12 menu · 1 habis", pencarian, filter kategori dan status, banner B-04, tabel per kategori (Menu, Kategori, Harga, Opsi, Produk POS, Tersedia, Aksi) | Impor: modal. Tambah Menu: T-06 tambah. Ubah: T-06 ubah. Hapus: konfirmasi. Toggle Tersedia. Petakan di Pengaturan POS: T-14 |
| Ditandai habis | `T-05 · Menu (Latte ditandai habis)` | Toggle dimatikan | Baris redup, jumlah "habis" bertambah, toast | |
| Stok habis di POS | tidak digambar di Figma (teks sendiri) | Stok produk POS 0 dan Pawoon membatasi penjualan | Baris redup, saklar mati dan terkunci, teks "stok habis di Pawoon" | Saklar tidak bisa diubah sampai stok ditambah di Pawoon |
| Kelola Kategori | `T-05 · Kelola Kategori` | Tombol Kelola Kategori di baris filter T-05, atau di kanan atas baris judul saat belum ada menu | Modal 440: daftar kategori dengan jumlah menu, tombol ubah nama dan hapus per baris, tombol Tambah Kategori di atas daftar, keterangan kategori Pawoon bila POS terhubung. Tanpa tombol Selesai, modal ditutup lewat X | Tutup lewat X |
| Kategori ditambah | `T-05 · Kelola Kategori (tambah kategori)`, `Toast · Kategori ditambahkan` | Simpan nama baru | Toast "Kategori Dessert ditambahkan."; kategori tampil dengan "0 menu" dan muncul di dropdown T-06 | Galat: "Nama kategori wajib diisi.", "Kategori X sudah ada.", "Nama kategori maksimal 100 karakter." |
| Ubah nama | `T-05 · Kelola Kategori (nama sudah ada)`, `Toast · Kategori diubah` | Pensil di baris kategori | Isian nama; bila nama sudah dipakai kategori lain: pesan "Kategori X sudah ada." berwarna galat dan Simpan mati (juga saat nama belum berubah atau kosong); toast "Kategori diubah. n menu dipindahkan." | Simpan atau Batal |
| Batas tercapai | `T-05 · Kelola Kategori (batas tercapai)` | 30 kategori | Tombol Tambah Kategori mati, keterangan "Batas 30 kategori sudah tercapai. Hapus kategori yang tidak dipakai untuk menambah."; di form T-06 kategori baru ditolak dengan pesan yang sama (kategori yang sudah ada tetap boleh dipilih) | Hapus kategori yang tidak dipakai |
| Hapus kategori | `T-05 · Hapus Kategori (konfirmasi)`, `Toast · Kategori dihapus` | Tempat sampah, hanya bila 0 menu | Dialog "Hapus kategori X?" ("Kategori ini tidak punya menu. Menghapusnya tidak memengaruhi menu lain."); toast "Kategori X dihapus.". Bila masih ada menu: tombol redup berketerangan "Pindahkan dulu n menu ke kategori lain untuk menghapus." | Hapus atau Batal |
| Belum ada menu | `T-05 · Menu (belum ada menu)` | Belum ada menu, POS terhubung | Empty state "Impor produk dari Pawoon atau tambah menu sendiri." dengan primary **Impor dari Pawoon**, dan secondary **Tambah Manual**. Secondary **Kelola Kategori** di kanan atas baris judul | Impor: modal (memuat produk). Tambah Manual: T-06. Kelola Kategori: modal |
| Belum ada menu, POS belum terhubung | `T-05 · Menu (belum ada menu, POS belum terhubung)` | Belum ada menu dan POS belum terhubung | Deskripsi "Tambah menu sendiri, atau hubungkan POS Kasir untuk impor dari Pawoon.", satu tombol primary **Tambah Manual** (tombol Impor dari Pawoon **tidak ditampilkan**), tautan **Hubungkan POS Kasir →**, secondary **Kelola Kategori** di kanan atas baris judul | Tambah Manual: T-06. Kelola Kategori: modal. Tautan: T-04 |
| Setelah tambah | `T-05 · Menu (setelah tambah)` | Simpan di T-06 tambah | Menu baru, toast Menu ditambahkan | |
| Setelah ubah | `T-05 · Menu (setelah ubah)` | Simpan di T-06 ubah | Perubahan tampil, toast Perubahan disimpan | |
| Konfirmasi hapus | `T-05 · Hapus Menu (konfirmasi)` | Hapus | Dialog konfirmasi | Hapus atau Batal |
| Setelah hapus | `T-05 · Menu (setelah hapus)` | Dikonfirmasi | Menu hilang, toast Menu dihapus | |
| Toast | `Toast · Latte habis`, `Toast · Menu ditambahkan`, `Toast · Perubahan disimpan`, `Toast · Menu dihapus`, `Toast · 5 menu diimpor`, `Toast · 2 menu diimpor` | Setelah aksi | Pesan singkat | Hilang otomatis |
| Setup (menu manual pertama) | `T-05 · Menu (setup, menu pertama ditambahkan)` | Onboarding langkah 3 lewat Tambah Manual | Satu menu berstatus Belum terhubung, banner "Langkah 3 selesai · Berikutnya: Petakan menu ke produk POS" | Lanjut ke langkah 4: T-14 |
| Setup (menu diimpor) | `T-05 · Menu (setup, menu diimpor)` | Onboarding langkah 3 lewat impor | Menu hasil impor (deskripsi dari Pawoon, atau "Belum ada deskripsi" bila kosong; opsi dari Pawoon bila ada; semua Terhubung), tanpa B-04, banner "Langkah 3 dan 4 selesai · Berikutnya: Atur meja dan unduh kode QR", toast "5 menu diimpor dari Pawoon" | Lanjut ke langkah 5: T-07 |
| Setelah impor | `T-05 · Menu (setelah impor)` | Impor dari daftar yang sudah berisi menu | Menu baru masuk kategori masing-masing, jumlah bertambah, toast "2 menu diimpor dari Pawoon". B-04 tetap bila masih ada menu manual belum terhubung | |

---

## 4. Modal Impor Menu dari Pawoon (MNU-7, PRD 7.4c)

### 4.1 Alur

1. Owner membuka T-05 dan menekan "Impor dari Pawoon" (header, atau empty state). Tombol nonaktif bila POS belum terhubung, dengan tautan ke Pengaturan POS Kasir.
2. Sistem mengambil daftar produk dan kategori dari akun Pawoon tenant (outlet yang dipilih saat koneksi), menampilkannya dengan kotak pilih, pencarian, dan filter kategori. Daftar yang sama dipakai sebagai cache produk di T-14.
3. Produk yang sudah terhubung ke menu, produk Rp0, dan produk tidak dijual (bahan resep) tidak bisa dipilih dan diberi keterangan.
4. Owner memilih produk lalu "Impor n Menu". Jumlah tidak boleh melebihi sisa kuota menu.
5. Sistem membuat item menu dari setiap produk: nama, kategori (dibuat bila belum ada; tanpa kategori masuk "Lainnya"), harga, dan deskripsi dari Pawoon; status tersedia; pemetaan langsung ke produk asal. Disimpan sekaligus, atau tidak sama sekali bila gagal. Sesudah tersimpan, foto produk disalin ke server Ordexa dan Opsi Tambahan dibuat sebagai grup opsi; kegagalan keduanya tidak membatalkan impor. Foto diunduh beberapa sekaligus; yang tidak selesai dalam batas waktu diteruskan di latar (perlu worker antrean).
6. Pesan hasil, misalnya "5 menu diimpor dari Pawoon". Owner melengkapi opsi, foto, atau deskripsi yang belum ada lewat Ubah Menu.
7. Impor adalah salinan sekali ambil. Perubahan nama atau harga di Pawoon setelahnya tidak tersinkron; Owner mengubahnya di platform. Pengecualian: **Perbarui Produk dari POS** (T-14) mengisi deskripsi, foto, dan grup opsi menu terpetakan yang masih **kosong**.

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
2. **Data yang diambil: nama, kategori, harga, deskripsi, foto, dan Opsi Tambahan.** Menu langsung **Tersedia**. Opsi Tambahan menjadi grup opsi: Wajib bila `min_selected` lebih dari 0; satu pilihan bila `is_one_option`, selain itu sampai `max_selected` (0 berarti semua); maksimal 10 grup dan 30 opsi (KT-112). Nomor grup dan opsi Pawoon disimpan. Grup opsi tambahan dibuat hanya bila menu belum punya grup opsi tambahan, jadi perubahannya di Pawoon sesudahnya tidak ikut. Varian menjadi grup **Varian** (aturan 11). Selain harga (aturan 14), isian Owner tidak pernah ditimpa. Foto hanya diunduh dari alamat yang diizinkan (`config/pawoon.php` `image_hosts`), JPG atau PNG, maksimal 2 MB; satu permintaan dibatasi 20 detik dan sisanya menyusul di pembaruan berikutnya.
3. **Menu hasil impor langsung terhubung** ke produk asal (pemetaan 1:1, sama dengan T-14).
4. **Kategori** mengikuti Pawoon; kategori baru dibuat otomatis; produk tanpa kategori masuk "Lainnya" **[Usulan]**.
5. **Tidak bisa dipilih** (baris redup, kotak nonaktif, keterangan): sudah terhubung ke menu ("Sudah jadi menu: nama menu"), harga Rp0 ("Harga Rp0 di Pawoon", karena pelanggan bisa memesan gratis). Produk yang tidak dijual di Pawoon (bahan resep) **tidak ditampilkan sama sekali**.
6. **Nama sama dengan menu manual yang belum terhubung:** kotak nonaktif dengan keterangan "Nama sudah dipakai menu Ordexa" (gaya baris sama dengan "Sudah jadi menu"); Owner menghubungkannya di T-14 **[Usulan]**.
7. **Kuota:** footer "n produk dipilih · Sisa kuota: x menu".
8. **Simpan sekaligus** dalam satu transaksi DB.
9. **Salinan sekali ambil** untuk nama, kategori, deskripsi, dan foto. **Harga mengikuti Pawoon** (aturan 14).
10. **Daftar produk = cache T-14.** Impor memperbarui cache, sehingga produk hasil impor tampil Terhubung di T-14.
11. **Produk bervarian di Pawoon (`has_variant`)** **[Usulan]** (KT-21): satu baris produk induk berisi keterangan "n varian" dengan harga varian termurah, dan menjadi **satu menu** dengan grup **Varian** (Wajib, pilih satu). Nama pilihan = nama varian tanpa nama induk; tambahan harga = selisih dengan varian termurah.
    - Perbarui Produk menambah pilihan untuk varian baru. Nama pilihan tidak ditimpa; harga menu dan tambahan harga mengikuti Pawoon (aturan 14).
    - Varian yang hilang di Pawoon ditandai "(tidak ada di POS)". Bila semua hilang, menu dianggap belum dipetakan.
    - Ketersediaan per ukuran diatur dari Pawoon.
    - Memetakan menu yang sudah ada ke produk bervarian memasang grup Varian dan menyamakan harganya; melepas pemetaan menghapus grup itu.
    - Menu lama yang terpetakan langsung ke satu varian dilepas saat Perbarui Produk.
    - Hanya berlaku bila Pawoon mengirim daftar variannya. Induk tanpa varian yang dijual tampil sebagai produk biasa bila berharga.
12. Menu hasil impor yang dihapus melepaskan pemetaannya, sehingga produk bisa diimpor lagi.
13. Daftar di modal **digulir, bukan dipaginasi**. Kotak pilih di header memilih/melepas semua produk yang bisa dipilih pada hasil pencarian dan filter. Pilihan tetap tersimpan saat mencari atau memfilter **[Usulan]**.
14. **Harga menu terpetakan mengikuti Pawoon** (diputuskan 5 Des 2026):
    - Berlaku saat pemetaan disimpan (T-06 atau T-14) dan setiap daftar produk disegarkan dari Pawoon (Perbarui Produk, modal impor, ganti outlet). Harga juga disinkronkan otomatis selama POS Terhubung (KT-126): harga produk ikut pembacaan stok tiap 15 detik, harga varian dan Opsi Tambahan tiap 1 menit.
    - Menu bervarian: harga = varian termurah, tambahan harga tiap pilihan = selisihnya.
    - Harga Opsi Tambahan asal Pawoon disamakan saat Perbarui Produk, saat pemetaan baru, dan lewat sinkron otomatis. Opsi buatan Owner bebas.
    - Harga Rp0 di Pawoon tidak disalin; harga lama bertahan dan bisa diubah.
    - Di T-06 harga dan tambahan harga asal Pawoon terkunci. Isian harga hanya tampil redup tanpa keterangan; modal grup opsi memuat "Tambahan harga mengikuti Pawoon.". Pemetaan dilepas: bisa diubah lagi, angka terakhir tetap.
    - Menu yang harganya berubah disebut sekali di banner peringatan T-05 atau T-14: "n menu mengikuti harga baru dari Pawoon: ..." (lebih dari 3 cukup angkanya).
    - Pemetaan baru juga langsung mengisi foto, deskripsi, dan Opsi Tambahan yang masih kosong. Di T-06, bila pratinjaunya sudah tampil lengkap (5.1), deskripsi dan opsi mengikuti isian form; hanya foto yang dilengkapi.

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
| Grup Varian dari Pawoon | `T-06 · Ubah Menu (grup varian dari Pawoon)` | Menu terpetakan ke produk bervarian | Grup Varian dengan tombol hapus redup | Ubah |
| Ubah grup Varian | `T-06 · Ubah Menu + Ubah Grup Varian (modal)` | Ubah pada grup Varian | Keterangan, nama pilihan, tambahan harga terkunci; tanpa aturan, tambah, dan hapus | Simpan Grup |
| Memuat data terbaru | `T-06 · Tambah Menu (memuat data Pawoon)` | Sesudah produk dipilih | Spinner dan "Mengambil data terbaru dari Pawoon..." di paling atas; isian dari Pawoon, Ketersediaan, serta Opsi & varian diredupkan dan terkunci; Simpan nonaktif. Pesan gagal dan produk tidak dijual tampil di tempat yang sama | Menunggu, ganti produk, atau Batal |
| Pratinjau data Pawoon | `T-06 · Tambah Menu (data dari Pawoon)` | Sesudah produk dipilih | Foto, nama, kategori, harga terkunci, deskripsi, grup Varian dan Add-Ons | Ubah atau Simpan Menu |
| Data terbaru gagal dimuat | tidak digambar | Pawoon tidak menjawab | "Data terbaru belum bisa diambil dari Pawoon. Isian memakai data terakhir; Opsi Tambahan bisa menyusul lewat Perbarui Produk dari POS." **[Usulan]** | Simpan tetap bisa |
| Produk sudah tidak dijual | tidak digambar | Pawoon tidak mengirim produk itu lagi | "Produk ini sudah tidak dijual di Pawoon. Pilih produk lain." **[Usulan]** | Pilih produk lain |
| Animasi | frame "bantu buka" / "bantu tutup" | Transisi drawer | Bantuan animasi | Jangan dihapus |

Isi form: foto (Ganti foto), nama menu, kategori (dropdown dari daftar kategori; kategori baru dibuat lewat Kelola Kategori di T-05, bukan dari form; bila daftar kosong tampil petunjuk "Buat lewat Kelola Kategori."; kategori dari produk Pawoon yang belum ada ikut jadi pilihan dan terdaftar saat menu disimpan),  harga (awalan Rp), deskripsi (opsional), **Produk POS** (pilih produk Pawoon, boleh dikosongkan dan diisi nanti di T-14), ketersediaan (Tersedia untuk dipesan), dan **Opsi dan varian** (grup opsi seperti ukuran, tingkat manis, topping; tiap grup punya aturan Wajib atau tidak, jumlah pilihan, dan tambahan harga per pilihan).

Aturan:
- Memilih produk di dropdown Pemetaan T-06 langsung menampilkan **pratinjau** data Pawoon (5.1). Menyimpan dari T-14 tidak mengubah nama dan kategori.
- Pemetaan di T-06 dan T-14 memakai **sumber data yang sama** (`menu_pos_mappings`). Mengubah di salah satu otomatis tampak di yang lain **[Usulan]**.
- Menghapus menu melepas pemetaan; produk POS kembali Tidak dihubungkan **[Usulan]**.
- **Grup Varian** dari Pawoon hanya bisa diubah nama grup dan nama pilihannya; tambahan harga mengikuti Pawoon (4.3 aturan 14). Pilihan tidak bisa ditambah atau dihapus, aturan tetap Wajib pilih satu, dan grupnya tidak bisa dihapus. Di daftar, tombol hapusnya tampil redup dan tidak bisa diklik, dengan keterangan "Mengikuti varian di Pawoon" saat disorot. Modalnya memuat keterangan "Pilihan mengikuti varian di Pawoon. Nama bisa diubah." **[Usulan]**
- Model data `opsi_menu` belum menampung grup opsi (Wajib, jumlah pilihan). Lihat [data-dan-status.md](../../data-dan-status.md) 1.2.

### 5.1 Pratinjau data Pawoon saat produk dipilih (diputuskan 5 Des 2026)

Menu belum tersimpan sebelum tombol Simpan ditekan.

Sesudah produk dipilih, produk itu **dibaca ulang dari Pawoon** (nama, kategori, deskripsi, foto, harga, varian, dan Opsi Tambahan) dan **semuanya dipasang sekaligus** setelah lengkap, termasuk fotonya (diputuskan 6 Des 2026). Selama menunggu, isian itu, Ketersediaan, dan Opsi & varian terkunci serta Simpan nonaktif; hanya Produk POS, Batal, dan tombol tutup yang tetap aktif. Bila Pawoon gagal atau lewat 15 detik, isian memakai data terakhir yang tersimpan disertai peringatan. Produk yang sudah tidak dijual mengembalikan isian Owner. Pembacaan ini hanya memperbarui cache produk yang dipilih, bukan seluruh daftar. Nama kategori yang sudah dikenal tidak dibaca ulang (ikut Perbarui Produk).

| Isian | Perilaku |
| --- | --- |
| Nama dan kategori | Terisi dari Pawoon, bisa diubah. Produk tanpa kategori tidak mengubah kategori |
| Harga | Mengikuti Pawoon dan terkunci (4.3 aturan 14) |
| Deskripsi | Terisi dari Pawoon, bisa diubah. Kosong di Pawoon: tulisan Owner tetap |
| Foto | Ditampilkan bila menu belum punya foto tersimpan dan belum memilih berkas. Disalin ke server saat disimpan |
| Grup Varian | Muncul bersama isian lain, tambahan harga terkunci, nama bisa diubah |
| Opsi Tambahan | Muncul bersama isian lain; bisa diubah namanya atau dihapus |
| Grup buatan Owner | Tetap ada; grup Pawoon ditambahkan di sampingnya, paling banyak 10 grup. Grup serupa tidak digabung otomatis |

- Kembali ke "Belum terhubung" atau ke pasangan semula mengembalikan nama, kategori, dan deskripsi sebelumnya, serta membuang grup pratinjau. Grup Varian milik pasangan tersimpan muncul lagi saat pasangan semula dipilih.
- Nomor, batas pilihan, dan harga opsi Pawoon saat disimpan diambil dari jawaban Pawoon yang disimpan di sesi server, bukan dari kiriman browser.
- Bila pratinjau sudah tampil lengkap, deskripsi atau grup yang dibuang Owner tidak diisi lagi saat disimpan. **Perbarui Produk dari POS** tetap melengkapi menu yang deskripsinya kosong atau belum punya grup selain Varian.
- Bila produk punya Opsi Tambahan dan pembacaannya gagal, isian yang kosong dilengkapi sesudah disimpan (4.3 aturan 14).

---

## 6. Komponen UI

`menu-header-actions`, `menu-empty-state`, `menu-import-modal`, `data-table` (group-row per kategori), `toggle`, `drawer` 640, `modal` 440 (grup opsi), banner B-04, badge pemetaan. Lihat [design.md](../../design.md) 8.8, 8.10, 9.4.

---

## 7. TBD modul ini

- Produk bervarian dengan lebih dari satu kelompok varian tampil sebagai satu daftar gabungan (belum diuji dengan akun asli, KT-21).
- Produk lama yang baru kemudian diberi varian membalas daftar kosong dari Pawoon (KT-21).
- Skema grup opsi di database.
- Kuota menu penuh: tombol Tambah nonaktif atau diarahkan ke Ubah Paket **[Usulan]**.
