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
| ORD-8 | Customer memantau status secara langsung: Belum Dibayar (QRIS dan tunai), Pembayaran Berhasil, Pesanan Diterima, Selesai, atau Dibatalkan. Tidak ada status dapur. Selesai berarti kasir sudah mengonfirmasi di POS (polling `GET /transactions`). Pelacak di C-07 menampilkan empat langkah turunan dari fakta yang diketahui Ordexa (lihat aturan di bawah dan [data-dan-status.md](../../data-dan-status.md) 2.6) | Wajib |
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
| Menu belum terhubung ke produk POS | **Tidak tampil** di C-01 sampai terhubung; begitu disimpan di T-14 langsung tampil (MNU-6) |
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
| Menu normal | QR valid, tenant buka | Nama dan meja, menu per kategori (urut nama) dengan chip Semua (awal) dan chip per kategori yang menyaring daftar, foto, harga, tombol tambah. Keranjang mengambang bila ada isi | Ketuk item: C-02. Lihat Keranjang: C-03. Ikon riwayat: C-11 atau C-12 |
| Ada pesanan aktif | Ada pesanan dari perangkat/sesi yang sama berstatus menunggu atau Diterima | Banner B-09: baris atas "ODX-0427 · 5 menit lalu" (kode pesanan dan sudah berapa lama dibuat), baris bawah "Pesanan Diterima" (label mengikuti judul kartu C-07) | Lihat status: C-07. Bila ada **2 atau lebih** (KT-125): banner "2 pesanan belum selesai", Lihat status membuka bottom sheet "Pesananmu" berisi item riwayat per pesanan (yang belum dibayar di atas), diketuk ke C-07. Pesanan Diterima hanya tampil 30 menit sejak dibayar (KT-122); yang dibatalkan kasir ("Tidak Bisa Diproses") 15 menit sejak dibatalkan (KT-46) |
| Item habis | Item tidak tersedia | Diredupkan, tanda Habis, tidak bisa ditambah | — |
| Detail item (C-02) | Mengetuk item | Bottom sheet: foto, deskripsi, grup opsi (wajib atau tidak, tambahan harga), catatan, jumlah | Tambah ke Keranjang |
| Opsi wajib belum dipilih | Grup Wajib kosong | Tombol tambah nonaktif | Memilih opsi |
| QR tidak dikenali / tenant tutup | Respons dari C-01 | C-10 | Lihat bagian 9 |

Backend: validasi kode meja dan tenant; cek tenant aktif, jam operasional, status langganan; tampilkan hanya menu tersedia **yang sudah dipetakan**, per kategori.

**Batas stok (KT-117, 13 Des 2026).** Bila stok POS membatasi menu, tombol **+** mati saat porsi di keranjang (dijumlah lintas baris) sudah sebanyak stok, dengan keterangan "Stok tinggal N" (teks sendiri: tidak ada di Figma awal):
- C-01: keterangan tampil di atas stepper baris menu.
- C-02: porsi dibatasi stok dikurangi yang sudah di keranjang, keterangan tampil di atas stepper. Bila stok sudah semua di keranjang, tombol Tambah nonaktif dengan "Stok tinggal N, sudah di keranjang."
- C-03: keterangan tampil di bawah stepper item.
- Server menolak penambahan yang melewati stok, baik dari C-02 maupun stepper; mengurangi porsi selalu boleh. Menu tanpa batas stok dan menu bervarian tidak berubah.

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
- Pesanan dibuat saat Bayar ditekan, berstatus **Belum Dibayar** (QRIS) atau **Belum Dibayar (tunai)** (kasir).
- Nama atau nomor telepon Customer **tidak dikumpulkan** (hanya email).
- Penyimpanan keranjang: sesi server **[Usulan]** (KT-40).
- **Validasi ulang saat Bayar [Usulan]:** tenant masih buka dan aktif, setiap item masih tersedia dan terpetakan, opsi wajib terisi, harga dari database. Bila ada item yang berubah, pesanan tidak dibuat dan C-03 menampilkan galat di item itu (teks sendiri).

---

