# Design System Ordexa

Sumber tunggal tampilan: token, komponen, dan aturan tampilan lintas halaman. Light mode only, font Manrope, gaya minimalist SaaS. Sinkron dengan file Figma "Ordexa" (wireframe mid-fi Customer, Owner, Super Admin, dan halaman Design System).

Kapan sebuah state halaman muncul ada di file modul masing-masing. Dokumen ini mengatur **bagaimana tampilannya**.

## Daftar isi

1. Informasi umum
2. Overview
3. Warna
4. Tipografi
5. Spacing dan layout
6. Radius dan elevation
7. Motion dan breakpoint
8. Komponen
9. Aturan tampilan lintas halaman (state, toast, pagination, banner)
10. Ikon dan imagery
11. Aturan desain (jangan / selalu)
12. Implementasi Laravel
13. Figma: library, konvensi wireframe, pemetaan ke token
14. Riwayat revisi

---

## 1. Informasi umum

| Properti | Nilai |
|---|---|
| Name | Self-Service Food Ordering SaaS (Brand: Ordexa) |
| Version | 1.17.18 |
| Source | PRD v0.7 + Pawoon Open API + file Figma "Ordexa" |
| Mode | light only |
| Style | Minimalist SaaS: soft rounded, hairline border, satu warna merek (orange) |
| Mood | friendly, clean, approachable |
| Screen type | Publik (landing, registrasi, masuk, lupa/atur ulang sandi), Customer (mobile, tanpa akun), Owner (responsif), Super Admin (responsif). Tidak ada layar kasir maupun dapur |
| Artboard Figma | Customer 390x844 · Owner / Super Admin / Publik 1440x960 |
| Platform | Laravel (Blade) + Tailwind CSS |

---

## 2. Overview

Whitespace lapang, card putih dengan hairline border, satu warna merek orange `#d4450c` (tanpa secondary) dengan skala shade 50–950, latar putih hangat, tipografi Manrope.

Halaman **Design System** di Figma sudah berisi library lengkap: Variables 7 koleksi (180 token), 17 text style, 6 effect style, 64 ikon, 118 komponen beserta variannya. Layar wireframe (grayscale, font Inter) **belum** memakai library ini. Wireframe menjadi acuan **struktur, ukuran, spacing, nama menu, dan isi layar**; dokumen ini dan library menjadi **lapisan visual** (warna, font, semantic, komponen). Lihat bagian 13.

Customer hanya punya tampilan mobile; di desktop tampil di tengah dalam frame ponsel. Dasbor Owner dan Super Admin responsif. Kasir, struk dapur, dan alur dapur ditangani POS (MVP: Pawoon Open API).

Dua jalur pembayaran: **pesanan Customer** (QRIS dan Bayar di Kasir, 8.4) dan **langganan tenant** (registrasi, perpanjangan, ganti paket; hanya QRIS, 8.11). Virtual Account dihapus karena keterbatasan SDM tim.

---

## 3. Warna

### 3.1 Palet inti dan alias token

Satu warna merek: **orange `#d4450c`** (fill tombol, teks putih 4,5:1) dengan aksen terang `#ff7438` untuk elemen non-teks. Tidak ada warna secondary. Primary dibuat dalam skala 11 shade (50–950); token pendek adalah alias.

| Token | Hex | Shade | Kegunaan |
|---|---|---|---|
| `primary` | `#d4450c` | primary-600 | **Fill** main CTA, chip/tab terpilih, indikator, penanda pesanan baru. Teks di atasnya putih |
| `primary-hover` | `#b43a0a` | primary-700 | Hover tombol primary |
| `primary-pressed` | `#9c3b11` | primary-800 | Pressed / active |
| `primary-strong` | `#b43a0a` | primary-700 | **Teks, link, ikon berwarna** di atas putih / `primary-50` / `primary-100` (5,0–5,9:1) |
| `primary-subtle` | `#fff3ed` | primary-50 | Selected row, nav aktif, chip terpilih, banner merek |
| `primary-subtle-hover` | `#ffe6db` | primary-100 | Hover elemen subtle, track progres |
| `primary-border` | `#ffcdb8` | primary-200 | Border chip/kartu terpilih, divider lembut |
| `text-on-primary` | `#ffffff` | white | Teks di atas `primary` (4,5:1) dan `primary-hover` (5,9:1). **Putih di atas `primary-500` hanya 2,7:1, jangan** |
| `text-inverse` | `#ffffff` | white | Teks di atas latar gelap (tombol danger, blok gelap) |

`button-secondary` (tombol outline putih) hanya nama gaya tombol, bukan warna secondary.

Alias tambahan (koleksi Color di Figma):

| Token | Alias ke | Kegunaan |
|---|---|---|
| `icon-primary` / `icon-secondary` / `icon-muted` | neutral-900 / 600 / 500 | Ikon default, sekunder, placeholder |
| `icon-on-primary` | white | Ikon di atas fill primary |
| `icon-brand` | primary-700 | Ikon berwarna merek |
| `icon-success` / `-warning` / `-error` / `-info` | `{status}-strong` | Ikon status (≥ 3:1) |
| `chart-inactive` / `-current` / `-compare` / `-grid` | neutral-300 / primary-500 / primary-300 / neutral-200 | Grafik |
| `text-link` | primary-700 | Tautan |
| `text-disabled` | neutral-500 | Teks nonaktif |
| `bg-hover` | neutral-50 | Latar hover netral: baris tabel, nav item, tombol secondary/ghost/ikon, item dropdown, tombol halaman |
| `bg-inverse` | neutral-900 | Blok CTA gelap landing |
| `overlay-scrim` | rgba(28,25,23,.4) | Scrim modal, drawer, panel, sheet |
| `border-focus` | primary-500 | Border field saat focus (input, select, textarea, pencarian) |
| `focus-ring` | rgba(212,69,12,.4) | Focus ring |

### 3.2 Skala shade primary

| Shade | Hex | Kontras vs putih | Kontras vs `#1c1917` | Dipakai untuk |
|---|---|---|---|---|
| 50 | `#fff3ed` | 1,1 | 16,1 | Latar subtle: nav aktif, chip terpilih, baris terpilih, hero gradasi |
| 100 | `#ffe6db` | 1,2 | 14,7 | Hover subtle, track progres, latar ikon fitur, badge "Rekomendasi" |
| 200 | `#ffcdb8` | 1,4 | 12,2 | Border terpilih, kartu paket terpilih |
| 300 | `#ffb08f` | 1,8 | 9,9 | Dekoratif, garis grafik sekunder (bukan teks) |
| 400 | `#ff9061` | 2,2 | 7,8 | Ilustrasi, bar pembanding, dot, skeleton aksen |
| 500 | `#ff7438` | 2,7 | 6,5 | **Aksen terang** non-teks: bar periode berjalan, ikon aksen |
| **600** | **`#d4450c`** | **4,5** | **3,9** | **`primary`**: fill tombol, chip/tab terpilih |
| 700 | `#b43a0a` | 5,9 | 3,0 | `primary-hover`, `primary-strong` |
| 800 | `#9c3b11` | 6,9 | 2,5 | `primary-pressed`; teks di atas 50/100 bila butuh kontras tinggi |
| 900 | `#753215` | 9,4 | 1,9 | Teks gelap hangat, ilustrasi gelap |
| 950 | `#461d0b` | 14,6 | 1,2 | Latar sangat gelap (jarang) |

Pasangan teks-latar (AA ≥ 4,5:1):

| Teks | Latar | Kontras | Status |
|---|---|---|---|
| putih | primary-600 / 700 | 4,5 / 5,9 | Lulus |
| primary-700 | putih / neutral-50 / primary-50 / primary-100 | 5,9 / 5,6 / 5,4 / 5,0 | Lulus |
| primary-800 | primary-50 / primary-100 | 6,3 / 5,8 | Lulus |
| putih | primary-500 | 2,7 | **Jangan** |
| primary-600 | primary-50 / primary-100 | 4,1 / 3,8 | **Jangan** (pakai 700) |
| neutral-900 | primary-600 | 3,9 | **Jangan** |

Teks primary-300/400/500 di atas putih jangan untuk teks kecil. Teks primary-600 di atas putih hanya 4,5:1; pakai 700 untuk teks kecil.

### 3.3 Netral

Bertint hangat tipis (hue ±30°, saturasi rendah).

| Skala | Hex | Token / kegunaan |
|---|---|---|
| neutral-50 | `#faf9f7` | `background`: canvas, area luar frame ponsel, panel kiri auth; `bg-hover`: latar hover |
| neutral-100 | `#f4f2ee` | `surface-hover`: header tabel, pressed tombol, kartu info, banner netral (bukan lagi untuk hover) |
| neutral-200 | `#e8e5df` | `border`: hairline default |
| neutral-300 | `#d3cfc6` | `border-strong`: border input, outline radio/checkbox, garis putus-putus, bar grafik non-aktif |
| neutral-500 | `#6f6a62` | `text-muted`: placeholder, caption, disabled |
| neutral-600 | `#54504a` | `text-secondary`: subtitle, nav non-aktif, meta |
| neutral-900 | `#1c1917` | `text-primary`: heading, body |
| white | `#ffffff` | `surface`, `surface-2` (modal, drawer, panel, dropdown; dibedakan shadow), `text-inverse` |

| Teks | Kontras |
|---|---|
| text-primary di background | 16,6:1 |
| text-secondary di background | 7,6:1 |
| text-muted di putih / background / surface-hover | 5,4 / 5,1 / 4,8 |
| border-strong di putih | 1,6:1 (wajib label di atas input dan focus ring jelas) |

### 3.4 Semantic

Hanya untuk status. Primary orange dan warning amber berdekatan, jadi warning **selalu** memakai ikon dan label teks, dan latarnya `warning-subtle`, bukan `primary-subtle`.

| Status | Utama (fill/ikon/dot) | Subtle (bg) | Border | Strong (teks) | Kegunaan |
|---|---|---|---|---|---|
| Success | `#22c55e` | `#f0fdf4` | `#bbf7d0` | `#15803d` | Dibayar, POS terhubung, Terkirim, Terhubung, Selesai, toggle ON, langganan Aktif |
| Warning | `#f59e0b` | `#fffbeb` | `#fde68a` | `#b45309` | Menunggu pembayaran, menu belum punya produk POS, Masa Tenggang, Ditangguhkan |
| Error | `#e11d48` | `#fff1f2` | `#fecdd3` | `#be123c` | Gagal, Kedaluwarsa, Gagal terkirim, Dibatalkan, POS bermasalah, langganan Berakhir |
| Info | `#3b82f6` | `#eff6ff` | `#bfdbfe` | `#1d4ed8` | Pesanan Diterima, sinkronisasi berjalan |

Warna Utama untuk fill, ikon, dot, toggle, garis aksen, **bukan teks** (kecuali putih di atas Error 4,7:1 pada tombol danger). Teks status memakai Strong. Error sengaja rose-crimson agar beda dari primary.

### 3.5 Filosofi warna

- Primary untuk main CTA per screen, tab/chip/radio terpilih, indikator, penanda pesanan baru, bar periode berjalan. Teks/link berwarna pakai `primary-strong` (700). Latar besar hanya shade 50–100.
- Tidak ada secondary. Variasi dari shade primary dan netral; jangan menambah hue.
- Hover naik satu langkah (600 → 700), pressed 800.
- Grafik: non-aktif neutral-300, periode berjalan primary-500, pembanding primary-300.
- Teks 3 step (primary, secondary, muted). Status selalu disertai label teks.

---

## 4. Tipografi

Font **Manrope** (display dan body), **JetBrains Mono** untuk kode pesanan (`ODX-0431`), ID Pawoon (`#PW-88213`), token. Wireframe memakai Inter sebagai placeholder; Manrope sedikit lebih lebar, jadi pakai auto layout (hug) dan jangan kunci lebar tombol/badge.

| Token | Size | Weight | Line-height | Dipakai untuk |
|---|---|---|---|---|
| `display` | 48 | 700 | 1.05 | Hero landing |
| `h1` | 36 | 700 | 1.15 | Hero section, countdown QRIS, kode pesanan instruksi tunai |
| `h2` | 28 | 700 | 32px | Judul halaman dasbor |
| `kpi` | 28 | 700 | 36px | Angka KPI |
| `h3` | 22 | 600 | 1.3 | Judul kartu besar, nama menu di sheet, total struk |
| `h4` | 18 | 600 | 24px | Judul section/kartu, app bar customer, logo teks |
| `body` | 16 | 400 | 24px | Input customer, paragraf |
| `body-sm` | 14 | 400 | 20px | Teks UI utama: sel tabel, nav, tombol (600), label |
| `label` | 14 | 500 | 20px | Label field, nav, tab |
| `caption` | 12 | 500 | 16px | Badge, helper, meta, header kolom |
| `body-strong` | 16 | 600 | 24px | Judul kartu langkah setup, FAQ |
| `body-sm-strong` | 14 | 600 | 20px | Label tombol, nama menu, judul kecil, item aktif |
| `caption-strong` | 12 | 600 | 16px | Baris grup tabel, label hero |
| `mono` | 14 | 500 | 20px | Kode pesanan/produk di tabel dan struk, kredensial tersamar |
| `mono-caption` | 12 | 500 | 16px | Pill kode, kode produk kecil |
| `mono-h4` | 18 | 700 | 24px | Kode di judul panel detail dan hasil pembayaran |
| `mono-h1` | 36 | 700 | 1.15 | Kode pesanan di instruksi bayar tunai |

- Tracking: heading `-0.04em`, body `-0.025em`, text style mono `0` (sesuai Figma).
- Angka (harga, KPI, kuantitas, jam, kode) wajib `tabular-nums`.
- Format: harga `Rp22.000`, jam `10.42`, tanggal `6 Nov 2026`.
- Maks 1 judul h2 per screen. Weight minimal 400. Input customer 16px (cegah zoom iOS), input dasbor 14px; di perangkat sentuh input dasbor dan publik juga 16px.

---

## 5. Spacing dan layout

Base grid **4px**. Nilai: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96 (2px hanya half-step).

| Token | Nilai | Catatan |
|---|---|---|
| `sidebar-width` | 248px | Termasuk border 1px; item nav 216px |
| `topbar-height` | 64px | Garis bawah 1px |
| `page-padding` | 32px | Dasbor; judul mulai di y=96. Customer 20px |
| `card-padding` | 20px | Kompak 16px |
| `grid-gap` | 16px | 4 × 270 + 3 × 16 = 1128 |
| `section-gap` | 24px | Antar blok |
| `max-content-width` | 1200px | Di artboard 1440 konten efektif 1128px |
| `content-width` | 1128px | Lebar konten dasbor |
| `customer-max-width` | 480px | Frame ponsel di layar lebar (artboard 390) |
| `app-bar-height` | 56px | Customer |
| `bottom-bar-height` | 96px | Bar bawah customer (total kiri + CTA 196x52) |
| `navbar-height` | 72px | Navbar landing |
| `modal-width` / `-destructive` / `-md` / `-lg` | 440 / 480 / 600 / 720px | Lihat 8.10 |
| `toast-width` / `-customer` | 360 / 350px | Customer: selebar frame dikurangi 20 kiri-kanan (350 di artboard 390) |
| `notification-panel-width` | 376px | |
| `auth-panel-width` | 560px | Panel kiri auth |

**Lebar konten dasbor (Owner dan Super Admin):** mengisi seluruh area di kanan sidebar, **tidak dipusatkan**; jarak kiri-kanan memakai `page-padding` (32px, lebih kecil di layar sempit). Diputuskan 27 Nov 2026, menggantikan batas `max-content-width` di dasbor; token itu tetap dipakai halaman publik.

**Dasbor (Owner dan Super Admin):** sidebar 248 + topbar 64 + main (mulai x280 y96, lebar 1128, bg `background`). Di bawah `lg` sidebar menjadi drawer dari tombol burger; tabel lebar scroll horizontal di dalam container.

