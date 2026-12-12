# Modul Owner: Langganan dan Tagihan (T-13, masa tenggang)

Owner melihat paket aktif, pemakaian kuota, dan riwayat tagihan; memperpanjang atau ganti paket lewat QRIS. Sistem mengingatkan sebelum jatuh tempo, memberi masa tenggang, lalu membatasi akses bila belum dibayar.

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| T-13 | Langganan & Tagihan | Halaman penuh + modal QRIS | Desktop | Owner | `/dashboard/langganan` |

Sprint: halaman di Sprint 1; masa tenggang dan scheduler di Sprint 4. Kode: `Owner\SubscriptionController`, `Services\Midtrans\MidtransClient`, `MidtransWebhookHandler`, middleware `EnsureSubscriptionActive` (alias `subscription.active`), command `CheckSubscriptionStatus` (harian 01:00), `SubscriptionReminderNotification`; view `owner/subscription`, `components/qris-modal`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| AKN-4 | Owner dapat memilih, melihat, dan memperpanjang paket langganan, membayar melalui **QRIS** | Wajib |
| AKN-6 | Sistem mengirim pengingat sebelum masa langganan berakhir, dan memberi **masa tenggang** sebelum akses dasbor dibatasi bila belum diperpanjang | Penting |
| PSN-4 (sebagian) | Notifikasi saat langganan memasuki masa tenggang | Penting |

---

## 2. Alur perpanjangan dan masa tenggang (PRD 7.4a)

1. Owner melihat status dan tanggal berakhir di T-13.
2. **7 hari** sebelum berakhir, sistem mengirim pengingat (T-15 dan email) (KT-12).
3. Owner menekan "Perpanjang" atau "Ganti Paket", lalu membayar lewat QRIS. Langganan diperbarui otomatis setelah webhook sukses Midtrans.
4. Bila tanggal berakhir terlewati tanpa perpanjangan, status menjadi **Masa Tenggang** selama **3 hari** (KT-11). Dasbor tetap penuh, dengan pengingat untuk segera membayar.
5. Bila masa tenggang habis tanpa pembayaran, akses dasbor dibatasi hanya ke T-13 sampai bayar, dan Customer melihat C-10 varian tenant nonaktif.

```mermaid
flowchart TD
  T13["T-13 Langganan"] -->|"Perpanjang, atau Ubah Paket lalu Lanjut ke Pembayaran"| QR2(["Modal QRIS langganan"])
  QR2 -->|"berhasil (webhook)"| T13
  T13 -->|"jatuh tempo lewat tanpa perpanjangan"| TG["Masa Tenggang (Perlu tindakan T-01, banner T-13)"]
  TG -->|"bayar sebelum tenggang habis"| T13
  TG -->|"tenggang habis"| NONAKTIF(["Akses dasbor dibatasi ke T-13; Customer melihat C-10"])
  NONAKTIF -->|"bayar"| T13
```

Siklus status langganan (Aktif, Masa Tenggang, Berakhir): [data-dan-status.md](../../data-dan-status.md) 2.4.

---