## 6. C-07 Status Pesanan

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Belum Dibayar | Pesanan QRIS belum lunas (jarang terlihat) | Status dan kode; hero memakai varian Belum Dibayar (ikon jam, warning). Deskripsi "Selesaikan pembayaran QRIS supaya pesananmu diteruskan ke kasir."; langkah 1 aktif; **tanpa** kartu ringkasan item dan tanpa baris struk (belum ada struk) | Tombol "Kembali ke Pembayaran" (C-05) |
| Belum Dibayar (tunai) | Dari C-06, kasir belum menekan terima | Deskripsi "Bayar Rp108.000 di kasir dan sebutkan kode pesanan ODX-0427."; judul kartu dan langkah 1 sama dengan QRIS (Belum Dibayar); urutan langkah tunai: Belum Dibayar, Pesanan Diterima, Pembayaran Berhasil, Selesai; langkah 2 sampai 4 belum terisi; tanpa kartu ringkasan item dan tanpa baris struk | Menunggu; pembaruan otomatis |
| Pesanan Diterima (tunai, belum dibayar) | Kasir menekan terima di POS, transaksi belum selesai (12 Des 2026) | Judul **Pesanan Diterima**, deskripsi "Silakan bayar Rp108.000 di kasir. Status berubah dalam beberapa menit."; langkah 2 aktif dengan jam, langkah 3 dan 4 belum terisi; tanpa kartu ringkasan item dan tanpa baris struk (belum dibayar) | Menunggu; pembaruan otomatis |
| **Belum tercatat di kasir** (QRIS atau tunai) | Kirim ke POS masih diulang atau gagal (status sinkron bukan Berhasil) | QRIS (sudah bayar): judul Pembayaran Berhasil, deskripsi "Pesananmu sedang diteruskan ke kasir.", langkah 2 aktif, langkah 3 dan 4 belum terisi. Tunai: judul **Meneruskan Pesanan** (pengecualian dari aturan judul = langkah aktif), deskripsi "Kami sedang meneruskan pesananmu ke kasir. Tunggu sebentar, lalu bayar di kasir.", pelacak: keempat langkah belum aktif (belum ada langkah bercincin, tanpa jam), karena pembayaran belum bisa dilakukan sampai pesanan tercatat di kasir, tanpa kartu ringkasan item dan tanpa baris struk | Menunggu; pembaruan otomatis |
| Pembayaran Berhasil (tunai) | Kasir menyelesaikan transaksi; tampil 2 detik sebelum Selesai | Judul Pembayaran Berhasil, deskripsi "Pembayaranmu di kasir sudah tercatat. Tunggu sebentar ya." (disetujui pemilik proyek 2 Des 2026); pelacak: langkah 1 dan 2 selesai dengan jam, langkah 3 aktif dengan jam, langkah 4 belum terisi; kartu ringkasan item, "Lihat Struk", baris "Struk dikirim ke {email}", tombol Tambah Pesanan | Menunggu; pembaruan otomatis |
| Pesanan Diterima (QRIS) | Pembayaran tercatat dan pesanan sudah sampai di POS, kasir belum mengonfirmasi | Status, kode, meja, rincian item, total; judul kartu **Pesanan Diterima**, deskripsi "Pesananmu sudah sampai di kasir. Tunggu konfirmasinya ya."; pelacak: langkah 3 aktif, langkah 4 belum terisi; baris "Struk dikirim ke {email Customer}" di bawah kartu ringkasan; pembaruan otomatis | Lihat Struk: C-09. Tambah Pesanan: C-01 |
| Selesai | Kasir sudah mengonfirmasi di POS | Judul kartu **Selesai** (ikon circle-check, success), deskripsi "Pesananmu sudah dikonfirmasi kasir. Tunggu di mejamu ya."; pelacak 4 langkah, langkah 4 aktif dengan jam; ringkasan dan struk sama dengan Pesanan Diterima. Banner B-09 di C-01 tidak tampil lagi | Lihat Struk: C-09. Tambah Pesanan: C-01 |
| Tidak Bisa Diproses | QRIS sudah dibayar, lalu dibatalkan kasir sebelum menekan terima (KT-46, 12 Des 2026); status database tetap Pesanan Diterima | Alert error "Pesanan Tidak Bisa Diproses", deskripsi "Kasir tidak bisa memproses pesanan ODX-0427. Hubungi kasir untuk pengembalian uang."; tanpa kartu status dan pelacak; kartu ringkasan, "Lihat Struk", dan baris "Struk dikirim ke {email}" tetap ada sebagai bukti bayar | Tombol "Pesan Lagi" (ke C-01) |
| Dibatalkan | Kedaluwarsa, Customer batal, atau kasir | Alert error "Pesanan Dibatalkan", deskripsi "Pesanan ODX-0427 dibatalkan. Kamu bisa memesan lagi dari menu." (teks sendiri: tidak ada di Figma awal). Tanpa kartu status dan pelacak | Tombol "Pesan Lagi" (ke C-01) |

