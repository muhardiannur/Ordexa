# Modul Publik: Landing dan Registrasi (P-01, P-02, P-03)

Calon tenant membuka landing page, mendaftar akun dan data usaha, memilih paket, lalu membayar langganan lewat QRIS. Akun aktif setelah webhook pembayaran sukses, lalu Owner diarahkan ke onboarding (P-06).

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| P-01 | Landing Page Platform | Halaman penuh | Desktop | Calon tenant | `/` |
| P-02 | Registrasi Tenant: Akun & Usaha | Halaman penuh (langkah 1 dari 2) | Desktop | Calon tenant | `/daftar` |
| P-03 | Registrasi Tenant: Paket & Pembayaran | Halaman penuh (langkah 2 dari 2) + modal QRIS | Desktop | Calon tenant | `/daftar/paket` |

Sprint: 1. Kode: `Owner\RegistrationController`, view `owner/landing`, `owner/register/account`, `owner/register/plan`, komponen `shared/qris-modal`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| AKN-1 | Calon tenant dapat mendaftar dan membuat akun Owner beserta data usaha | Wajib |
| AKN-4 | Owner dapat memilih, melihat, dan memperpanjang paket langganan, membayar melalui **QRIS** (bagian pilih paket dan bayar saat registrasi ada di sini; perpanjangan di [langganan.md](../owner/langganan.md)) | Wajib |

---

## 2. Alur (PRD 7.4 langkah 1–3)

1. Calon tenant membuka P-01, lalu mendaftar di P-02 (nama usaha, nama owner, email, kata sandi).
2. P-02 mengirim **kode 6 angka** ke email itu. Kode diisi di modal "Cek email kamu"; P-03 baru bisa dibuka setelah benar.
3. Di P-03 memilih paket dan membayar langganan lewat QRIS. Atau memilih **Coba gratis 14 hari**, langsung aktif tanpa QRIS.
4. Sistem mengaktifkan akun tenant setelah pembayaran terverifikasi lewat webhook Midtrans, mengirim email aktivasi, dan mengarahkan Owner ke dasbor (P-06).

```mermaid
flowchart TD
  P01["P-01 Landing"] -->|"Mulai Sekarang / Daftar"| P02["P-02 Akun dan Usaha"]
  P01 -->|"Masuk"| P04["P-04 Login"]
  P02 -->|"Lanjut"| V(["Modal kode verifikasi email"])
  V -->|"Kode benar"| P03["P-03 Paket dan Pembayaran"]
  V -->|"Ganti email"| P02
  P03 -->|"Bayar dan Aktifkan Akun"| QR1(["Modal QRIS langganan"])
  P03 -->|"Mulai Coba Gratis"| P06
  QR1 -->|"pembayaran berhasil (webhook)"| P06["P-06 Onboarding"]
  QR1 -->|"batal atau gagal"| P03
```

Lanjutan alur (onboarding) ada di [onboarding-profil.md](../owner/onboarding-profil.md).

---

## 3. P-01 Landing Page

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Sukses | `P-01 · Landing Page` | Halaman publik dibuka | Penjelasan cara kerja Ordexa, integrasi POS Pawoon, paket, ajakan daftar | Mulai Sekarang atau Daftar: P-02. Masuk: P-04 |

Aturan:
- Data paket dan harga diambil dari tabel `paket_langganan` (bukan teks tetap).
- Di atas tiga kartu harga ada kartu lebar "Coba gratis 14 hari" dengan tombol ke P-02, tidak tampil untuk yang sudah masuk (11 Des 2026). Masa coba tidak ditulis di tiap kartu karena fiturnya selalu paket Basic.
- Catatan di bawah harga hanya: "Dibayar per bulan lewat QRIS, tanpa perpanjangan otomatis." (diputuskan 28 Nov 2026). Biaya transaksi QRIS tidak disebut di landing page; nama penyedia pembayaran juga tidak.
- Susunan section: Navbar 72 → Hero → Cara Kerja → Fitur → Integrasi POS → Harga → FAQ → CTA gelap → Footer (lihat [design.md](../../design.md) bagian 5 Publik).
- Nama Pawoon baru disebut mulai section Integrasi POS ke bawah; navbar, Hero, Cara Kerja, dan Fitur menulis "kasir" atau "POS kasir" (diputuskan 5 Des 2026).
- Frame landing boleh lebih tinggi dari 960.
- Satu primary button per section diperbolehkan (pengecualian aturan desain).

---