- **Page header:** judul h2 kiri, subjudul body-sm `text-secondary`, aksi utama (button-primary 40px) atau pemilih periode di kanan, rata tengah terhadap judul dan subjudul. Urutan: banner setup (hanya saat onboarding) → header → banner lain → tabs → toolbar → konten.
- **Toolbar:** search 320x40, select 160–200x40 (gap 12), ringkasan rata kanan ("12 menu · 1 habis").
- **Sidebar:** logo Ordexa (Lockup ikon + nama, tinggi 32; sama di navbar publik, footer, dan panel auth); kartu info 216x56 (Owner: nama usaha + "Paket Basic · aktif"; Super Admin: "Super Admin / Pengelola platform"); nav item 40px (gap 4); di dasar: (Owner) nav item **Akun Saya**, garis, lalu tombol **Keluar** (jarak 12 di atas dan bawah garis).
- **Topbar Owner:** tanpa pill status POS; kanan: tombol notifikasi 40px (dot bila ada baru), pemisah, avatar inisial 32px + nama + peran "Pemilik". **Topbar Super Admin:** sisi kiri kosong (teks "Panel Super Admin" dihapus 10 Des 2026); avatar + "Admin Ordexa / Super Admin" kanan; tanpa lonceng. Top bar keduanya tanpa dropdown.

**Customer:** satu kolom, tanpa breakpoint, padding 20. Urutan: app bar / customer-header → konten → bar bawah sticky. Frame `max-w-customer-max-width mx-auto min-h-dvh bg-bg-surface`, border-x hanya saat viewport lebih lebar; di luar frame `bg-bg-background`. Elemen fixed (bar bawah, toast, sheet) dibatasi selebar frame (`fixed left-1/2 -translate-x-1/2 w-full max-w-customer-max-width`).

**Publik:** Landing 1440: Navbar 72 → Hero → Cara Kerja → Fitur → Integrasi POS → Harga → FAQ → CTA gelap (`neutral-900`) → Footer; section berselang-seling `surface`/`background`. Auth (registrasi 2 langkah, masuk, lupa/atur ulang sandi): split, panel kiri 560 `background` (logo, headline, 3 poin check), panel kanan putih berisi form.

---

## 6. Radius dan elevation

| Token | px | Dipakai untuk |
|---|---|---|
| `sm` | 8 | Logo 32px, thumbnail kecil |
| `md` | 10 | Button, input, select, nav item, tombol ikon (desktop) |
| `lg` | 12 | Card, KPI, banner, tabel, toast, foto menu 64–80, **button dan input Customer** |
| `xl` | 24 | Bottom sheet (sudut atas), modal |
| `full` | 9999 | Badge, tab count, stepper, avatar, toggle, chip |

**Shadow:** `xs` `0 1px 2px rgba(28,25,23,.04)` · `sm` `0 1px 3px rgba(28,25,23,.06)` · `md` `0 4px 12px rgba(28,25,23,.08)` · `lg` `0 8px 24px rgba(28,25,23,.10)` · `xl` `0 16px 40px rgba(28,25,23,.14)` · `focus` `0 0 0 3px rgba(212,69,12,.40)`.

**Elevation:** flat + hairline. Card, KPI, tabel, banner: border 1px `border`, tanpa shadow. Modal, dialog, drawer, panel, sheet: `shadow.xl` + scrim. Dropdown: `shadow.md`. Toast: `shadow.lg`.

---

## 7. Motion dan breakpoint

Durasi: fast 150ms · base 200ms · slow 300ms (drawer/panel/sheet masuk) · spinner 800ms linear. Easing `cubic-bezier(0.4,0,0.2,1)`. Toast tampil ±3 detik (token `duration/toast` 3000); pesan lebih dari 60 huruf ±6 detik (token `duration/toast-long` 6000).

**Halaman dibuka:** isi halaman muncul memudar sambil naik 8px selama `slow` (`animate-page-enter`); Customer hanya memudar (`animate-page-fade`) supaya bar bawah tidak bergeser. Dipasang di layout saja, bukan per halaman. Sidebar, top bar, navbar, footer, dan panel auth tetap diam; pembaruan otomatis tidak dianimasikan; selalu disertai `motion-reduce:animate-none`. Hanya diputar saat datang dari menu lain: sesudah simpan, saring, ganti halaman, atau buka tutup drawer isi tetap diam (`App\Support\GerakHalaman`).

**Modal, dialog, panel, sheet, drawer:** latar memudar (`base`), panel bergerak sesuai arah datang (modal naik 8px `base`; panel kanan, sheet, dan menu ponsel `slow`), saat dibuka **dan** ditutup. Drawer beralamat sendiri (T-03, T-06) baru pindah halaman setelah gerakan tutup selesai. Dialog yang dibuka lagi karena galat form langsung tampil. Gerakannya ditulis sekali di `resources/css/base.css` lewat atribut `data-lapisan`, `data-scrim`, dan `data-panel`. Halaman tidak boleh bergeser ketika scrollbar dikunci.

Breakpoint: `sm` 640 · `md` 768 · `lg` 1024 · `xl` 1280 · `2xl` 1536 (dasbor dan publik saja; Customer tidak memakai).

Token Figma (koleksi Motion dan Layout): `duration/fast` 150, `base` 200, `slow` 300, `spinner` 800, `toast` 3000, `toast-long` 6000, `loading-min` 300 (ms); `breakpoint/*` sesuai daftar di atas.

---

## 8. Komponen

Nama komponen di Figma memakai pola `Kategori/Nama` (`Tombol/`, `Input/`, `Badge/`, `Nav/`, `Tab/`, `Kartu/`, `KPI/`, `Toggle/`, `Chip/`, `Filter/`, `Select/`, `Banner/`, `Menu/`, `Opsi/`, `ikon/`).

### 8.1 Actions

```yaml
button-primary:
  bg: primary            # fill orange #d4450c
  text: text-on-primary
  height: "Tombol 40 (dasbor, form, modal, auth); Tombol Besar 52/44 (Customer dan CTA landing); Tombol Kecil 28 (di dalam banner)"
  radius: "md (dasbor), lg (customer)"
  weight: 600
  size: 14
  hover: primary-hover
  focus: shadow.focus
  disabled: "opacity 0.5 (Primary, Danger, Success: tetap berwarna tapi pucat)"
button-secondary:        # outline putih, bukan warna secondary
  bg: surface
  border: "1px border-strong"
  text: text-primary
  hover: bg-hover
  disabled: "bg surface + border border-strong tetap, teks dan ikon text-disabled, lalu seluruh tombol opacity 0.5; berlaku juga untuk Danger Outline (teks/ikon jadi abu, bukan merah), Tombol Ikon outline, dan Tombol Kecil Secondary"
button-ghost:
  text: text-secondary   # link aksi banner, "Batal"
  hover: bg-hover
button-danger:           # hanya di dialog konfirmasi
  bg: error
  text: text-inverse
  hover: "#be123c"
button-icon:
  size: "32 (baris tabel) | 40 (notifikasi, tutup, back) | tombol '+' menu 32, area tap 44"
  border: "1px border-strong (outline)"
  varian-aksi-baris: "ubah (pensil) dan hapus (tempat sampah): 32x32, radius 10, hanya ikon, wajib aria-label (mis. 'Ubah meja', 'Hapus meja'); bg surface, hover ubah = bg-hover, hover hapus = error-subtle + border error-border"
  warna-ikon: "ubah = text-primary (17,5:1); hapus = error-strong #be123c (6,3:1 di putih, 5,7:1 di error-subtle); ikon wajib >= 3:1"
```

- Tautan (Figma `Tautan`): warna `text-link`, bergaris bawah pada state Default maupun Hover, chevron opsional. Pengecualian: tautan di ujung label field ("Lupa kata sandi?" di P-04) tanpa garis bawah (diputuskan 27 Nov 2026; berbeda dari Figma).
- Footer pasangan aksi: rata kanan di dasbor (secondary kiri, primary kanan); berdampingan penuh lebar di Customer.
- **Loading:** spinner `loader-circle` 16px di kiri label, ukuran tombol tetap, klik dinonaktifkan (`aria-busy`), tampil min 300ms ("Memproses…", "Menyimpan…", "Memverifikasi pembayaran…").
- Tombol destruktif di halaman (misalnya "Putuskan Integrasi") memakai secondary dengan teks `error`; merah solid hanya di dialog konfirmasi.
- **Tanpa tombol "Simulasi"** pada state menunggu konfirmasi QRIS: transisi ke berhasil otomatis begitu webhook Midtrans diterima (di prototipe: transisi after-delay).

### 8.2 Forms

```yaml
input:
  bg: surface
  border: "1px border-strong"
  radius: "md (dasbor), lg (customer)"
  height: "44 (form), 40 (search/filter), 52 (customer)"
  padding-x: 12
  size: "14 dasbor / 16 customer"
  focus: "border border-focus (primary-500 #ff7438) + shadow.focus; berlaku untuk input, select, textarea, dan pencarian"
  error: "border error"
  label: "di atas input (14/500); helper di bawah (caption muted); tag kanan '(opsional)' / 'Wajib · pilih 1'"
  prefix: "'Rp' di dalam input harga"
select: "sama dengan input + chevron-down 20px; dua jenis: Dengan label 44 (label + helper, di dalam form) dan Tanpa label 40 (filter toolbar dan pilihan di sel tabel)"
textarea: "min-height 80, counter '13/100' kanan bawah"
checkbox: "20px, radius 6; checked fill primary + check putih"
radio-row: "radio 24px (terpilih: ring + dot primary), label kiri, '+Rp5.000' kanan, tinggi 44"
toggle: "40x24, full; ON success, OFF border-strong; selalu ada label teks"
quantity-stepper: "104x32 (list/keranjang) | 120x48 (footer sheet); minus berganti trash saat qty 1; area tap 44"
email-field: "label 'Email untuk struk digital *', helper 'Struk pesanan dikirim ke email ini dan dipakai untuk membuka riwayat transaksi.', required"
secret-input: "setelah disimpan tersamar penuh (boleh 4 karakter akhir, read-only), tidak bisa diintip"
```

### 8.3 Pemesanan Customer

**Jarak halaman Customer** (8 Des 2026): tepi samping 20; isi halaman atas bawah 24 sampai 32; antar bagian 24 sampai 32; antar baris dalam kartu 12; kartu berpadding 16 sampai 20. Item keranjang padding 20. Pemisah antar bagian di checkout tebal 8 berwarna `background`. C-01 mengikuti wireframe: baris menu 104 (padding 12), garis pemisah mulai sejajar teks dan tidak ada di baris terakhir kategori, header tanpa garis sampai digulir. Antar kategori diberi tambahan 16 (8 Des 2026).

```yaml
customer-header:      # C-01, sticky
  layout: "foto tenant 48 (lg) + nama (h4) + 'Meja 07 · Buka hingga 22.00' (caption) + button-icon Riwayat (ikon history)"
  below: "category-chips scroll horizontal tanpa batang gulir (di desktop digeser dengan roda mouse); chip pertama 'Semua' terpilih di awal, chip lain menyaring daftar ke satu kategori; tiap chip memuat jumlah menu, mis. 'Kopi (4)'"
category-chips:
  height: 36
  default: "surface + border-strong"
  selected: "primary-subtle + border primary + teks primary-strong, 600"
menu-row:             # daftar, bukan grid
  height: "minimal 104; nama panjang turun ke baris kedua"
  layout: "foto 80x80 (lg) | nama 14/600 + deskripsi 2 baris (12 muted) + harga 14/600 | tombol '+' 32"
  separator: "border-bottom"
  add: "'+' pada menu tanpa opsi langsung memasukkan ke keranjang; menu beropsi membuka C-02"
  in-cart: "'+' berganti stepper kecil; bila menu yang sama ada di beberapa baris keranjang, tombol minus membuka C-03"
  sold-out: "baris diredupkan, foto grayscale, badge 'Habis' merah (error) di kanan bawah"
cart-bar-floating:    # halaman menu
  bg: primary
  text: text-on-primary
  radius: lg
  height: 56
  inset: "bar putih menempel di bawah, border atas, padding 20 kiri kanan, 16 atas, 24 bawah"
  content: "'2 item · Rp48.000' kiri | 'Lihat Keranjang' + chevron kanan"
bottom-bar:           # keranjang, checkout, status, struk
  height: 96
  border-top: "1px border"
  keranjang: "'Total · 4 item' + 'Rp108.000' kiri | button-primary 196x52 'Lanjut ke Pembayaran'"
option-sheet:         # C-02
  handle: "36x4"
  hero: "foto penuh lebar, radius 16"
  header: "nama (h3) + harga dasar kanan; deskripsi; divider"
  group: "judul 14/600 + meta ('Wajib · pilih 1') + radio-row / checkbox-row"
  note: "'Catatan untuk dapur', textarea, counter 0/100"
  footer: "stepper 120x48 + button-primary 'Tambah · Rp60.000'"
cart-item:
  layout: "foto 64 (lg) | nama 14/500 | opsi + 'Catatan: …' atau '+ Tambah catatan' | harga | stepper 104x32"
  height: "minimal 88"
  broken: "item habis atau berubah: harga disembunyikan, pesan galat + 'Hapus', tombol Lanjut nonaktif"
table-info-card: "surface-hover, lg, 48: 'Meja 07' kiri, nama tenant kanan"
add-more: "kotak garis putus-putus border-strong, lg, 48, '+ Tambah menu lain'"
active-order-banner: "B-09 di C-01 (lihat 9.4)"
```

### 8.4 Checkout dan pembayaran Customer

```yaml
order-summary: "surface, border, lg, padding 16; item × qty, catatan, subtotal; total h4 numeric"
payment-method-option:  # C-04
  layout: "radio card penuh lebar: ikon 24 + judul + deskripsi; tinggi min 72"
  default: "border border-strong 1px"            # outline tipis
  selected: "border primary 2px + bg primary-subtle"
  qris: "'QRIS' / 'Bayar digital instan via aplikasi e-wallet / m-banking apa saja'"
  kasir: "'Bayar di Kasir' / 'Bayar tunai ke kasir setelah pesanan dibuat'"
qris-panel:             # C-05
  top: "'Selesaikan pembayaran dalam' + countdown 09:42 (h1)"
  qr-card: "border, radius 16, padding 16; Logo QRIS (tinggi 32, di tengah) di atas, lalu kotak QR putih ±290 berisi komponen Kode QR (Jenis QRIS) 250 agar ada jarak putih di sekeliling; 'a.n. Kedai Rimbun' di bawah"
  summary: "surface-hover, lg: 'Total bayar' + 'Rp108.000' | 'Kode pesanan' + 'ODX-0427' (mono)"
  steps: "daftar bernomor 1–3 (14, text-secondary)"
  bottom-bar: "button-primary 'Unduh QR' + button-secondary 'Bayar di Kasir' berdampingan"
payment-result:
  success: "ikon status 80: lingkaran success-subtle berisi lingkaran 56 success-main + check putih 28 (stroke 2,5) + 'Pembayaran Berhasil' + kode (mono) + 'Lihat Status Pesanan'; otomatis begitu webhook sukses"
  failed: "C-08: alert error ('Pembayaran Gagal' / 'Batas Waktu Habis') + ringkasan (Kode pesanan, Total, Status bayar) + 'Coba Bayar Lagi' + 'Bayar di Kasir' + 'Batalkan Pesanan'; sheet 'Konfirmasi Batal'"
cash-instruction:       # C-06, kartu kode pesanan (sesuai wireframe)
  card: "border putus-putus 1px (dash 4-4) warna border-strong, radius lg, padding 20, isi rata tengah: label 'Kode pesanan' (caption, muted) + kode (mono h1) + 'Meja 07 · Kedai Rimbun' (caption, muted); properti Label kode, Kode, Meja"
  page: "judul 'Tunjukkan kode ini ke kasir' (h3) + deskripsi, dan baris Total dibayar tunai adalah elemen halaman C-06, bukan bagian komponen; di atas judul lingkaran 96 `primary-subtle` berisi ikon banknote 40 `primary-strong`; tanpa badge dan tanpa catatan status"
error-states: "C-10, Figma: Layar Error tiga jenis, ikon dalam lingkaran + judul + deskripsi: QR tidak dikenali; Tenant tutup ('Sedang tutup' · 'Kedai Rimbun buka kembali pukul 08.00.', hanya di luar jam operasional); Tenant nonaktif ('Pemesanan belum tersedia' · 'Pemesanan online di tempat ini sedang tidak aktif. Silakan pesan langsung ke kasir.', langganan Berakhir atau tenant Ditangguhkan/Nonaktif); tidak membocorkan alasan internal"
```

