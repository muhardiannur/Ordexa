# Modul Owner: Onboarding, Profil Usaha, dan Akun Saya (P-06, T-12, T-16)

Setelah registrasi, Owner menyelesaikan lima langkah setup sampai usaha siap menerima pesanan. Langkah pertama adalah melengkapi profil usaha (T-12).

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| P-06 | Setup Awal Tenant (Onboarding) | Halaman penuh, state kosong dari Ringkasan | Desktop | Owner | `/dashboard` |
| T-12 | Profil Usaha | Halaman penuh | Desktop | Owner | `/dashboard/profil` |

Sprint: 2. Kode: `Owner\OnboardingController`, `Owner\BusinessProfileController`, view `owner/onboarding`, `owner/profile`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| AKN-3 | Owner dapat mengubah profil usaha (nama, logo, alamat, jam operasional) | Wajib |
| (PRD 7.4) | Alur penyiapan usaha; P-06 juga terkait POS-1 dan MNU-6 | — |

---

## 2. Alur penyiapan usaha (PRD 7.4 langkah 4–9)

1. Owner melengkapi profil usaha (T-12).
2. Owner membuka Pengaturan POS Kasir, memasukkan Application ID dan Secret Key Pawoon. Sistem mengautentikasi otomatis, lalu Owner memilih outlet, tipe penjualan, dan metode bayar QRIS dari akun Pawoon ([pengaturan-pos.md](pengaturan-pos.md)).
3. Owner mengisi menu dengan **impor dari Pawoon** atau **menambah sendiri** beserta kategori. Menu hasil impor langsung terhubung ke produk POS ([menu.md](menu.md)).
4. Menu yang ditambah sendiri dihubungkan ke produk POS di halaman pemetaan (T-14). Langkah ini selesai sendiri bila semua menu berasal dari impor.
5. Owner mengatur meja dengan mengisi jumlah meja (nomor dan QR dibuat otomatis), lalu mengunduh QR dan menempatkannya di meja ([meja-qr.md](meja-qr.md)).
6. Setelah koneksi POS, menu terpetakan, dan meja tersedia, usaha siap menerima pesanan dan `/dashboard` menampilkan T-01.

```mermaid
flowchart TD
  P06["P-06 Onboarding"] -->|"1 Lengkapi profil usaha"| T12["T-12 Profil Usaha"]
  P06 -->|"2 Hubungkan POS Kasir"| T04["T-04 Koneksi POS"]
  T04 -->|"kredensial valid, outlet & pengaturan dipilih"| T05
  P06 -->|"3 Tambah menu: impor atau manual"| T05["T-05 Menu"]
  T05 -->|"Impor dari Pawoon"| IMPM(["Modal Impor: menu dibuat dan langsung terhubung"])
  T05 -->|"Tambah Manual"| T06["T-06 Form Item Menu"]
  IMPM -->|"semua menu terhubung, langkah 3 dan 4 selesai"| T07
  T06 -->|"ada menu belum terhubung"| T14["T-14 Pemetaan Menu"]
  P06 -->|"4 Petakan menu ke produk POS"| T14
  T14 -->|"semua menu terhubung"| T07
  P06 -->|"5 Atur meja dan unduh QR"| T07["T-07 Meja dan QR"]
  T07 --> T08["T-08 Cetak QR"]
  T07 -->|"semua langkah selesai"| T01["T-01 Dashboard Owner"]
```

---

## 3. P-06 Setup Awal

Tampil di `/dashboard` selama lima langkah belum selesai. Setelah semua selesai, rute yang sama menampilkan T-01.

| State | Frame Figma | Kapan tampil | Yang tampil |
| --- | --- | --- | --- |
| Baru mendaftar (0/5) | `P-06 · Setup Awal (baru mendaftar)` | Akun baru | Sambutan, progres 0 dari 5 (0%), lima kartu langkah |
| 1 dari 5 | `P-06 · Setup Awal (1 dari 5 selesai)` | Profil usaha selesai | Progres 1/5, langkah 1 bercentang |
| 2 dari 5 | `P-06 · Setup Awal (2 dari 5 selesai)` | Profil dan koneksi POS selesai | Progres 2/5 |
| 3 dari 5 | `P-06 · Setup Awal (3 dari 5 selesai)` | Sampai menu selesai, masih ada menu manual belum terhubung | Progres 3/5 |
| 4 dari 5 | `P-06 · Setup Awal (4 dari 5 selesai)` | Sampai pemetaan selesai. Langsung tercapai dari 2/5 bila semua menu dari impor | Progres 4/5 |
| Selesai | `P-06 · Setup Awal (selesai)` | Lima langkah selesai | Semua centang, ajakan menuju dasbor |

