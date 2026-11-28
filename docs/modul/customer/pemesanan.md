# Modul Customer: Pemesanan, Status, dan Riwayat

Customer (tanpa akun) memindai QR meja, melihat menu, mengisi keranjang, checkout dengan email, memantau status pesanan, dan membuka riwayat transaksi. Pembayaran (C-05, C-06, C-08) dan struk email ada di [pembayaran.md](pembayaran.md).

| Kode | Halaman | Tipe | Rute |
| --- | --- | --- | --- |
| C-01 | Menu | Halaman penuh | `/{tenant}/meja/{kode_meja}` (target QR) |
| C-02 | Detail Item Menu | Bottom sheet di atas C-01 | tanpa rute sendiri |
| C-03 | Keranjang | Halaman penuh | `/{tenant}/keranjang` |
| C-04 | Checkout, Email & Metode Pembayaran | Halaman penuh | `/{tenant}/checkout` |
| C-07 | Status Pesanan | Halaman penuh | `/{tenant}/pesanan/{kode_pesanan}` |
| C-09 | Struk Digital & Detail Transaksi | Halaman penuh (2 state) | `/{tenant}/riwayat/{kode_pesanan}` |
| C-10 | Halaman Error (QR tidak valid / tenant tutup / tenant nonaktif) | Halaman penuh (3 varian) | respons error dari C-01 |
| C-11 | Riwayat Transaksi | Halaman penuh | `/{tenant}/riwayat` |
| C-12 | Akses Riwayat lewat Tautan Email | Halaman penuh (3 state) | `/{tenant}/riwayat/akses` |
| C-13 | Tampilan Desktop Customer (Frame Ponsel) | Varian tampilan C-01 | sama dengan C-01 |

Semua mobile (390x844), aktor Customer. Sprint: 3. Kode: `Customer\MenuController`, `CartController`, `CheckoutController`, `OrderStatusController`, `ReceiptController`, `TransactionHistoryController`; middleware `tenant`; layout `customer`; view `customer/*`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| ORD-1 | Customer memindai QR meja dan sistem menampilkan menu tenant sesuai meja | Wajib |
| ORD-2 | Customer melihat daftar menu per kategori beserta foto, deskripsi, dan harga | Wajib |
| ORD-3 | Customer menambah, mengubah jumlah, dan menghapus item di keranjang | Wajib |
| ORD-4 | Customer menulis catatan pada pesanan atau item (misalnya "tanpa bawang") | Wajib |
| ORD-5 | Customer melihat ringkasan pesanan dan total sebelum checkout | Wajib |
| ORD-6 | Customer menginput email di checkout untuk menerima struk digital; format divalidasi | Wajib |
| ORD-7 | Customer mengirim pesanan dan memperoleh kode pesanan | Wajib |
| ORD-8 | Customer memantau status secara langsung: Menunggu Pembayaran, Menunggu Pembayaran Tunai, Pesanan Diterima, Selesai, Dibatalkan. Tidak ada status dapur. Selesai ditandai saat kasir menutup transaksi di POS (polling `GET /transactions`) | Wajib |
| ORD-9 | Customer dapat menambah pesanan susulan pada meja yang sama | Penting |
| RIW-1 | Customer membuka Riwayat Transaksi dari halaman menu tenant | Wajib |
| RIW-2 | Daftar transaksi Customer pada tenant yang dibuka: kode, tanggal, total, metode, status; terbaru di atas | Wajib |
| RIW-3 | Customer membuka detail transaksi (item, catatan, total, bukti bayar) dari riwayat | Wajib |
| RIW-4 | Riwayat dikaitkan dengan email checkout. Di perangkat lain atau setelah sesi berakhir, Customer memasukkan email dan sistem mengirim tautan akses sementara berlaku singkat | Wajib |
| RIW-5 | Customer meminta pengiriman ulang struk ke email yang terdaftar pada transaksi | Penting |
| RIW-6 | Customer memfilter riwayat berdasarkan rentang tanggal atau status | Penting |
| MNU-4, MNU-5 (sisi Customer) | Opsi/varian di C-02; urutan kategori lalu nama di C-01 | Penting |

---

## 2. Aturan umum Customer

