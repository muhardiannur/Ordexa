# Modul Owner: Pesanan dan Notifikasi (T-02, T-03, T-15)

Tab Pesanan **murni pemantauan**. Owner melihat pesanan lunas, status pesanan, dan status pengiriman ke POS. Aksi hanya **Lihat detail** dan **Kirim ulang ke POS** (baris Gagal Terkirim). Pesanan dikelola kasir di POS.

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| T-02 | Pesanan Masuk (Pemantauan) | Halaman penuh | Desktop / Tablet | Owner | `/dashboard/pesanan` |
| T-03 | Detail Pesanan | Panel samping di atas T-02 (hanya baca) | Desktop / Tablet | Owner | `/dashboard/pesanan/{id}` |
| T-15 | Panel Notifikasi | Overlay dari lonceng top bar, 2 state | Desktop | Owner | tanpa rute sendiri |

Sprint: backend data di Sprint 3, UI di Sprint 4. Kode: `Owner\OrderController` (index, show, history, resend), `Owner\NotificationController`, notifikasi `NewOrderNotification`, `OrderSyncFailedNotification`, `SubscriptionReminderNotification`, `MenuUnmappedNotification` **[Usulan]**; view `owner/orders/*`, `components/notification-panel`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| PSN-1 | Owner melihat daftar pesanan **lunas** (QRIS berhasil atau tunai yang dikonfirmasi kasir) yang diperbarui otomatis: nomor meja, item, total, metode bayar, status pesanan (Pesanan Diterima atau Selesai), dan status kirim ke POS (kolom "Terkirim ke POS": Berhasil atau Gagal) | Wajib |
| PSN-2 | Owner membuka detail pesanan (item, catatan, pembayaran, status kirim ke POS) tanpa mengubah status | Wajib |
| PSN-3 | Owner mengirim ulang pesanan yang pengirimannya ke POS Gagal (tab "Gagal Terkirim"). Pembatalan hanya oleh kasir di POS sebelum pembayaran | Wajib |
| PSN-4 | Notifikasi suara atau visual di dasbor saat ada pesanan baru, pengiriman ke POS gagal, atau langganan masuk masa tenggang | Penting |
| PSN-5 | Owner memfilter pesanan per tab (Semua, Aktif, Gagal Terkirim, Selesai), meja, dan status kirim ke POS | Penting |
| LAP-3 | Owner melihat riwayat seluruh pesanan beserta statusnya dan memfilternya berdasarkan tanggal | Wajib |
| POS-9 (sebagian) | Tombol kirim ulang manual untuk pesanan berstatus Gagal (retry otomatis ada di [sinkron-pos.md](../sistem/sinkron-pos.md)) | Wajib |

---

## 2. Aturan pemantauan

- Dapur bekerja dari struk cetak POS, bukan dari T-02.
- **Semua pesanan yang tampil sudah lunas**; tidak ada kolom Pembayaran. Satu pengecualian (KT-105, 2 Des 2026): pesanan tunai yang Gagal terkirim ke POS tampil hanya di tab Gagal Terkirim T-02 (badge "Belum dibayar"), blok Perlu tindakan T-01, dan notifikasi, supaya bisa dikirim ulang; tidak dihitung di KPI dan T-09. Pesanan tunai baru tampil setelah kasir menerima uang dan mengonfirmasi di POS. Pesanan yang dihapus kasir tidak pernah tampil.
- Kolom tabel T-02: Pesanan (kode + jam), Meja, Item, Total, Metode, **Status** (badge Pesanan Diterima atau Selesai), **Terkirim ke POS** (teks Berhasil atau Gagal), kolom chevron tanpa judul (klik langsung membuka panel T-03, 10 Des 2026). Baris hari ini menampilkan jam saja, baris hari lain menambah tanggal.
- **Aksi Owner hanya dua:** Lihat detail (semua baris) dan Kirim ulang ke POS (khusus Gagal Terkirim). Tidak ada ubah status, batalkan, atau tandai dibayar.
- Tab **Aktif** = pesanan lunas yang belum Selesai. Selesai ditandai saat kasir menutup transaksi di POS.
- **Tidak ada tab Dibatalkan.** Pesanan dibatalkan kasir tidak masuk T-02 maupun laporan T-09; Customer tetap melihat Dibatalkan.
- Daftar diperbarui otomatis (polling berkala atau WebSocket **[TBD]**). Data baru masuk halaman 1; pengguna di halaman lain tidak dipindah **[Usulan]**.
- Semua percobaan kirim tercatat di log sinkronisasi di database; log tidak punya halaman (POS-8).

### 2.1 Pembatalan pesanan dilakukan di kasir