### 8.5 Status pesanan, struk, dan riwayat Customer

```yaml
order-status-hero:      # C-07
  bg: surface-hover
  border: "1 px border/default"
  radius: lg
  padding: 16
  content: "ikon status 48 | pill kode (mono) kanan-atas | judul (h3 'Pesanan Diterima') | deskripsi"
  status-icon: "lingkaran 48 latar {status}-subtle + ikon 24 outline (Lucide, tanpa solid) warna icon-{status}, stroke 2: Belum Dibayar (QRIS dan tunai, judul sama) = clock (warning), Meneruskan Pesanan (tunai belum tercatat di kasir) = tanpa lingkaran latar, hanya ikon loader-circle 32 netral (icon/secondary) berputar (class `animate-spinner`, `motion-reduce:animate-none`), Pembayaran Berhasil = circle-check (success), Pesanan Diterima = receipt (info), Selesai = circle-check (success)"
  figma: "Status Pesanan Hero punya 5 varian (Belum Dibayar, Meneruskan Pesanan, Pembayaran Berhasil, Pesanan Diterima, Selesai), properti Kode dan Status; variant disusun 2x2 agar blok 1280 px. Tunai memakai varian Belum Dibayar dengan deskripsi diganti. Dibatalkan memakai instance Alert Warna=Error (order-tracker)"
order-tracker:          # 4 langkah vertikal
  steps: "QRIS: Belum Dibayar, Pembayaran Berhasil, Pesanan Diterima, Selesai. Tunai: Belum Dibayar, Pesanan Diterima, Pembayaran Berhasil, Selesai (urutan kasir Pawoon). Tanpa kata Tunai. Penanda langkah hanya titik, tanpa ikon centang"   # tanpa Diproses / Siap Disajikan; turunan data (data-dan-status 2.6)
  done: "titik terisi success + garis terisi; label 14/500 + jam 12 muted"
  current: "titik bercincin info, label 600"
  upcoming: "lingkaran kosong border-strong, label muted"
  cancelled: "diganti alert error 'Pesanan Dibatalkan'"
  figma: "Order Tracker = component set, properti Langkah aktif 0/1/2/3/4 (0 = tidak ada langkah aktif, dipakai tunai belum tercatat di kasir; keempat langkah Belum dan tanpa jam), 4 instance Langkah Tracker diekspos (properti Label, Waktu, Tampilkan waktu, Status Selesai/Sekarang/Belum, Langkah terakhir). Jam hanya untuk langkah yang sudah tercapai"
  summary-row: "kartu border lg: '4 item · Rp108.000' | 'Lihat Struk >'; properti Ringkasan, Label, Tampilkan tautan. Hanya tampil setelah pembayaran berhasil (Pembayaran Berhasil, Pesanan Diterima QRIS, dan Selesai), bersama baris 'Struk dikirim ke {email}'; tidak ada saat Belum Dibayar, termasuk Pesanan Diterima tunai yang belum dibayar"
  bottom-bar: "button-secondary 'Tambah Pesanan' (ORD-9)"
receipt-card:           # C-09
  bg: surface
  border: true
  radius: lg
  padding: "16–20"
  header: "logo 48, nama usaha (h3), alamat (12 muted), pill 'Lunas' success"
  divider: "putus-putus 1px border-strong"
  meta: "label muted kiri / nilai 600 kanan: Kode (mono), Meja, Waktu, Metode, Status bayar"
  items: "'2× Es Kopi Susu Aren' + rincian | harga numeric"
  total: "'Total' + nilai h3"
  email-status: "di luar card: check + 'Struk terkirim ke …'; gagal → alert error + kirim ulang"
  bottom-bar: "button-secondary 'Kirim Ulang Struk ke Email'"
history:                # C-11, C-12
  item: "kode (mono) + tanggal, jam, dan metode + total + badge Lunas (success) atau Dibatalkan (error), terbaru di atas; Filter → bottom sheet dengan chip status Semua, Lunas, Dibatalkan. Tidak ada badge Pesanan Diterima, Selesai, atau Belum Dibayar"
  access: "email-field + button-primary 'Kirim Tautan Akses' (kedaluwarsa: 'Kirim Tautan Baru'); sukses: alert 'Tautan akses sudah dikirim ke {email}. Buka tautan itu untuk melihat riwayat di {nama tenant}.' + Buka Gmail + 'Kirim ulang dalam 00:45' (KT-104)"
```

### 8.6 Pemantauan pesanan Owner

```yaml
orders-page:
  header-right: "tanpa tombol; subjudul 'Pantau pesanan yang masuk. Pesanan dikelola oleh kasir.' (tanpa pill 'Langsung'). Toolbar: pencarian, meja, status POS, tanggal dari dan sampai"
  banner: "B-03 error bila ada gagal terkirim + 'Lihat pesanan >'"
  tabs: "Semua · Aktif · Gagal Terkirim · Selesai (count pill); tidak ada tab Dibatalkan"
  toolbar: "search 'Cari kode pesanan' + select 'Semua meja' + select 'Semua status POS'"
  columns: "Pesanan (kode mono + jam) | Meja | Item | Total (rata kanan) | Metode | Status (badge) | Terkirim ke POS (teks) | Aksi"   # tanpa kolom Pembayaran; baris hari lain menambah tanggal di bawah kode; chevron menggantikan Aksi
  row: "64px; kolom Aksi seragam: icon button titik tiga (32x32) di setiap baris"
  actions-menu: "semua baris: 'Lihat detail'; baris Gagal Terkirim: + 'Kirim ulang ke POS'"
  new-order: "border-left 3px primary + bg primary-subtle"
  sync-failed: "border-left 3px error + bg error-subtle"
order-detail-panel:    # T-03, kanan 560
  header: "kode (h4 mono) + status-badge + tutup"
  meta: "label muted / nilai: Meja, Waktu pesan, Email pelanggan, Pembayaran ('QRIS · Lunas'), Terkirim ke POS ('Berhasil · #PW-88213')"
  body: "item + opsi/catatan + total; 'Riwayat' timeline vertikal: Pesanan Diterima, Terkirim ke POS"
  footer: "tidak ada; panel hanya baca"
order-actions-menu:    # PSN-3, popover titik tiga di T-02
  items: "'Lihat detail'; khusus baris Gagal Terkirim: + 'Kirim ulang ke POS'"
  behavior: "tidak ada ubah status, batalkan, atau tandai dibayar"
```

**Badge status** (warna / latar subtle). Nilai status dari [data-dan-status.md](data-dan-status.md).

| Jenis | Nilai |
|---|---|
| Status pesanan | Belum Dibayar (juga untuk status tunai, labelnya sama): warning · Pesanan Diterima: info · Selesai: success · Dibatalkan: error. Dipakai di kolom Status T-02 (wireframe: Pesanan Diterima badge outline, Selesai badge abu) |
| Pembayaran (Customer dan langganan) | Menunggu: warning · Dibayar: success · Gagal / Kedaluwarsa: error · Dikembalikan: netral (tidak dipakai alur MVP) |
| Langganan tenant | Aktif: success · Masa Tenggang: warning · Berakhir: error |
| Tenant (S-02) | Aktif: success · Ditangguhkan: warning · Nonaktif: netral |
| Koneksi POS | Terhubung: success · Gagal: error · Belum terhubung / Nonaktif: netral |
| Pemetaan | Terhubung: success · Tidak dihubungkan: netral outline putus-putus · Belum terhubung: warning (badge putus-putus di wireframe) |
| Terkirim ke POS (tabel T-02) | **Teks, tanpa badge**: Berhasil text-secondary · Gagal teks 600 warna error, tanpa ikon · Mengirim… info (sementara). Tidak ada "-" karena pesanan batal tidak tampil. Daftar Pesanan terbaru di T-01 tidak memuat kolom ini: ujung kanannya **badge status pesanan** ("Pesanan Diterima" info, "Selesai" netral) seperti kolom Status T-02 |

### 8.7 Pengaturan POS Kasir (Owner)

Tab **Koneksi · Pemetaan Menu** (tanpa tab Log Sinkronisasi).

```yaml
connection-header: "ikon plug dalam kotak 48 + logo Pawoon tinggi 20 (teks alt 'Pawoon POS') + status-pill-pos ('Terhubung · outlet Kedai Rimbun - Kaliurang') kiri | keterangan kanan: 'Token akses aktif s.d. 6 Nov 2027', saat Gagal 'Kredensial ditolak Pawoon', saat Nonaktif 'Pesanan baru tidak dikirim ke POS'"
credentials-form:
  guide: "tautan 'Cara mendapatkan Application ID & Secret Key' → modal panduan 600"
  fields: "'Application ID', secret-input 'Secret Key'"
  action: "button-primary 'Hubungkan' (loading 'Menghubungkan…' saat POST /oauth/token); verifikasi otomatis, TIDAK ada 'Uji Koneksi'"
credentials-card: "kiri: 'Kredensial aplikasi Pawoon' + gembok; Application ID & Secret Key read-only (surface-hover); button-secondary 'Ganti Kredensial'. Saat tidak tersimpan (integrasi diputus): dua input kosong dan button-primary 'Hubungkan'; teks bantu \"Tersimpan terenkripsi dan tidak ditampilkan utuh.\" di bawah judul pada kedua keadaan"
connect-step: "'Hubungkan POS: Outlet & Pesanan': select Outlet tujuan, Tipe penjualan, Metode bayar QRIS; 'Kembali' + primary 'Simpan & Mulai Sinkron'"
connected-card: "kanan: 'Pencatatan pesanan di Pawoon' (Outlet tujuan, Tipe penjualan, Metode bayar untuk QRIS) read-only, tanpa teks petunjuk; secondary 'Putuskan Integrasi' rata kanan (dialog pakai button-danger)"
connection-badge: "memakai status-pill-pos (8.10), bukan badge: Terhubung titik success · Gagal titik error · Nonaktif titik error · Belum terhubung titik kosong"
mapping-table:    # T-14
  columns: "Produk Pawoon (nama + kode · kategori) | Harga | Menu Ordexa (select) | Status"
  badge: "Terhubung success · Tidak dihubungkan netral (outline putus-putus, bukan peringatan)"
  summary: "teks kiri toolbar: '64 produk Pawoon · 10 dari 12 menu Ordexa terhubung · tanggal impor'"
  actions: "secondary 'Perbarui Produk dari POS' (hanya bila daftar sudah ada), 'Cocokkan Otomatis' (primary saat baru diimpor, secondary lainnya, selalu aktif), primary 'Simpan Pemetaan' (nonaktif sampai ada perubahan)"
  banner: "B-05: warning hanya untuk menu Ordexa tanpa produk POS (sebut nama menu); sukses untuk hasil cocok otomatis; info netral untuk produk baru"
  select: "placeholder 'Pilih menu Ordexa' (muted), border solid; menu yang sudah dipakai produk lain diberi tanda 'sudah terpakai'"
```

### 8.8 Data dan dasbor

