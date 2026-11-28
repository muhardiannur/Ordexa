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

Nama paket, harga per bulan (awalan Rp), durasi, deskripsi (opsional), **batas fitur** (maksimal menu dan meja, atau "Tanpa batas"), dan fitur yang disertakan (toggle: Integrasi POS Pawoon, Laporan penjualan, Ekspor CSV atau Excel).

Kolom DB: `paket_langganan` (id_paket, nama_paket, harga, batas_fitur, durasi, status_paket). Jumlah tenant pemakai dihitung dari `langganan`, bukan kolom. Struktur `batas_fitur` (JSON atau kolom terpisah) **[TBD]**.

---

## 4. Aturan

- Harga dan batas fitur tiap paket **belum ditentukan** (PRD Bab 13). Nilai di wireframe hanya contoh (misalnya Basic 15 meja / 50 menu, Pro).
- Apakah integrasi POS termasuk di semua paket **[TBD]**.
- Perubahan paket memengaruhi pilihan di P-03 dan T-13. Efek ke tenant yang sedang berlangganan paket itu **[TBD]** (usulan: berlaku pada pembayaran berikutnya).
- Kuota menu dan meja dipakai di T-05 (impor dan tambah menu), T-07 (tambah meja), dan T-13 (pemakaian paket).
- Pagination hanya bila paket lebih dari 5.
- Hapus paket tidak disebut di dokumen asal (hanya buat dan ubah). Pengganti hapus: **Nonaktifkan**.
- **Status paket** (`status_paket`: `aktif` / `nonaktif`, diputuskan 25 Nov 2026): paket **Nonaktif tidak tampil** di harga landing P-01, pilihan paket P-03, dan Ubah Paket T-13. Tenant yang sedang memakai paket itu **tetap berjalan** dan masih bisa memperpanjang paket yang sama. Paket baru dibuat berstatus Aktif.
- Nonaktifkan dan Aktifkan kembali tidak merusak data, jadi tanpa dialog konfirmasi; hasilnya toast. Frame dan teks toastnya tidak digambar di Figma (aturan microcopy).

---

## 5. Komponen UI

`plan-page` (drawer 640), `toggle`, `input` dengan prefix Rp, checkbox "Tanpa batas", `empty-state`, toast. Lihat [design.md](../../design.md) 8.8.

---

## 6. TBD modul ini

- Harga dan batas fitur paket.
- Integrasi POS di semua paket atau tidak.
- Free trial.
- Efek perubahan paket ke pelanggan aktif.
- Hapus paket permanen (saat ini cukup Nonaktifkan).
- Fitur yang dinonaktifkan per paket (misalnya Ekspor) harus disembunyikan atau dikunci di dasbor Owner.