## 3. T-13 Langganan & Tagihan

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Aktif | `T-13 · Langganan & Tagihan` | Langganan Aktif | Kartu paket aktif (nama, harga per bulan, tanggal berakhir), chip status, pemakaian paket (menu aktif dan meja aktif terhadap batas), riwayat tagihan (tanggal, periode, paket, nominal, metode, status, unduh bukti) | Perpanjang. Ubah Paket. Unduh bukti |
| Masa tenggang | `T-13 · Langganan & Tagihan (masa tenggang)` | Jatuh tempo terlewati, belum bayar | Chip Masa Tenggang (warning), "Berakhir 30 Nov 2026 · masa tenggang sampai 3 Des 2026", banner B-08 "Tagihan belum dibayar. Setelah masa tenggang berakhir, akses dasbor dibatasi hingga Anda memperpanjang." (teks dari frame Figma) dengan tombol Perpanjang | Perpanjang |
| Bayar QRIS (Perpanjang) | `T-13 · QRIS Perpanjang` | Perpanjang (juga Perpanjang Sekarang) | Modal kode QR, hitung mundur, total | Otomatis berhasil lewat webhook |
| Berhasil (Perpanjang) | `T-13 · Perpanjangan Berhasil`, `T-13 · Langganan & Tagihan (diperpanjang)` | Webhook sukses | Konfirmasi, tanggal baru, riwayat tagihan bertambah | |
| Ubah paket | `T-13 · Ubah Paket (belum memilih paket)`, `T-13 · Ubah Paket (Pro dipilih)` | Ubah Paket | Daftar paket berstatus Aktif (paket Nonaktif yang sedang dipakai tetap tampil sebagai paket saat ini), tombol bayar nonaktif sampai paket baru dipilih | Pilih paket, lalu bayar |
| Bayar QRIS (Ubah Paket) | `T-13 · QRIS Paket Pro` | Lanjut ke Pembayaran | Modal kode QR, hitung mundur, total | Otomatis berhasil lewat webhook |
| Berhasil (Ubah Paket) | `T-13 · Ganti Paket Berhasil`, `T-13 · Langganan & Tagihan (paket Pro)` | Webhook sukses | Paket baru aktif | |
| Berakhir **[Usulan]** | tidak digambar | Tenggang habis | Akses hanya T-13; chip Berakhir (error) | Perpanjang |
| Unduh bukti | `Toast · Bukti diunduh` | Unduh pada riwayat | Toast | |

Aturan:
- **Masa coba gratis:** 14 hari dengan fitur paket yang direkomendasikan (Basic), dihitung sejak akun aktif. Satu kali per tenant dan per outlet Pawoon; outlet yang sudah pernah dipakai mencoba ditolak di T-04. Kartu paket bertuliskan "Masa coba gratis" dengan tombol Pilih Paket. Membayar paket apa pun mulai hari itu dan sisa hari masa coba ditambahkan. Habis tanpa bayar: pengingat 7 hari sebelumnya, lalu langsung **Berakhir tanpa masa tenggang** (masa tenggang hanya untuk paket berbayar) dan Owner dikabari lewat T-15 dan email. Data tenant tetap tersimpan.
- **Penanda sisa masa aktif di sisi kiri top bar** (12 Des 2026), tampil untuk masa coba dan paket berbayar. Satu kartu abu muda dengan sisa hari ditebalkan; kuning dan bertombol saat sisa 7 hari atau kurang (batas pengingat, KT-12; masa coba kuning mulai 3 hari); merah saat Masa Tenggang atau Berakhir. Di ponsel hanya badge sisa harinya. Kode: `App\Support\PenandaLangganan`.

  | Kondisi | Teks (bagian tebal di akhir) | Warna | Tombol |
  | --- | --- | --- | --- |
  | Masa coba, sisa lama | Masa coba gratis, sisa 12 hari | Abu | Pilih paket |
  | Masa coba, 3 hari atau kurang | Masa coba gratis, sisa 2 hari | Kuning | Pilih paket |
  | Masa coba, hari terakhir | Masa coba gratis berakhir hari ini | Kuning | Pilih paket |
  | Masa coba berakhir | Masa coba gratis sudah berakhir | Merah | Pilih paket |
  | Paket berbayar, sisa lama | Paket Pro aktif, sisa 23 hari | Abu | Tanpa tombol |
  | Paket berbayar, 7 hari atau kurang | Paket Pro aktif, sisa 5 hari | Kuning | Perpanjang |
  | Paket berbayar, hari terakhir | Paket Pro berakhir hari ini | Kuning | Perpanjang |
  | Masa Tenggang | Paket Pro berakhir, tenggang sisa 2 hari (hari terakhir: "tenggang habis hari ini") | Merah | Perpanjang |
  | Berakhir | Paket Pro sudah berakhir | Merah | Perpanjang |

  Tombol Perpanjang menuju T-13. Tidak ada kondisi "dibatalkan" karena tidak ada auto-debit dan tidak ada pembatalan langganan.
