# Modul Customer: Pembayaran (C-05, C-06, C-08, webhook, struk email)

Customer membayar pesanan lewat **QRIS** (Midtrans) atau memilih **Bayar di Kasir** (tunai di POS). Modul ini juga memuat webhook Midtrans (dipakai bersama pembayaran langganan) dan pengiriman struk digital ke email.

| Kode | Halaman | Tipe | Rute |
| --- | --- | --- | --- |
| C-05 | Pembayaran QRIS | Halaman penuh | `/{tenant}/bayar/{kode_pesanan}/qris` |
| C-06 | Instruksi Bayar di Kasir | Halaman penuh | `/{tenant}/bayar/{kode_pesanan}/kasir` |
| C-08 | Pembayaran Gagal / Kedaluwarsa | Halaman penuh (state dari pembayaran) | `/{tenant}/bayar/{kode_pesanan}/gagal` |

Mobile, aktor Customer. Sprint: 3 (webhook langganan sudah dibuat di Sprint 1). Kode: `Customer\PaymentController`, `Services\Midtrans\MidtransClient`, `MidtransWebhookHandler`, job `ResendDigitalReceipt`, model `Payment`, `Order`; view `customer/payment/{qris,cash,failed}`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| PAY-1 | Customer membayar digital lewat payment gateway dengan metode QRIS. E-wallet dan VA tidak disediakan di MVP | Wajib |
| PAY-2 | Customer memilih bayar tunai di kasir. Pesanan diteruskan ke POS dan pembayaran diterima kasir lewat POS | Wajib |
| PAY-3 | Status pembayaran diperbarui otomatis setelah notifikasi payment gateway | Wajib |
| PAY-4 | Sistem menampilkan bukti pembayaran atau struk digital kepada Customer | Penting |
| PAY-5 | Sistem menangani pembayaran kedaluwarsa atau gagal dan memberi opsi mencoba kembali | Penting |
| PAY-6 | Sistem mengirim struk digital ke email Customer setelah pembayaran tercatat berhasil. Struk memuat nama tenant, kode pesanan, nomor meja, rincian item + catatan, total, metode bayar, status bayar, dan waktu transaksi | Wajib |
| PAY-7 | Sistem mencatat status pengiriman struk (menunggu, terkirim, gagal). Bila gagal, kirim ulang otomatis; struk tetap bisa dilihat di halaman pesanan dan riwayat | Penting |

---

## 2. Alur

### 2.1 Bayar QRIS (PRD 7.1 langkah 6–12)

1. Pesanan dibuat berstatus **Belum Dibayar**; sistem menampilkan pilihan metode.
2. Customer memilih QRIS dan memindai kode QRIS dari payment gateway.
3. Sistem menerima konfirmasi (webhook), status menjadi **Pesanan Diterima**.
4. Sistem mengirim struk digital ke email dan mencatat transaksi di riwayat.
5. Sistem mengirim pesanan beserta pembayaran ke POS ([sinkron-pos.md](../sistem/sinkron-pos.md)).
6. POS mencatat penjualan sebagai rekap. Tiket dapur diharapkan tercetak otomatis (asumsi, KT-50). Customer **tidak** menerima struk cetak; struk digital yang diunduh dari email (juga bisa dilihat di C-09) adalah satu-satunya struk Customer (format di email: KT-96).
7. Status menjadi **Selesai** saat kasir menutup transaksi di POS. Pelacak C-07 tidak menampilkan langkah Selesai; status ini dipakai Owner dan riwayat, dan pemicunya belum pasti untuk QRIS (KT-44).

C-05 menampilkan QRIS dari Midtrans dengan hitung mundur. Setelah webhook sukses, halaman pindah otomatis ke C-07.

### 2.2 Bayar tunai (PRD 7.2)

```mermaid
flowchart TD
  C04["C-04 Checkout"] -->|"pilih Bayar di Kasir"| C06["C-06 Instruksi Bayar di Kasir"]
  C06 -->|"Lihat Status Pesanan"| C07["C-07 Status Pesanan"]
  C07 -->|"kasir konfirmasi di POS, status tersinkron"| C07B["C-07 Pesanan Diterima"]
  C07B -->|"Lihat Struk"| C09["C-09 Struk Digital"]
```

1. Customer checkout dan memilih Bayar di Kasir.
2. Pesanan dibuat berstatus **Belum Dibayar (tunai)** dan kode ditampilkan.
3. Pesanan langsung diteruskan ke POS sebagai pesanan **belum dibayar**, sehingga kasir bisa melihatnya. Kasir tidak langsung melihatnya bila pengiriman diulang atau gagal; Customer melihat "Meneruskan Pesanan" di C-07 sampai tercatat.
4. Customer membayar di kasir; pembayaran diproses di POS Pawoon, bukan di Ordexa.
5. Kasir memproses pesanan di POS. Pencetakan tiket dapur diharapkan otomatis tetapi belum terverifikasi (KT-50).
6. Setelah kasir mengonfirmasi di POS, status menjadi **Pesanan Diterima** (dibaca lewat polling) dan baru saat itu pesanan tampil di T-02.
7. Setelah pembayaran tercatat, struk digital dikirim ke email dan riwayat diperbarui.
8. Bila Customer berubah pikiran sebelum bayar, kasir menghapus pesanan di POS; pesanan tidak pernah masuk ke Owner.