```mermaid
flowchart TD
  C07["C-07 Status Pesanan"] -->|"Tambah Pesanan"| C01["C-01 Menu, meja yang sama"]
  C01 -->|"checkout"| C07N["Pesanan susulan baru, kode baru"]
  C07 -->|"Lihat Struk"| C09["C-09 Struk Digital"]
  C07 -->|"ikon riwayat"| C11["C-11 Riwayat Transaksi"]
```

Aturan:
- Kartu ringkasan item ("4 item · Rp108.000" dengan "Lihat Struk >") dan baris "Struk dikirim ke {email}" **hanya tampil setelah pembayaran berhasil**, yaitu pada state Pembayaran Berhasil, Pesanan Diterima (QRIS), dan Selesai (diputuskan 2 Des 2026). Pada state Belum Dibayar (QRIS dan tunai, termasuk belum tercatat di kasir) keduanya tidak ada.
- **C-07 punya state Selesai** (diminta pemilik proyek 12 Des 2026, menggantikan keputusan 2 Des 2026): tampil saat `status_pesanan` = Selesai, yaitu kasir sudah mengonfirmasi di POS. Ajakan "Tunggu di mejamu" baru muncul di state ini. QRIS: kasir menekan terima. Tunai: kasir menyelesaikan transaksi sesudah mengisi uang yang diterima (KT-43). Untuk tunai, pembayaran dan Selesai tercatat bersamaan, sehingga sesudah Pembayaran Berhasil (2 detik, halaman memeriksa tiap 3 detik) langsung Selesai.
- Pelacak 4 langkah turunan (12 Des 2026, semula 3), tanpa Diproses / Siap Disajikan (struk dapur di luar sistem). Urutannya berbeda per metode, mengikuti kejadian sebenarnya. **QRIS:** Belum Dibayar, Pembayaran Berhasil, Pesanan Diterima, Selesai. **Tunai:** Belum Dibayar, Pesanan Diterima, Pembayaran Berhasil, Selesai, sama dengan urutan kasir di Pawoon (terima dulu, baru dibayar). Label tanpa kata Tunai. Pemetaan ke data di [data-dan-status.md](../../data-dan-status.md) 2.6.
- **Judul kartu = label langkah aktif pelacak** (diputuskan 2 Des 2026), bukan label status database. Satu pengecualian: tunai belum tercatat di kasir berjudul "Meneruskan Pesanan" (label langkah tetap Belum Dibayar), diputuskan 2 Des 2026. Label status database tetap dipakai di sisi Owner. Banner B-09 memakai label pelacak yang sama dengan judul kartu C-07. Riwayat C-11 hanya menampilkan badge **Lunas** atau **Dibatalkan** (diputuskan 2 Des 2026); filter status C-11: Semua, Lunas, Dibatalkan.
- Langkah "Pesanan Diterima" **jujur**. QRIS: terisi hanya setelah pengiriman ke POS berhasil, dan **tidak lebih cepat dari 5 detik** setelah Pembayaran Berhasil tampil (jeda minimal hanya efek tampilan supaya transisi terlihat, bukan pemicu status; diputuskan 2 Des 2026); artinya "sampai di kasir" (belum dikonfirmasi), bukan "diproses dapur": Ordexa tidak tahu status dapur (KT-50 belum terbukti). Tunai: terisi hanya setelah kasir menekan terima (12 Des 2026). Selama pengiriman diulang atau gagal, langkah itu belum terisi, lalu terisi saat berhasil. Customer tidak melihat pesan galat.
- Frame C-07 Diterima (QRIS dan tunai) dan Menunggu Tunai disesuaikan 2 Des 2026: teks kartu per state ada di tabel di atas (tanpa menyebut dapur selama pencetakan tiket belum terverifikasi, KT-50); baris "Struk dikirim ke {email}" di bawah kartu ringkasan (kata "dikirim", bukan "terkirim", karena status kirim bisa belum selesai atau gagal; kegagalan ditangani di C-09); struk diunduh dari email, tidak ada tombol Unduh di C-09 (KT-96). Badge C-11 hanya Lunas atau Dibatalkan, tanpa Selesai (diputuskan 2 Des 2026).
- Pembatalan **hanya oleh kasir di POS** (atau Customer di C-08 sebelum bayar), bukan Owner.
- Status diperbarui otomatis lewat polling endpoint status Ordexa tiap 3-5 detik (KT-52, KT-44), berhenti di Pesanan Diterima atau Dibatalkan.
- **Akses halaman pesanan (KT-102, diputuskan 2 Des 2026):** kode pesanan berurutan per tenant sehingga mudah ditebak. C-05 s.d. C-09 hanya terbuka untuk sesi perangkat yang membuat pesanan, atau sesi riwayat dengan email yang sama (dari tautan C-12); selain itu 404.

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
| C-11 | Ada transaksi | Sesi ada atau tautan valid | Transaksi tenant ini, terbaru di atas, filter tanggal dan status Semua/Lunas/Dibatalkan (bottom sheet); badge baris Lunas atau Dibatalkan | Pilih: C-09 |
| C-11 | Kosong | Belum ada transaksi | Empty state | |
| C-12 | Awal | Tidak ada sesi | Kolom email | Kirim Tautan Akses |
| C-12 | Terkirim | Setelah kirim | Alert "Tautan akses sudah dikirim ke {email}. Buka tautan itu untuk melihat riwayat di {nama tenant}.", tombol Buka Gmail (kotak masuk Gmail di tab baru), "Kirim ulang dalam 00:45" (hitung mundur sebelum boleh kirim lagi) (KT-104) | Buka tautan: C-11 |
| C-12 | Kedaluwarsa | Tautan lewat batas | Pesan tautan tidak berlaku | Kirim tautan baru |
| C-09 | Struk digital | Dari C-07 atau C-11, pembayaran tercatat | Rincian transaksi, pembayaran, total, status kirim email | Kirim Ulang Struk ke Email, Kembali |
| C-09 | Email gagal terkirim | `status_struk` Gagal | Alert error + kirim ulang | Kirim ulang |
| C-09 | Detail transaksi | Belum lunas atau dibatalkan | Detail tanpa struk | Kembali |