| Aturan | Penjelasan |
| --- | --- |
| Identitas | Dikenali lewat email di checkout dan sesi di perangkat. Tanpa kata sandi |
| Konteks meja | Nomor meja dari QR dibawa sampai pesanan dibuat |
| Metode bayar | Hanya **QRIS** dan **Bayar di Kasir** (tunai). VA tidak dipakai di mana pun |
| Pesanan sampai ke kasir | QRIS diteruskan ke POS setelah webhook sukses. Tunai diteruskan langsung sebagai pesanan **belum dibayar**, lalu tampil di T-02 setelah kasir mengonfirmasi |
| Menu habis | Tetap tampil, tidak bisa ditambahkan |
| Menu belum terhubung ke produk POS | **Tidak tampil** di C-01 sampai dipetakan; begitu disimpan di T-14 langsung tampil (MNU-6) |
| Tambah pesanan | Dari C-07, memesan lagi di meja yang sama menghasilkan **pesanan baru dengan kode baru**, bukan menambah pesanan lama |
| Tampilan desktop | C-13 = C-01 dibuka di desktop, tampil satu kolom ponsel di tengah layar |
| Harga | Dihitung ulang di server (jangan percaya harga dari klien) |
| Pagination | Sisi Customer tidak dipaginasi |
| Sapaan | "kamu" |

---

## 3. Alur pesan (PRD 7.1, sisi pemesanan)

```mermaid
flowchart TD
  QR(["Scan QR meja"]) -->|"QR valid dan tenant buka"| C01["C-01 Menu"]
  QR -->|"QR tidak dikenali atau tenant tutup"| C10["C-10 Error"]
  C01 -->|"ketuk item"| C02["C-02 Detail Item"]
  C02 -->|"Tambah"| C01
  C01 -->|"Lihat Keranjang"| C03["C-03 Keranjang"]
  C03 -->|"Tambah menu lain"| C01
  C03 -->|"Lanjut ke Pembayaran"| C04["C-04 Checkout"]
  C04 -->|"QRIS, Bayar"| C05["C-05 (pembayaran.md)"]
  C04 -->|"Bayar di Kasir"| C06["C-06 (pembayaran.md)"]
  C05 --> C07["C-07 Status Pesanan"]
  C06 --> C07
  C07 -->|"Lihat Struk"| C09["C-09 Struk Digital"]
```

1. Customer memindai QR. Sistem mengenali tenant dan nomor meja, lalu membuka C-01. QR tidak valid, tenant tutup, atau tenant nonaktif karena masa tenggang habis: C-10.
2. Customer memilih item (C-02 bila ada opsi atau catatan), mengisi keranjang, membuka C-03.
3. Di C-04 mengisi email (divalidasi), memilih metode, menekan Bayar. Pesanan dibuat dengan kode (format `ODX-0427`).

---

## 4. C-01 Menu dan C-02 Detail Item

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Menu normal | QR valid, tenant buka | Nama dan meja, menu per kategori (urut nama), foto, harga, tombol tambah. Keranjang mengambang bila ada isi | Ketuk item: C-02. Lihat Keranjang: C-03. Ikon riwayat: C-11 atau C-12 |
| Ada pesanan aktif | Ada pesanan dari perangkat/sesi yang sama berstatus menunggu atau Diterima | Banner B-09 "Pesanan aktif · ODX-0427 · Pesanan Diterima" | Lihat status: C-07 |
| Item habis | Item tidak tersedia | Diredupkan, tanda Habis, tidak bisa ditambah | — |
| Detail item (C-02) | Mengetuk item | Bottom sheet: foto, deskripsi, grup opsi (wajib atau tidak, tambahan harga), catatan, jumlah | Tambah ke Keranjang |
| Opsi wajib belum dipilih | Grup Wajib kosong | Tombol tambah nonaktif | Memilih opsi |
| QR tidak dikenali / tenant tutup | Respons dari C-01 | C-10 | Lihat bagian 9 |

Backend: validasi kode meja dan tenant; cek tenant aktif, jam operasional, status langganan; tampilkan hanya menu tersedia **yang sudah dipetakan**, per kategori.

---

## 5. C-03 Keranjang dan C-04 Checkout

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Keranjang berisi | Ada item | Item (opsi, catatan, jumlah), subtotal | Ubah jumlah, hapus, Lanjut ke Pembayaran: C-04 |
| Keranjang kosong | Semua item dihapus | Empty state, ajakan kembali ke menu | Kembali ke C-01 |
| Checkout, belum diisi | Dari C-03 | Ringkasan pesanan, kolom email, dua metode (QRIS, Bayar di Kasir) | Mengisi email, memilih metode |
| Email tidak valid | Format salah | Galat di bawah kolom, Bayar tidak jalan | Memperbaiki |
| Siap bayar | Email valid dan metode dipilih | Tombol Bayar aktif | QRIS: C-05. Bayar di Kasir: C-06 |

Aturan:
- **Email wajib** (dipakai untuk struk dan akses riwayat). PRD Bab 13 masih menanyakan wajib/opsional; diperlakukan wajib sesuai ORD-6.
- Pesanan dibuat saat Bayar ditekan, berstatus **Menunggu Pembayaran** (QRIS) atau **Menunggu Pembayaran Tunai** (kasir).
- Nama atau nomor telepon Customer **tidak dikumpulkan** (hanya email).
- Penyimpanan keranjang (sesi server atau localStorage) **[TBD]**.

