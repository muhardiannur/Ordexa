# Modul Super Admin: Paket Langganan (S-04)

Super Admin mengelola katalog paket yang bisa dipilih tenant di P-03 (registrasi) dan T-13 (ganti paket).

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| S-04 | Paket Langganan | Halaman penuh + drawer ubah paket | Desktop | Super Admin | `/admin/paket` |

Sprint: 4 (seeder paket di Sprint 1). Kode: `SuperAdmin\SubscriptionPlanController`, model `SubscriptionPlan`, view `super-admin/plans/index`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| PLT-4 | Super Admin dapat membuat dan mengubah paket langganan (nama paket, harga, batas fitur) | Wajib |
| — | Super Admin dapat menonaktifkan dan mengaktifkan kembali paket (dari komponen Baris Paket di DS Figma, diputuskan 25 Nov 2026) | Wajib |

---

## 2. Tabel state

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada paket | `S-04 · Paket Langganan` | Sudah ada paket | Daftar paket (nama + "n tenant memakai paket ini", harga, batas, fitur, badge status Aktif/Nonaktif), tombol Buat Paket | Buat Paket: drawer buat. Ubah (pensil): drawer ubah. Menu titik tiga: Nonaktifkan / Aktifkan kembali |
| Setelah dinonaktifkan / diaktifkan | tidak digambar | Nonaktifkan atau Aktifkan kembali dari menu titik tiga | Badge berubah (Nonaktif netral, Aktif success), toast (teks sendiri) | |
| Drawer Buat Paket | `S-04 · Buat Paket (drawer)` | Buat Paket | Drawer berisi form (terisi contoh) | Simpan Paket: setelah buat. Batal |
| Drawer Buat (form kosong) | `S-04 · Buat Paket (form kosong)` | Drawer dibuka tanpa isi | Semua field kosong | Mengisi |
| Drawer Ubah Paket | `S-04 · Ubah Paket (drawer)` | Ubah pada paket | Data paket terpilih | Simpan Paket: setelah ubah |
| Setelah buat | `S-04 · Paket Langganan (setelah buat)` | Simpan di drawer buat | Paket baru di daftar, toast Paket dibuat | |
| Setelah ubah | `S-04 · Paket Langganan (setelah ubah)` | Simpan di drawer ubah | Perubahan tampil, toast Paket diubah | |
| Kosong | `S-04 · Paket Langganan (kosong)` | Belum ada paket | Empty state dengan ajakan Buat Paket | Buat Paket |
| Toast | `Toast · Paket dibuat`, `Toast · Paket diubah` | Setelah simpan | Pesan singkat | |

Frame berakhiran "bantu buka" dan "bantu tutup" adalah bantuan animasi drawer; jangan dihapus.

---

## 3. Isi form paket

Nama paket, harga per bulan (awalan Rp), durasi, deskripsi (opsional), **batas fitur** (maksimal menu dan meja, atau "Tanpa batas"), dan fitur yang disertakan (toggle: Laporan penjualan, Ekspor CSV atau Excel). **Integrasi POS Pawoon selalu termasuk di semua paket** dan tidak punya toggle (KT-10, 2 Des 2026), karena tanpa POS menu tidak bisa dipetakan dan tidak tampil ke Customer.

Kolom DB: `paket_langganan` (id_paket, nama_paket, harga, batas_fitur, durasi, status_paket). Jumlah tenant pemakai dihitung dari `langganan`, bukan kolom. `batas_fitur` berupa JSON: `maks_menu`, `maks_meja` (`null` = tanpa batas), `integrasi_pos` (selalu `true`), `laporan_penjualan`, `ekspor` ([data-dan-status.md](../../data-dan-status.md) 1). Menurunkan batas di bawah pemakaian tenant tidak menghapus data; tenant hanya tidak bisa menambah sampai di bawah batas **[Usulan]**.

---

## 4. Aturan

- Harga dan batas fitur tiap paket **belum ditentukan** (PRD Bab 13). Nilai di wireframe hanya contoh (misalnya Basic 15 meja / 50 menu, Pro).
- Perubahan paket memengaruhi pilihan di P-03 dan T-13. Efek ke tenant yang sedang berlangganan paket itu **[TBD]** (usulan: berlaku pada pembayaran berikutnya).
- Harga minimal Rp1; tidak ada paket gratis. **Masa coba gratis** memakai fitur paket aktif yang berbendera `populer` (kalau tidak ada, yang termurah).
- Kuota menu dan meja dipakai di T-05 (impor dan tambah menu), T-07 (tambah meja), dan T-13 (pemakaian paket).
- Pagination hanya bila paket lebih dari 7.
- Fitur yang tidak termasuk paket tenant **disembunyikan**, bukan dikunci (KT-10, 2 Des 2026): tanpa `laporan_penjualan`, menu Laporan di sidebar tidak tampil dan `/dashboard/laporan` mengembalikan 404; tanpa `ekspor`, tombol Ekspor di T-09 tidak tampil dan rute ekspor mengembalikan 404.
- Hapus paket tidak disebut di dokumen asal (hanya buat dan ubah). Pengganti hapus: **Nonaktifkan**.
- **Status paket** (`status_paket`: `aktif` / `nonaktif`, diputuskan 25 Nov 2026): paket **Nonaktif tidak tampil** di harga landing P-01, pilihan paket P-03, dan Ubah Paket T-13. Tenant yang sedang memakai paket itu **tetap berjalan** dan masih bisa memperpanjang paket yang sama. Paket baru dibuat berstatus Aktif.
- Nonaktifkan dan Aktifkan kembali tidak merusak data, jadi tanpa dialog konfirmasi; hasilnya toast. Frame dan teks toastnya tidak digambar di Figma (aturan microcopy).

---

## 5. Komponen UI

`plan-page` (drawer 640), `toggle`, `input` dengan prefix Rp, checkbox "Tanpa batas", `empty-state`, toast. Lihat [design.md](../../design.md) 8.8.

---

## 6. TBD modul ini

- Harga dan batas fitur paket.
- Efek perubahan paket ke pelanggan aktif.
- Hapus paket permanen (saat ini cukup Nonaktifkan).