Aturan:
- Tautan akses: temporary signed URL, berlaku **15 menit** (`URL::temporarySignedRoute('customer.history', now()->addMinutes(15), ['email' => $email])`). PRD Bab 13 masih mencantumkan pertanyaan ini; nilai 15 menit dipakai di aturan dan design system.
- Riwayat hanya transaksi pada tenant yang sedang dibuka.
- C-01, C-03, dan C-04 yang sedang terbuka memeriksa `/{tenant}/menu-versi` tiap 5 detik dan memuat ulang sendiri bila harga, ketersediaan (habis atau saklar Tersedia), buka/tutup toko, atau (C-01) status pesanan di banner B-09 berubah; ditunda selama ada bottom sheet terbuka atau pelanggan sedang mengetik. Di C-04 email dan metode bayar dipertahankan; C-03 dan C-04 menampilkan pemberitahuan sesudah muat ulang (KT-126).
- Tombol kembali di C-09 mengikuti halaman asal: dibuka dari C-07 kembali ke C-07, selain itu ke C-11.
- Tombol kembali di C-11 begitu juga: dibuka dari ikon riwayat C-07 kembali ke C-07 (termasuk sesudah memfilter atau membuka struk), selain itu ke C-01.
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
| QR tidak dikenali | Kode meja tidak ada, meja dihapus, atau salah; juga alamat tenant tanpa meja (`/{tenant}`, KT-100) | "Kode QR tidak dikenali", saran memindai ulang atau bertanya ke staf | Tidak ada tautan lanjut |
| Tenant tutup | Di luar jam operasional | "Sedang tutup" dan jam buka kembali (misalnya "Kedai Rimbun buka kembali pukul 08.00.") | Tidak ada |
| Tenant nonaktif | Langganan **Berakhir**, tenant Ditangguhkan atau Nonaktif, atau integrasi POS Nonaktif / Belum terhubung (KT-48) | "Pemesanan belum tersedia" · "Pemesanan online di tempat ini sedang tidak aktif. Silakan pesan langsung ke kasir." **Tidak membocorkan alasan internal** | Tidak ada |