```yaml
card: "surface, border, lg, padding 20; header h4 + tautan 'Lihat semua … >' kanan"
kpi-card: "270x112; label 14 text-secondary, nilai kpi 28/700, meta caption muted"
dashboard:
  owner: "'Perlu tindakan' (maks 3 baris + tautan; setup belum selesai: kartu progres) → 4 KPI → [Pesanan terbaru 5 baris | Menu terlaris 5 + catatan menu habis] → [Pendapatan (per jam atau per hari, mengikuti filter periode) | Status sistem: POS + Langganan]; frame boleh lebih tinggi dari 960"
  super-admin: "4 KPI (Tenant aktif · Tenant baru · Pendapatan langganan · Pesanan; label tanpa nama bulan) → [Pesanan per hari (bar chart) | Daftar tenant (maks 4 item 344x72 dua baris; item → S-03)] → Pendaftaran terbaru (maks 4 baris); tanpa count pill; 'Lihat semua >' pojok kanan atas kartu → S-02; frame 976"
  period: "select 40px di kanan header ('Hari ini' / 'Oktober 2026')"
bar-chart: "non-aktif neutral-300, hari ini / periode berjalan primary-500 (Figma: Batang Grafik, Hari ini = Ya), grid hairline, label caption muted"
data-table:
  container: "border, lg, overflow hidden"
  header: "40px, surface-hover, caption 12/500 text-secondary"
  row: "64px, border-bottom, hover bg-hover (lebih terang dari header surface-hover)"
  group-row: "bg-background (neutral-50), caption 12 text-muted ('Kopi · 4 menu'); sengaja redup supaya tidak menyaingi nama item"
  first-cell: "thumbnail 40–44 (sm) + nama 14/500 + sub-baris 12 muted"
  actions: "tombol ikon 32 (ubah, hapus) atau '⋯' → dropdown (item destruktif teks error)"
  rows-per-page: "maks 7 baris; grid kartu meja T-07 maks 12 kartu (4x3); lihat 9.3"
pagination:
  per-page: 5
  layout: "di bawah tabel, tinggi 56, border-top; kiri 'Menampilkan 1-7 dari N <jenis data>' (caption, text-secondary); kanan Sebelumnya · nomor halaman · Berikutnya"
  page-button: "32x32, radius md, tabular-nums; aktif: fill primary-subtle (primary-50) teks primary-strong (primary-700); lainnya ghost"
  prev-next: "ghost dengan teks; nonaktif di halaman pertama / terakhir"
  hidden-when: "total data ≤ 5"
  summary-lists: "daftar ringkasan dasbor maks 5 item (S-01: 4) + 'Lihat semua', tanpa pagination"
tabs: "tinggi 40; teks 14 + count pill 24; aktif: teks 600 + garis bawah 2px primary; garis dasar 1px border"
banner: "lebar penuh x 52, ikon + teks 14 + tautan aksi kanan (600, chevron) memakai warna default di semua varian (teks text-primary, chevron icon-primary); varian (Figma: Banner, Warna) Netral, Primary, Success, Warning, Error; Figma tidak punya Banner Info, jadi tingkat Info di 9.4 (B-05 info, B-09) memakai Netral. Posisi: bawah page header, atas tabs/toolbar; khusus setup-banner (B-01, B-02) di atas page header. Daftar dan aturan muncul di 9.4"
setup-banner:      # B-01 dan B-02 di T-12, T-04, T-05/T-06, T-14, T-07
  progress: "primary-subtle + border primary-border: 'Langkah n dari 5' (600, primary-strong) · nama langkah (text-secondary) kiri; tautan '← Kembali ke panduan awal' kanan (600, underline, primary-strong)"
  done: "success-subtle: '✓ Langkah n selesai' · 'Berikutnya: nama langkah n+1' + tombol 'Lanjut ke langkah n+1' + tautan 'Kembali ke panduan awal'; varian impor '✓ Langkah 3 dan 4 selesai' · 'Berikutnya: Atur meja dan unduh kode QR' + 'Lanjut ke langkah 5'; langkah 5 'Semua langkah setup selesai' + 'Buka Ringkasan' + tautan 'Lihat panduan awal'"
  color: "progres: nada primary, teks dan tautan primary-strong; selesai: tombol fill success-strong (Tombol Kecil Success) + teks putih, tautan success-strong (tidak memakai primary)"
  steps: "baris atas: lingkaran 28 + nama pendek (Profil Usaha, POS Kasir, Menu, Pemetaan, Meja & QR), garis penghubung 2; selesai: success + check; halaman ini: primary (atau success-strong di tahap selesai); lainnya: border-strong + nomor; dipisah garis dari baris teks; tampil mulai lebar lg. Figma: komponen Setup Banner, boolean 'Tampilkan langkah'"
  rule: "tampil di halaman milik langkah selama setup belum tuntas, dari mana pun dibuka"
setup-checklist:   # P-06
  items: "1 Profil usaha & jam operasional · 2 Integrasi POS Pawoon · 3 Daftar menu & kategori (impor atau manual) · 4 Pemetaan menu ke produk Pawoon (otomatis selesai bila semua menu hasil impor) · 5 Daftar meja & QR"
  card: "1128x88: status 32 | judul 16/600 + deskripsi | aksi 140"
  done: "lingkaran success + check, badge 'Selesai', tombol secondary 'Lihat'"
  next: "langkah pertama yang belum selesai: border primary, nomor primary, tombol primary"
  todo: "nomor dalam lingkaran border-strong, judul text-secondary, tombol secondary"
  progress: "kartu 1128x72: 'n dari 5 langkah selesai' + persen + bar progres 8 (track surface-hover, isi primary)"
qr-card: "T-07: gambar Kode QR (Jenis Meja) 96 dalam kotak ber-border di kiri; nama meja (h4) dan badge 'Baru' (primary) di kanan; tombol ikon salin (ghost tanpa garis, ikon copy, text-muted 75%, penuh saat hover, tanpa teks) sejajar nama di pojok kanan atas, menyalin tautan menu meja (toast 'Tautan meja disalin'); tombol ikon ubah, unduh, hapus (danger-outline) di kanan bawah; tanpa teks kode QR dan tanggal (mengikuti komponen DS). Grid 4 kolom mulai lebar 1440 (breakpoint wide), 3 kolom di xl, 2 di md; 'Cetak QR' dan 'Tambah Meja' di header halaman"
table-add-modal:   # T-07 'Tambah Meja', modal 440
  field: "label 'Jumlah meja'; input angka 44px dengan satuan 'meja' (muted) di kanan; placeholder 'Contoh: 3'"
  preview: "kotak surface-hover, lg, padding 12: caption 'Meja baru' + daftar nama (14/600), mis. 'Meja 13, Meja 14, Meja 15'; lebih dari 5 meja jadi rentang 'Meja 13 - Meja 40 (28 meja)'; kosong '-'"
  quota: "caption muted 'Sisa kuota: n meja'; melebihi kuota = input error + pesan, Simpan nonaktif"
  footer: "'Batal' (secondary) + 'Simpan' (primary); Simpan nonaktif sampai jumlah valid (bulat ≥ 1)"
  rule: "tidak ada form tambah satu meja dengan nama; nama custom hanya lewat Ubah Meja"
menu-import-modal: # T-05, modal 720
  header: "judul 'Impor Menu dari Pawoon' (h3) + tutup; deskripsi 14 text-secondary: 'Pilih produk Pawoon yang ingin dijual lewat Ordexa.'"
  toolbar: "search 'Cari produk Pawoon' 320 + select 'Semua kategori' + teks kanan 'N produk Pawoon'"
  table: "border + radius lg, tinggi tetap ±376 lalu digulir (bukan pagination); kolom: checkbox | Produk Pawoon (nama 14/500 + kode caption) | Kategori | Harga | Keterangan; checkbox header indeterminate saat sebagian terpilih"
  row-disabled: "baris redup (teks muted, checkbox nonaktif) + keterangan caption: 'Sudah jadi menu' + nama menu, atau 'Harga Rp0 di Pawoon'"
  loading: "spinner + 'Mengambil produk dari Pawoon…' + caption 'Biasanya hanya beberapa detik.'; tombol Impor nonaktif"
  footer: "garis atas; kiri caption 'n produk dipilih · Sisa kuota: x menu'; kanan 'Batal' + 'Impor n Menu' (primary, nonaktif bila 0 dipilih atau melebihi kuota)"
  result: "menu baru di T-05 dengan deskripsi dari Pawoon (muted 'Belum ada deskripsi' bila kosong) dan foto bila ada, opsi 'n grup' bila ada Opsi Tambahan ('-' bila tidak), badge Terhubung; toast 'n menu diimpor dari Pawoon'"
menu-empty-state: "Figma: Empty State Menu, POS terhubung = Ya/Tidak. T-05 belum ada menu: judul 'Belum ada menu', deskripsi 'Impor produk dari Pawoon atau tambah menu sendiri.' + 'Impor dari Pawoon' (primary) dan 'Tambah Manual' (secondary); POS belum terhubung: deskripsi 'Tambah menu sendiri, atau hubungkan POS Kasir untuk impor dari Pawoon.' (lebar 320, rata tengah, 2 baris), hanya 'Tambah Manual' (primary), **tanpa** tombol impor, tautan 'Hubungkan POS Kasir →' ke T-04"
menu-header-actions: "header T-05: 'Impor dari Pawoon' (secondary, 176) di kiri 'Tambah Menu' (primary + ikon plus), jarak 12"
report: "T-09: toolbar = periode segmented (Harian / Mingguan / Bulanan) kiri + pemilih tanggal kanan (sejajar tepi kanan tombol Ekspor); dropdown 'Ekspor' (CSV/Excel); KPI + bar chart + tabel menu terlaris"
profile-page: "T-12: form nama usaha, alamat, jam operasional, logo, kontak"
subscription-page: "T-13: kartu paket aktif + subscription-status-chip, 'Perpanjang' / 'Ganti Paket', riwayat tagihan; bayar lewat modal QRIS (8.11); banner B-08 dengan 'Perpanjang Sekarang' saat Masa Tenggang"
notification-panel: "popover 376 dari lonceng; item 72px (judul 14/600, keterangan, waktu); belum dibaca = dot primary"
tenant-table:      # S-02
  tabs: "Semua · Aktif · Ditangguhkan · Nonaktif (count)"
  toolbar: "search + 'Semua paket'"
  columns: "Tenant (logo + nama + email) | Paket | Status | Langganan berakhir | '⋯'"   # tanpa kolom Integrasi POS dan jumlah pesanan
  status: "Aktif success · Ditangguhkan warning · Nonaktif netral"
  actions: "menu aksi baris → Lihat detail, Tangguhkan, Nonaktifkan / Aktifkan kembali; selalu lewat dialog + toast"
tenant-detail: "S-03: kartu Profil usaha dan Langganan (baca saja) dua kolom 556, ringkasan pesanan; tanpa kartu Integrasi POS; tombol Tangguhkan/Nonaktifkan/Aktifkan di header; tanpa Ubah Paket"
plan-page:         # S-04
  list: "baris/kartu paket (nama, harga, batas, fitur) + 'Buat Paket'"
  row: "Figma: Baris Paket, Status Aktif/Nonaktif: nama + keterangan 'n tenant memakai paket ini', harga '/ bulan', batas ('50 menu · 15 meja'), fitur ('POS · Laporan'), badge status (Aktif success, Nonaktif netral), tombol ubah (pensil) + menu titik tiga (Nonaktifkan / Aktifkan kembali)"
  drawer: "640: Nama paket, Harga per bulan (prefix Rp), Durasi, Deskripsi (opsional), 'Batas fitur' (Maks. menu & meja + checkbox 'Tanpa batas'), toggle fitur (Laporan penjualan, Ekspor CSV/Excel; Integrasi POS selalu termasuk tanpa toggle, KT-10), footer 'Batal' + 'Simpan Paket'"
```

### 8.9 Navigasi

```yaml
sidebar-item:
  size: 216x40
  radius: 10
  gap: 4
  padding: "ikon di x=12, teks di x=44"
  icon: "20px, stroke 1.5"
  text: "label 14/500, text-secondary"
  hover: bg-hover
  active: "bg primary-subtle, teks + ikon primary-strong, weight 600"
nav:
  owner: "Ringkasan, Pesanan, Menu, Meja & QR, Laporan, Pengaturan POS Kasir, Profil Usaha, Langganan"
  super-admin: "Ringkasan, Tenant, Paket Langganan"
  customer: "tanpa sidebar; Riwayat lewat ikon jam di customer-header"
  footer: "Akun Saya (khusus Owner, ikon user), garis, lalu Keluar (ikon + label) di dasar sidebar; jarak 12 di atas dan bawah garis"
  public-navbar: "72: logo | Cara Kerja, Fitur, Integrasi POS, Harga, FAQ | 'Masuk' (ghost) + 'Daftar Sekarang' (primary)"
```

Catatan: label sidebar Super Admin pertama tertulis "Ringkasan" di sini dan "Ringkasan Penggunaan" di aturan halaman S-01. Lihat [keputusan-terbuka.md](keputusan-terbuka.md).

### 8.10 Feedback dan state

```yaml
badge: "full, tinggi 24, padding-x 12, caption 12/500; default surface-hover + text-primary"
modal: "radius xl, shadow.xl, scrim, padding 24; lebar 440 (meja, grup opsi), 600 (panduan, QRIS langganan), 720 (impor menu); konfirmasi memakai confirm-dialog (440 netral, 480 destruktif)"
drawer: "Figma: Panel Samping, Jenis = Form. 640, tinggi penuh, menempel kanan: header (judul + tutup) | isi scroll | footer aksi; padding 24"
side-panel: "Figma: Panel Samping, Jenis = Detail. 560, struktur sama dengan drawer tanpa footer (detail pesanan, hanya dibaca)"
bottom-sheet: "selebar frame, sudut atas xl, handle 36x4; tinggi ±272 (konfirmasi), ±488 (filter), ±760 (detail item)"
toast:                  # warna mengikuti hasil, bukan netral gelap
  variants: "success | error | warning | info"
  bg: "{status}-subtle"
  border: "1px {status}-border"
  icon: "lingkaran 20 fill {status}-strong + glyph putih (check / silang / ! / i)"
  text: "14/500 text-primary; judul singkat boleh 14/600 warna {status}-strong"
  radius: lg
  shadow: lg
  size: "satu komponen, tinggi 56: lebar 360 di dasbor (pojok kanan atas, 32 dari kanan, 80 dari atas); di Customer selebar frame dikurangi 20 kiri-kanan, di bawah status bar"
alert: "radius md, padding 12/16, border 1px semantic, bg semantic-subtle, ikon 16–20, teks body-sm"
status-pill-pos: "satu-satunya penanda koneksi POS (header T-04 dan Status sistem T-01; tidak dipakai di topbar): pill 24 surface-hover, dot 8 + caption; Terhubung dot success, Gagal dot error, Nonaktif dot error, Belum terhubung dot outline"
confirm-dialog: "judul h4 + penjelasan + [alasan] + footer 'Batal/Kembali' kiri, primary/danger kanan; untuk hapus menu/meja, putuskan integrasi, tangguhkan/nonaktifkan tenant, batalkan pesanan Customer (sheet)"
empty-state: "ilustrasi line-art monokrom + judul h4 + deskripsi + aksi; letak Halaman (area konten utama) atau Kartu (di dalam kartu/panel); varian: belum ada menu/meja/pesanan/data laporan/notifikasi/paket/tenant, tidak ada gagal terkirim"
```

### 8.11 Pembayaran langganan (P-03, T-13)

Hanya QRIS: tidak ada langkah pilih metode atau bank, tidak ada VA di MVP.

```yaml
subscription-qris-modal:   # P-03 'Bayar & Aktifkan Akun', T-13 'Perpanjang' / 'Lanjut ke Pembayaran'
  open: "tombol bayar langsung membuka modal ini"
  layout: "modal 600, judul 'Bayar Langganan' + subjudul paket dan periode; isi mengikuti qris-panel (8.4): countdown (h1), kartu QR (logo QRIS, kode, 'a.n. Ordexa'), ringkasan Total, kode referensi"
  note: "verifikasi otomatis lewat webhook Midtrans; tanpa tombol 'Simulasi'"
subscription-status-chip:  # T-01 (Status sistem), T-13, S-02, S-03
  aktif: "badge success 'Aktif'"
  masa-tenggang: "badge warning 'Masa Tenggang'; selalu disertai tombol 'Perpanjang Sekarang' di dekatnya"
  berakhir: "badge error 'Berakhir'; dasbor Owner dibatasi ke T-13"
plan-card-select:          # P-03, T-13 Ubah Paket
  default: "border-strong 1px"
  selected: "border primary 2px (wireframe: border tebal)"
```

---

## 9. Aturan tampilan lintas halaman

### 9.1 Aturan umum state

1. Setiap halaman yang menampilkan data punya state **sukses (ada data)** dan **kosong (belum ada data)**. Form punya state **form kosong** selain terisi.
2. Wireframe tidak mencakup state gagal untuk sisi Super Admin. Pengecualian yang sengaja dibuat: **Gagal Terkirim** (sinkron POS), **pembayaran gagal atau kedaluwarsa** (C-08), dan **halaman error Customer** (C-10).
3. **Aksi merusak atau tidak bisa diurungkan** (hapus menu, hapus meja, putuskan integrasi, tangguhkan, nonaktifkan, batalkan pesanan Customer) selalu lewat **dialog atau sheet konfirmasi**.
4. **Setiap aksi async** (simpan, impor, hubungkan, bayar) menampilkan loading pada tombol atau halaman.
5. **Status tidak boleh hanya dibedakan warna.** Selalu ada label teks.
6. Ukuran frame: Owner dan Super Admin 1440x960, Customer 390x844 (menu panjang boleh lebih tinggi). Landing, T-01, dan S-01 (976) boleh setinggi isinya.
7. Pembaruan otomatis (pesanan masuk, status pesanan Customer) memakai polling berkala atau WebSocket **[TBD]**.

### 9.2 Toast

- Muncul setelah aksi berhasil (tambah, ubah, hapus, simpan, unduh, kirim ulang, impor), warna mengikuti hasil (sukses hijau, gagal merah, peringatan kuning, info biru).
- Hilang sendiri setelah ±3 detik dan tidak memblokir halaman; pesan lebih dari 60 huruf bertahan ±6 detik. (Prototype Figma memakai 2,5 detik untuk pesan pendek dan 6 detik untuk pesan panjang; kode memakai token `duration/toast` 3000 ms dan `duration/toast-long` 6000 ms.)
- Di Figma toast adalah frame overlay terpisah berawalan `Toast ·`. Nama toast per halaman ada di file modul.
- Letak di dasbor: kanan atas. Selama banner setup (B-01, B-02) tampil, toast pindah ke kanan bawah supaya tidak menutupi banner dan tombolnya.
- Toast bukan banner: pesan sesaat selalu toast.
- Di Customer, toast tampil dengan latar gelap (token scrim) di seluruh layar; mengetuk latar menutupnya, dan latar hilang bersama toast. Dasbor tanpa latar.

### 9.3 Pagination (dasbor Owner dan Super Admin)

Tidak berlaku di sisi Customer.

1. **Satu halaman maksimal 7 data.** Lebih dari 7: pagination tampil di bawah tabel. 7 atau kurang: disembunyikan.
2. **Bentuk:** kiri "Menampilkan 1-7 dari N <jenis data>" (misalnya "Menampilkan 1-7 dari 213 pesanan"); kanan Sebelumnya, nomor halaman, Berikutnya. Halaman aktif ditandai. Banyak halaman: nomor tengah diringkas elipsis. Sebelumnya nonaktif di halaman pertama, Berikutnya nonaktif di halaman terakhir.
3. **Urutan kerja:** pencarian, filter, dan tab diterapkan dulu pada seluruh data, baru dipaginasi. Mengubah pencarian, filter, tab, atau periode **kembali ke halaman 1**.
4. Angka total (jumlah tab, "dari N", ringkasan) selalu menghitung **seluruh data**.
5. Bila item terakhir pada suatu halaman dihapus, pindah ke halaman sebelumnya.
6. Daftar yang diperbarui otomatis (pesanan masuk) **tidak berpindah halaman sendiri**; data baru masuk ke halaman 1 **[Usulan]**.
7. **Ringkasan dasbor bukan tabel penuh:** T-01 maksimal 5 item, S-01 maksimal 4 item (mengikuti ruang kartu), dengan "Lihat semua", tanpa pagination.