- Saat **Berakhir**, Ubah Paket (atau Pilih Paket) tetap tampil supaya Owner bisa memilih paket lain.
- Perpanjangan **manual** setiap periode. Tidak ada auto-debit di MVP.
- Pengingat beberapa hari sebelum berakhir (T-15 dan email). Setelah jatuh tempo: **Masa Tenggang** (wireframe memakai contoh beberapa hari), lalu **Berakhir**.
- **Masa Tenggang:** dasbor penuh. Pengingat tampil di blok Perlu tindakan T-01, banner B-08 di T-13, dan notifikasi T-15. **Berakhir:** akses dasbor hanya T-13; Customer melihat C-10.
- Pembayaran hanya QRIS, tanpa langkah pilih metode atau bank. Sukses dari webhook Midtrans, tanpa tombol simulasi. Modal sama dengan P-03.
- Pemakaian paket: "12 dari 50 menu", "12 dari 15 meja". Peringatan saat kuota hampir penuh (mulai 80%) atau penuh (sudah mencapai batas), menyarankan paket lebih tinggi. Perilaku saat kuota penuh (Tambah nonaktif atau diarahkan ke Ubah Paket) **[Usulan]**.
- Ubah Paket: tombol bayar nonaktif sampai paket baru dipilih.
- Riwayat tagihan dipaginasi 7 baris; kartu paket dan pemakaian tidak.
- Super Admin tidak bisa mengganti atau memperpanjang paket tenant; ganti paket hanya oleh Owner di sini karena selalu disertai pembayaran.

---

## 4. Logika sistem

### 4.1 `CheckSubscriptionStatus` (command harian)

- Dijadwalkan di `routes/console.php`: `Schedule::command(CheckSubscriptionStatus::class)->dailyAt('01:00');`
- Mengevaluasi `tanggal_berakhir` tiap langganan: `aktif` → `masa_tenggang` → `berakhir`; masa coba `aktif` → `berakhir`.
- Memicu `SubscriptionReminderNotification` (T-15 + email) beberapa hari sebelum jatuh tempo dan saat masuk masa tenggang (masa coba: saat berakhir).
- Command, bukan Job, karena sifatnya cek terjadwal harian, bukan reaksi atas satu event.

### 4.2 `EnsureSubscriptionActive` (middleware)

- `aktif` dan `masa_tenggang`: request lolos.
- `berakhir`: semua rute dasbor selain `/dashboard/langganan` dan notifikasi dialihkan ke T-13. Rute langganan didaftarkan di luar grup `subscription.active` (lihat contoh di [struktur-kode.md](../../struktur-kode.md) 9).

### 4.3 Pembayaran

Webhook Midtrans tunggal membedakan pembayaran langganan dari pesanan lewat `jenis_pembayaran = langganan`. Detail webhook: [pembayaran.md](../customer/pembayaran.md).

---

## 5. Email

Pengingat langganan akan berakhir dan saat masuk masa tenggang, ke Owner, mengarah ke T-13 (AKN-6, PSN-4). Tabel semua email: [produk.md](../../produk.md) 8.1.

---

## 6. Komponen UI

`subscription-page`, `subscription-status-chip`, `subscription-qris-modal`, `plan-card-select`, banner B-08, `data-table` + `pagination`. Lihat [design.md](../../design.md) 8.8, 8.11, 9.4.

---

## 7. TBD modul ini

- Efek perubahan paket oleh Super Admin ke tenant yang sedang berlangganan (usulan: berlaku pada pembayaran berikutnya).
- Ganti paket di tengah periode: prorata atau mulai periode baru.
- Downgrade ke paket dengan kuota lebih kecil dari pemakaian saat ini.
