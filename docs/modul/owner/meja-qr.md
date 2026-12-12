# Modul Owner: Meja dan QR (T-07, T-08)

Owner menambah meja dengan mengisi **jumlah**, sistem memberi nama "Meja NN" lanjutan dan membuat kode QR unik per meja. QR bisa diunduh satu per satu atau dicetak sekaligus.

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| T-07 | Manajemen Meja & QR | Halaman penuh | Desktop | Owner | `/dashboard/meja` |
| T-08 | Cetak Kode QR | Modal di atas T-07 | Desktop | Owner | tanpa rute sendiri |

Sprint: 2. Kode: `Owner\TableController`, `Services\QrCode\TableQrGenerator` (simplesoftwareio/simple-qrcode), model `Table`, view `owner/tables/index`, `owner/tables/print-qr`.

---

## 1. Kebutuhan fungsional

| ID    | Kebutuhan                                                                                                                                                                                                                                                                                                                                                                           | Prioritas |
|-------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------|
| MJA-1 | Owner dapat menambah, mengubah, dan menghapus meja. Penambahan dengan mengisi **jumlah meja** (bukan satu per satu): sistem membuat meja sebanyak jumlah itu dengan nama otomatis "Meja NN" yang **dilanjutkan dari nomor tertinggi** (misalnya ada Meja 01–12, tambah 3 menjadi Meja 13–15), tanpa nomor ganda. Meja yang ada tidak berubah. Jumlah dibatasi sisa kuota meja paket | Wajib     |
| MJA-3 | Owner dapat mengunduh atau mencetak kode QR meja                                                                                                                                                                                                                                                                                                                                    | Wajib     |
| MJA-2 | Sistem membuat kode QR unik untuk setiap meja yang mengarah ke halaman menu tenant dengan nomor meja terkait                                                                                                                                                                                                                                                                        | Wajib     |

---

## 2. Alur

```mermaid
flowchart TD
  T07["T-07 Meja dan QR"] -->|"+ Tambah Meja, isi jumlah, simpan"| QRG(["Meja bernomor lanjutan dan kode QR dibuat otomatis"])
  T07 -->|"unduh atau cetak"| T08["T-08 Cetak QR"]
  T08 -->|"Unduh PDF atau Cetak"| T07
```

Tiap meja punya kode QR unik yang membuka `/{tenant}/meja/{kode_meja}` (C-01). QR dibuat otomatis saat meja disimpan.

---

## 3. Tabel state T-07 dan T-08

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada meja | `T-07 · Meja & QR` | Ada meja | Kartu meja (gambar QR, nama, badge Baru; tombol Salin tautan, ubah, unduh, hapus), pencarian, jumlah meja, tombol Tambah Meja dan Cetak QR | Tambah Meja: modal jumlah. Ubah atau hapus. Unduh QR. Cetak QR: T-08 |
| Belum ada meja | `T-07 · Meja & QR (belum ada meja)` | Belum ada meja | Empty state "Isi jumlah meja, nomor dan kode QR dibuat otomatis" | Tambah Meja |
| Tambah, form kosong | `T-07 · Tambah Meja (form kosong)` | Modal dibuka | Field Jumlah meja kosong, kotak "Meja baru" berisi "—", info "Sisa kuota: n meja", Simpan nonaktif | Mengisi jumlah |
| Tambah, terisi | `T-07 · Tambah Meja (terisi)` | Jumlah diisi (contoh 3) | Pratinjau "Meja 13, Meja 14, Meja 15", "Sisa kuota: 3 meja" | Simpan: setelah tambah |
| Melebihi kuota | tidak digambar | Jumlah > sisa kuota | Input error, "Melebihi sisa kuota paket (n meja)", Simpan nonaktif, tautan Ubah Paket ke T-13 **[Usulan]** | Perbaiki jumlah atau Ubah Paket |
| Setelah tambah | `T-07 · Meja & QR (setelah tambah)`, `T-07 · Meja & QR (halaman 2)` | Setelah simpan | Halaman 1 tetap Meja 01–12 ("Menampilkan 1–12 dari 15 meja"); Meja 13–15 di halaman 2 berbadge Baru, masing-masing dengan QR; toast "3 meja ditambahkan (Meja 13–15)" | |
| Ubah | `T-07 · Ubah Meja` | Ubah pada meja | Data meja terisi | Simpan: setelah ubah |
| Setelah ubah | `T-07 · Meja & QR (setelah ubah)` | Setelah simpan | Perubahan tampil, toast Meja diubah | |
| Konfirmasi hapus | `T-07 · Hapus Meja (konfirmasi)` | Hapus pada meja | Dialog konfirmasi | Hapus: setelah hapus |
| Setelah hapus | `T-07 · Meja & QR (setelah hapus)` | Dikonfirmasi | Meja hilang, toast Meja dihapus | |
| Cetak QR | `T-08 · Cetak Kode QR` | Cetak QR | Modal pilih layout dan pratinjau per lembar A4 (2 x 2 kartu, sama dengan PDF) berisi hanya meja yang akan dicetak; panah pindah lembar muncul bila lebih dari satu | Unduh PDF atau Cetak: toast QR diunduh (PDF) |
| Unduh satu QR | `Toast · QR meja diunduh` | Unduh pada satu meja | Toast | |
| Setup (meja pertama) | `T-07 · Tambah Meja (form kosong, meja pertama)`, `T-07 · Tambah Meja (meja pertama terisi)`, `T-07 · Meja & QR (meja pertama ditambahkan)`, `T-08 · Cetak Kode QR (1 meja)`, `Toast · Meja pertama ditambahkan`, `Toast · QR 1 meja diunduh (PDF)` | Onboarding langkah 5 | Versi satu meja, banner "Langkah 5 selesai · Semua langkah setup selesai" | Buka Ringkasan: T-01 |