### 3.1 Lima langkah

| Langkah | Tujuan | Dianggap selesai bila **[Usulan]** |
| --- | --- | --- |
| 1. Lengkapi profil usaha | T-12 | Profil usaha tersimpan |
| 2. Hubungkan POS Kasir | T-04 | Kredensial Pawoon valid dan outlet, tipe penjualan, metode bayar tersimpan |
| 3. Tambah menu beserta kategorinya | T-05 (Impor dari Pawoon) atau T-06 (Tambah Manual) | Minimal satu menu tersimpan |
| 4. Petakan menu ke produk POS | T-14 | Ada minimal satu menu dan tidak ada menu Ordexa tanpa produk POS. **Otomatis selesai** bila semua menu dari impor |
| 5. Atur meja dan unduh kode QR | T-07 / T-08 | Minimal satu meja dibuat (lewat input jumlah meja) |

### 3.2 Aturan

- Setiap kartu membuka halaman tujuan, dengan header setup (3.3): B-01 selama langkah belum selesai, B-02 sesudahnya.
- **Koneksi POS didahulukan (langkah 2)** supaya menu bisa diimpor di langkah 3. Urutan tidak dipaksakan: Owner boleh menambah menu manual sebelum POS terhubung.
- Impor menu di langkah 3 hanya bisa dipakai setelah langkah 2 selesai. Bila POS belum terhubung, T-05 menampilkan state "belum ada menu, POS belum terhubung".
- Langkah 4 bergantung pada langkah 2 dan 3. Bila semua menu dari impor, **langkah 3 dan 4 selesai bersamaan** dan banner langsung menawarkan langkah 5.
- Kartu langkah 4 tetap tampil supaya Owner tahu menu manual perlu dipetakan.
- Bila Owner kemudian menambah menu manual yang belum terhubung, langkah 4 kembali belum selesai selama setup belum tuntas **[Usulan]**. Setelah setup tuntas, kondisi itu cukup tampil sebagai banner di T-05, T-14, dan blok Perlu tindakan T-01.
- Selama setup belum selesai, T-01 versi "setup belum selesai" menampilkan kartu progres dengan tombol Lanjutkan ([ringkasan-laporan.md](ringkasan-laporan.md)).
- **Penyimpanan status (KT-101):** status lima langkah dihitung tiap request selama setup belum tuntas. Saat kelimanya pertama kali selesai, waktunya disimpan di `tenants.setup_selesai_pada`; sejak itu `/dashboard` selalu menampilkan T-01 dan banner setup tidak tampil lagi.
- Tombol "Simulasi" di wireframe P-06 hanya alat bantu demo prototype, bukan fitur.

### 3.3 Header setup di halaman langkah (diputuskan 5 Des 2026)

Spesifikasi visual: `setup-banner` di [design.md](../../design.md) 8.8; daftar semua banner di design.md 9.4.

| Banner | Isi | Muncul bila | Aksi |
| --- | --- | --- | --- |
| B-01 Progres | "Langkah n dari 5 · nama langkah" (misalnya "Langkah 2 dari 5 · Hubungkan POS Kasir"), tautan "← Kembali ke panduan awal" | Setup belum tuntas, di halaman milik langkah n yang belum memenuhi kriteria selesai | Kembali ke P-06 |
| B-02 Langkah 1–4 selesai | "✓ Langkah n selesai · Berikutnya: nama langkah n+1", tombol "Lanjut ke langkah n+1", tautan "Kembali ke panduan awal" | Seketika setelah kriteria selesai langkah n terpenuhi (misalnya setelah Simpan). Menggantikan B-01 | Lanjut: halaman langkah berikutnya. Tautan: P-06 |
| B-02 Langkah 3 dan 4 selesai | "✓ Langkah 3 dan 4 selesai · Berikutnya: Atur meja dan unduh kode QR", tombol "Lanjut ke langkah 5" | Di T-05, seketika setelah impor menu pada langkah 3 berhasil dan **semua** menu (termasuk manual yang sudah ada) terhubung. Bila masih ada menu manual belum terhubung, yang tampil varian biasa "✓ Langkah 3 selesai · Berikutnya: Petakan menu ke produk POS" | Lanjut: T-07. Tautan: P-06 (4 dari 5) |
| B-02 Langkah 5 selesai | "✓ Langkah 5 selesai · Semua langkah setup selesai", tombol "Buka Ringkasan", tautan "Lihat panduan awal" | Meja pertama dibuat dan langkah 1–4 sudah selesai | Buka Ringkasan: T-01. Tautan: P-06 versi semua selesai |