| Halaman | Yang dipaginasi | Catatan |
| --- | --- | --- |
| S-02 Daftar Tenant | Baris tenant | Tab dan pencarian difilter dulu |
| S-04 Paket Langganan | Daftar paket | Biasanya sedikit; pagination hanya bila > 7 |
| T-02 Pesanan Masuk | Baris pesanan | Jumlah tab mengikuti total; pindah tab ke halaman 1 |
| T-05 Manajemen Menu | Item menu | Tetap berurutan kategori lalu nama. Judul kategori ("Kopi · 4 menu") tampil lagi di tiap halaman **[Usulan]**. Ringkasan "menu" dan "habis" mengikuti total |
| Modal Impor Menu (T-05) | **Tidak dipaginasi** | Digulir; pencarian dan filter kategori untuk mempersempit; pilihan tetap tersimpan saat mencari atau memfilter **[Usulan]** |
| T-07 Meja & QR | Kartu meja | **12 kartu per halaman** (4x3). T-08 mencetak semua meja |
| T-14 Pemetaan Menu | Baris produk Pawoon | Tidak dihubungkan di atas. Pilihan dropdown yang belum disimpan bertahan antarhalaman. Cocokkan Otomatis dan Simpan Pemetaan berlaku untuk **semua halaman**. Ringkasan menghitung total |
| T-13 Langganan | Riwayat tagihan | Kartu paket dan pemakaian tidak dipaginasi |
| T-09 Laporan | **Tidak dipaginasi** | Menu terlaris dan Penjualan per kategori maksimal 5 baris **[Usulan]** |
| T-15 Notifikasi | **[TBD]** | Popover; belum diputuskan apakah dibatasi 5 terbaru dengan "Lihat semua" |

Di wireframe Figma:
- Tabel > 7 data menampilkan 7 baris pertama + komponen `Pagination`; tombol di halaman pertama/terakhir redup.
- Frame sesudah aksi menampilkan **halaman tempat data berubah** (setelah tambah 3 meja, T-07 halaman 1 "Menampilkan 1-12 dari 15 meja", Meja 13-15 di halaman 2; setelah Warung Bu Tini ditangguhkan, S-02 halaman 2).
- Frame tambahan: `S-02 · Daftar Tenant (halaman 2)` dan `T-07 · Meja & QR (halaman 2)`; tombol halaman dan Berikutnya sudah terhubung di prototype.
- Halaman lain T-05, T-14 tidak dibuat frame terpisah (ilustrasi saja). T-02 (5 pesanan), T-13 (3–4 tagihan), S-04 tidak menampilkan pagination.

### 9.4 Banner

Pesan lebar penuh satu baris di bawah page header, di atas tab, toolbar, atau konten. Pengecualian: B-01 dan B-02 (setup) berada di atas page header. **Semua jenis banner ada di tabel ini**; banner lain tidak ada di wireframe.

| ID | Banner | Halaman | Tingkat | Teks (contoh) | Muncul bila | Hilang bila | Aksi |
| --- | --- | --- | --- | --- | --- | --- | --- |
| B-01 | Progres setup | T-12, T-04, T-05/T-06, T-14, T-07 | Primary (merek) | Deretan lima langkah, lalu "Langkah n dari 5 · nama langkah" | Lihat [onboarding-profil](modul/owner/onboarding-profil.md) | Langkah selesai (diganti B-02) atau setup tuntas | ← Kembali ke panduan awal: P-06; nama langkah: halamannya |
| B-02 | Langkah setup selesai | Sama dengan B-01 | Sukses | Deretan lima langkah, lalu "✓ Langkah n selesai · Berikutnya: nama langkah n+1"; varian "✓ Langkah 3 dan 4 selesai · Berikutnya: Atur meja dan unduh kode QR" | Lihat onboarding-profil | Setup tuntas | Lanjut ke langkah n+1; Kembali ke panduan awal; langkah 5: Buka Ringkasan |
| B-03 | Gagal terkirim | T-02 | Error | "n pesanan gagal terkirim ke POS setelah beberapa kali percobaan otomatis. Kirim ulang atau input manual di kasir." | Ada ≥ 1 pesanan sinkron Gagal | Otomatis saat tidak ada lagi pesanan Gagal. Tidak bisa ditutup | Lihat pesanan: T-02 filter Gagal Terkirim |
| B-04 | Menu belum dipetakan | T-05 | Peringatan | "n menu belum terhubung ke produk POS. Menu ini belum tampil ke pelanggan sampai terhubung." | Ada ≥ 1 menu tanpa produk POS | Otomatis saat semua terhubung. Tidak bisa ditutup | Petakan di Pengaturan POS: T-14 |
| B-05 | Pemetaan | T-14 | Peringatan, sukses, atau info | Lihat varian | Lihat varian | Lihat varian | Sesuai varian |
| - | Harga mengikuti Pawoon | T-05, T-14 | Peringatan | "n menu mengikuti harga baru dari Pawoon: nama." (lebih dari 3 cukup angkanya) | Sesudah harga menu berubah mengikuti Pawoon | Sesudah tampil sekali | - |
| B-06 | Koneksi berhasil | T-04 | Sukses | Belum ada menu: "Pawoon terhubung ke outlet nama outlet. Lanjutkan dengan mengimpor produk Pawoon sebagai menu." Sudah ada menu belum terhubung: "... Lanjutkan dengan memetakan menu ke produk Pawoon." | Setelah Simpan dan Mulai Sinkron berhasil. Tidak tampil selama banner setup tampil, atau bila semua menu sudah terhubung (cukup toast) | Pindah tab atau muat ulang | Impor Menu: T-05 (modal). Atau Petakan Menu: T-14 |
| B-07 | Integrasi nonaktif | T-04 | Peringatan | "Integrasi dinonaktifkan. Pesanan baru tidak dikirim ke POS sampai dihubungkan lagi." | Integrasi Nonaktif | Otomatis setelah dihubungkan lagi. Tidak bisa ditutup | Hubungkan Lagi |
| B-08 | Tagihan belum dibayar | T-13 | Peringatan | **[TBD]** | Langganan Masa Tenggang | Otomatis setelah bayar | Perpanjang Sekarang |
| B-09 | Pesanan aktif | C-01 | Info | Bila 2 pesanan atau lebih: "2 pesanan belum selesai", aksinya membuka bottom sheet "Pesananmu" (Item Riwayat, badge label pelacak: Warning belum dibayar, Info, Error). Bila satu: "ODX-0427 · 5 menit lalu" di baris atas dan "Pesanan Diterima" di baris bawah (baris atas: kode pesanan dan sudah berapa lama pesanan dibuat, format Baru saja, N menit lalu, N jam lalu, N hari lalu; label bawah mengikuti judul kartu C-07: Belum Dibayar, Meneruskan Pesanan, Pembayaran Berhasil, atau Pesanan Diterima) | Customer punya pesanan dari perangkat atau sesi yang sama di tenant itu berstatus Belum Dibayar, Belum Dibayar (tunai), atau Pesanan Diterima (yang Diterima hanya tampil 30 menit sejak dibayar, KT-122; yang Tidak Bisa Diproses 15 menit sejak dibatalkan kasir, KT-46); bila > 1, yang terbaru | Pesanan Selesai atau Dibatalkan, atau 30 menit sesudah Pesanan Diterima | Lihat status: C-07 |

Varian B-05 (T-14):

| Varian | Teks (contoh) | Muncul bila | Hilang bila |
| --- | --- | --- | --- |
| Belum punya produk POS (peringatan) | "12 menu Ordexa belum punya produk POS. Menu ini belum tampil ke pelanggan sampai terhubung." Bila hanya beberapa, sebut nama menunya | Ada menu Ordexa tanpa produk POS (termasuk setelah impor pertama) | Semua menu terhubung dan tersimpan |
| Hasil cocok otomatis (sukses) | "12 menu Ordexa dicocokkan otomatis berdasarkan kemiripan nama. Periksa kembali, lalu simpan pemetaan." | Setelah Cocokkan Otomatis, belum disimpan | Setelah Simpan Pemetaan |
| Produk baru (info) | "2 produk baru ditemukan di Pawoon: nama produk. Hubungkan ke menu Ordexa jika ingin dijual lewat Ordexa." | Setelah Perbarui Produk dan ada produk baru | Produk baru dihubungkan atau pindah halaman |

Aturan banner:
1. **Banner error dan peringatan tidak bisa ditutup**; hilang sendiri saat kondisinya selesai. Banner info dan sukses hilang saat pindah halaman. Tidak ada tombol tutup.
2. **Isi dihitung dari data** (angka n, nama menu atau outlet).
3. **Lebih dari satu banner:** urutan dari atas setup (B-01/B-02), error, peringatan, info. Maksimal dua sekaligus di luar header setup; kondisi lainnya cukup di blok Perlu tindakan T-01. Antar banner berjarak 12, termasuk banner milik halaman (kuota penuh).
4. Banner tidak menggantikan blok **Perlu tindakan** T-01; di T-01 kondisi yang sama tampil sebagai baris, bukan banner.
5. Banner tidak untuk pesan sesaat (itu toast).

---

## 10. Ikon dan imagery

- **Lucide** outline, `stroke-width: 1.5`. Ukuran 20 default, 16 (stepper, chevron, badge), 24 (back, radio).
- Layer Figma `ikon/…` → Lucide: plus, minus, search, `chevD` chevron-down, `chevR` chevron-right, `back` arrow-left, `keluar` log-out, trash → trash-2, info, check, close → x, notifikasi → bell, riwayat → history, edit → pencil. Ikon tambahan 10 Des 2026 (juga di Figma DS/04): pause, play, power (aksi tenant dan paket), trending-up, trending-down (indikator naik/turun di keterangan KPI).
- Ikon nav: Ringkasan `layout-dashboard`, Pesanan `receipt`, Menu `utensils`, Meja & QR `qr-code`, Laporan `chart-column`, Pengaturan POS Kasir `plug`, Profil Usaha `store`, Langganan `credit-card`; Super Admin: Tenant `building-2`, Paket Langganan `layers`.
- Library: 64 komponen `Ikon/<nama lucide>` (20×20, stroke 1,5, warna `color/icon/*`) di section DS/04; pakai nama yang sama di kode.
- Imagery: foto makanan asli, thumbnail persegi (64–80, radius 12), hero sheet 4:3, tanpa filter gelap. Placeholder wireframe (kotak silang abu) diganti foto. Empty state: line-art monokrom.

---

## 11. Aturan desain

**Jangan:**
- Dark mode atau tombol switch tema.
- Lebih dari 1 primary button per screen (kecuali landing: satu per section, dan wizard registrasi: satu per langkah).
- Layar kasir, dasbor dapur, atau akun staf.
- Metode bayar digital selain QRIS (tanpa VA, e-wallet terpisah, atau langkah pilih bank), untuk Customer maupun langganan.
- Login berpassword untuk Customer.
- Application ID / Secret Key plaintext setelah disimpan.
- Tombol "Uji Koneksi"; pilihan outlet/tipe/metode yang bisa diedit di tampilan Terhubung.
- Tombol "Simulasi" pada state menunggu pembayaran QRIS.
- Menandai status hanya dengan warna atau gaya garis.
- Aksi operasional pesanan di dasbor Owner (ubah status, batalkan, tandai dibayar).
- Menambah warna secondary atau hue baru.

**Selalu:**
- Focus ring (`shadow.focus`) di semua elemen interaktif.
- Touch target mobile ≥ 44px (tombol '+', stepper, ikon 32px: perluas area tap).
- `tabular-nums` untuk harga, kuantitas, jam, kode; harga `Rp22.000`.
- Loading pada tombol untuk setiap aksi async.
- Kode pesanan `ODX-xxxx` dalam JetBrains Mono.
- Teks bahasa Indonesia; "kamu" untuk Customer, netral untuk dasbor.
- Pertahankan varian state tiap layar di Figma: normal, kosong, gagal, sukses (toast).
- Outline kartu non-terpilih (metode bayar, paket) tipis `border-strong` 1px; tebal/berwarna hanya kartu terpilih.
- Di Figma, **Clip content mati** pada frame layar, card, banner, toast, modal, drawer, sheet agar shadow dan focus ring tidak terpotong; hanya container yang memang memotong (tabel bersudut, chip scroll, daftar scroll) yang menyala.

---

## 12. Implementasi Laravel

- **Layout** di `resources/views/layouts/`: `public`, `auth`, `dashboard` (Owner dan Super Admin, prop `role`), `customer`. Diputuskan 23 Nov 2026.
- **Komponen Blade** di `resources/views/components/`: 116 komponen, satu subfolder per section Figma (`action/`, `form/`, `feedback/`, `navigation/`, `data/`, `overlay/`, `customer/`, `owner/`, `super-admin/`, `public/`), pola lintas aktor di `shared/`, dan `icon.blade.php` di akar. Tag memakai titik: `<x-action.button>`, `<x-overlay.modal>`. Daftar lengkap, padanan Figma, dan pemetaan properti varian → prop ada di [struktur-kode.md](struktur-kode.md) 10.1. Nama komponen di bagian 8 dokumen ini (`button-primary`, `drawer`, `qr-card`, dst.) adalah nama spesifikasi visual; padanan filenya lihat tabel tersebut.
- **Frame Customer:** `layouts/customer.blade.php` dengan `mx-auto w-full max-w-customer-max-width min-h-dvh bg-bg-surface border-border-default frame:border-x` (garis hanya di layar lebih lebar dari frame) di atas body `bg-bg-background` (token `customer-max-width` 480px, bagian 5; warna dicek di Figma DS/01 24 Nov 2026).
- **Pawoon OAuth2:** model `PosIntegration` (design system lama menyebut `IntegrasiPos`) dengan cast `encrypted`; Laravel Http Client untuk `POST /oauth/token` dan endpoint lain; token diperpanjang otomatis.
- **Midtrans:** satu service untuk QRIS Customer dan langganan; webhook tunggal membedakan lewat `jenis_pembayaran`.
- **Riwayat Customer:** `URL::temporarySignedRoute('customer.history', now()->addMinutes(15), ['email' => $email])`.
- **Tailwind v4 / token:** token didefinisikan di `@theme` (bukan `tailwind.config.js`), dipecah ke `resources/css/tokens/` (colors, typography, spacing, radius, shadows, motion) dengan nama variabel = code syntax Figma (`--color-primary-default`, `--color-bg-surface`, `--font-size-h2`, `--radius-lg`, `--shadow-md`); primitif `primary-50…950` dan `neutral-50…900`, alias merujuk primitif (`primary-default` = 600, `primary-hover`/`primary-strong` = 700, `primary-pressed` = 800, `primary-subtle` = 50, `primary-subtle-hover` = 100, `primary-border` = 200; tanpa `secondary`; `primary-500` hanya aksen non-teks). Ukuran layout lewat token (`w-sidebar-width`), bukan nilai arbitrer. Font Manrope dan JetBrains Mono self-host via `@fontsource`. Rincian letak dan aturan penamaan: [struktur-kode.md](struktur-kode.md) 10.2.
- **JavaScript dan email:** interaktivitas memakai Alpine.js; email memakai Markdown Mail dengan satu tema yang berisi hex dari token (pengecualian aturan CSS). Lihat [struktur-kode.md](struktur-kode.md) 10 dan 10.2.
- **Halaman error umum** (404, 403, 419, 429, 500) tidak digambar di Figma: pakai layout auth/publik + `empty-state`, teks singkat buatan sendiri.

---

## 13. Figma

Tautan file, node ID tiap page, dan alur membaca Figma lewat Figma MCP ada di [AGENTS.md](../AGENTS.md) bagian 1.4.

### 13.1 Library Design System

Section disusun per baris tujuan, dibaca dari atas ke bawah lalu kiri ke kanan: 0 Mulai di sini (panduan), 1 Fondasi (warna, tipografi, spacing dan layout, ikon), 2 Komponen Dasar (actions → overlay), 3 Pola per Peran (Customer, Owner, Super Admin, Publik dan Auth).