Owner tidak membatalkan pesanan dari dasbor. Pembatalan hanya oleh kasir dengan menghapus pesanan di POS sebelum pembayaran (misalnya Customer tunai berubah pikiran). Pesanan yang dihapus tidak masuk rekap T-02. Pesanan QRIS yang sudah dibayar tidak bisa dibatalkan; refund mengikuti kebijakan tenant **[TBD]**.

### 2.2 Alur pemantauan dan kegagalan sinkronisasi (PRD 7.5, 7.6 sisi Owner)

```mermaid
flowchart TD
  T01["T-01 Dashboard"] -->|"Pesanan terbaru atau Lihat semua"| T02["T-02 Pesanan Masuk"]
  T02 -->|"klik chevron, Lihat detail"| T03["T-03 Detail Pesanan"]
  T02 -->|"banner gagal terkirim, Lihat pesanan"| T02F["T-02 filter Gagal Terkirim"]
  T02F -->|"tombol di panel T-03, Kirim ulang ke POS"| OK{"Berhasil?"}
  OK -->|"ya"| T02
  OK -->|"tidak, kredensial tidak valid"| T04["T-04 Koneksi POS"]
  T04 -->|"ganti kredensial (terverifikasi otomatis)"| T02F
  OK -->|"tetap gagal"| MAN(["Owner input manual di POS"])
```

Bila kirim ulang gagal lagi, Owner memeriksa koneksi di T-04 atau menginput pesanan manual di POS.

---

## 3. T-02 Pesanan Masuk

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada pesanan | `T-02 · Pesanan Masuk` | Ada pesanan lunas | Banner B-03 bila ada gagal terkirim, tab (Semua, Aktif, Gagal Terkirim, Selesai + jumlah), pencarian kode, filter meja, status POS, dan rentang tanggal (dari, sampai; kolom saling membatasi, dan rentang terbalik dari URL ditukar otomatis), tabel. Pesanan baru bergaris kiri primary, baris gagal bergaris kiri merah | Klik baris atau chevron: panel T-03 |
| Filter Gagal Terkirim | `T-02 · Pesanan Masuk (filter Gagal Terkirim)` | Tab Gagal Terkirim atau tautan banner | Hanya baris Gagal | Kirim ulang ke POS |
| Tidak ada gagal terkirim | `T-02 · Pesanan Masuk (tidak ada gagal terkirim)` | Tab Gagal Terkirim kosong | Empty state | |
| Belum ada pesanan | `T-02 · Pesanan Masuk (belum ada pesanan)` | Belum ada pesanan lunas | Empty state | |
| Menu aksi, pesanan biasa | `T-02 · Menu aksi (pesanan aktif)` | Titik tiga pada baris biasa | Popover hanya Lihat detail | Lihat detail: panel T-03 |
| Menu aksi, gagal kirim | `T-02 · Menu aksi (baris gagal kirim)` | Titik tiga pada baris Gagal | Lihat detail dan Kirim ulang ke POS | Kirim ulang: toast, baris diperbarui |
| Setelah kirim ulang | `T-02 · Pesanan Masuk (ODX-0430 terkirim ulang)` | Kirim ulang berhasil | Baris jadi Berhasil, banner hilang bila tidak ada gagal lain | |
| Dibatalkan kasir sesudah dibayar | `T-02 · Pesanan Masuk (ditolak kasir)` | Pesanan lunas dibatalkan di POS (KT-46) | Badge "Dibatalkan" di kolom Status, tidak dihitung di tab Aktif | Klik baris: panel T-03 |
| Toast | `Toast · Kirim ulang` | Setelah kirim ulang | Pesan singkat | |

Penanda baris:
- **Pesanan baru** (garis kiri primary + latar primary-subtle): pesanan lunas yang masuk setelah Owner terakhir membuka T-02. Yang masuk saat halaman terbuka langsung ditandai. Meninggalkan lalu membuka lagi T-02, atau muat ulang, menghapus semua penanda. Membuka T-03 menghapus penanda baris itu. **Waktu terakhir membuka T-02 disimpan per akun Owner** di `users.terakhir_buka_pesanan`.
- **Gagal terkirim** (garis kiri merah + latar error-subtle): bukan penanda baru; tetap selama status Gagal, hilang setelah kirim ulang berhasil.

Pagination 7 baris; jumlah tab menghitung total; pindah tab kembali ke halaman 1. Di wireframe T-02 hanya 5 pesanan sehingga pagination tidak tampil.

---

