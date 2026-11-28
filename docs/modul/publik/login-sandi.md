# Modul Publik: Login dan Kata Sandi (P-04, P-05, P-07)

Satu form login dipakai bersama Owner dan Super Admin. Lupa kata sandi dan atur kata sandi baru juga satu alur yang sama untuk keduanya; hanya email tujuan yang berbeda. Di Figma frame yang sama ada di halaman Super Admin (section Login) dan Owner (section Masuk).

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| P-04 | Login | Halaman penuh | Desktop | Owner, Super Admin | `/masuk` |
| P-05 | Lupa Kata Sandi | Halaman penuh (2 state) | Desktop | Owner, Super Admin | `/lupa-sandi` |
| P-07 | Atur Kata Sandi Baru | Halaman penuh (3 state) | Desktop | Owner, Super Admin | `/reset-sandi/{token}` |

Sprint: 1 (lupa sandi boleh digeser ke Sprint 2). Kode: `Auth\LoginController`, `Auth\PasswordResetController`, `routes/auth.php`, view `auth/login`, `auth/forgot-password`, `auth/reset-password`.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| PLT-1 | Super Admin dapat login ke dasbor pengelola platform | Wajib |
| AKN-2 | Owner dapat login dan logout dengan aman. Login dipakai bersama Super Admin lewat satu form yang sama | Wajib |
| AKN-5 | Pengguna dapat mengatur ulang kata sandi lewat email. Alur dipakai bersama Owner dan Super Admin (proses identik; hanya email tujuan berbeda) | Penting |

---

## 2. Alur

```mermaid
flowchart TD
  P04["P-04 Login"] -->|"kredensial benar, peran Owner"| DASH["/dashboard: P-06 atau T-01"]
  P04 -->|"kredensial benar, peran Super Admin"| S01["S-01 Dashboard Platform"]
  P04 -->|"kredensial salah"| P04E["P-04 dengan alert galat"]
  P04 -->|"Lupa kata sandi?"| P05["P-05 Lupa Kata Sandi"]
  P05 -->|"Kirim Tautan Reset"| P05S["P-05 state sukses"]
  P05S -->|"buka tautan di email"| P07["P-07 Atur Kata Sandi Baru"]
  P07 -->|"Simpan Kata Sandi"| P07S["P-07 state sukses"]
  P07 -->|"tautan kedaluwarsa"| P07E["P-07 state tautan tidak valid"]
  P07E -->|"Minta Tautan Baru"| P05
  P07S -->|"Masuk"| P04
  DASH -->|"tombol Keluar di sidebar"| P04
  S01 -->|"tombol Keluar di sidebar"| P04
```

Alur ini identik untuk Owner dan Super Admin; P-05 dan P-07 tidak punya varian per peran.

---

## 3. P-04 Login

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-04 · Masuk` | Email dan kata sandi terisi | Email, kata sandi, tombol Masuk, tautan Lupa kata sandi | Masuk berhasil: Owner ke `/dashboard` (P-06 atau T-01), Super Admin ke S-01. Lupa kata sandi: P-05 |
| Form kosong | `P-04 · Masuk (form kosong)` | Pertama kali dibuka | Field kosong, tombol Masuk | Mengisi form |
| Kredensial salah | tidak digambar | Email atau kata sandi tidak cocok | Alert galat di atas form, field tetap terisi | Coba lagi, atau Lupa kata sandi |

Aturan:
- Pengarahan setelah login ditentukan oleh **peran akun**, bukan pilihan di form.
- Kata sandi di-hash. Komunikasi HTTPS.
- Batas percobaan login (rate limit) diterapkan (Sprint 1).
- Tolak login bila tenant ditangguhkan atau nonaktif (Sprint 1). **Perhatian:** ini bertentangan dengan aturan langganan "Berakhir → akses dibatasi ke T-13" bila "nonaktif" diartikan langganan berakhir. Tolak login hanya untuk **status tenant** Ditangguhkan/Nonaktif (manual Super Admin), bukan untuk langganan Berakhir. Perilaku dasbor saat tenant ditangguhkan masih **[TBD]**.
- Tombol **Keluar** ada di bagian bawah sidebar Owner dan Super Admin (bukan dropdown avatar). Setelah Keluar kembali ke P-04.
- Keamanan tambahan khusus Super Admin (2FA, batas IP) **[TBD]**.

---

## 4. P-05 Lupa Kata Sandi

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-05 · Lupa Kata Sandi` | Email sudah diisi | Field email, tombol Kirim Tautan Reset | Kirim: state tautan terkirim |
| Form kosong | `P-05 · Lupa Kata Sandi (form kosong)` | Pertama kali dibuka | Field email kosong | Mengisi form |
| Tautan terkirim | `P-05 · Lupa Kata Sandi (tautan terkirim)` | Setelah Kirim Tautan Reset | Konfirmasi tautan dikirim ke email (hanya untuk email terdaftar) | Buka tautan di email: P-07 |
| Email tidak ditemukan | tidak digambar | Email yang diisi tidak terdaftar | Alert error di atas input: "Email tidak ditemukan" · "Pastikan kamu memakai email yang terdaftar di akun Ordexa."; isian dipertahankan | Perbaiki, kirim ulang |
| Diminta terlalu cepat | tidak digambar | Email yang sama diminta lagi sebelum 1 menit | Alert warning: "Tautan sudah dikirim" · "Coba lagi dalam 1 menit." | Tunggu |

Aturan:
- Tautan hanya dikirim ke email yang terdaftar di akun (email untuk masuk).
- Email tidak terdaftar diberi tahu terang-terangan (diputuskan 27 Nov 2026). Permintaan dibatasi 5 per menit per IP.

---

## 5. P-07 Atur Kata Sandi Baru

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Form terisi | `P-07 · Atur Kata Sandi Baru` | Tautan valid, kata sandi baru diisi | Dua field kata sandi, tombol Simpan Kata Sandi | Simpan: state berhasil |
| Form kosong | `P-07 · Atur Kata Sandi Baru (form kosong)` | Tautan valid, belum diisi | Field kosong | Mengisi form |
| Berhasil | `P-07 · Atur Kata Sandi Baru (berhasil)` | Setelah disimpan | Konfirmasi berhasil, tombol Masuk | Masuk: P-04 |
| Tautan tidak valid | tidak digambar | Token sudah dipakai atau lewat masa berlaku (lama **[TBD]**) | Pesan tautan tidak valid | Minta Tautan Baru: P-05 |

Aturan: backend membuat token reset, mengirim email tautan, dan memvalidasi token kedaluwarsa atau sudah dipakai (Sprint 1).

---

## 6. Email

Tautan reset kata sandi dikirim dari P-05 ke Owner atau Super Admin, mengarah ke P-07 (AKN-5). Tabel semua email: [produk.md](../../produk.md) 8.1.

---

## 7. Komponen UI

Layout auth split (panel kiri 560 `background` berisi logo, headline, 3 poin check; panel kanan putih berisi form), `input`, `button-primary`, `alert` error. Lihat [design.md](../../design.md) bagian 5 Publik dan 8.2.

---

## 8. TBD modul ini

- Masa berlaku token reset kata sandi.
- Keamanan tambahan Super Admin (2FA, pembatasan IP).
- Perilaku dasbor Owner saat tenant Ditangguhkan atau Nonaktif (tolak login vs halaman pesan penangguhan).
- Modul autentikasi (Breeze) belum terpasang; rute `/masuk` dan `/lupa-sandi` berbahasa Indonesia perlu disesuaikan bila memakai scaffolding bawaan.