| Section | Isi |
|---|---|
| DS/00 Panduan | Aturan pemakaian dan daftar komponen (nama, varian, kegunaan) |
| DS/01–DS/03 | Warna (primitif + alias), tipografi (17 style), spacing, layout, radius, bayangan, motion, breakpoint |
| DS/04 Ikon | 64 komponen `Ikon/<nama lucide>` |
| DS/05 Actions · DS/06 Forms | Tombol, tautan, grup tombol; input, pencarian, select, textarea, input rahasia, checkbox, radio, toggle, opsi baris, stepper, unggah gambar, chip |
| DS/07 Feedback | Badge, status pill POS, count pill, alert, banner, setup banner, toast, spinner, progress bar, empty state |
| DS/08 Navigasi | Logo (Lockup dan Mark), nav item, tab, segmented, pagination, dropdown, tombol notifikasi, sidebar, top bar, navbar publik |
| DS/09 Data Display | Avatar, kartu, KPI, foto menu, sel/baris/tabel, grafik batang, item daftar (Item Daftar Kartu), item notifikasi, baris info, kode QR (Jenis QRIS dan Meja) |
| DS/10 Overlay | Scrim, modal, dialog konfirmasi, panel samping (Jenis Form/Detail), bottom sheet, panel notifikasi |
| DS/11–DS/14 | Pola Customer, Owner, Super Admin, Publik & Auth |

Aturan pakai:
1. Bangun layar dari instance komponen; jangan menggambar ulang atau detach.
2. Warna, radius, spacing, dan ukuran terikat variabel; di kode pakai `var(--…)`, bukan hex.
3. Isi komponen diubah lewat panel properti: teks (judul, label, harga, pesan), elemen opsional (boolean `Tampilkan …`), ikon (swap `Ikon`), dan komponen di dalamnya (tombol, badge, select, radio, avatar) yang sudah di-expose. Teks yang memang beda per varian karena maknanya beda (judul Setup Banner per tahap, label Status Pill POS, judul Hasil Pembayaran) tidak dijadikan properti dan diubah langsung di layernya. Di Blade, padanannya adalah props/slot komponen `x-…`.
4. Frame bergaris putus-putus (Konten, Form, Placeholder) adalah slot.
5. Kapan state, banner, atau toast muncul diatur di file modul dan bagian 9.
6. Nama properti varian: `Jenis` (gaya/tipe), `Ukuran` (px), `Platform` (Dasbor/Customer), `State` (hanya interaksi: Default, Hover, Pressed, Focus, Error, Disabled, Loading), `Isi` (Kosong/Terisi), `Nilai` (Off/On), `Terpilih` (pilihan di form), `Aktif` (halaman/tab yang dibuka), `Warna` (Netral, Primary, Info, Success, Warning, Error), `Status` (kondisi data), `Letak` (Halaman/Kartu), `Halaman` (isi beda per halaman). Nilai varian menyebut perbedaan yang terlihat atau tempat pemakaian; hindari nilai samar (Ringkas, Biasa, Brand/Muted). Properti ya/tidak bernilai Tidak/Ya. Aksi bahaya bernama `Danger` (tombol solid, dialog, item dropdown) dan `Danger Outline` (tombol di halaman).

Urutan penerapan ke layar: shell dulu (Sidebar, Top Bar, Customer Header/App Bar, Navbar Publik), lalu per layar dengan auto layout mengikuti wireframe yang disetujui.

### 13.2 Konvensi wireframe

| Konvensi | Aturan |
|---|---|
| Ukuran | Desktop 1440x960 (Landing, T-01, S-01 boleh lebih tinggi), mobile 390x844 |
| Struktur | Page per peran (Super Admin, Admin Tenant/Owner, Customer, Design System). Satu section per tab sidebar (Owner) atau per alur (Customer: 01 Pesan & Bayar QRIS, 02 Bayar Tunai di Kasir, 03 Riwayat, 04 Gagal) |
| Nama frame | Kode halaman, titik tengah, nama, state di kurung: `T-14 · Pemetaan Menu (baru diimpor)`. Section tidak memakai kode halaman |
| State kosong | Baris paling bawah section, bernama "(kosong)" atau "(belum ada ...)" |
| Toast | Overlay prototype berawalan `Toast ·`, hilang otomatis 2,5 detik |
| Frame bantu | Berakhiran "· bantu buka" / "· bantu tutup", untuk animasi panel, drawer, bottom sheet. **Jangan dihapus** |
| Frame simulasi | Tombol "Simulasi" di P-06 dan frame `Simulasi · Email Tautan Akses` hanya alat bantu prototype, bukan fitur |
| Navigasi prototype | NAVIGATE antar frame tingkat atas yang berbeda; overlay untuk toast dan modal |
| Gaya | Grayscale (Inter, teks hitam, border tipis). Garis putus-putus hanya untuk badge "Belum terhubung" atau "Tidak dihubungkan" |
| Dropdown kosong | Border solid, placeholder teks (bukan putus-putus) |
| Kolom "Frame Figma" | Di tabel state file modul, nama frame persis di Figma untuk mencocokkan wireframe |

### 13.3 Pemetaan wireframe → token

| Wireframe | Peran | Token |
|---|---|---|
| `#1a1a1a` solid (tombol utama, CTA bawah) | aksi utama | `primary` + `text-on-primary` |
| `#1a1a1a` (blok CTA landing) | latar gelap | `neutral-900` + `text-inverse` |
| `#1a1a1a` (toast) | umpan balik | `{status}-subtle` + border + ikon status |
| `#1a1a1a` outline tebal (sebelum revisi) pada kartu terpilih | terpilih | `primary` 2px + `primary-subtle`; tidak terpilih `border-strong` 1px |
| nav aktif bg `#ececec` + teks tebal | nav aktif | `primary-subtle` + `primary-strong` 600 |
| nomor halaman aktif bg `#ececec` + angka gelap | halaman aktif | `primary-subtle` + `primary-strong` |
| baris kategori tabel: bg `#f6f6f6` + teks `#808080` tidak tebal | Baris Grup | `background` + `text-muted` (caption) |
| `#ececec` (thumbnail, badge, pill hitung, bar) | placeholder / netral | foto asli · `surface-hover` · `neutral-300` |
| `#f6f6f6` (kartu info, banner, header tabel, panel auth) | latar info | `surface-hover` / `background` |
| `#e0e0e0` | hairline | `border` |
| `#c7c7c7` | garis kuat | `border-strong` |
| `#575757` / `#808080` | teks sekunder / muted | `text-secondary` / `text-muted` (`#808080` ±3,9:1 tidak lolos AA) |
| badge outline / abu / putus-putus | status | semantic (8.6), label tetap |
| toggle ON hitam | on | `success` |
| bar grafik hitam (periode berjalan) | highlight | `primary-500` |
| font Inter | semua teks | Manrope (mono: JetBrains Mono) |

---

## 14. Riwayat revisi