## 4. T-03 Detail Pesanan (panel)

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Panel terbuka | `T-03 · Detail Pesanan (panel)` | Lihat detail | Panel kanan hanya baca: kode, badge status, meja, waktu pesan, email pelanggan, pembayaran ("QRIS" atau "Tunai"), status ("Lunas", atau "Belum dibayar" untuk tunai gagal kirim, KT-105), Terkirim ke POS (hanya "Berhasil", "Gagal", atau "Mengirim…", tanpa id transaksi POS), item + opsi + catatan, total. Tanpa riwayat status (dihapus 10 Des 2026) | Tutup. Baris Gagal: Kirim ulang |
| Dibatalkan kasir sesudah dibayar | `T-03 · Detail Pesanan (ditolak kasir)` | Sama seperti di T-02 | Badge di samping kode menjadi "Dibatalkan"; peringatan "Kembalikan {total} ke pelanggan" dengan keterangan "Pelanggan sudah membayar lewat QRIS. Pengembalian dilakukan manual."; baris Status menjadi "Dibatalkan kasir" | Tutup |
| Animasi | `Panel pesanan · bantu buka`, `Panel pesanan · bantu tutup` | Transisi | Frame bantu | Jangan dihapus |

Aturan: panel **tidak punya** tombol Ubah Status atau Batalkan Pesanan.

---

## 5. Riwayat Pesanan (T-10) digabung ke T-02

Halaman T-10 dihapus pada 10 Des 2026 karena isinya hampir sama dengan T-02. Rentang tanggal pindah ke T-02 dan bekerja bersama tab dan filter lain, sehingga LAP-3 terpenuhi di T-02. Tidak ada Ekspor CSV di halaman Pesanan: ekspor hanya di Laporan T-09 (LAP-4, lihat [ringkasan-laporan.md](ringkasan-laporan.md)). Kode T-10 tidak dipakai ulang.


---

## 6. T-15 Panel Notifikasi

Panel dari lonceng di top bar Owner. **Tidak ada di sisi Super Admin.**

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada notifikasi | `Notifikasi (panel)` | Ada notifikasi | Item (judul, keterangan, waktu). Belum dibaca bertanda titik primary | Tiap item ke halaman terkait |
| Belum ada | `Notifikasi (belum ada)` | Tidak ada notifikasi | Empty state "belum ada notifikasi" | |

| Notifikasi | Pemicu | Tujuan | Class |
| --- | --- | --- | --- |
| Pesanan baru | Pesanan lunas baru masuk | T-02 | `NewOrderNotification` |
| Gagal terkirim ke POS | Tetap gagal setelah percobaan otomatis | T-02 filter Gagal Terkirim | `OrderSyncFailedNotification` |
| Pesanan lunas dibatalkan kasir | Kasir membatalkan pesanan QRIS yang sudah dibayar, sebelum menekan terima (KT-46) | T-02 | `OrderRejectedNotification` |
| Langganan akan berakhir / masuk Masa Tenggang | Beberapa hari sebelum jatuh tempo, dan saat masuk tenggang | T-13 | `SubscriptionReminderNotification` |
| Menu belum punya produk POS | Ada menu Ordexa tanpa produk POS (digambar di frame `Notifikasi (panel)`); satu notifikasi per hari selama kondisi ada, hanya setelah setup tuntas **[Usulan]** | T-14 | `MenuUnmappedNotification` |

Pesanan lunas yang dibatalkan kasir (KT-46, 12 Des 2026) berbadge **Dibatalkan** (error) di T-01, T-02, dan T-03, tidak dihitung di tab Aktif, tetap ada di tab Semua, dan tetap dihitung di pendapatan sampai refund punya alurnya sendiri. Status database tetap Pesanan Diterima.

```mermaid
flowchart TD
  BELL(["Lonceng di top bar"]) --> T15["T-15 Panel Notifikasi"]
  T15 -->|"Pesanan baru"| T02["T-02 Pesanan Masuk"]
  T15 -->|"Gagal terkirim ke POS"| T02F["T-02 filter Gagal Terkirim"]
  T15 -->|"Langganan akan berakhir / Masa Tenggang"| T13["T-13 Langganan"]
  T15 -->|"Menu belum punya produk POS"| T14["T-14 Pemetaan Menu"]
```

Aturan:
- Pesanan baru juga memicu **suara** di dasbor (PSN-4).
- Tandai sudah dibaca (Sprint 4).
- Panel menampilkan 5 notifikasi terbaru **tanpa** "Lihat semua" (frame Figma tidak punya tautan itu dan tidak ada halaman daftar notifikasi) **[Usulan]** (KT-53).

---

## 7. Komponen UI

`orders-page`, `order-detail-panel` (560), `order-actions-menu`, `tabs`, `data-table`, `pagination`, banner B-03, badge status pesanan, teks Terkirim ke POS, `notification-panel` (376). Lihat [design.md](../../design.md) 8.6, 8.8, 9.3, 9.4.

---

## 8. TBD modul ini

- Mekanisme pembaruan otomatis (polling atau WebSocket) dan intervalnya.
- Pesanan QRIS lunas lalu di-void kasir: tidak ada tab Dibatalkan, belum ada status refund.
- Batas item di panel notifikasi.
- Apakah pesanan susulan pada meja yang sama digabung ke satu tagihan (saat ini: pesanan baru dengan kode baru).