- Halaman yang memakai header: T-12 (langkah 1), T-04 (langkah 2), T-05 dan T-06 (langkah 3), T-14 (langkah 4), T-07 (langkah 5). Halaman lain tidak.
- Di atas baris teks ada **deretan lima langkah**: Profil Usaha, POS Kasir, Menu, Pemetaan, Meja & QR. Langkah selesai bercentang hijau, langkah halaman ini disorot, dan tiap nama menuju halamannya. Di layar sempit deretan disembunyikan.
- Header tampil **dari mana pun halaman dibuka** (kartu P-06, menu samping, atau tautan) selama setup belum tuntas, dan hilang untuk selamanya sesudah kelima langkah selesai.
- Posisi: paling atas, di atas page header, lebar penuh, satu baris. Banner lain tetap di bawah page header.
- Selama banner ini tampil, toast muncul di kanan bawah supaya tidak menutupi tombol dan tautannya.
- Bila langkah terakhir yang tersisa bukan langkah 5 (misalnya meja dibuat lebih dulu), B-02 menyebut langkah berikutnya yang **belum selesai**, dan "Semua langkah setup selesai" tampil di halaman langkah yang terakhir diselesaikan **[Usulan]**.

---

## 4. T-12 Profil Usaha

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Terisi | `T-12 · Profil Usaha` | Profil sudah lengkap | Logo (PNG atau JPG maks. 1 MB), nama usaha, alamat, tautan halaman menu (misalnya `ordexa.id/kedai-rimbun`, dipakai semua QR meja), jam operasional per hari | Simpan Perubahan: tersimpan |
| Tersimpan | `T-12 · Profil Usaha (tersimpan)` | Setelah simpan | Toast Profil disimpan | |
| Belum lengkap | `T-12 · Profil Usaha (belum lengkap)` | Profil baru | Field kosong atau default | Mengisi |
| Toast | `Toast · Profil disimpan`, `Toast · Tautan disalin` | Setelah aksi | Pesan singkat | |
| Setup | `T-12 · Profil Usaha (setup, terisi)`, `T-12 · Profil Usaha (setup, tersimpan)` | Onboarding langkah 1 | Versi alur setup dengan banner | Lanjut ke langkah 2 |

Aturan:
- Informasi profil tampil di halaman pemesanan Customer (customer-header) dan di struk digital.
- **Jam operasional:** di luar jam yang diatur, Customer melihat C-10 varian tenant tutup.
- Tautan halaman menu (`ordexa.id/<slug>`) memakai `tenants.slug` yang dibuat saat registrasi. Slug **tidak berubah** saat nama usaha diubah, supaya QR yang sudah tercetak tetap berlaku. Alamat `/{slug}` tanpa meja menampilkan C-10 varian QR tidak dikenali (KT-100, diputuskan 2 Des 2026).
- design.md menyebut field "kontak" di form profil, tetapi wireframe dan PRD tidak; lihat [keputusan-terbuka.md](../../keputusan-terbuka.md).

---

## 5. T-16 Akun Saya (tambahan 7 Des 2026)

Data masuk milik Owner: nama, email, dan kata sandi. Berbeda dari Profil Usaha (T-12) yang tampil ke pelanggan dan menjadi langkah setup, halaman ini tidak tampil ke pelanggan dan bukan langkah setup (tanpa header setup).

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| T-16 | Akun Saya | Halaman penuh + dialog | Desktop | Owner | `/dashboard/akun` |