---

## 6. C-07 Status Pesanan

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Menunggu Pembayaran | Pesanan QRIS belum lunas (jarang terlihat) | Status dan kode; hero memakai gaya varian Menunggu Pembayaran Tunai (ikon jam, warning) dengan teks Menunggu Pembayaran | Kembali ke C-05 |
| Menunggu Pembayaran Tunai | Dari C-06, kasir belum konfirmasi | Pesan "tunjukkan kode ke kasir" | Menunggu; pembaruan otomatis |
| Pesanan Diterima | Pembayaran tercatat (webhook atau konfirmasi kasir) | Status, kode, meja, rincian item, total | Lihat Struk: C-09. Tambah Pesanan: C-01 |
| Selesai | Kasir menutup transaksi | Status Selesai | Lihat Struk |
| Dibatalkan | Kedaluwarsa, Customer batal, atau kasir | Status Dibatalkan (alert error) | Kembali ke menu |

```mermaid
flowchart TD
  C07["C-07 Status Pesanan"] -->|"Tambah Pesanan"| C01["C-01 Menu, meja yang sama"]
  C01 -->|"checkout"| C07N["Pesanan susulan baru, kode baru"]
  C07 -->|"Lihat Struk"| C09["C-09 Struk Digital"]
  C07 -->|"ikon riwayat"| C11["C-11 Riwayat Transaksi"]
```

Aturan:
- "Lihat Struk" aktif **setelah pembayaran tercatat**.
- Pelacak 3 langkah: Menunggu Pembayaran (atau Tunai), Pesanan Diterima, Selesai. Tidak ada Diproses / Siap Disajikan (struk dapur di luar sistem).
- Pembatalan **hanya oleh kasir di POS** (atau Customer di C-08 sebelum bayar), bukan Owner.
- Status diperbarui otomatis (endpoint status + polling/WebSocket **[TBD]**).

---

## 7. Riwayat: C-09, C-11, C-12

### 7.1 Alur (PRD 7.7)

1. Customer membuka C-01 dan memilih ikon riwayat.
2. Sesi tersimpan di perangkat: langsung C-11.
3. Tidak ada sesi: C-12, memasukkan email checkout.
4. Sistem mengirim tautan akses sementara ke email.
5. Customer membuka tautan; C-11 menampilkan transaksi di tenant tersebut.
6. Customer memilih transaksi (C-09) atau meminta kirim ulang struk.

```mermaid
flowchart TD
  C01["C-01 Menu"] -->|"ikon riwayat"| CEK{"Sesi di perangkat ada?"}
  CEK -->|"ya"| C11["C-11 Riwayat Transaksi"]
  CEK -->|"tidak"| C12["C-12 Akses Riwayat"]
  C12 -->|"isi email, Kirim Tautan Akses"| C12S["C-12 state terkirim"]
  C12S -->|"buka tautan di email"| LINK{"Tautan masih berlaku?"}
  LINK -->|"ya"| C11
  LINK -->|"tidak"| C12E["C-12 tautan kedaluwarsa"]
  C12E -->|"Kirim tautan baru"| C12
  C11 -->|"pilih transaksi"| C09["C-09 Detail dan Struk"]
  C09 -->|"Kirim Ulang Struk ke Email"| EM(["Email terkirim ulang"])
  C09 -->|"Kembali ke Riwayat"| C11
  C11 -->|"filter tanggal atau status"| C11
```

### 7.2 State

| Halaman | State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| C-11 | Ada transaksi | Sesi ada atau tautan valid | Transaksi tenant ini, terbaru di atas, filter tanggal dan status (bottom sheet) | Pilih: C-09 |
| C-11 | Kosong | Belum ada transaksi | Empty state | |
| C-12 | Awal | Tidak ada sesi | Kolom email | Kirim Tautan Akses |
| C-12 | Terkirim | Setelah kirim | Alert "Tautan akses aman telah dikirim ke email Anda. Tautan berlaku selama 15 menit." | Buka tautan: C-11 |
| C-12 | Kedaluwarsa | Tautan lewat batas | Pesan tautan tidak berlaku | Kirim tautan baru |
| C-09 | Struk digital | Dari C-07 atau C-11, pembayaran tercatat | Rincian transaksi, pembayaran, total, status kirim email | Kirim Ulang Struk ke Email, Kembali |
| C-09 | Email gagal terkirim | `status_struk` Gagal | Alert error + kirim ulang | Kirim ulang |
| C-09 | Detail transaksi | Belum lunas atau dibatalkan | Detail tanpa struk | Kembali |