| Versi | Tanggal | Deskripsi |
|---|---|---|
| 1.0.0 | 10 Okt 2026 | Draf inisial |
| 1.2.0 | 15 Okt 2026 | Penyesuaian PRD v0.4 (mobile frame, POS generic) |
| 1.3.0 | 6 Nov 2026 | PRD v0.6: brand Ordexa, Pawoon OAuth2, tanpa uji koneksi, pemetaan outlet/tipe/metode, email checkout wajib |
| 1.4.0 | 6 Nov 2026 | Sinkron dengan Figma: ukuran layout, radius, tinggi kontrol, nama menu, komponen dan layar semua aktor |
| 1.6.0 | 6 Nov 2026 | Primary orange `#ff7438` tanpa secondary; skala shade 50–950; netral tint hangat; semantic + border/strong |
| 1.7.0 | 6 Nov 2026 | Dipangkas: audit Figma dan tabel ketidaksesuaian dihapus |
| 1.7.1 | 6 Nov 2026 | Pasangan teks-latar jadi tabel; kartu kontras Figma dirapikan |
| 1.8.0 | 6 Nov 2026 | Primary jadi `#d4450c` (600) teks putih 4,5:1; `#ff7438` jadi aksen; hover 700, pressed 800 |
| 1.8.1 | 6 Nov 2026 | Semantic lebih cerah (Utama untuk fill, Strong untuk teks); error rose-crimson |
| 1.8.2 | 6 Nov 2026 | Toast mengikuti status |
| 1.8.3 | 6 Nov 2026 | Sinkron Design System Figma: alias Tailwind primary 600/700/800, check checkbox putih |
| 1.9.0 | 8 Nov 2026 | PRD v0.7: langganan QRIS + VA (8.11); status langganan Aktif/Masa Tenggang/Berakhir; outline non-terpilih tipis; tombol Simulasi dihapus |
| 1.10.0 | 9 Nov 2026 | T-02, T-03 pemantauan murni: kolom Pembayaran dan Status dihapus, tab Dibatalkan dihapus, pill Langsung dihapus, menu titik tiga, panel hanya baca |
| 1.10.1 | 9 Nov 2026 | Pemetaan T-14 dibalik: baris = produk Pawoon, dropdown = menu Ordexa |
| 1.10.2 | 9 Nov 2026 | Pagination maksimal 5 data |
| 1.10.3 | 9 Nov 2026 | Pill status POS dihapus dari topbar Owner |
| 1.10.4 | 9 Nov 2026 | T-01 disusun ulang: Perlu tindakan, Status sistem |
| 1.10.5 | 9 Nov 2026 | Pengecualian pagination T-07: 12 kartu |
| 1.10.6 | 9 Nov 2026 | Varian icon button Ubah dan Hapus |
| 1.10.7 | 10 Nov 2026 | T-11 Log Sinkronisasi dihapus; tab POS jadi dua |
| 1.10.8 | 10 Nov 2026 | Status Diproses dan Siap Disajikan dihapus; pelacak C-07 3 langkah |
| 1.10.9 | 10 Nov 2026 | Kolom "Pesanan Okt" dihapus dari S-02 |
| 1.10.10 | 10 Nov 2026 | "Ke kasir" diganti "Terkirim ke POS" (Berhasil/Gagal); retry berjeda sampai batas waktu |
| 1.10.11 | 10 Nov 2026 | Terkirim ke POS memakai badge (kemudian dibatalkan di 1.12.0) |
| 1.10.12 | 10 Nov 2026 | Pesanan terbaru T-01 memakai badge |
| 1.10.13 | 10 Nov 2026 | Spesifikasi setup-banner |
| 1.10.14 | 10 Nov 2026 | Banner dirapikan; daftar B-01 s.d. B-09 |
| 1.11.0 | 10 Nov 2026 | VA dihapus dari langganan; modal QRIS langsung; 11 frame Figma dihapus |
| 1.12.0 | 11 Nov 2026 | T-02 dan T-10 ditambah kolom Status (badge); Terkirim ke POS kembali teks. Menu belum dipetakan tidak tampil di Customer |
| 1.13.0 | 12 Nov 2026 | S-02 tanpa kolom Integrasi POS; S-03 tanpa Ubah Paket |
| 1.14.0 | 12 Nov 2026 | Super Admin tidak memantau POS (PLT-6 dihapus): KPI S-01 baru, kartu POS dihapus dari S-03 |
| 1.14.1 | 12 Nov 2026 | S-01: kartu maks 4 item; "Lihat semua" di pojok kanan atas |
| 1.14.2 | 12 Nov 2026 | "Perlu perhatian" di S-01 jadi "Daftar tenant" |
| 1.15.0 | 20 Nov 2026 | Tambah meja jadi input jumlah (`table-add-modal`) |
| 1.16.0 | 22 Nov 2026 | Microcopy dipersingkat; impor menu dari Pawoon; urutan onboarding profil, POS, menu, pemetaan, meja |
| 1.17.0 | 22 Nov 2026 | Library Figma lengkap: 64 ikon, 116 komponen, alias ikon/grafik, 7 text style tambahan, Motion |
| 1.17.1 | 22 Nov 2026 | Logo aset asli; aksi setup banner dan item Perlu tindakan mengikuti warna tema; section library ditata per baris tujuan |
| (docs) | 22 Nov 2026 | Dokumen dipecah: aturan tampilan lintas halaman dari ATURAN_DAN_KONDISI (state umum, toast, pagination, banner, konvensi Figma) dipindah ke sini |
| 1.17.2 | 22 Nov 2026 | Varian komponen dirapikan: State hanya untuk interaksi (mis. Input: State × Isi); Danger Outline menggantikan Destruktif/Hapus pada tombol |
| 1.17.3 | 22 Nov 2026 | Select dua jenis (44/40); koneksi POS hanya memakai status-pill-pos (4 status); toast satu komponen; modal tanpa lebar 480 (konfirmasi memakai confirm-dialog); keluarga tombol Tombol 40, Tombol Besar 52/44, Tombol Kecil 28; spinner tanpa varian On primary; hover tautan bergaris bawah |
| 1.17.4 | 22 Nov 2026 | Penamaan varian diseragamkan (Warna, Aktif, Danger, Ukuran px, Tidak/Ya); tag "(opsional)" |
| 1.17.5 | 23 Nov 2026 | Nilai varian samar diganti: Select Dengan label/Tanpa label, Empty State Letak Halaman/Kartu, Kartu Progres Setup Halaman Ringkasan/Panduan Awal, Panel Samping Jenis Form/Detail, Spinner Warna Primary/Netral, Batang Grafik Hari ini Tidak/Ya; Item Daftar Ringkas jadi Item Daftar Kartu. Aksi banner memakai warna default di semua varian |
| 1.17.6 | 23 Nov 2026 | Logo varian Wordmark diganti Lockup (ikon + nama), tinggi 32 di sidebar, navbar publik, footer, dan panel auth; varian Mark tetap |
| 1.17.7 | 23 Nov 2026 | Setup banner tahap progres (B-01) memakai nada primary (primary-subtle, primary-border, teks dan tautan primary-strong), bukan netral |
| 1.17.8 | 23 Nov 2026 | Ikon status Status Pesanan Hero (C-07) dan Hasil Pembayaran Berhasil jadi lingkaran berwarna lembut. Komponen baru Kode QR (Jenis QRIS dan Meja) dipakai di Panel QRIS dan Kartu QR menggantikan placeholder |
| 1.17.9 | 23 Nov 2026 | Komponen Figma dibuat reusable: properti teks, boolean Tampilkan …, swap ikon, nested instance yang di-expose; Badge, Alert, Banner, Toast, Dialog Konfirmasi, Dropdown Item, Item Perlu Tindakan, Panel Samping, dan Kartu Langkah Setup memakai satu properti teks untuk semua varian |
| 1.17.10 | 25 Nov 2026 | Empty state menu saat POS belum terhubung disederhanakan: tombol Impor dari Pawoon yang nonaktif dihapus, deskripsi menjelaskan impor butuh POS, tautan jadi 'Hubungkan POS Kasir'. |
| 1.17.11 | 25 Nov 2026 | State Disabled tombol bergaris (Secondary, Danger Outline, Tombol Ikon outline, Tombol Kecil Secondary): teks dan ikon memakai text-disabled di atas opacity 0,5, supaya lebih samar dan tidak mirip Default. |
| 1.17.12 | 25 Nov 2026 | Token baru `bg-hover` (neutral-50) untuk semua state hover netral (tombol secondary/ghost/ikon, nav item, tombol halaman, item dropdown, baris tabel), lebih terang dari `surface-hover`. Header tabel tetap `surface-hover`, jadi satu tingkat lebih gelap dari hover baris. |
| 1.17.13 | 25 Nov 2026 | Token baru `border-focus` (primary-500) untuk border field saat focus (Input, Input Pencarian, Select, Textarea), menggantikan `primary` (600). Focus ring tidak berubah. |
| 1.17.14 | 25 Nov 2026 | Dokumen disinkronkan dengan DS Figma (117 set komponen): Banner punya varian Primary dan tanpa Info (tingkat Info memakai Netral), Layar Error tiga jenis (QR tidak dikenali, Tenant tutup, Tenant nonaktif), Blok Perlu Tindakan punya varian Kosong ('Semua beres'), Baris Paket punya status Aktif/Nonaktif, Status Pesanan Hero tanpa Menunggu Pembayaran (memakai gaya Menunggu Pembayaran Tunai), Foto Menu 40/64/80. |
| 1.17.15 | 27 Nov 2026 | Sinkron saat implementasi komponen Blade: Tautan bergaris bawah juga pada Default; token layout bernama `layout/*` (`page-padding`, bukan `-x`/`-y`); 180 variabel. |
| 1.17.16 | 27 Nov 2026 | Implementasi layout: sel tabel satu baris; garis tepi frame Customer lewat breakpoint `frame` 481px. Pertentangan dengan wireframe dicatat sebagai KT-75 s.d. KT-78. |
| 1.17.17 | 27 Nov 2026 | Implementasi P-01 s.d. P-05, P-07, T-13 mengikuti komponen DS (Kartu Pemakaian Paket tanpa progress bar). Pertentangan dengan wireframe dan keputusan terbuka baru: KT-79 s.d. KT-86. |
| 1.17.18 | 27 Nov 2026 | Penyesuaian layar sempit (tidak digambar di Figma): input 16px dan area sentuh diperbesar di perangkat sentuh; aksi banner dan harga opsi paket turun baris; pagination di bawah `sm` hanya menampilkan halaman aktif; navbar publik di bawah 400px memakai logo Mark; kotak QR mengikuti tinggi layar. Template email dan tema `ordexa`. |
| 1.17.19 | 27 Nov 2026 | Tautan "Lupa kata sandi?" di label field P-04 tanpa garis bawah (permintaan pemilik proyek). |
| 1.17.20 | 27 Nov 2026 | Input: opsi `helper-on-focus`, helper hanya tampil saat isian aktif (tempatnya tetap disediakan). Dipakai kata sandi P-02 dan P-07 (permintaan pemilik proyek; Figma menampilkannya terus, dan di P-07 letaknya di bawah isian ulangi). |
| 1.17.21 | 27 Nov 2026 | Teks di layar tidak memakai tanda pisah panjang: rentang tanggal dan pagination memakai tanda hubung, nilai kosong "-" (berbeda dari Figma). |
| 1.17.22 | 27 Nov 2026 | Konten dasbor selebar area (tanpa batas lebar dan tanpa pemusatan). Berbeda dari lebar artboard Figma pada layar di atas 1440. |
| 1.17.23 | 27 Nov 2026 | Weight `display` turun dari 800 ke 700 (permintaan pemilik proyek). Text style Figma `Teks/display` disamakan menjadi Manrope Bold. |
| 1.17.24 | 27 Nov 2026 | Deskripsi CTA gelap memakai `text-inverse` 60% (sebelumnya `text-muted`, kontras sekitar 3:1). Komponen Figma `CTA Gelap` disamakan: `color/text/inverse` dengan opasitas lapisan 60%. |
| 1.17.25 | 27 Nov 2026 | Input `helper-on-focus`: helper melayang di jarak bawah isian (tidak lagi menyediakan tempat kosong). Jarak ke elemen berikutnya minimal 20px; form P-07 memakai 20px. |
| 1.17.26 | 27 Nov 2026 | P-02 dan P-07: jarak sesudah isian kata sandi menjadi 32px supaya helper tidak mepet. |
| 1.17.27 | 28 Nov 2026 | Ikon tab browser memakai logo Mark, dibuat persegi: `public/images/favicon.png` (192) dan `public/favicon.ico` (16 dan 32), dipasang di `layouts/base`. Judul tab P-01 hanya "Ordexa"; halaman lain "Nama halaman · Ordexa". |
| 1.17.28 | 2 Des 2026 | `order-tracker`: langkah menjadi Menunggu Pembayaran, Pembayaran Berhasil, Tercatat di Kasir (QRIS) dan Tercatat di Kasir, Menunggu Pembayaran Tunai, Pembayaran Berhasil (tunai); langkah Selesai dihapus. Frame C-07 dan pratinjau Order Tracker di Figma disamakan. |
| 1.17.29 | 2 Des 2026 | `order-tracker` QRIS: langkah 3 menjadi "Pesanan Diterima" (sebelumnya "Tercatat di Kasir"); judul kartu Diterima ikut menjadi "Pesanan Diterima". Frame C-07 QRIS dan pratinjau Order Tracker di Figma disamakan. |
| 1.17.30 | 2 Des 2026 | `order-tracker` tunai disamakan dengan QRIS: Menunggu Pembayaran Tunai, Pembayaran Berhasil, Pesanan Diterima. Frame C-07 tunai di Figma disamakan. |
| 1.17.31 | 2 Des 2026 | Komponen DS C-07 di Figma disesuaikan: Status Pesanan Hero tanpa varian Selesai, ditambah varian Menunggu Pembayaran; Langkah Tracker ditambah properti Waktu dan Tampilkan waktu; Order Tracker menjadi component set (Langkah aktif 1/2/3); Baris Ringkasan Status ditambah Keterangan dan Tampilkan keterangan. |
| 1.17.32 | 2 Des 2026 | Judul kartu dan langkah 1 tunai disamakan dengan QRIS ("Menunggu Pembayaran", tanpa kata Tunai). (Ikon centang sempat dipasang di langkah pelacak, dibatalkan: yang dimaksud adalah kartu hero, lihat 1.17.33.) Frame C-07 disamakan. |
| 1.17.33 | 2 Des 2026 | Status Pesanan Hero: varian Menunggu Pembayaran Tunai dihapus (duplikat, judul sama dengan QRIS; tunai cukup mengganti deskripsi), ditambah varian Pembayaran Berhasil (ikon circle-check, success). Varian sekarang: Menunggu Pembayaran, Pembayaran Berhasil, Pesanan Diterima. |
| 1.17.34 | 2 Des 2026 | Ikon kartu Status Pesanan Hero tetap outline (sempat diubah ke solid, dibatalkan). Varian Pembayaran Berhasil memakai ikon circle-check dengan stroke color/icon/success. |
| 1.17.35 | 2 Des 2026 | Item Riwayat: varian Selesai, Pesanan Diterima, Menunggu Pembayaran diganti Lunas (Success) dan Dibatalkan (Error). Banner B-09 memakai label pelacak C-07. Frame C-11 dan chip filter disamakan. |
| 1.17.36 | 2 Des 2026 | Kartu ringkasan item dan baris struk di C-07 hanya tampil setelah pembayaran berhasil (QRIS dan tunai). Properti Keterangan dan Tampilkan keterangan di Baris Ringkasan Status dihapus (tidak terpakai). Frame Menunggu Pembayaran (3 frame) disamakan. |
| 1.17.37 | 2 Des 2026 | Order Tracker: ditambah variant Langkah aktif=0 (semua langkah belum aktif, tanpa jam) untuk C-07 tunai belum tercatat di kasir; variant disusun grid 2x2 agar blok tetap 1280 px. |
| 1.17.38 | 2 Des 2026 | Status Pesanan Hero: ditambah variant Meneruskan Pesanan (ikon refresh-cw, warna netral agar beda dari warning, success, info) untuk C-07 tunai belum tercatat di kasir. Total 4 variant. |
| 1.17.39 | 2 Des 2026 | Komponen Instruksi Tunai (cash-instruction) disamakan dengan wireframe C-06: kartu Kode pesanan (label, kode mono, meja) tanpa badge dan tanpa paragraf; properti Label kode, Kode, Meja. Badge Menunggu Pembayaran dan teks 'Tunjukkan kode ini ke kasir untuk membayar.' dihapus dari komponen. |
| 1.17.40 | 2 Des 2026 | Status Pesanan Hero: ikon variant Meneruskan Pesanan diganti dari refresh-cw ke arrow-right (tetap netral, outline). Jumlah ikon tetap 64. |
| 1.17.41 | 2 Des 2026 | Status Pesanan Hero: variant Meneruskan Pesanan tanpa lingkaran latar dan tanpa ikon statis; hanya ikon loader-circle 32 netral yang berputar (Tailwind `animate-spin`, dimatikan bila pengguna memilih kurangi gerak). Di Figma tampil statis. Menggantikan arrow-right (1.17.40). |
| 1.17.42 | 2 Des 2026 | Kartu Pencatatan Pesanan (T-04): "Pembayaran QRIS" menjadi "Metode bayar untuk QRIS" (sama dengan langkah setup), "Outlet" menjadi "Outlet tujuan", baris "Bayar di kasir" dihapus (bukan data pilihan), teks petunjuk di bawah kartu dihapus (tombol Ganti Kredensial sudah terlihat di kartu sebelahnya). Di halaman T-04 tinggi kartu disamakan dengan kartu Kredensial (dua kolom sejajar, stretch), baris data diberi jarak lebih lega (komponen DS: jarak antarbaris 65, garis pemisah 1px token border/default di bawah dua baris pertama). |
| 1.17.43 | 2 Des 2026 | T-04: teks "Diperpanjang otomatis oleh Ordexa" (di bawah "Token akses aktif s.d. ...") dan teks "Terdeteksi otomatis dari akun Pawoon saat menghubungkan." (kartu Pencatatan pesanan) dihapus. Baris data kartu Pencatatan diratakan ulang (jarak 73), teks token di header koneksi dipusatkan vertikal. |
| 1.17.44 | 2 Des 2026 | S-04: toggle "Integrasi POS Pawoon" dihapus dari drawer Buat/Ubah Paket (9 frame Figma termasuk bantu); Integrasi POS selalu termasuk di semua paket (KT-10) |
| 1.17.45 | 5 Des 2026 | Bagian 7: motion halaman dibuka. Isi halaman memudar masuk dan naik 8px (300ms) di layout dasbor, publik, dan auth; Customer hanya memudar |
| 1.17.46 | 5 Des 2026 | Slicing Sprint 2: bagian 8.7 (header koneksi, label tautan panduan dan tombol Hubungkan) dan qr-card disamakan dengan komponen Figma DS/12; breakpoint `wide` 90rem ditambahkan di tokens/spacing.css |
| 1.17.47 | 5 Des 2026 | Bagian 7: perbaikan gerakan lapisan. Latar memudar, gerakan tutup ditambahkan, drawer tidak lagi menggulir dialog, isi halaman tidak berkedip saat form dibuka, ditutup, atau disimpan |
| 1.17.48 | 5 Des 2026 | T-14: tombol Cocokkan Otomatis selalu aktif (3 frame: hasil pencocokan, semua terhubung, setelah setup) |
| 1.17.49 | 5 Des 2026 | B-05 hasil cocok otomatis menjadi banner sukses; frame T-14 hasil pencocokan disamakan |
| 1.17.50 | 5 Des 2026 | Baris Grup tabel: latar neutral-50, teks caption redup. Tombol Halaman aktif: gaya lembut (latar primary-50, teks primary-700). Komponen Figma disamakan |
| 1.17.51 | 5 Des 2026 | Panel QRIS: logo QRIS di bagian atas kartu QR (semua pembayaran QRIS). Komponen Figma disamakan |
| 1.17.52 | 5 Des 2026 | Toast dengan pesan lebih dari 60 huruf bertahan 6 detik (token duration/toast-long). Variabel dan prototype Figma disamakan |
| 1.17.53 | 5 Des 2026 | Banner setup (B-01, B-02) dipindah ke atas page header; banner lain tetap di bawahnya. Frame Figma sudah sesuai |
| 1.17.54 | 5 Des 2026 | Toast dasbor pindah ke kanan bawah selama banner setup tampil. Frame toast Figma untuk alur setup disamakan |
| 1.17.55 | 5 Des 2026 | B-06 tidak tampil selama banner setup tampil, supaya hanya ada satu ajakan. Frame Figma T-04 baru terhubung disamakan |
| 1.17.56 | 5 Des 2026 | T-05 hasil impor menampilkan deskripsi dan foto dari Pawoon. Frame Figma disamakan |
| 1.17.57 | 5 Des 2026 | T-05 setelah impor: contoh baris dengan grup opsi dari Pawoon. Frame Figma disamakan |
| 1.17.58 | 5 Des 2026 | Produk bervarian: keterangan "n varian" di modal impor dan T-14; grup Varian di T-06 tanpa tombol hapus dan tambah, dengan keterangan di modal. Frame Figma ditambahkan |
| 1.17.59 | 5 Des 2026 | Harga menu terpetakan mengikuti Pawoon: kolom harga terkunci di T-06 dengan keterangan, dan banner info B-04/B-05 menyebut menu yang harganya berubah. Frame Figma disamakan |
| 1.17.60 | 5 Des 2026 | T-06 menampilkan pratinjau data Pawoon saat produk dipilih (foto, deskripsi, grup Varian dan Opsi Tambahan); komponen Unggah Gambar menerima pratinjau titipan halaman. Frame Figma disamakan |
| 1.17.61 | 5 Des 2026 | T-06: teks memuat berwarna primary di bawah dropdown pemetaan; grup Varian diberi keterangan "Mengikuti varian di Pawoon". Frame Figma disamakan |
| 1.17.62 | 5 Des 2026 | T-06: keterangan teks di baris grup Varian dihapus; diganti tombol hapus redup dengan keterangan saat disorot. Frame Figma disamakan |
| 1.17.63 | 5 Des 2026 | T-06: keterangan "Mengikuti harga Pawoon." di bawah harga dihapus; tautan "Batal, pilih dari daftar" memakai warna teks utama. Frame Figma disamakan |
| 1.17.64 | 5 Des 2026 | T-06: teks memuat dan pesan gagal pembacaan Pawoon dipindah ke paling atas form |
| 1.17.65 | 5 Des 2026 | T-05: keterangan "Produk di POS Pawoon tidak ikut terhapus." di konfirmasi hapus menu dihapus. Frame Figma disamakan |
| 1.17.66 | 5 Des 2026 | Banner setup menjadi header dengan deretan lima langkah dan tampil di halaman langkah selama onboarding. Komponen Setup Banner (properti `Tampilkan langkah`) dan 12 frame setup di Figma disamakan |
| 1.17.67 | 5 Des 2026 | Header Koneksi POS memakai logo Pawoon sebagai pengganti tulisan. Figma disamakan |
| 1.17.68 | 5 Des 2026 | P-01 bagian Integrasi POS: judul kotak "POS Pawoon" memakai logo Pawoon; Node Alur mendapat opsi logo. Figma disamakan |
| 1.17.69 | 6 Des 2026 | Istilah pasangan menu diseragamkan menjadi "Terhubung" dan "Belum terhubung"; kolom T-05 dan field T-06 bernama "Produk POS". Figma disamakan |
| 1.17.70 | 6 Des 2026 | T-06 menunggu seluruh data produk Pawoon: spinner, isian termasuk Ketersediaan diredupkan dan terkunci, Simpan nonaktif, lalu semua tampil sekaligus. Frame Figma `T-06 · Tambah Menu (memuat data Pawoon)` ditambahkan |
| 1.17.71 | 6 Des 2026 | Pagination tabel dasbor menjadi 7 data per halaman (grid meja tetap 12, ringkasan tetap 5 dan 4). Figma disamakan |
| 1.17.72 | 6 Des 2026 | Komponen baru DS/12 Baris Kategori (4 varian: Hapus aktif, Hapus tertahan, Mengubah nama, Nama sudah ada) untuk modal Kelola Kategori T-05, dibangun dari Tombol Ikon, Input, dan Tombol. Blok `Blok/Baris Kategori` ditambahkan di Pola Owner. Figma dan kode disamakan. KT-116 |
| 1.17.73 | 7 Des 2026 | Sidebar Owner: nav item "Akun Saya" (ikon user) di atas garis, tombol Keluar di bawah garis, menuju T-16 Akun Saya. T-16 tanpa deskripsi halaman, Email tanpa helper, helper "Minimal 8 karakter." tampil hanya saat fokus dan melayang di jarak antarisian (jarak antarisian kedua kartu seragam 24px, tanpa ruang kosong saat helper tersembunyi). Komponen DS/08 Sidebar varian Owner, 76 wireframe sidebar Owner, dan section `Akun Saya` (4 frame T-16 dan 2 toast) di Figma disamakan. KT-118 |
| 1.17.74 | 7 Des 2026 | T-16 verifikasi email baru: Alert info "Email baru menunggu konfirmasi" dengan Tombol Kecil 28 (Kirim Ulang secondary, Batalkan ghost) di atas isian Data diri; tombol dialog ganti email menjadi "Kirim Tautan". Frame `T-16 · Akun Saya (menunggu konfirmasi email)` dan 4 toast ditambahkan di Figma. KT-118 |
| 1.17.75 | 7 Des 2026 | Panel QRIS: di Midtrans sandbox, klik gambar QR menyalin alamatnya (alat uji simulator), tanpa pemberitahuan. Tampilan tidak berubah, tidak digambar di Figma |
| 1.17.76 | 8 Des 2026 | Slicing C-01 s.d. C-06 dan C-08: Menu Row minimal 104 dengan nama sampai dua baris; Cart Bar berada di bar putih menempel di bawah; Cart Item bermasalah tanpa harga dengan galat dan 'Hapus'; C-08 memakai Hasil Pembayaran + ringkasan. Komponen Figma tidak diubah |
| 1.17.77 | 8 Des 2026 | Slicing C-07, C-09 s.d. C-12: Item Riwayat memuat jam dan metode di baris tanggal; App Bar punya slot aksi (ikon riwayat di C-07); ikon berputar memakai `animate-spinner`; C-10 memakai Layar Error apa adanya. Komponen Figma tidak diubah |
| 1.17.78 | 8 Des 2026 | Toast Customer diberi latar gelap. Jarak halaman Customer dilonggarkan. Komponen Figma (header, baris menu, item keranjang, ringkasan pesanan, status, tracker, struk, item riwayat) dan frame toast C-09 disamakan |
| 1.17.79 | 8 Des 2026 | Badge Habis di Menu Row (C-01) berwarna merah (error). Komponen Figma disamakan |
| 1.17.80 | 8 Des 2026 | C-01 disamakan dengan frame: Menu Row 104 dengan pemisah menjorok, Habis di kanan bawah, Customer Header tanpa garis di posisi awal dan nama usaha memakai h4. Komponen Figma disamakan |
| 1.17.81 | 8 Des 2026 | C-01: chip kategori menyaring daftar, ditambah chip Semua sebagai pilihan awal. Frame Figma disamakan |
| 1.17.82 | 8 Des 2026 | C-01: jarak antar kategori ditambah 16. Frame menu Figma disamakan |
| 1.17.83 | 8 Des 2026 | Kartu QR (T-07) mendapat tombol Salin tautan meja; grid 4 kolom hanya di area lebar. Komponen dan frame Figma disamakan |
| 1.17.84 | 8 Des 2026 | Tombol Salin di Kartu QR jadi ghost. Figma disamakan |
| 1.17.85 | 8 Des 2026 | C-01: batang gulir chip kategori disembunyikan; Figma sudah tanpa batang gulir |
| 1.17.86 | 8 Des 2026 | Customer Header: jarak atas 12 menjadi 20. Komponen dan frame Figma disamakan |
| 1.17.87 | 8 Des 2026 | C-04: pemisah antar bagian memakai warna background (lebih muda). Frame Figma disamakan |
| 1.17.88 | 8 Des 2026 | Kartu QR: salin tautan cukup ikon tanpa teks, grid kembali 4 kolom di 1440. Figma disamakan |
| 1.17.89 | 8 Des 2026 | C-06: ikon tunai diperkecil dan diberi warna; ukuran ikon tak dikenal di C-06 dan Hasil Pembayaran diperbaiki. Frame Figma disamakan |
| 1.17.90 | 8 Des 2026 | Customer Header: jarak di atas chip kategori 20 menjadi 24. Komponen dan frame Figma disamakan |
| 1.17.91 | 8 Des 2026 | Perbaikan: bottom sheet di desktop sejajar dengan frame ponsel (tidak lagi bergeser setengah lebar scrollbar). Figma tidak diubah |
| 1.17.92 | 8 Des 2026 | Perbaikan Customer: bottom sheet tidak melebihi tinggi layar; 404 di bawah alamat usaha berupa halaman Customer; area ketuk Tambah catatan; tombol bawah boleh menyempit di lebar 320; nomor meja tidak turun baris |
| 1.17.93 | 8 Des 2026 | C-01: chip kategori memuat jumlah menu dalam kurung. Frame menu dan Customer Header di Figma disamakan |
| 1.17.94 | 8 Des 2026 | Banner halaman (kuota penuh di T-05 dan T-07) satu tumpukan dengan banner lain, jarak 12 |
| 1.17.95 | 8 Des 2026 | P-01 untuk pengunjung yang sudah masuk: navbar, hero, dan CTA gelap menampilkan "Buka Dasbor"; kartu harga menuju halaman langganan. Navbar Publik di Figma ditambah keadaan sudah masuk |
| 1.17.96 | 10 Des 2026 | Baris Ringkasan Status (DS/11): lebar penuh, ringkasan item di kiri dan tautan "Lihat Struk" didorong ke tepi kanan (`justify-between`). Figma DS/11 disamakan. |
| 1.17.97 | 10 Des 2026 | Banner B-09 di C-01: baris atas berisi kode pesanan dan waktu relatif sejak dibuat ("ODX-0427 · 5 menit lalu", bukan jam), tanpa kata "Pesanan aktif"; baris bawah tetap label pelacak C-07. Frame Figma disamakan. |
| 1.17.98 | 10 Des 2026 | Banner B-09: pesanan Pesanan Diterima hanya tampil 30 menit sejak dibayar lalu hilang sendiri (KT-122). Tidak ada perubahan komponen atau frame Figma. |
| 1.17.99 | 10 Des 2026 | T-03 Detail Pesanan (panel): bagian "Riwayat status" dihapus; panel berhenti di Total. Figma T-03 disamakan. |
| 1.17.100 | 10 Des 2026 | T-03 Detail Pesanan (panel): baris "Pembayaran" dipecah jadi "Pembayaran" (QRIS atau Tunai) dan "Status" (Lunas atau Belum dibayar). Figma T-03 disamakan. |
| 1.17.101 | 10 Des 2026 | T-03 Detail Pesanan (panel): baris "Terkirim ke POS" hanya menampilkan hasilnya (Berhasil, Gagal, Mengirim…), tanpa kode transaksi POS. Figma T-03 disamakan. |
| 1.17.102 | 10 Des 2026 | T-10 Riwayat Pesanan digabung ke T-02: toolbar T-02 mendapat tanggal Dari dan Sampai, header halaman mendapat tombol Ekspor CSV (menggantikan tombol Riwayat Pesanan), subjudul "Pantau pesanan yang masuk. Pesanan dikelola oleh kasir.", teks kosong tanpa kata "hari ini". Figma T-02 disamakan; tiga frame T-10 dihapus dari Figma (disetujui pemilik). |
| 1.17.103 | 10 Des 2026 | T-02: tombol Ekspor CSV dihapus (ekspor hanya di Laporan T-09). Figma T-02 disamakan. |
| 1.17.104 | 11 Des 2026 | T-01 Ringkasan, kartu Pesanan terbaru: badge "Terkirim ke POS" / "Gagal terkirim" diganti badge status pesanan ("Pesanan Diterima" / "Selesai"), sama dengan kolom Status T-02. Figma T-01 disamakan. |
| 1.17.105 | 11 Des 2026 | Badge status pesanan: Selesai memakai warna success (sebelumnya netral); label status tunai di UI sama dengan QRIS ("Menunggu Pembayaran"). Wireframe tetap grayscale (badge abu), warna hanya di Design System. |
| 1.17.106 | 11 Des 2026 | Label status "Menunggu Pembayaran" diganti "Belum Dibayar" di semua tempat yang dilihat pengguna (judul kartu C-07, langkah 1 pelacak, banner B-09, badge struk, label enum). Status tunai memakai label yang sama; deskripsi kartu yang membedakan. Frame dan komponen Figma C-07 disamakan. |
| 1.17.107 | 11 Des 2026 | Tautan "lihat selengkapnya" di dasbor Owner dan Super Admin (Lihat semua, Kelola, Pengaturan, kepala kartu) memakai nada netral: teks `text-secondary`, chevron `icon-secondary`, tetap bergaris bawah saat hover; komponen Tautan Figma dapat varian `Nada=Netral`. Item Perlu Tindakan: ikon dan kalimat mengikuti tingkat (warning, atau error untuk langganan akan berakhir dan masa tenggang), tautan aksi netral. Tautan inline di dalam kalimat dan halaman Customer/publik tidak berubah. |
| 1.17.108 | 11 Des 2026 | Ukuran `display` turun dari 56 ke 48 dan tombol hero P-01 dari 52 ke 44 (permintaan pemilik) supaya teks hero berjarak lega dari gambar di kanannya. Text style Figma `Teks/display` disamakan. |
| 1.17.109 | 11 Des 2026 | Top bar Owner memuat penanda masa coba gratis di sisi kiri: satu kartu abu muda (`bg-hover`, garis `border-default`, teks `text-primary`, bagian penting seperti sisa hari ditebalkan) berisi teks dan tombol kecil secondary (Pilih paket); kartu menjadi warning mulai sisa 3 hari dan error setelah berakhir. Di ponsel hanya badge singkat. Selama masa coba, hanya teks "Masa coba gratis" di kartu nama usaha sidebar memakai `primary-strong`. |
| 1.17.110 | 11 Des 2026 | Komponen baru DS/14 **Poin Ikon** (`public/icon-point`): lingkaran 32 `surface-hover` bergaris `border-default` (netral) berisi ikon 16 `icon-primary` di kiri teks, dipakai blok Fitur ketiga P-01. Item Nomor ikut netral (`surface-hover`, garis `border-default`, angka `text-primary`). Tiga blok Fitur kini memakai gaya poin berbeda: Poin Check (daftar kemampuan), Item Nomor (urutan alur), Poin Ikon (hal yang berbeda). |
| 1.17.111 | 12 Des 2026 | Penanda sisa masa aktif di top bar Owner diperluas dari masa coba ke paket berbayar, memakai kartu yang sama (tanpa komponen baru): abu saat sisa lama dan tanpa tombol, kuning dengan tombol Perpanjang saat sisa 7 hari atau kurang, merah saat Masa Tenggang atau Berakhir. Frame T-01 di Figma disamakan. |
| 1.17.112 | 12 Des 2026 | Aksi di kanan page header dirata tengah terhadap blok judul dan subjudul (sebelumnya rata atas), di semua halaman dasbor. Frame Figma Owner dan Super Admin disamakan |
| 1.17.113 | 12 Des 2026 | DS/12 Kartu Kredensial mendapat keadaan tidak tersimpan: dua input kosong dan tombol Hubungkan (menggantikan teks "tidak tersimpan") |
| 1.17.114 | 12 Des 2026 | DS/07 Status Pill POS: titik Nonaktif dari abu menjadi error |
| 1.17.115 | 12 Des 2026 | B-06 tidak tampil bila semua menu sudah terhubung, karena hanya mengulang toast |
| 1.17.116 | 12 Des 2026 | Pelacak C-07 menjadi 4 langkah dengan tambahan Selesai; Status Pesanan Hero mendapat varian Selesai (circle-check, success). Deskripsi Pesanan Diterima menjadi "Pesananmu sudah sampai di kasir. Tunggu konfirmasinya ya.", ajakan tunggu di meja pindah ke Selesai. Komponen dan frame Figma disamakan |
| 1.17.117 | 12 Des 2026 | `order-tracker` tunai bertukar urutan: Belum Dibayar, Pesanan Diterima, Pembayaran Berhasil, Selesai (mengikuti kasir Pawoon). QRIS tetap. Frame C-07 tunai disamakan; komponen tidak berubah (label per instance) |
| 1.17.119 | 12 Des 2026 | Badge warna error berlabel "Perlu refund" untuk pesanan lunas yang dibatalkan kasir (T-01, T-02, T-03); kolom badge Pesanan terbaru T-01 berlebar tetap (`w-32`). Tidak ada komponen baru |
| 1.17.120 | 12 Des 2026 | T-03 pesanan dibatalkan kasir: peringatan error berisi nominal yang harus dikembalikan, baris Status "Dibatalkan kasir" (bukan "Lunas"). Tidak ada komponen baru |
| 1.17.121 | 12 Des 2026 | DS/06 Input tanggal: bila diberi placeholder, teksnya tampil di dalam kolom selama belum diisi (kolom tanggal bawaan browser tidak bisa menampilkannya). Dipakai filter T-02 "Dari tanggal" dan "Sampai tanggal", sama dengan frame Figma |
| 1.17.122 | 12 Des 2026 | Badge pesanan dibatalkan kasir berlabel "Dibatalkan" (menggantikan "Perlu refund" di 1.17.119), warna error seperti status Dibatalkan |
| 1.17.123 | 12 Des 2026 | DS/06 Input tanggal, minggu, dan bulan menampilkan teks Indonesia di dalam kolom (prop `display`): T-09 "Sabtu, 12 Des 2026", "7 - 13 Des 2026", "Desember 2026"; filter T-02 "12 Des 2026". Kalender yang terbuka tetap mengikuti bahasa browser |
| 1.17.124 | 12 Des 2026 | C-07 kartu Status Pesanan Hero diberi garis tepi tipis 1 px `border/default` (permintaan pemilik), di semua status |
| 1.17.125 | 12 Des 2026 | Input Pencarian di Menu (T-05), Pesanan (T-02), Meja (T-07), dan Tenant (S-02) menyaring daftar sambil mengetik, tanpa Enter (prop `live`). Tampilan tidak berubah |
| 1.17.118 | 12 Des 2026 | Banner B-09 untuk pesanan lunas yang dibatalkan kasir berlabel "Tidak Bisa Diproses" dan hilang 15 menit sejak dibatalkan (KT-46). C-07 state ini memakai Alert error dan Baris Ringkasan Status; tidak ada komponen baru |
| 1.17.126 | 13 Des 2026 | DS/06 Input kata sandi punya tombol mata (Tombol Ikon ghost 32): ikon `eye` saat tersembunyi, `eye-off` saat terlihat, label "Tampilkan kata sandi" / "Sembunyikan kata sandi". Input Rahasia (Secret Key) tidak ikut |
| 1.17.127 | 13 Des 2026 | DS/14 Stepper Registrasi di HP tetap satu baris (jarak dan teks dikecilkan, garis penghubung mengisi sisa lebar). Jarak form P-02 di HP dirapatkan; layar lebar tidak berubah |
| 1.17.128 | 13 Des 2026 | P-02: jarak di sekitar persetujuan syarat jadi 24px di atas (ruang helper kata sandi) dan 20px di bawah, di semua lebar (menggantikan 32px dari 1.17.26), tautan "Masuk" 24px dari tombol. Di layar sentuh area tekan checkbox tetap 44px tanpa menambah jarak |
| 1.17.129 | 13 Des 2026 | P-02: teks "Syarat & Ketentuan Ordexa" di persetujuan digarisbawahi. Belum bertautan (KT-77) |
| 1.17.130 | 15 Des 2026 | Banner B-09 dengan 2 pesanan atau lebih membuka bottom sheet "Pesananmu" (KT-125). Item Riwayat mendapat status pesanan berjalan. Frame dan komponen Figma disamakan. |
| 1.17.131 | 15 Des 2026 | DS/12 Kartu Kredensial: teks bantu "Tersimpan terenkripsi dan tidak ditampilkan utuh." kini tampil juga saat kredensial belum tersimpan (sebelumnya hanya saat tersimpan). Frame T-04 nonaktif dan komponen Figma disamakan. |
| 1.17.132 | 15 Des 2026 | DS/06 Input untuk tanggal, minggu, dan bulan memakai ikon calendar keluarga ikon (ikon bawaan browser disembunyikan) dan seluruh kotak membuka kalender. Lebar kolom tanggal dan bulan di toolbar T-02 dan S-01 dari 176 menjadi 160 (pas untuk teks terpanjang). Frame T-02 disamakan. |