## 4. P-02 Akun dan Usaha

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-02 · Registrasi: Akun & Usaha` | Data sudah diisi | Nama usaha, nama owner, email usaha, kata sandi, tombol Lanjut | Lanjut: P-03 |
| Form kosong | `P-02 · Registrasi: Akun & Usaha (form kosong)` | Pertama kali dibuka | Semua field kosong | Mengisi form |
| Verifikasi email | `P-02 · Verifikasi Email (kode)` | Lanjut ditekan dan email belum terbukti; juga saat akun itu masuk lewat P-04 | Modal: alamat email, isian kode, tombol Verifikasi, Kirim ulang (hitung mundur), Ganti email | Kode benar: P-03. Ganti email: modal tutup, form terisi |
| Kode salah | `P-02 · Verifikasi Email (kode salah)` | Kode tidak cocok, kedaluwarsa, atau terlalu banyak percobaan | Modal yang sama dengan galat di bawah isian | Isi ulang atau Kirim ulang |

Aturan:
- Tautan "Sudah punya akun? Masuk" berada **di bawah tombol**, di tengah, pada P-02 dan P-03 dengan jarak 32px (diputuskan 27 Nov 2026; frame Figma sudah disamakan).
- Label isian email di P-02 adalah **"Email Usaha"** (diputuskan 27 Nov 2026). Email itu juga dipakai untuk masuk.
- Keempat isian (nama usaha, nama lengkap, email usaha, kata sandi) berada dalam satu kelompok, **tanpa** judul "DATA USAHA" dan "AKUN OWNER" (diputuskan 27 Nov 2026; frame Figma sudah disamakan).
- Helper "Minimal 8 karakter." hanya tampil saat isian kata sandi aktif; Figma menggambarnya sebagai tampilan saat aktif.
- Lanjut hanya jalan bila semua field wajib valid (format email divalidasi).
- Email yang sudah terdaftar ditolak **[Usulan]** (Sprint 1 mencantumkan "email unik").
- **Verifikasi email** (12 Des 2026): kode 6 angka, berlaku 10 menit, mati setelah 5 kali salah, kirim ulang berjeda 60 detik dan paling banyak 5 email per jam. Yang disimpan hanya hash kodenya. Email dikirim langsung (tanpa antrean). Mengganti email menghapus status terverifikasi. Akun yang dibuat sebelum 12 Des 2026 dianggap terverifikasi. Kode: `Services/Auth/KodeVerifikasiEmail`.
- Galat isian form didahulukan: modal tidak menutupi pesan galat di form. Setelah Ganti email, kata sandi dan persetujuan diisi ulang.
- Backend menyimpan akun Owner dan tenant dengan status **menunggu pembayaran** (Sprint 1). Nilai status ini belum ada di kamus status tenant; lihat [data-dan-status.md](../../data-dan-status.md) 2.5.

---

## 5. P-03 Paket dan Pembayaran

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Belum pilih paket | `P-03 · Registrasi: Paket & Pembayaran (belum pilih paket)` | Baru masuk dari P-02 | Daftar paket berstatus Aktif, tombol bayar nonaktif | Pilih paket |
| Paket dipilih | `P-03 · Registrasi: Paket & Pembayaran` | Satu paket dipilih | Kartu paket terpilih (border tebal primary), ringkasan harga, tombol Bayar dan Aktifkan Akun | Bayar: modal QRIS |
| Modal QRIS | `P-03 · Modal QRIS Langganan` | Menekan Bayar dan Aktifkan Akun | Kode QR, hitung mundur, total bayar, kode referensi | Otomatis berpindah saat webhook sukses. Batal atau gagal: P-03 |
| Pembayaran berhasil | `P-03 · Pembayaran Berhasil` | Webhook Midtrans sukses | Konfirmasi, tombol menuju dasbor; tanpa keterangan email | Ke dasbor: P-06 |
| Gagal / kedaluwarsa | tidak digambar | Pembayaran ditolak atau waktu habis | Tampilan gagal dan kedaluwarsa (Sprint 1) | Kembali ke P-03, coba lagi |

Aturan:
- Tombol bayar **langsung** membuka modal QRIS; tidak ada langkah pilih metode atau bank (VA dihapus 10 Nov 2026).
- Transisi ke "berhasil" **otomatis mengikuti webhook Midtrans**. Tidak ada tombol Simulasi.
- **Coba gratis 14 hari** tampil paling atas dan terpilih sejak awal: tombol "Mulai Coba Gratis", tanpa modal QRIS dan tanpa baris pembayaran. Akun langsung aktif, email aktivasi dikirim, lalu dialog "Masa coba gratis aktif" (teks sendiri). Aturan masa coba: [langganan.md](../owner/langganan.md) bagian 3.
- Paket berbayar: akun tenant aktif dan email aktivasi dikirim **setelah** webhook sukses, bukan saat tombol Bayar ditekan.
- Modal pembayaran langganan ini dipakai ulang di T-13 (komponen `subscription-qris-modal`, [design.md](../../design.md) 8.11).
- Kartu paket yang tidak dipilih berborder tipis `border-strong` 1px; yang dipilih border primary tebal.
- Status pembayaran langganan: Menunggu, Dibayar, Gagal, Kedaluwarsa ([data-dan-status.md](../../data-dan-status.md) 2.2).
- Webhook dan verifikasi signature Midtrans: lihat [pembayaran.md](../customer/pembayaran.md) bagian Webhook.

---

## 6. Email

Email kode verifikasi ("Kode verifikasi Ordexa") dikirim dari P-02.

Email aktivasi akun dikirim setelah P-03 sukses, ke Owner, mengarah ke P-04 atau `/dashboard` (AKN-1). Tabel semua email: [produk.md](../../produk.md) 8.1.

---

## 7. Komponen UI

Navbar publik, layout auth split (panel kiri 560 + form kanan), `plan-card-select`, `subscription-qris-modal`, `button-primary`. Lihat [design.md](../../design.md) bagian 5, 8.9, 8.11.

---

## 8. TBD modul ini

- Harga dan batasan fitur paket; apakah integrasi POS termasuk di semua paket.
- Rute P-02/P-03 berada di luar middleware `auth` padahal dokumen struktur lama menaruhnya di `owner.php` (auth). Bagaimana P-03 mengenali akun yang baru dibuat di P-02 (sesi login otomatis atau token sementara).
- Batas waktu QRIS langganan (hitung mundur).
- Perilaku bila calon tenant meninggalkan P-03 tanpa membayar (akun menunggu pembayaran: dihapus otomatis atau bisa dilanjutkan lewat login).

Detail dan usulan: [keputusan-terbuka.md](../../keputusan-terbuka.md).