C-10 adalah respons error dari C-01, bukan tujuan navigasi.

---

## 10. Frame Figma Customer

Satu section per alur.

| Section | Frame |
| --- | --- |
| 01 Pesan & Bayar QRIS | `C-01 · Menu`, `C-01 · Menu (Es Kopi ditambahkan)`, `C-02 · Detail Item (bottom sheet)`, `C-03 · Keranjang`, `C-04 · Checkout (QRIS)`, `C-05 · Pembayaran QRIS`, `C-07 · Status Pesanan (Belum Dibayar)`, `C-07 · Status Pesanan (Pembayaran Berhasil, belum tercatat di kasir)`, `C-07 · Status Pesanan (Diterima)`, `C-07 · Status Pesanan (Ditolak kasir)`, `C-09 · Struk Digital`, `C-01 · Menu (pesanan susulan, ada pesanan aktif)`, `C-01 · Menu (stok mentok)`, `C-02 · Detail Item (stok mentok)`, `C-03 · Keranjang (stok mentok)` |
| 02 Bayar Tunai di Kasir | `C-04 · Checkout (Bayar di Kasir)`, `C-06 · Instruksi Bayar di Kasir`, `C-07 · Status Pesanan (Menunggu Tunai, belum tercatat di kasir)`, `C-07 · Status Pesanan (Menunggu Tunai)`, `C-07 · Status Pesanan (Diterima · tunai)`, `C-07 · Status Pesanan (Pembayaran Berhasil · tunai)`, `C-07 · Status Pesanan (Selesai · tunai)`, `C-07 · Status Pesanan (Dibatalkan)` |
| 03 Riwayat | `C-12 · Akses Riwayat (isi email)`, `C-12 · Akses Riwayat (tautan terkirim)`, `Simulasi · Email Tautan Akses`, `C-11 · Riwayat Transaksi`, `C-11 · Filter Riwayat (bottom sheet)`, `C-09 · Struk Digital (email gagal terkirim)`, `C-09 · Toast kirim ulang (overlay)` |
| 04 Gagal | `C-08 · Pembayaran Gagal / Kedaluwarsa`, `C-08 · Konfirmasi Batal (bottom sheet)`, `C-10 · Error (QR tidak dikenali)`, `C-10 · Error (tenant tutup)`. Varian Tenant nonaktif hanya ada sebagai komponen DS (Layar Error, Jenis = Tenant nonaktif), belum ada frame layarnya |

Catatan: C-07 punya 11 frame untuk state di tabel 6, termasuk "C-07 · Status Pesanan (Selesai)" dan "(Selesai · tunai)" (12 Des 2026); Diproses dan Siap Disajikan dihapus 10 Nov 2026. Frame "bantu buka/tutup" ada untuk C-02, C-08, C-11. `Simulasi · Email Tautan Akses` hanya alat bantu prototype.

---

## 11. Komponen UI

`customer-header`, `category-chips`, `menu-row`, `cart-bar-floating`, `option-sheet`, `cart-item`, `table-info-card`, `add-more`, `bottom-bar`, `order-summary`, `payment-method-option`, `email-field`, `order-status-hero`, `order-tracker`, `receipt-card`, `history`, banner B-09, `bottom-sheet`, error states. Lihat [design.md](../../design.md) 8.3–8.5.

---

## 12. TBD modul ini

- Pesanan susulan digabung ke satu tagihan? (saat ini: pesanan baru).
- Lama penyimpanan riwayat.
- Riwayat lintas tenant? (saat ini: hanya tenant yang dibuka).
- Status C-07 bila pesanan tunai dihapus kasir (tetap menunggu atau Dibatalkan).