Pembayaran tunai **tidak dikonfirmasi dari dasbor Owner**.

**Batas pesanan fiktif (KT-124).** Pesanan bayar di kasir yang belum dibayar paling banyak **1 per perangkat** dan **3 per meja**; hanya pesanan 2 jam terakhir yang dihitung. Berlaku saat checkout (C-04, galat di bawah pilihan metode) dan saat pindah dari QRIS (C-05, C-08, banner galat). QRIS tidak dibatasi. Angkanya di `config('ordexa.tunai_belum_dibayar')`.

### 2.3 Gagal atau kedaluwarsa (PRD 7.3)

```mermaid
flowchart TD
  C05["C-05 Pembayaran QRIS"] -->|"gagal atau kedaluwarsa"| C08["C-08 Pembayaran Gagal"]
  C08 -->|"Coba Bayar Lagi"| C05
  C08 -->|"Bayar di Kasir"| C06["C-06 Instruksi Bayar di Kasir"]
  C08 -->|"Batalkan Pesanan (sheet konfirmasi)"| C01["C-01 Menu, pesanan Dibatalkan"]
  C08 -->|"tidak ada tindakan sampai batas waktu (TBD)"| AUTO(["Sistem: status Dibatalkan"])
  C05 -->|"Bayar di Kasir"| C06
```

1. Pembayaran QRIS gagal atau melewati batas waktu.
2. Status pembayaran menjadi Gagal atau Kedaluwarsa; pesanan **belum diteruskan** ke POS.
3. Customer bisa mencoba lagi (QRIS baru) atau pindah ke tunai.
4. Tidak ada tindakan sampai batas waktu (**[TBD]**): status pesanan Dibatalkan.
5. Pesanan QRIS yang sudah dibayar tidak bisa dibatalkan dari platform; refund mengikuti kebijakan tenant **[TBD]**.

---

## 3. Tabel state

### C-05 Pembayaran QRIS

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Menunggu bayar | Setelah Bayar dengan QRIS | Kode QRIS Midtrans, nominal, kode pesanan, hitung mundur, langkah 1–3 | Halaman memantau status. Webhook sukses: C-07. Unduh QR. Bayar di Kasir: C-06 |
| Gagal / waktu habis | Ditolak atau hitung mundur habis | Pindah ke C-08 | — |

Batas waktu bayar (wireframe ±10 menit) **[TBD]**.

### C-06 Instruksi Bayar di Kasir

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Instruksi | Memilih Bayar di Kasir | Judul "Tunjukkan kode ini ke kasir" dan deskripsi "Sebutkan kode pesanan ini ke kasir, lalu bayar tunai sesuai total." (netral, tanpa klaim pesanan sudah masuk ke kasir), kartu kode pesanan (mono h1) dengan nomor meja, baris "Total dibayar tunai"; tanpa badge dan tanpa catatan status (dihapus 2 Des 2026 agar bersih) (disamakan dengan wireframe, 2 Des 2026) | Lihat Status Pesanan: C-07 |

### C-08 Pembayaran Gagal atau Kedaluwarsa

| State | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- |
| Gagal | QRIS ditolak | Penjelasan gagal, kode pesanan | Coba Bayar Lagi (QRIS baru), Bayar di Kasir: C-06, Batalkan Pesanan |
| Kedaluwarsa | Hitung mundur habis | Penjelasan waktu habis | Sama |
| Konfirmasi batal | Batalkan Pesanan | Bottom sheet konfirmasi | Ya: status Dibatalkan, kembali ke C-01 |

Aturan:
- C-08 adalah **state dari proses pembayaran**, bukan tujuan navigasi.
- Selama di C-08 pesanan **belum diteruskan** ke POS.
- Batalkan Pesanan: status **Dibatalkan**, kembali ke C-01; tetap tampil di C-11.
- QRIS ternyata dibayar setelah kedaluwarsa **[TBD]**: usulan tolak atau refund lewat Midtrans.
- Coba Lagi membuat baris `pembayaran` dan order ID baru (`PSN-{id}-{percobaan}`). Bila QR lama ternyata juga dibayar, pesanan tetap satu (webhook idempoten per pesanan) dan pembayaran kedua dicatat di log untuk refund manual (KT-103, diputuskan 2 Des 2026).

---

## 4. Webhook Midtrans