Kode: `Owner\AccountController`, `Requests\Owner\{UpdateAccount,UpdatePassword}Request`, `Mail\{NewEmailVerification,AccountEmailChanged,PasswordChanged}Mail`, view `owner/account`, kolom `users.email_tertunda`. Kebutuhan: AKN-7.

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Normal | `T-16 · Akun Saya` | Dibuka dari Akun Saya di sidebar bawah | Judul "Akun Saya" tanpa deskripsi. Kartu **Data diri** (Nama lengkap, Email, Simpan Perubahan mati) dan kartu **Kata sandi** (Kata sandi saat ini, Kata sandi baru dengan helper "Minimal 8 karakter." yang hanya tampil saat isian difokus dan tidak memakan tempat saat tersembunyi; jarak antarisian 24px, Ulangi kata sandi baru, keterangan "Setelah diganti, perangkat lain yang memakai akun ini otomatis keluar.", Ganti Kata Sandi mati) | |
| Ganti email | `T-16 · Akun Saya (ganti email)` | Email diubah | Isian "Kata sandi saat ini" muncul di kartu Data diri dengan helper "Wajib diisi untuk mengganti email." | Simpan Perubahan: dialog konfirmasi |
| Konfirmasi email | `T-16 · Akun Saya (konfirmasi email)` | Simpan dengan email baru | Dialog "Ganti email masuk?", "Kami kirim tautan konfirmasi ke email di bawah ini. Email masuk baru berlaku setelah tautan itu dibuka.", email baru, Batal / Kirim Tautan | Kirim Tautan: email baru disimpan sebagai tertunda dan tautan dikirim ke email baru |
| Menunggu konfirmasi email | `T-16 · Akun Saya (menunggu konfirmasi email)` | Ada email baru yang belum dikonfirmasi | Kotak info di atas isian Data diri: "Email baru menunggu konfirmasi", "Buka tautan yang kami kirim ke {email baru} (berlaku 60 menit). Sampai itu, masuk tetap memakai {email lama}.", tombol kecil Kirim Ulang dan Batalkan. Isian Email tetap berisi email lama | Kirim Ulang: tautan baru (paling sering sekali per menit). Batalkan: permintaan dihapus |
| Kata sandi salah | `T-16 · Akun Saya (kata sandi salah)` | Kata sandi saat ini salah | Galat "Kata sandi saat ini salah." di isian | Isi ulang |
| Toast | `Toast · Data akun disimpan`, `Toast · Kata sandi diganti`, `Toast · Tautan konfirmasi dikirim`, `Toast · Tautan dikirim ulang`, `Toast · Email masuk diganti`, `Toast · Penggantian email dibatalkan` | Setelah aksi | "Data akun berhasil disimpan", "Kata sandi berhasil diganti", "Tautan konfirmasi dikirim ke email baru", "Tautan konfirmasi dikirim ulang", "Email masuk berhasil diganti", "Penggantian email dibatalkan" | |

Aturan:
- **Ganti nama** tidak meminta kata sandi. Nama baru langsung tampil di top bar.
- **Ganti email** wajib kata sandi saat ini dan konfirmasi di dialog. Email disimpan huruf kecil dan harus unik di semua akun; beda huruf besar saja tidak dianggap ganti email.
- **Verifikasi email baru** (KT-118): email baru disimpan di `email_tertunda`, belum dipakai untuk masuk. Tautan bertanda tangan dikirim ke **email baru** (subjek "Konfirmasi email masuk Ordexa", berlaku 60 menit, alamat memakai APP_URL). Tautan hanya berlaku bila dibuka oleh **pemilik akun yang sedang masuk**; tamu diminta masuk dulu dengan email lama lalu dikembalikan ke tautan. Syarat ini mencegah orang yang menerima tautan karena salah ketik mengambil alih akun. Permintaan baru menggantikan yang lama (tautan lama tidak berlaku), Batalkan juga mematikan tautan.
- **Saat tautan dibuka:** email masuk diganti, `email_tertunda` dikosongkan, tautan Lupa Sandi untuk email lama dihapus, email pemberitahuan dikirim ke **email lama** (email lama, email baru, dan waktunya), dan sesi tetap masuk. Bila email itu sudah dipakai akun lain sejak tautan dikirim, permintaan dihapus dan muncul galat. Tautan rusak, kedaluwarsa, milik akun lain, atau sudah dipakai memberi toast galat "Tautan konfirmasi tidak berlaku" (ditambah ajakan kirim ulang bila masih ada email yang menunggu).
- **Ganti kata sandi**: minimal 8 karakter (sama dengan P-02 dan P-07), berbeda dari kata sandi saat ini, dan isian ulangi harus sama. Sesudah disimpan: sesi di perangkat lain diakhiri, token "ingat saya" diganti, tautan Lupa Sandi yang belum dipakai dihapus, sesi ini tetap masuk, dan email pemberitahuan dikirim berisi tombol ke P-05 bila bukan pemiliknya yang mengganti.
- **Batas percobaan:** salah kata sandi saat ini 5 kali per menit per akun, dihitung bersama untuk kedua form; pesan "Terlalu banyak percobaan. Coba lagi dalam n detik." tampil di isian.
- Isian kata sandi tidak pernah diisi ulang ke halaman dan tidak disimpan di sesi saat galat.
- Teks galat (termasuk toast "Tunggu n detik sebelum mengirim ulang" dan tautan tidak berlaku) dan isi email tidak digambar di Figma (teks sendiri).

---

## 6. Komponen UI

`setup-checklist`, `setup-banner`, `profile-page`, toast. Lihat [design.md](../../design.md) 8.8. T-16 memakai `data.card`, `form.input`, `action.button` (termasuk Tombol Kecil 28), `feedback.alert`, `overlay.confirm-dialog`, dan item Akun Saya di `navigation.sidebar`.

---

## 7. TBD modul ini

- Kriteria selesai tiap langkah onboarding (semua masih **[Usulan]**).
- Format slug/identitas tenant di URL.
- Field "kontak" di profil usaha.
- Halaman akun untuk Super Admin (KT-118).