---

## 4. Aturan tambah meja (input jumlah)

1. **Tidak ada form tambah satu meja dengan nama.** Owner hanya mengisi jumlah (bulat ≥ 1). Menambah satu meja tetap lewat modal yang sama dengan jumlah 1.
2. **Penamaan otomatis "Meja NN"** (dua digit: Meja 01, Meja 13). Ganti nama hanya lewat Ubah Meja, tidak wajib.
3. **Nomor dilanjutkan dari nomor tertinggi.** Cari angka terbesar di antara meja tenant berpola "Meja <angka>", mulai dari angka itu + 1. Belum ada meja: mulai Meja 01.
4. **Tidak boleh nama ganda.** Sebelum simpan sistem memeriksa ulang bentrokan. Nomor kosong di tengah (Meja 07 pernah dihapus) tidak diisi ulang. Meja yang sudah diganti nama dan tidak berpola "Meja <angka>" tidak ikut dihitung **[Usulan]**.
5. **Meja yang ada tidak disentuh.** Nama, kode QR, dan QR tercetak tetap berlaku; hanya meja baru mendapat QR baru.
6. **Dibatasi sisa kuota meja paket** (contoh Basic 15 meja: sudah 12, maksimal tambah 3). Paket tanpa batas: maksimal sekali tambah **[TBD]** (usulan 50).
7. **Simpan satu kesatuan:** semua meja baru dibuat sekaligus (satu transaksi DB), atau tidak ada.

Aturan tambahan:
- Menghapus meja membuat QR lama tidak valid; pemindaian menampilkan C-10 "QR tidak dikenali" **[Usulan]**.
- Ubah Meja untuk mengganti nama satu meja; nama baru harus unik per tenant.
- Pagination T-07: **12 kartu per halaman** (grid 4x3), pengecualian aturan 5 data. T-08 mencetak semua meja.
- Kuota hampir penuh: peringatan di T-13 dan di tombol Tambah ([langganan.md](langganan.md)).

---

## 5. Komponen UI

`qr-card`, `table-add-modal`, `button-icon` varian ubah/hapus, `confirm-dialog`, `pagination` (12), `empty-state`. Lihat [design.md](../../design.md) 8.1, 8.8, 8.10.

---

## 6. TBD modul ini

- Batas sekali tambah untuk paket tanpa batas (usulan 50).
- Pola `kode_qr` (panjang, karakter) dan apakah kode QR bisa dibuat ulang.
- Pilihan layout cetak di T-08 (ukuran kertas, jumlah per halaman).
- Perilaku tombol Tambah saat kuota penuh (nonaktif atau arahkan ke Ubah Paket) **[Usulan]**.