- Satu `MidtransClient` untuk QRIS Customer dan QRIS langganan (registrasi P-03, perpanjangan dan ganti paket T-13).
- Satu `MidtransWebhookHandler`: membedakan transaksi lewat `jenis_pembayaran` (`pesanan` / `langganan`) yang dikodekan di order ID: `{jenis}-{id}-{percobaan}`, awalan `PSN` / `LGN` ([data-dan-status.md](../../data-dan-status.md) 1.1). Setiap "Coba Lagi" memakai order ID baru.
- **Verifikasi signature** wajib (Sprint 1), lalu **cek ulang status** lewat API status Midtrans dan cocokkan `gross_amount` dengan jumlah di `pembayaran`.
- **Idempoten:** notifikasi yang sama bisa dikirim berkali-kali; transisi status hanya diproses sekali, sehingga struk dan `SendOrderToPos` tidak terpicu ganda.
- Status: Menunggu, Dibayar, Gagal, Kedaluwarsa ([data-dan-status.md](../../data-dan-status.md) 2.2). Pemetaan dari Midtrans: `settlement` / `capture` → Dibayar, `pending` → Menunggu, `expire` → Kedaluwarsa, `deny` / `cancel` / `failure` → Gagal.
- Batas waktu bayar dikirim ke Midtrans sebagai `custom_expiry` (`config('midtrans.qris_expiry')`, **[TBD]** KT-31); hitung mundur di layar membaca `pembayaran.waktu_kedaluwarsa`.
- QR ditampilkan dari `qr_string` yang diubah jadi SVG oleh `QrisQrRenderer`, dirender komponen `x-data.qr-code` (Jenis QRIS). Kartu QR di `qris-panel` selalu memuat logo QRIS di atas kode, sama untuk pembayaran pesanan dan langganan.
- Pesanan: webhook sukses → `status_pesanan` Pesanan Diterima → kirim struk → dispatch `SendOrderToPos`.
- Langganan: webhook sukses → aktifkan tenant/langganan, perpanjang tanggal, email aktivasi (registrasi).
- Rute webhook tanpa CSRF dan tanpa auth; nama rute **[TBD]**. Saat pengembangan butuh URL publik (misalnya ngrok) yang diisi di **Payment Notification URL** dasbor Midtrans sandbox.
- **Sandbox:** `MIDTRANS_IS_PRODUCTION=false` dan key sandbox. QRIS sandbox dibayar lewat **Midtrans QRIS Simulator** (alat uji milik Midtrans, di luar produk; bukan tombol Simulasi). Simulator meminta alamat gambar QR: selama sandbox, **klik gambar QR** di modal QRIS menyalin alamat itu (tanpa tombol dan tanpa pemberitahuan). Dengan `MIDTRANS_IS_PRODUCTION=true` alamat tidak dikirim ke browser dan klik tidak berbuat apa-apa. Klik ini tidak mengubah status; status tetap dari webhook, jadi di localhost tanpa URL publik jalankan `php artisan ordexa:midtrans --kirim` setelah membayar. Test otomatis memakai respons tiruan `tests/Fixtures/midtrans/` (`MIDTRANS_FAKE=true`).
- Tidak ada tombol Simulasi; di prototipe transisi sukses ditampilkan sebagai after-delay.

---

## 5. Struk digital (email)

- Dikirim setelah pembayaran tercatat (QRIS: webhook; tunai: konfirmasi kasir terbaca lewat polling).
- Isi (PAY-6): nama tenant, kode pesanan, nomor meja, item + catatan, total, metode, status bayar, waktu.
- Bentuk (diputuskan 2 Des 2026): struk sebagai lampiran PDF, ringkasan yang sama di isi email. Customer mengunduh struk dari email.
- `pesanan.status_struk`: Menunggu, Terkirim, Gagal. Gagal → job `ResendDigitalReceipt` mencoba ulang otomatis; C-09 menampilkan alert dan tombol kirim ulang.
- Jumlah maksimal percobaan kirim ulang **[TBD]**.
- Kirim ulang atas permintaan Customer (RIW-5) dari C-09 ([pemesanan.md](pemesanan.md)).

---

## 6. Komponen UI

`payment-method-option`, `qris-panel`, `payment-result`, `cash-instruction`, `bottom-sheet` (Konfirmasi Batal), `receipt-card`. Lihat [design.md](../../design.md) 8.4, 8.5.

---

## 7. TBD modul ini

- Batas waktu pembayaran QRIS sebelum dibatalkan otomatis (usulan 10 menit).
- QRIS dibayar setelah kedaluwarsa.
- Kebijakan refund; pesanan QRIS di-void kasir setelah lunas.
- Komisi platform per transaksi. (Biaya transaksi QRIS sudah diputuskan 27 Nov 2026: ditanggung pemilik usaha, pelanggan tidak dikenai tambahan.)
- Alur pencairan dana QRIS ke tenant dan pencatatannya di POS agar kas tidak selisih.
- Pajak dan service charge pada pesanan, selaras dengan pengaturan pajak POS.
- Apakah pembayaran dilakukan sebelum pesanan ke dapur atau boleh setelah makan (saat ini: QRIS sebelum, tunai pesanan masuk dulu).
- Maksimal percobaan kirim ulang struk email.
- Penyedia layanan email.