Aturan:
- Tautan akses: temporary signed URL, berlaku **15 menit** (`URL::temporarySignedRoute('customer.history', now()->addMinutes(15), ['email' => $email])`). PRD Bab 13 masih mencantumkan pertanyaan ini; nilai 15 menit dipakai di aturan dan design system.
- Riwayat hanya transaksi pada tenant yang sedang dibuka.
- Akses lintas perangkat bergantung pada email yang sama.
- Pesanan Dibatalkan tetap tampil di C-11.
- Isi struk (PAY-6) dan kirim ulang otomatis (PAY-7): [pembayaran.md](pembayaran.md).

---

## 8. Email

Tautan akses riwayat (C-12, RIW-4) dan kirim ulang struk (C-09, RIW-5). Tabel semua email: [produk.md](../../produk.md) 8.1.

---

## 9. C-10 Halaman Error

| Varian | Kapan tampil | Yang tampil | Aksi |
| --- | --- | --- | --- |
| QR tidak dikenali | Kode meja tidak ada, meja dihapus, atau salah | "QR tidak dikenali", saran memindai ulang atau bertanya ke staf | Tidak ada tautan lanjut |
| Tenant tutup | Di luar jam operasional | "Sedang tutup" dan jam buka kembali (misalnya "Kedai Rimbun buka kembali pukul 08.00.") | Tidak ada |
| Tenant nonaktif | Langganan **Berakhir**, atau tenant Ditangguhkan atau Nonaktif | "Pemesanan belum tersedia" · "Pemesanan online di tempat ini sedang tidak aktif. Silakan pesan langsung ke kasir." **Tidak membocorkan alasan internal** | Tidak ada |

C-10 adalah respons error dari C-01, bukan tujuan navigasi.

---

## 10. Frame Figma Customer

Satu section per alur.

| Section | Frame |
| --- | --- |
| 01 Pesan & Bayar QRIS | `C-01 · Menu`, `C-01 · Menu (Es Kopi ditambahkan)`, `C-02 · Detail Item (bottom sheet)`, `C-03 · Keranjang`, `C-04 · Checkout (QRIS)`, `C-05 · Pembayaran QRIS`, `C-07 · Status Pesanan (Diterima)`, `C-09 · Struk Digital`, `C-01 · Menu (pesanan susulan, ada pesanan aktif)` |
| 02 Bayar Tunai di Kasir | `C-04 · Checkout (Bayar di Kasir)`, `C-06 · Instruksi Bayar di Kasir`, `C-07 · Status Pesanan (Menunggu Tunai)`, `C-07 · Status Pesanan (Diterima · tunai)` |
| 03 Riwayat | `C-12 · Akses Riwayat (isi email)`, `C-12 · Akses Riwayat (tautan terkirim)`, `Simulasi · Email Tautan Akses`, `C-11 · Riwayat Transaksi`, `C-11 · Filter Riwayat (bottom sheet)`, `C-09 · Struk Digital (email gagal terkirim)`, `C-09 · Toast kirim ulang (overlay)` |
| 04 Gagal | `C-08 · Pembayaran Gagal / Kedaluwarsa`, `C-08 · Konfirmasi Batal (bottom sheet)`, `C-10 · Error (QR tidak dikenali)`, `C-10 · Error (tenant tutup)`. Varian Tenant nonaktif hanya ada sebagai komponen DS (Layar Error, Jenis = Tenant nonaktif), belum ada frame layarnya |

Catatan: C-07 hanya punya frame Menunggu Tunai dan Diterima (Diproses dan Siap Disajikan dihapus 10 Nov 2026). Frame "bantu buka/tutup" ada untuk C-02, C-08, C-11. `Simulasi · Email Tautan Akses` hanya alat bantu prototype.

---

## 11. Komponen UI

`customer-header`, `category-chips`, `menu-row`, `cart-bar-floating`, `option-sheet`, `cart-item`, `table-info-card`, `add-more`, `bottom-bar`, `order-summary`, `payment-method-option`, `email-field`, `order-status-hero`, `order-tracker`, `receipt-card`, `history`, banner B-09, `bottom-sheet`, error states. Lihat [design.md](../../design.md) 8.3–8.5.

---

## 12. TBD modul ini

- Penomoran kode pesanan (per tenant atau global).
- Pesanan susulan digabung ke satu tagihan? (saat ini: pesanan baru).
- Lama penyimpanan riwayat.
- Riwayat lintas tenant? (saat ini: hanya tenant yang dibuka).
- Status C-07 bila pesanan tunai dihapus kasir (tetap menunggu atau Dibatalkan).
- Perilaku menu bila POS tenant terputus.
- Penyimpanan opsi terpilih per item pesanan (model data).
