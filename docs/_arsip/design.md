# DESIGN SYSTEM — Self-Service Food Ordering SaaS (Ordexa)

> Single source of truth tampilan platform. Light mode only, font Manrope, gaya minimalist SaaS. Sesuai PRD v0.7 (8 November 2026) dan disinkronkan dengan file Figma "Ordexa" (wireframe mid-fi: Customer, Admin Tenant/Owner, Super Admin).

## Daftar Isi

1. [Informasi Umum](#1-informasi-umum)
2. [Overview](#2-overview)
3. [Warna](#3-warna)
4. [Tipografi](#4-tipografi)
5. [Spacing & Layout](#5-spacing--layout)
6. [Radius & Elevation](#6-radius--elevation)
7. [Motion & Breakpoints](#7-motion--breakpoints)
8. [Komponen](#8-komponen)
9. [Ikon & Imagery](#9-ikon--imagery)
10. [Aturan Desain](#10-aturan-desain)
11. [Catatan Implementasi Laravel](#11-catatan-implementasi-laravel)
12. [Panduan Eksekusi di Figma](#12-panduan-eksekusi-di-figma)
13. [Riwayat Revisi](#13-riwayat-revisi)

---

## 1. Informasi Umum

| Properti | Nilai |
|---|---|
| **Name** | Self-Service Food Ordering SaaS (Brand: Ordexa) |
| **Version** | 1.17.1 |
| **Source** | PRD v0.7 + Pawoon Open API Specification + file Figma "Ordexa" |
| **Mode** | light only |
| **Style** | Minimalist SaaS: soft rounded, hairline border, satu warna merek (orange) |
| **Mood** | friendly, clean, approachable |
| **Screen type** | Publik (landing, registrasi, masuk, lupa/atur ulang sandi), Customer (mobile, tanpa akun), Owner / Admin Tenant (responsif), Super Admin (responsif). Tidak ada layar kasir maupun dapur (ditangani POS tenant) |
| **Artboard Figma** | Customer 390x844 · Owner / Super Admin / Publik 1440x960 |
| **Platform** | Laravel (Blade) + Tailwind CSS |

---

## 2. Overview

Design system **Ordexa**: whitespace lapang, card putih dengan hairline border, satu warna merek orange `#d4450c` (tanpa secondary) dengan skala shade 50–950, latar putih hangat, dan tipografi Manrope.

Halaman **Design System** di Figma sudah berisi library lengkap: Variables 7 koleksi (178 token), 17 text style, 6 effect style, 64 ikon, dan 116 komponen beserta variannya. Layar wireframe (grayscale, font Inter) **belum** memakai library ini; penerapan ke layar adalah tahap berikutnya. Wireframe menjadi acuan **struktur, ukuran, spacing, nama menu, dan isi layar**; dokumen ini dan library menjadi **lapisan visual** (warna, font, semantic, komponen). Lihat [bagian 12](#12-panduan-eksekusi-di-figma).

Customer (pesan dan bayar lewat QR meja, tanpa akun) hanya punya tampilan mobile; di desktop tampil di tengah dalam frame ponsel. Dasbor Owner dan Super Admin responsif. Platform berdampingan dengan POS tenant (MVP: **Pawoon Open API**, OAuth2 client credentials); kasir, struk dapur, dan alur dapur ditangani POS.

Sejak v1.9.0, pembayaran dibedakan dua jalur: **pembayaran pesanan Customer** (hanya QRIS dan Bayar di Kasir, lihat 8.4) dan **pembayaran langganan tenant** — registrasi, perpanjangan, ganti paket — yang sejak v1.11.0 juga **hanya QRIS** (lihat 8.11). Virtual Account dihapus karena keterbatasan SDM tim.

---

## 3. Warna

### 3.1 Palet inti dan alias token

Satu warna merek saja: **orange `#d4450c`** (fill tombol, teks putih 4,5:1) dengan aksen terang `#ff7438` untuk elemen non-teks. Tidak ada warna secondary. Primary dibuat dalam **skala 11 shade (50–950)**, dan token pendek adalah **alias** ke shade tertentu.

| Token | Hex | Shade | Kegunaan |
|---|---|---|---|
| `primary` | `#d4450c` | primary-600 | **Fill** main CTA, fill chip/tab terpilih, indikator, penanda pesanan baru. **Teks di atasnya putih** (`text-on-primary`) |
| `primary-hover` | `#b43a0a` | primary-700 | Hover tombol primary |
| `primary-pressed` | `#9c3b11` | primary-800 | Pressed / active tombol primary |
| `primary-strong` | `#b43a0a` | primary-700 | **Teks, link, ikon berwarna di atas putih / `primary-50` / `primary-100`** (5,0–5,9:1, AA) |
| `primary-subtle` | `#fff3ed` | primary-50 | Selected row, active nav bg, chip terpilih, banner informasi merek |
| `primary-subtle-hover` | `#ffe6db` | primary-100 | Hover pada elemen `primary-subtle`, track progres |
| `primary-border` | `#ffcdb8` | primary-200 | Border chip/kartu terpilih, divider lembut |
| `text-on-primary` | `#ffffff` | white | Teks di atas fill `primary` (4,5:1, AA) dan `primary-hover` (5,9:1). **Putih di atas aksen `primary-500` hanya 2,7:1, jangan dipakai untuk teks** |
| `text-inverse` | `#ffffff` | white | Teks di atas latar gelap (tombol danger, blok gelap) |

> `button-secondary` (tombol outline putih) hanya nama gaya tombol hierarki, bukan warna secondary. Dokumen ini **tidak punya** warna secondary.

**Alias tambahan** (koleksi Color di Figma, dipakai komponen library):

| Token | Alias ke | Kegunaan |
|---|---|---|
| `icon-primary` / `icon-secondary` / `icon-muted` | neutral-900 / 600 / 500 | Ikon default, ikon sekunder, ikon placeholder |
| `icon-on-primary` | white | Ikon di atas fill `primary` |
| `icon-brand` | primary-700 | Ikon berwarna merek (chevron tautan, ikon terpilih) |
| `icon-success` / `icon-warning` / `icon-error` / `icon-info` | `{status}-strong` | Ikon status (kontras ≥ 3:1 di putih dan subtle) |
| `chart-inactive` / `chart-current` / `chart-compare` / `chart-grid` | neutral-300 / primary-500 / primary-300 / neutral-200 | Grafik batang dan garis grid |
| `text-link` | primary-700 | Teks tautan |
| `text-disabled` | neutral-500 | Teks elemen nonaktif |
| `bg-inverse` | neutral-900 | Blok CTA gelap landing |
| `overlay-scrim` | rgba(28,25,23,.4) | Scrim modal, drawer, panel, sheet |
| `focus-ring` | rgba(212,69,12,.4) | Focus ring |

### 3.2 Skala shade primary (orange, hue ±18°)

| Shade | Hex | Kontras vs putih | Kontras teks gelap `#1c1917` | Dipakai untuk |
|---|---|---|---|---|
| 50 | `#fff3ed` | 1,1 | 16,1 | Latar subtle: nav aktif, chip terpilih, baris terpilih, hero gradasi |
| 100 | `#ffe6db` | 1,2 | 14,7 | Hover subtle, track progres, latar ikon fitur, badge "Paling populer" |
| 200 | `#ffcdb8` | 1,4 | 12,2 | Border elemen terpilih, kartu paket terpilih, divider di atas latar primary |
| 300 | `#ffb08f` | 1,8 | 9,9 | Dekoratif, garis grafik sekunder, ilustrasi (bukan teks) |
| 400 | `#ff9061` | 2,2 | 7,8 | Ilustrasi, bar grafik seri pembanding, dot, skeleton aksen |
| 500 | `#ff7438` | 2,7 | 6,5 | **Aksen terang** (bukan fill teks): bar periode berjalan, ikon aksen, ilustrasi, dot |
| **600** | **`#d4450c`** | **4,5** | **3,9** | **`primary`**: fill tombol, chip/tab terpilih (teks putih) |
| 700 | `#b43a0a` | 5,9 | 3,0 | **`primary-hover`** dan **`primary-strong`**: hover, teks/link/ikon berwarna |
| 800 | `#9c3b11` | 6,9 | 2,5 | **`primary-pressed`**; teks di atas `primary-50/100` bila butuh kontras tinggi |
| 900 | `#753215` | 9,4 | 1,9 | Teks gelap hangat, ilustrasi gelap |
| 950 | `#461d0b` | 14,6 | 1,2 | Latar sangat gelap hangat (jarang dipakai) |

**Pasangan teks-latar** (AA ≥ 4,5:1; ditampilkan sebagai kartu "Lulus"/"Jangan" di halaman Design System Figma):

| Teks | Latar | Kontras | Status |
|---|---|---|---|
| putih | `primary-600` / `primary-700` | 4,5 / 5,9 | Lulus |
| `primary-700` | putih / `neutral-50` / `primary-50` / `primary-100` | 5,9 / 5,6 / 5,4 / 5,0 | Lulus |
| `primary-800` | `primary-50` / `primary-100` | 6,3 / 5,8 | Lulus |
| putih | `primary-500` | 2,7 | **Jangan** |
| `primary-600` | `primary-50` / `primary-100` | 4,1 / 3,8 | **Jangan** (pakai `primary-700` untuk teks) |
| `neutral-900` | `primary-600` | 3,9 | **Jangan** |

Teks `primary-300/400/500` di atas putih juga jangan dipakai untuk teks kecil. Teks `primary-600` di atas putih hanya 4,5:1, pakai `primary-700` untuk teks kecil.

### 3.3 Netral (canvas, teks, garis)

Netral dibuat **bertint hangat tipis** (hue ±30°, saturasi rendah) agar selaras dengan orange dan terasa segar, bukan abu dingin.

| Skala | Hex | Token / kegunaan |
|---|---|---|
| neutral-50 | `#faf9f7` | `background`: canvas utama, area di luar frame ponsel, panel kiri auth |
| neutral-100 | `#f4f2ee` | `surface-hover`: hover row, header tabel, kartu info (info tenant/meja/ringkasan), banner netral |
| neutral-200 | `#e8e5df` | `border`: hairline default (card, divider, tabel, sidebar, topbar) |
| neutral-300 | `#d3cfc6` | `border-strong`: border input, outline radio/checkbox, garis putus-putus "Tambah menu lain", bar grafik non-aktif |
| neutral-500 | `#6f6a62` | `text-muted`: placeholder, caption, disabled |
| neutral-600 | `#54504a` | `text-secondary`: subtitle, label nav non-aktif, meta |
| neutral-900 | `#1c1917` | `text-primary`: heading, body utama |
| white | `#ffffff` | `surface` dan `surface-2` (modal, drawer, panel, dropdown; dibedakan lewat shadow), `text-inverse` |

| Teks | Kontras |
|---|---|
| `text-primary` di `background` | 16,6:1 (AAA) |
| `text-secondary` di `background` | 7,6:1 (AAA) |
| `text-muted` di putih / `background` / `surface-hover` | 5,4 / 5,1 / 4,8 (AA) |
| `border-strong` di putih | 1,6:1: wajib label di atas input dan focus ring jelas |

### 3.4 Semantic

Semantic dipakai hanya untuk status. Orange (primary) dan **warning (amber)** berdekatan, jadi status warning **selalu** memakai ikon dan label teks, dan latar warning memakai `warning-subtle` (kuning krem), bukan `primary-subtle` (oranye muda).

| Status | Utama (fill/ikon/dot) | Subtle (bg) | Border | Strong (teks, hover) | Kegunaan |
|---|---|---|---|---|---|
| Success | `#22c55e` | `#f0fdf4` | `#bbf7d0` | `#15803d` | Dibayar/Lunas, POS terhubung, Terkirim, Terhubung (pemetaan menu), siap/selesai, toggle ON, langganan Aktif |
| Warning | `#f59e0b` | `#fffbeb` | `#fde68a` | `#b45309` | Menunggu pembayaran, menu Ordexa belum punya produk POS (banner T-14), langganan Masa Tenggang / segera berakhir, ditangguhkan |
| Error | `#e11d48` | `#fff1f2` | `#fecdd3` | `#be123c` | Gagal/kedaluwarsa, gagal terkirim, dibatalkan, POS bermasalah, langganan Berakhir/Nonaktif |
| Info | `#3b82f6` | `#eff6ff` | `#bfdbfe` | `#1d4ed8` | Pesanan diterima, sinkronisasi berjalan |

Warna **Utama** cerah dan dipakai untuk fill, ikon, dot, toggle, dan garis aksen, **bukan untuk teks** (kecuali putih di atas Error 4,7:1 pada tombol danger). Teks status memakai **Strong** di atas subtle atau putih (4,8–6,2:1, AA). Error sengaja berwarna rose-crimson agar berbeda dari primary orange.

### 3.5 Filosofi warna

* **Primary** untuk: main CTA per screen, tab/chip/radio terpilih, indikator, penanda pesanan baru, bar periode berjalan. Teks/link berwarna pakai `primary-strong` (700), bukan 500. Latar besar hanya shade 50–100.
* **Tidak ada secondary.** Variasi didapat dari shade primary dan netral; jangan menambah hue baru.
* **Hover** naik satu langkah (600 → 700), pressed 800.
* **Grafik:** bar non-aktif `neutral-300`, periode berjalan `primary-500`, pembanding `primary-300`.
* **Teks** 3 step saja (primary, secondary, muted). **Semantic** hanya untuk status, dan status selalu disertai label teks (tidak hanya warna).

---

## 4. Tipografi

Font: **Manrope** (display dan body), **JetBrains Mono** untuk kode pesanan (`ODX-0431`), ID Pawoon (`#PW-88213`), token. Wireframe memakai Inter sebagai placeholder; Manrope sedikit lebih lebar, jadi pakai auto layout (hug) dan jangan kunci lebar tombol/badge.

| Token | Size | Weight | Line-height | Dipakai untuk |
|---|---|---|---|---|
| `display` | 56 | 800 | 1.05 | Hero landing |
| `h1` | 36 | 700 | 1.15 | Hero section, countdown QRIS, kode pesanan instruksi tunai |
| `h2` | 28 | 700 | 32px | Judul halaman dasbor |
| `kpi` | 28 | 700 | 36px | Angka KPI |
| `h3` | 22 | 600 | 1.3 | Judul kartu besar, nama menu di sheet, total struk |
| `h4` | 18 | 600 | 24px | Judul section/kartu, app bar customer, logo teks |
| `body` | 16 | 400 | 24px | Input customer, paragraf |
| `body-sm` | 14 | 400 | 20px | Teks UI utama: sel tabel, nav, tombol (600), label |
| `label` | 14 | 500 | 20px | Label field, nav, tab |
| `caption` | 12 | 500 | 16px | Badge, helper, meta, header kolom tabel |
| `body-strong` | 16 | 600 | 24px | Judul kartu langkah setup, pertanyaan FAQ |
| `body-sm-strong` | 14 | 600 | 20px | Label tombol, nama menu, judul kecil, item aktif |
| `caption-strong` | 12 | 600 | 16px | Baris grup tabel, label hero |
| `mono` | 14 | 500 (JetBrains Mono) | 20px | Kode pesanan/produk di tabel dan struk, kredensial tersamar |
| `mono-caption` | 12 | 500 (JetBrains Mono) | 16px | Pill kode, kode produk kecil |
| `mono-h4` | 18 | 700 (JetBrains Mono) | 24px | Kode di judul panel detail dan hasil pembayaran |
| `mono-h1` | 36 | 700 (JetBrains Mono) | 1.15 | Kode pesanan di instruksi bayar tunai |

* Tracking: heading `-0.04em` (`-4%`), body `-0.025em` (`-2.5%`).
* Angka (harga, KPI, kuantitas, jam, kode) wajib `tabular-nums`.
* **Format:** harga `Rp22.000` (tanpa spasi, titik ribuan), jam `10.42`, tanggal `6 Nov 2026`.
* Maks 1 judul halaman (h2) per screen. Weight minimal 400. Input customer 16px (cegah zoom iOS), input dasbor 14px.

---

## 5. Spacing & Layout

Base grid **4px** (skala Tailwind). Nilai yang dipakai: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96 (`0.5` = 2px hanya half-step).

| Token | Nilai | Catatan |
|---|---|---|
| `sidebar-width` | 248px | Termasuk border 1px; item nav 216px |
| `topbar-height` | 64px | Garis bawah 1px |
| `page-padding-x` / `y` | 32px | Dasbor; judul halaman mulai di y=96. Customer 20px |
| `card-padding` | 20px | Kompak 16px (banner, baris list) |
| `grid-gap` | 16px | Antar card/KPI (4 × 270 + 3 × 16 = 1128) |
| `section-gap` | 24px | Antar blok |
| `max-content-width` | 1200px | Di artboard 1440 konten efektif 1128px |
| `customer-max-width` | 480px | Frame ponsel di layar lebar (artboard desain 390) |
| `app-bar-height` | 56px | Customer |
| `bottom-bar-height` | 96px | Bar bawah customer (garis atas, total kiri + CTA 196x52) |
| `content-width` | 1128px | Lebar konten dasbor di artboard 1440 |
| `navbar-height` | 72px | Navbar landing |
| `modal-width` / `-destructive` / `-md` / `-lg` | 440 / 480 / 600 / 720px | Lebar modal (lihat 8.10) |
| `toast-width` / `-customer` | 360 / 350px | Toast dasbor / Customer |
| `notification-panel-width` | 376px | Panel notifikasi |
| `auth-panel-width` | 560px | Panel kiri registrasi |

**Dasbor (Owner & Super Admin):** sidebar 248 + topbar 64 + main (mulai x280 y96, lebar 1128, bg `background`). Di bawah `lg` sidebar menjadi drawer dari tombol burger; tabel lebar scroll horizontal di dalam container.

* **Page header:** judul h2 kiri, subjudul body-sm `text-secondary`, aksi utama (button-primary 40px) atau pemilih periode di kanan. Urutan: header → banner → tabs → toolbar → konten.
* **Toolbar:** search 320x40, select 160–200x40 (gap 12), ringkasan rata kanan ("12 menu · 1 habis").
* **Sidebar:** logo Ordexa (wordmark asli, tinggi 24); kartu info 216x56 (Owner: nama usaha + "Paket Basic · aktif"; Super Admin: "Super Admin / Pengelola platform"); nav item 40px (gap 4); garis + tombol **Keluar** di dasar.
* **Topbar Owner:** tanpa pill status POS; kanan: tombol notifikasi 40px (dot bila ada baru), pemisah, avatar inisial 32px + nama + peran "Pemilik". **Topbar Super Admin:** teks "Panel Super Admin" kiri; avatar + "Admin Ordexa / Super Admin" kanan (tanpa lonceng).

**Customer:** satu kolom, tanpa breakpoint, padding 20. Urutan: app bar / customer-header → konten → bar bawah sticky. Frame: `max-w-[480px] mx-auto min-h-dvh bg-surface`, border-x hanya saat viewport lebih lebar; di luar frame bg `background`. Elemen fixed (bar bawah, toast, sheet) dibatasi selebar frame (`fixed left-1/2 -translate-x-1/2 w-full max-w-[480px]`).

**Publik:** Landing 1440: Navbar 72 → Hero → Cara Kerja → Fitur → Integrasi POS → Harga → FAQ → CTA gelap (`neutral-900`) → Footer; section berselang-seling `surface`/`background`. Auth (registrasi 2 langkah, masuk, lupa/atur ulang sandi): split, panel kiri 560 `background` (logo, headline, 3 poin check), panel kanan putih berisi form.

---

## 6. Radius & Elevation

| Token | px | Dipakai untuk |
|---|---|---|
| `sm` | 8 | Logo 32px, thumbnail kecil |
| `md` | 10 | Button, input, select, nav item, tombol ikon (desktop) |
| `lg` | 12 | Card, KPI, banner, tabel, toast, foto menu 64–80, **button dan input Customer** |
| `xl` | 24 | Bottom sheet (sudut atas), modal |
| `full` | 9999 | Badge, tab count, stepper, avatar, toggle, chip |

**Shadow:** `xs` `0 1px 2px rgba(28,25,23,.04)` · `sm` `0 1px 3px rgba(28,25,23,.06)` · `md` `0 4px 12px rgba(28,25,23,.08)` · `lg` `0 8px 24px rgba(28,25,23,.10)` · `xl` `0 16px 40px rgba(28,25,23,.14)` · `focus` `0 0 0 3px rgba(212,69,12,.40)`.

**Elevation:** flat + hairline border. Card, KPI, tabel, banner: border 1px `border`, tanpa shadow. Modal, dialog, drawer, panel, sheet: `shadow.xl` + scrim `rgba(28,25,23,.4)`. Dropdown: `shadow.md`. Toast: `shadow.lg`.

---

## 7. Motion & Breakpoints

Durasi: fast 150ms · base 200ms · slow 300ms (drawer/panel/sheet masuk) · spinner 800ms linear. Easing: standard `cubic-bezier(0.4,0,0.2,1)`. Toast tampil ±3 detik.
Breakpoint: `sm` 640 · `md` 768 · `lg` 1024 · `xl` 1280 · `2xl` 1536 (dasbor dan publik saja; Customer tidak memakainya).
Token Figma (koleksi Motion dan Layout): `duration/fast` 150, `base` 200, `slow` 300, `spinner` 800, `toast` 3000, `loading-min` 300 (ms); `breakpoint/*` sesuai daftar di atas.

---

## 8. Komponen

Nama komponen di Figma memakai pola `Kategori/Nama` (`Tombol/`, `Input/`, `Badge/`, `Nav/`, `Tab/`, `Kartu/`, `KPI/`, `Toggle/`, `Chip/`, `Filter/`, `Select/`, `Banner/`, `Menu/`, `Opsi/`, `ikon/`). Pakai nama kategori yang sama untuk set komponen.

### 8.1 Actions

```yaml
button-primary:
  bg: primary            # fill orange #d4450c
  text: text-on-primary  # teks putih
  height: "40 (dasbor), 36 (kecil), 52 (CTA customer), 44 (compact)"
  radius: "md (dasbor), lg (customer)"
  weight: 600
  size: 14
  hover: primary-hover
  focus: shadow.focus
  disabled: opacity 0.5
button-secondary:        # outline putih, bukan warna secondary
  bg: surface
  border: "1px border-strong"
  text: text-primary
  hover: surface-hover
button-ghost:
  text: text-secondary   # link aksi banner, "Batal"
  hover: surface-hover
button-danger:           # hanya di dialog konfirmasi
  bg: error
  text: text-inverse
  hover: "#be123c"
button-icon:
  size: "32 (baris tabel) | 40 (notifikasi, tutup, back) | tombol '+' menu 32, area tap 44"
  border: "1px border-strong (outline)"
  varian-aksi-baris: "ubah (ikon pensil) dan hapus (ikon tempat sampah): 32x32, radius 10, hanya ikon tanpa teks, wajib aria-label (misalnya 'Ubah meja', 'Hapus meja'); bg surface, hover ubah = surface-hover, hover hapus = error-subtle + border error-border"
  warna-ikon: "ubah = text-primary (17,5:1 di putih); hapus = error-strong #be123c (6,3:1 di putih, 5,7:1 di error-subtle); ikon wajib >= 3:1, border-strong hanya dekorasi"
```

* Footer pasangan aksi: rata kanan di dasbor (secondary kiri, primary kanan); berdampingan penuh lebar di Customer.
* **Loading:** spinner `loader-circle` 16px di kiri label, ukuran tombol tetap, klik dinonaktifkan (`aria-busy`), tampil min 300ms ("Memproses…", "Menyimpan…", "Memverifikasi pembayaran…" untuk status menunggu webhook pembayaran).
* Tombol destruktif di halaman (mis. "Putuskan Integrasi") memakai secondary dengan teks `error`; merah solid hanya di dialog konfirmasi.
* **Tanpa tombol "Simulasi" manual** pada state menunggu konfirmasi pembayaran QRIS: transisi ke state berhasil terjadi otomatis begitu webhook Midtrans diterima — di wireframe/prototipe ditampilkan sebagai transisi berwaktu (after-delay), bukan tombol yang diketuk pengguna.

### 8.2 Forms

```yaml
input:
  bg: surface
  border: "1px border-strong"
  radius: "md (dasbor), lg (customer)"
  height: "44 (form), 40 (search/filter), 52 (customer)"
  padding-x: 12
  size: "14 dasbor / 16 customer"
  focus: "border primary + shadow.focus"
  error: "border error"
  label: "di atas input (14/500); helper di bawah (caption muted); tag kanan 'Opsional' / 'Wajib · pilih 1'"
  prefix: "'Rp' di dalam input harga"
select: "sama dengan input + chevron-down 20px"
textarea: "min-height 80, counter '13/100' kanan bawah"
checkbox: "20px, radius 6; checked fill primary + check putih (text-on-primary)"
radio-row: "radio 24px (terpilih: ring + dot primary), label kiri, '+Rp5.000' kanan, tinggi 44"
toggle: "40x24, full; ON success, OFF border-strong; selalu ada label teks"
quantity-stepper: "104x32 (list/keranjang) | 120x48 (footer sheet); full; border; minus berganti trash saat qty 1; area tap 44"
email-field: "label 'Email untuk struk digital *', helper 'Struk pesanan dikirim ke email ini dan dipakai untuk membuka riwayat transaksi.', required"
secret-input: "setelah disimpan tersamar penuh (boleh 4 karakter akhir, read-only), tidak bisa diintip"
```

### 8.3 Pemesanan Customer

```yaml
customer-header:      # C-01, sticky
  layout: "foto tenant 48 (lg) + nama (h3) + 'Meja 07 · Buka hingga 22.00' (caption) + button-icon Riwayat (ikon jam)"
  below: "category-chips scroll horizontal"
category-chips:
  height: 36
  default: "surface + border-strong"
  selected: "primary-subtle + border primary + teks primary-strong, 600"
menu-row:             # daftar, bukan grid
  height: 104
  layout: "foto 80x80 (lg) | nama 14/600 + deskripsi 2 baris (12 muted) + harga 14/600 | tombol '+' 32"
  separator: "border-bottom"
  in-cart: "'+' berganti stepper kecil"
  sold-out: "baris diredupkan, foto grayscale, badge 'Habis'"
cart-bar-floating:    # halaman menu
  bg: primary, text: text-on-primary
  radius: lg, height: 56, inset 16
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
  height: 88
table-info-card: "surface-hover, lg, 48: 'Meja 07' kiri, nama tenant kanan"
add-more: "kotak garis putus-putus border-strong, lg, 48, '+ Tambah menu lain'"
```

### 8.4 Checkout & Pembayaran (Customer)

**Pemesanan Customer** MVP hanya memakai **QRIS** dan **Bayar di Kasir (Tunai)**. Pembayaran langganan Owner (registrasi, perpanjangan, ganti paket) hanya QRIS — lihat [8.11](#811-pembayaran-langganan-owner--registrasi).

```yaml
order-summary: "surface, border, lg, padding 16; item × qty, catatan, subtotal; total h4 numeric"
payment-method-option:  # C-04
  layout: "radio card penuh lebar: ikon 24 + judul + deskripsi; tinggi min 72"
  default: "border border-strong 1px"            # outline tipis, bukan tebal/hitam
  selected: "border primary 2px + bg primary-subtle"
  qris: "'QRIS' / 'Bayar digital instan via aplikasi e-wallet / m-banking apa saja'"
  kasir: "'Bayar di Kasir' / 'Bayar tunai ke kasir setelah pesanan dibuat'"
qris-panel:             # C-05
  top: "'Selesaikan pembayaran dalam' + countdown 09:42 (h1)"
  qr-card: "border, radius 16, padding 16, QR putih bersih ±290; 'a.n. Kedai Rimbun' di bawah"
  summary: "surface-hover, lg: 'Total bayar' + 'Rp108.000' | 'Kode pesanan' + 'ODX-0427' (mono)"
  steps: "daftar bernomor 1–3 (14, text-secondary)"
  bottom-bar: "button-primary 'Unduh QR' + button-secondary 'Bayar di Kasir' berdampingan"
payment-result:
  success: "check (success) + 'Pembayaran Berhasil' + kode (mono) + 'Lihat Status Pesanan'; tampil otomatis begitu webhook Midtrans sukses, tanpa aksi manual"
  failed: "C-08: alert error ('Pembayaran Gagal' / 'Batas Waktu Habis') + 'Coba Lagi' + 'Bayar di Kasir'; sheet 'Konfirmasi Batal'"
cash-instruction:       # C-06
  badge: "'Menunggu Pembayaran Tunai'"
  code: "kode pesanan mono h1, center"
  text: "'Tunjukkan kode ini ke kasir untuk menyelesaikan pembayaran. Pesanan akan segera diproses dapur setelah kasir memvalidasi transaksi di POS.'"
error-states: "C-10 (QR tidak dikenali, tenant tutup, atau tenant nonaktif karena langganan berakhir): ilustrasi line-art + judul + deskripsi"
```

### 8.5 Status Pesanan, Struk & Riwayat (Customer)

```yaml
order-status-hero:      # C-07
  bg: surface-hover, lg, padding 16
  content: "ikon status 48 | pill kode (mono) kanan-atas | judul (h3 'Pesanan Diterima') | deskripsi"
order-tracker:          # 3 langkah vertikal
  steps: "Menunggu Pembayaran (atau Menunggu Pembayaran Tunai), Pesanan Diterima, Selesai"   # tanpa Diproses dan Siap Disajikan: dapur memakai struk cetak POS di luar sistem
  done: "titik terisi success + garis terisi; label 14/500 + jam 12 muted"
  current: "titik bercincin info, label 600"
  upcoming: "lingkaran kosong border-strong, label muted"
  cancelled: "diganti alert error 'Pesanan Dibatalkan'"
  summary-row: "kartu border lg: '4 item · Rp108.000' | 'Lihat Struk >'"
  bottom-bar: "button-secondary 'Tambah Pesanan' (ORD-9)"
receipt-card:           # C-09
  surface, border, lg, padding 16–20
  header: "logo 48, nama usaha (h3), alamat (12 muted), pill 'Lunas' success"
  divider: "putus-putus 1px border-strong"
  meta: "label muted kiri / nilai 600 kanan: Kode (mono), Meja, Waktu, Metode, Status bayar"
  items: "'2× Es Kopi Susu Aren' + rincian | harga numeric"
  total: "'Total' + nilai h3"
  email-status: "di luar card: check + 'Struk terkirim ke …'; gagal → alert error + kirim ulang"
  bottom-bar: "button-secondary 'Kirim Ulang Struk ke Email'"
history:                # C-11, C-12
  item: "kode (mono) + tanggal + total + status-badge, terbaru di atas; Filter → bottom sheet"
  access: "email-field + button-primary 'Kirim Tautan Akses Riwayat'; sukses: alert 'Tautan akses aman telah dikirim ke email Anda. Tautan berlaku selama 15 menit.'"
```

### 8.6 Pemantauan Pesanan (Owner)

```yaml
orders-page:
  header-right: "button-secondary 'Riwayat Pesanan' saja; subjudul 'Pantau pesanan hari ini. Pesanan dikelola oleh kasir.' (tanpa pill 'Langsung')"
  banner: "banner error bila ada gagal terkirim ('1 pesanan gagal terkirim ke POS setelah beberapa kali percobaan otomatis…' + 'Lihat pesanan >')"
  tabs: "Semua · Aktif · Gagal Terkirim · Selesai (count pill); tidak ada tab Dibatalkan karena pesanan batal dihapus kasir dan tidak terekap"
  toolbar: "search 'Cari kode pesanan' + select 'Semua meja' + select 'Semua status POS'"
  columns: "Pesanan (kode mono + jam) | Meja | Item | Total (rata kanan) | Metode | Status (badge) | Terkirim ke POS (teks) | Aksi"   # tanpa kolom Pembayaran: semua baris sudah lunas; T-10 sama tetapi Waktu menggantikan Item dan chevron menggantikan Aksi
  row: "64px; kolom Aksi seragam: icon button menu titik tiga (32x32) di setiap baris"
  actions-menu: "semua baris: 'Lihat detail'; baris Gagal Terkirim: tambah 'Kirim ulang ke POS'"
  new-order: "border-left 3px primary + bg primary-subtle"
  sync-failed: "border-left 3px error + bg error-subtle"
order-detail-panel:    # T-03, kanan 560
  header: "kode (h4 mono) + status-badge + tutup"
  meta: "label muted / nilai: Meja, Waktu pesan, Email pelanggan, Pembayaran ('QRIS · Lunas'), Terkirim ke POS ('Berhasil · #PW-88213')"
  body: "item + opsi/catatan + total; 'Riwayat' timeline vertikal: Pesanan Diterima, Terkirim ke POS"
  footer: "tidak ada; panel hanya baca (tanpa Ubah Status dan Batalkan Pesanan)"
order-actions-menu:    # PSN-3, popover menu titik tiga di T-02
  items: "'Lihat detail'; khusus baris Gagal Terkirim: + 'Kirim ulang ke POS'"
  behavior: "tidak ada aksi ubah status, batalkan, atau tandai dibayar; pesanan dikelola kasir"
```

**Badge status** (warna / latar subtle):

| Jenis | Nilai |
|---|---|
| Status pesanan | Menunggu Pembayaran / Menunggu Pembayaran Tunai: warning · Pesanan Diterima: info · Selesai: text-secondary + surface-hover · Dibatalkan: error. Dipakai juga di kolom Status T-02 dan T-10 (wireframe: Pesanan Diterima badge outline, Selesai badge abu) |
| Pembayaran (Customer maupun langganan) | Menunggu: warning · Dibayar: success · Gagal / Kedaluwarsa: error · Dikembalikan: netral |
| Langganan tenant | Aktif: success · Masa Tenggang: warning · Berakhir/Nonaktif: error |
| Terkirim ke POS (teks di tabel T-02 dan T-10, tanpa badge) | Berhasil: text-secondary · Gagal: teks 600 warna error, tanpa ikon · Mengirim…: info (sementara, hanya tampil sesaat). Badge di baris itu khusus untuk kolom Status. Tidak ada "—" karena pesanan batal tidak tampil. Daftar Pesanan terbaru di T-01 tetap badge dengan teks lengkap ("Terkirim ke POS" / "Gagal terkirim") karena tanpa header kolom |

### 8.7 Pengaturan POS Kasir (Owner)

Halaman memakai tab **Koneksi · Pemetaan Menu** (tanpa tab Log Sinkronisasi). Alur: belum terhubung → form kredensial → pilih Outlet & Pesanan → terhubung (ringkasan read-only) → nonaktif / putuskan.

```yaml
connection-header: "logo Pawoon 48 + badge ('Terhubung · outlet Kedai Rimbun – Kaliurang') kiri | 'Token akses aktif s.d. 6 Nov 2027' + 'Diperpanjang otomatis oleh Ordexa' kanan"
credentials-form:
  guide: "tautan 'Panduan kredensial Pawoon' → modal"
  fields: "'Application ID *', secret-input 'Secret Key *'"
  action: "button-primary 'Simpan & Hubungkan' (loading saat POST /oauth/token); verifikasi otomatis, TIDAK ada 'Uji Koneksi' (POS-4)"
credentials-card: "kiri: 'Kredensial aplikasi Pawoon' + gembok; Application ID & Secret Key read-only (surface-hover); button-secondary 'Ganti Kredensial'"
connect-step: "'Hubungkan POS: Outlet & Pesanan': select Outlet tujuan (GET /outlets), Tipe penjualan (GET /company-sales-types), Metode bayar QRIS (GET /company-payment-methods); 'Kembali' + primary 'Simpan & Mulai Sinkron'"
connected-card: "kanan: 'Pencatatan pesanan di Pawoon' (Outlet, Tipe penjualan, Pembayaran QRIS, Bayar di kasir) read-only + petunjuk 'Untuk mengubahnya, perbarui data di dasbor Pawoon lalu klik Ganti Kredensial…'; secondary 'Putuskan Integrasi' rata kanan (dialog konfirmasi pakai button-danger)"
connection-badge: "Terhubung success · Gagal error · Belum terhubung / Nonaktif netral"
mapping-table:    # T-14
  columns: "Produk Pawoon (nama + kode · kategori) | Harga | Menu Ordexa (select) | Status"   # baris = produk Pawoon hasil impor
  badge: "Terhubung success · Tidak dihubungkan netral (outline putus-putus, bukan peringatan)"
  summary: "teks kiri toolbar: '64 produk Pawoon · 10 dari 12 menu Ordexa terhubung · tanggal impor'"
  actions: "secondary 'Perbarui Produk dari POS' (hanya bila daftar sudah ada), 'Cocokkan Otomatis' (primary saat baru diimpor, secondary di keadaan lain, nonaktif setelah dijalankan), primary 'Simpan Pemetaan' (nonaktif sampai ada perubahan)"
  banner: "warning hanya untuk menu Ordexa tanpa produk POS (sebut nama menu); info netral untuk hasil cocok otomatis dan produk baru"
  select: "placeholder 'Pilih menu Ordexa' (muted), border solid sama seperti terisi; menu yang sudah dipakai produk lain diberi tanda 'sudah terpakai'"
```

### 8.8 Data & Dasbor

```yaml
card: "surface, border, lg, padding 20; header h4 + tautan 'Lihat semua … >' kanan"
kpi-card: "270x112; label 14 text-secondary, nilai kpi 28/700, meta caption muted"
dashboard:
  owner: "'Perlu tindakan' (maks 3 baris + tautan; setup belum selesai: kartu progres) → 4 KPI → [Pesanan terbaru 5 baris: kode, meja, total, metode, jam, Terkirim ke POS | Menu terlaris 5 + catatan menu habis] → [Pendapatan 7 hari | Status sistem: POS + Langganan]; frame boleh lebih tinggi dari 960"
  super-admin: "4 KPI (Tenant aktif · Tenant baru · Pendapatan langganan · Pesanan; label tanpa nama bulan, mengikuti periode kecuali Tenant aktif) → [Pesanan per hari (bar chart) | Daftar tenant (tenant yang butuh tindakan; item → S-03 detail; maks 4 item 344x72 dua baris: nama + keterangan · tanggal; ditangguhkan, Masa Tenggang, akan berakhir; tanpa status POS)] → Pendaftaran terbaru (maks 4 baris); tanpa count pill; tautan 'Lihat semua >' di pojok kanan atas kartu → S-02; frame 976"
  period: "select 40px di kanan header ('Hari ini' / 'Oktober 2026')"
bar-chart: "non-aktif neutral-300, periode berjalan primary-500, grid hairline, label caption muted"
data-table:
  container: "border, lg, overflow hidden"
  header: "40px, surface-hover, caption 12/500 text-secondary"
  row: "64px, border-bottom, hover surface-hover"
  group-row: "surface-hover, caption ('Kopi · 4 menu')"
  first-cell: "thumbnail 40–44 (sm) + nama 14/500 + sub-baris 12 muted"
  actions: "tombol ikon 32 (ubah, hapus) atau '⋯' → dropdown (item destruktif teks error)"
  rows-per-page: "maks 5 baris per halaman; lebih dari 5 → pagination (grid kartu meja T-07: maks 12 kartu, 4x3)"
pagination:        # semua tabel/daftar panjang di dasbor Owner dan Super Admin
  per-page: 5
  layout: "di bawah tabel, tinggi 56, border-top; kiri: 'Menampilkan 1–5 dari N <jenis data>' (caption, text-secondary); kanan: Sebelumnya · nomor halaman · Berikutnya"
  page-button: "32x32, radius md, angka tabular-nums; aktif: fill primary-600 teks putih; lainnya: ghost"
  prev-next: "tombol ghost dengan teks; nonaktif di halaman pertama / terakhir"
  hidden-when: "total data ≤ 5"
  summary-lists: "daftar ringkasan di dasbor (Pesanan aktif, Menu terlaris, Pendaftaran terbaru) maks 5 item + 'Lihat semua', tanpa pagination"
tabs: "tinggi 40; teks 14 + count pill 24; aktif: teks 600 + garis bawah 2px primary; garis dasar 1px border"
banner: "lebar penuh x 52, ikon info + teks 14 + tautan aksi kanan (600, chevron) berwarna sesuai tema banner (netral: text-primary, merek: primary-strong, success/warning/error: {status}-strong; banner status tidak memakai primary); varian netral, sukses, warning, error. Posisi: bawah page header, atas tabs/toolbar. Warning dan error tidak bisa ditutup; daftar lengkap dan aturan muncul di ATURAN 1.6 (B-01 s.d. B-09)"
setup-banner:      # banner di halaman tujuan langkah setup (urutan: T-12, T-04, T-05/T-06, T-14, T-07)
  progress: "lebar penuh, satu baris, surface-hover + border: 'Langkah n dari 5' (600) · nama langkah (muted) kiri; tautan '← Kembali ke panduan awal' kanan (600, underline)"
  done: "banner sukses (success-subtle): '✓ Langkah n selesai' · 'Berikutnya: nama langkah n+1' + button 'Lanjut ke langkah n+1' + tautan 'Kembali ke panduan awal'; langkah 3 lewat impor: '✓ Langkah 3 dan 4 selesai' · 'Berikutnya: Atur meja dan unduh kode QR' + button 'Lanjut ke langkah 5'; langkah 5: 'Semua langkah setup selesai' + button 'Buka Ringkasan' + tautan 'Lihat panduan awal'"
  color: "progres: tautan text-primary; selesai: tombol fill success-strong + teks putih, tautan success-strong (tidak memakai primary)"
  rule: "hanya tampil bila setup belum selesai dan halaman dibuka dari kartu P-06; tidak tampil dari menu samping"
setup-checklist:   # P-06
  items: "1 Profil usaha & jam operasional · 2 Integrasi POS Pawoon · 3 Daftar menu & kategori (impor dari Pawoon atau manual) · 4 Pemetaan menu ke produk Pawoon (otomatis selesai bila semua menu hasil impor) · 5 Daftar meja & QR"
  card: "1128x88: status 32 | judul 16/600 + deskripsi | aksi 140"
  done: "lingkaran success + check, badge 'Selesai', tombol secondary 'Lihat'"
  next: "langkah pertama yang belum selesai: border primary, nomor primary, tombol primary"
  todo: "nomor dalam lingkaran border-strong, judul text-secondary, tombol secondary"
  progress: "kartu 1128x72: 'n dari 5 langkah selesai' + persen + bar progres 8 (track surface-hover, isi primary)"
qr-card: "T-07 Meja & QR, 270x176, 4 kolom: QR kecil + nama meja (h4); ikon ubah/hapus/unduh; toolbar 'Tambah Meja' + 'Cetak Kode QR' (T-08: pilih layout, pratinjau, unduh PDF); QR container putih, padding 16, lg; meja hasil tambah terbaru diberi badge 'Baru'"
table-add-modal:   # T-07 'Tambah Meja' (dari toolbar maupun empty state), modal 440
  field: "label 'Jumlah meja'; input angka 44px dengan satuan 'meja' (muted) di kanan; placeholder 'Contoh: 3'"
  preview: "kotak surface-hover, lg, padding 12: judul caption 'Meja baru' + daftar nama (14/600), mis. 'Meja 13, Meja 14, Meja 15'; bila lebih dari 5 meja ringkas jadi rentang 'Meja 13 – Meja 40 (28 meja)'; saat kosong '—'"
  quota: "caption muted di bawah pratinjau: 'Sisa kuota: n meja'; jumlah melebihi sisa kuota = input error + pesan, Simpan nonaktif"
  footer: "'Batal' (secondary) + 'Simpan' (primary); Simpan nonaktif sampai jumlah valid (angka bulat ≥ 1)"
  rule: "tidak ada form tambah satu meja dengan nama; nama custom hanya lewat Ubah Meja"
menu-import-modal: # T-05 'Impor Menu dari Pawoon' (tombol secondary di header T-05 + tombol primary di empty state), modal 720
  header: "judul 'Impor Menu dari Pawoon' (h3) + tombol tutup; deskripsi satu baris 14 text-secondary: 'Pilih produk Pawoon yang ingin dijual lewat Ordexa.' (tanpa rincian data yang diambil, supaya microcopy tetap pendek)"
  toolbar: "search 'Cari produk Pawoon' 320 + select 'Semua kategori' (kategori Pawoon) + teks kanan 'N produk Pawoon'"
  table: "border + radius lg, tinggi tetap ±376 lalu digulir (bukan pagination); kolom: checkbox | Produk Pawoon (nama 14/500 + kode caption muted) | Kategori | Harga | Keterangan; checkbox header indeterminate saat sebagian terpilih"
  row-disabled: "baris redup (teks muted, checkbox nonaktif) + keterangan 2 baris caption: 'Sudah jadi menu' + nama menu, atau satu baris 'Harga Rp0 di Pawoon'"
  loading: "isi tabel diganti spinner + 'Mengambil produk dari Pawoon…' + caption 'Biasanya hanya beberapa detik.'; tombol Impor nonaktif"
  footer: "garis atas; kiri caption 'n produk dipilih · Sisa kuota: x menu'; kanan 'Batal' (secondary) + 'Impor n Menu' (primary, nonaktif bila 0 dipilih atau melebihi kuota)"
  result: "menu baru tampil di T-05 dengan deskripsi muted 'Belum ada deskripsi', opsi '—', badge Terpetakan; toast 'n menu diimpor dari Pawoon'"
menu-empty-state: "T-05 belum ada menu: deskripsi satu baris 'Impor produk dari Pawoon atau tambah menu sendiri.' + 2 tombol berdampingan 'Impor dari Pawoon' (primary) dan 'Tambah Manual' (secondary); bila POS belum terhubung: 'Tambah Manual' jadi primary, 'Impor dari Pawoon' disabled, tautan 'Hubungkan POS Kasir untuk impor →'"
menu-header-actions: "header T-05: 'Impor dari Pawoon' (secondary, 176) di kiri 'Tambah Menu' (primary + ikon plus), jarak 12"
report: "T-09: baris toolbar = periode segmented (Harian / Mingguan / Bulanan) rata kiri + pemilih tanggal rata kanan (sejajar tepi kanan tombol Ekspor); dropdown 'Ekspor' (CSV/Excel); KPI + bar chart + tabel menu terlaris"
profile-page: "T-12: form nama usaha, alamat, jam operasional, logo, kontak"
subscription-page: "T-13 'Langganan & Tagihan': kartu paket aktif + subscription-status-chip (Aktif/Masa Tenggang/Berakhir), 'Perpanjang' / 'Ganti Paket', riwayat tagihan; bayar langsung lewat modal QRIS (lihat 8.11); banner Masa Tenggang dengan tombol 'Perpanjang Sekarang' bila langganan lewat jatuh tempo"
notification-panel: "popover 376 dari lonceng; item 72px (judul 14/600, keterangan, waktu); belum dibaca = dot primary; termasuk notifikasi pengingat langganan"
tenant-table:      # S-02
  tabs: "Semua · Aktif · Ditangguhkan · Nonaktif (count)"
  toolbar: "search + 'Semua paket'"
  columns: "Tenant (logo + nama + email) | Paket | Status | Langganan berakhir | '⋯'"   # tanpa kolom Integrasi POS: Super Admin tidak memantau POS tenant
  status: "Aktif success · Ditangguhkan warning · Nonaktif netral"
  actions: "menu aksi baris → Lihat detail, Tangguhkan, Nonaktifkan / Aktifkan kembali; selalu lewat dialog konfirmasi + toast"
tenant-detail: "S-03: kartu Profil usaha, Langganan (baca saja, termasuk status Masa Tenggang bila berlaku) dalam dua kolom 556, ringkasan pesanan; tanpa kartu Integrasi POS; tombol Tangguhkan/Nonaktifkan/Aktifkan di header; tanpa tombol Ubah Paket"
plan-page:         # S-04
  list: "baris/kartu paket (nama, harga, batas, fitur) + 'Buat Paket'"
  drawer: "640: Nama paket, Harga per bulan (prefix Rp), Durasi, Deskripsi (opsional), 'Batas fitur' (Maks. menu & meja + checkbox 'Tanpa batas'), toggle fitur (Integrasi POS Pawoon, Laporan penjualan, Ekspor CSV/Excel), footer 'Batal' + 'Simpan Paket'"
```

### 8.9 Navigasi

```yaml
sidebar-item:
  size: 216x40, radius 10, gap 4
  padding: "ikon di x=12, teks di x=44"
  icon: "20px, stroke 1.5"
  text: "label 14/500, text-secondary"
  hover: surface-hover
  active: "bg primary-subtle, teks + ikon primary-strong, weight 600"
nav:
  owner: "Ringkasan, Pesanan, Menu, Meja & QR, Laporan, Pengaturan POS Kasir, Profil Usaha, Langganan"
  super-admin: "Ringkasan, Tenant, Paket Langganan"
  customer: "tanpa sidebar; Riwayat lewat ikon jam di customer-header"
  footer: "Keluar (ikon + label) di dasar sidebar"
  public-navbar: "72: logo | Cara Kerja, Fitur, Integrasi POS, Harga, FAQ | 'Masuk' (ghost) + 'Daftar Sekarang' (primary)"
```

### 8.10 Feedback & State

```yaml
badge: "full, tinggi 24, padding-x 12, caption 12/500; default surface-hover + text-primary"
modal: "radius xl, shadow.xl, scrim, padding 24; lebar 440 (konfirmasi, meja, grup opsi), 480 (dialog destruktif), 600–880 (panduan, QRIS langganan)"
drawer: "640, tinggi penuh, menempel kanan: header (judul + tutup) | isi scroll | footer aksi; padding 24"
side-panel: "560, struktur sama dengan drawer (detail pesanan)"
bottom-sheet: "selebar frame, sudut atas xl, handle 36x4; tinggi ±272 (konfirmasi), ±488 (filter), ±760 (detail item)"
toast:                  # warna mengikuti hasil, bukan netral gelap
  variants: "success (berhasil) | error (gagal) | warning | info"
  bg: "{status}-subtle"
  border: "1px {status}-border"
  icon: "lingkaran 20 fill {status}-strong + glyph putih (check / silang / ! / i)"
  text: "14/500 text-primary; judul singkat boleh 14/600 warna {status}-strong"
  radius: lg
  shadow: lg
  size: "360x56 dasbor (pojok kanan atas, 32 dari kanan, 80 dari atas) | 350x56 customer (di bawah status bar, inset 20)"
alert: "radius md, padding 12/16, border 1px semantic, bg semantic-subtle, ikon 16–20, teks body-sm"
status-pill-pos: "pill 24 surface-hover, dot 8 + caption; terhubung dot success, belum terhubung dot outline"
confirm-dialog: "judul h4 + penjelasan + [alasan] + footer 'Batal/Kembali' kiri, primary/danger kanan; dipakai untuk hapus menu/meja, putuskan integrasi, tangguhkan/nonaktifkan tenant"
empty-state: "ilustrasi line-art monokrom + judul h4 + deskripsi + aksi; varian: belum ada menu/meja/pesanan/data laporan/notifikasi/paket, tidak ada gagal terkirim"
```

### 8.11 Pembayaran Langganan (Owner & Registrasi)

Komponen khusus untuk pembayaran langganan tenant (P-03 Registrasi: Paket & Pembayaran, dan T-13 Langganan & Tagihan). Metodenya **hanya QRIS**: tidak ada langkah pilih metode atau pilih bank, dan tidak ada Virtual Account di MVP (keterbatasan SDM tim).

```yaml
subscription-qris-modal:   # P-03 'Bayar & Aktifkan Akun', T-13 'Perpanjang' / 'Lanjut ke Pembayaran'
  open: "tombol bayar langsung membuka modal ini (tanpa modal pilih metode)"
  layout: "modal 600, judul 'Bayar Langganan' + subjudul paket dan periode; isi mengikuti qris-panel (8.4): countdown (h1), kotak QR, 'a.n. Ordexa', ringkasan Total"
  note: "verifikasi otomatis lewat webhook Midtrans; tidak ada tombol 'Simulasi' manual — transisi ke modal berhasil terjadi otomatis setelah webhook diterima"
subscription-status-chip:  # T-01 (blok Status sistem), T-13, S-02, S-03
  aktif: "badge success, label 'Aktif'"
  masa-tenggang: "badge warning, label 'Masa Tenggang'; selalu disertai tombol aksi 'Perpanjang Sekarang' di dekatnya, tidak hanya warna"
  berakhir: "badge error, label 'Berakhir'; dasbor Owner dibatasi ke T-13 saja selama status ini"
```

---

## 9. Ikon & Imagery

* **Lucide** outline, `stroke-width: 1.5`. Ukuran 20 default, 16 (stepper, chevron, badge), 24 (back, radio).
* Nama layer Figma `ikon/…` → Lucide: plus, minus, search, `chevD` chevron-down, `chevR` chevron-right, `back` arrow-left, `keluar` log-out, trash → trash-2, info, check, close → x, notifikasi → bell, riwayat → history, edit → pencil.
* Ikon nav (wireframe masih kotak placeholder): Ringkasan `layout-dashboard`, Pesanan `receipt`, Menu `utensils`, Meja & QR `qr-code`, Laporan `chart-column`, Pengaturan POS Kasir `plug`, Profil Usaha `store`, Langganan `credit-card`; Super Admin: Tenant `building-2`, Paket Langganan `layers`.
* **Library ikon:** 64 komponen `Ikon/<nama lucide>` (20×20, stroke 1,5, warna `color/icon/*`) di section DS/05 halaman Design System; pakai nama yang sama di kode.
* **Imagery:** foto makanan asli, thumbnail persegi (64–80, radius 12), hero sheet 4:3, tanpa filter gelap. Placeholder wireframe (kotak silang abu) diganti foto. Empty state: line-art monokrom.

---

## 10. Aturan Desain

**Jangan:**
* Dark mode atau tombol switch tema.
* Lebih dari 1 primary button per screen (kecuali landing: satu per section, dan wizard registrasi: satu per langkah).
* Layar kasir, dasbor dapur, atau akun staf kasir/dapur.
* Metode bayar digital selain QRIS di MVP, baik untuk pemesanan Customer maupun langganan tenant (tidak ada Virtual Account, e-wallet terpisah, atau langkah pilih bank).
* Registrasi/login berpassword untuk **Customer** (Owner dan Super Admin tetap punya login bersama).
* Menampilkan Application ID / Secret Key Pawoon plaintext setelah disimpan.
* Tombol "Uji Koneksi" terpisah (POS-4), dan pilihan outlet/tipe/metode yang bisa diedit di tampilan Terhubung.
* Tombol "Simulasi" manual pada state menunggu pembayaran QRIS — transisi ke sukses harus otomatis mengikuti webhook, bukan diketuk pengguna.
* Menandai status hanya dengan warna atau gaya garis; selalu ada label teks.
* Aksi operasional pesanan di dasbor Owner (ubah status, batalkan pesanan, tandai dibayar). Tab Pesanan murni pemantauan; satu-satunya aksi selain Lihat detail adalah Kirim ulang ke POS untuk baris berstatus Gagal.
* Menambah warna secondary atau hue baru.

**Selalu:**
* Focus ring (`shadow.focus`) di semua elemen interaktif.
* Touch target mobile ≥44px (tombol '+', stepper, ikon 32px: perluas area tap).
* `tabular-nums` untuk harga, kuantitas, jam, kode; harga `Rp22.000`.
* State loading pada tombol untuk setiap aksi async.
* Kode pesanan (`ODX-xxxx`) selalu `JetBrains Mono`.
* Teks berbahasa Indonesia; "kamu" untuk Customer, netral untuk dasbor.
* Pertahankan varian state tiap layar di Figma: normal, kosong, gagal, sukses (toast).
* Outline kartu non-terpilih (metode pembayaran Customer, paket, dsb.) selalu tipis (`border-strong` 1px) — tebal/berwarna hanya untuk kartu yang sedang terpilih.
* Di Figma, **Clip content mati** pada frame layar, card, banner, toast, modal, drawer, dan sheet agar shadow dan focus ring tidak terpotong. Hanya container yang memang harus memotong isi (tabel bersudut membulat, chip scroll horizontal, daftar scroll) yang tetap menyala.

---

## 11. Catatan Implementasi Laravel

* **Layout:** Blade di `resources/views/layouts/` (`public`, `auth`, `customer`, `dashboard`) dan `resources/views/components/` (`x-button`, `x-input`, `x-select`, `x-toggle`, `x-badge`, `x-tabs`, `x-kpi`, `x-banner`, `x-toast`, `x-drawer`, `x-side-panel`, `x-modal`, `x-bottom-sheet`, `x-table`, `x-stepper`, `x-chip`, `x-empty-state`).
* **Customer frame:** `layouts/customer.blade.php` dengan `mx-auto w-full max-w-[480px] min-h-dvh bg-white border-x border-[#e8e5df]`.
* **Pawoon OAuth2:** model `IntegrasiPos` dengan cast `encrypted`; Laravel Http Client untuk `POST /oauth/token`, outlets, sales types, payment methods, submit order; token diperpanjang otomatis.
* **Midtrans:** satu service dipakai untuk QRIS Customer dan QRIS langganan tenant; webhook tunggal membedakan jenis transaksi lewat `jenis_pembayaran` pada entitas `pembayaran` (lihat PRD Bab 8).
* **Riwayat Customer:** `URL::temporarySignedRoute('customer.history', now()->addMinutes(15), ['email' => $email])`.
* **Tailwind:** daftarkan `primary-50…950` dan `neutral-50…900` di `theme.extend.colors` (alias `primary` = 600, `primary-hover` = 700, `primary-pressed` = 800, `primary-strong` = 700, `primary-subtle` = 50, `primary-subtle-hover` = 100, `primary-border` = 200; tanpa `secondary`; `primary-500` hanya aksen non-teks); radius `sm 8 / md 10 / lg 12 / xl 24`; sidebar `w-[248px]`; font Manrope. Ekspor ke CSS variables selaras dengan Figma Variables.

---

## 12. Panduan Eksekusi di Figma

Library di halaman **Design System** sudah lengkap. Layar wireframe belum memakainya. Section disusun dalam 5 kolom: fondasi, komponen dasar, navigasi & data, overlay & Customer, pola Owner/Super Admin/Publik.

| Section | Isi |
|---|---|
| DS/00 Cover · DS/00 Panduan Pemakaian | Versi, jumlah token/komponen, aturan pemakaian, indeks komponen (nama, node ID, varian, properti) |
| DS/01–DS/03 | Warna (primitif + semua alias), tipografi (17 style), spacing, layout, radius, bayangan, motion, breakpoint |
| DS/05 Ikon | 64 komponen `Ikon/<nama lucide>` |
| DS/06 Actions · DS/07 Forms | Tombol (dasbor, Customer, ikon, kecil), tautan, grup tombol; input, pencarian, select, textarea, input rahasia, checkbox, radio, toggle, opsi baris, stepper, unggah gambar, chip |
| DS/08 Feedback | Badge, status pill POS, count pill, alert, banner, setup banner, toast, spinner, progress bar, empty state |
| DS/09 Navigasi | Logo, nav item, tab, segmented, pagination, dropdown, tombol notifikasi, sidebar, top bar, navbar publik |
| DS/10 Data Display | Avatar, kartu, KPI, foto menu, sel/baris/tabel, grafik batang, item daftar, item notifikasi, baris info |
| DS/11 Overlay | Scrim, modal, dialog konfirmasi, drawer/side panel, bottom sheet, panel notifikasi |
| DS/12–DS/15 | Pola Customer, Owner, Super Admin, Publik & Auth (disusun dari komponen dasar) |

**Aturan pakai:**
1. Bangun layar dari instance komponen; jangan menggambar ulang atau detach.
2. Warna, radius, spacing, dan ukuran layout terikat variabel; di kode pakai code syntax variabel (`var(--…)`), bukan hex.
3. Ikon diganti lewat properti swap "Ikon". Properti teks hanya untuk teks yang seragam di semua varian; teks lain diubah langsung di layer bernama (Judul, Deskripsi, Pesan, Label, Nilai).
4. Frame bergaris putus-putus (Konten, Form, Placeholder) adalah slot yang diganti isi sebenarnya.
5. Kapan state, banner, atau toast muncul diatur di ATURAN_DAN_KONDISI.md.

**Urutan penerapan ke layar:** shell dulu (Sidebar, Top Bar, Customer Header/App Bar, Navbar Publik), lalu per layar dengan auto layout, mengikuti struktur wireframe yang sudah disetujui.

**Pemetaan wireframe → token:**

| Wireframe | Peran | Token |
|---|---|---|
| `#1a1a1a` solid (tombol utama, CTA bawah) | aksi utama | `primary` (fill) + teks `text-on-primary` |
| `#1a1a1a` (blok CTA landing) | latar gelap | `neutral-900` + `text-inverse` |
| `#1a1a1a` (toast) | umpan balik | `{status}-subtle` + border + ikon status (sukses/error) |
| `#1a1a1a` outline tebal (dipakai sebelum revisi) pada kartu metode bayar/paket terpilih | terpilih | `primary` 2px + `primary-subtle` bg; kartu **tidak terpilih** memakai `border-strong` 1px tipis, bukan outline tebal |
| nav aktif: bg `#ececec` + teks tebal | nav aktif | `primary-subtle` + `primary-strong` 600 |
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

## 13. Riwayat Revisi

| Versi | Tanggal | Deskripsi |
|---|---|---|
| 1.0.0 | 10 Okt 2026 | Draf inisial. |
| 1.2.0 | 15 Okt 2026 | Penyesuaian PRD v0.4 (mobile frame, POS generic). |
| 1.3.0 | 6 Nov 2026 | Disesuaikan PRD v0.6: brand Ordexa, Pawoon OAuth2, tanpa uji koneksi, pemetaan outlet/tipe/metode, email checkout wajib. |
| 1.4.0 | 6 Nov 2026 | Sinkron dengan file Figma Ordexa: ukuran layout, radius, tinggi kontrol, nama menu, komponen dan layar semua aktor. |
| 1.6.0 | 6 Nov 2026 | Primary orange `#ff7438` tanpa secondary; skala shade 50–950; teks di atas primary gelap; netral tint hangat; semantic + border/strong. |
| 1.7.0 | 6 Nov 2026 | Dipangkas: audit Figma dan tabel ketidaksesuaian dihapus, detail komponen diringkas. |
| 1.7.1 | 6 Nov 2026 | Pasangan teks-latar jadi tabel; kartu kontras Figma dirapikan (Lulus/Jangan). |
| 1.8.0 | 6 Nov 2026 | Primary jadi `#d4450c` (primary-600) dengan teks putih 4,5:1; `#ff7438` jadi aksen non-teks; hover 700, pressed 800; tabel kontras diperbarui. |
| 1.8.1 | 6 Nov 2026 | Semantic dibuat lebih cerah (Utama untuk fill/ikon, Strong untuk teks); error jadi rose-crimson agar beda dari primary. |
| 1.8.2 | 6 Nov 2026 | Toast mengikuti status (sukses hijau, gagal error, warning, info), bukan neutral gelap. |
| 1.8.3 | 6 Nov 2026 | Disinkronkan dengan halaman Design System Figma: alias Tailwind primary 600/700/800, hover 600→700 dan pressed 800, check checkbox putih, status Variables/Styles di bagian 2 dan 12. |
| 1.9.0 | 8 Nov 2026 | Disesuaikan PRD v0.7: pembayaran langganan tenant (P-03, T-13) jadi QRIS + Virtual Account multi-bank (8.11); status langganan Aktif/Masa Tenggang/Berakhir (3.4, 8.6, 8.8); outline kartu non-terpilih dipertegas tipis (`border-strong` 1px) di 8.4/8.11/10; tombol "Simulasi" manual dihapus dari aturan desain — transisi sukses pembayaran otomatis via webhook. |
| 1.10.0 | 9 Nov 2026 | Tab Pesanan Owner (T-02, T-03) jadi pemantauan murni: kolom Pembayaran dan Status dihapus, tab Dibatalkan dihapus, pill Langsung dihapus, aksi lewat menu titik tiga (Lihat detail, Kirim ulang ke kasir), panel detail hanya baca, modal batal diganti order-actions-menu. |
| 1.10.1 | 9 Nov 2026 | Pemetaan menu (T-14) dibalik: baris = produk Pawoon, dropdown = menu Ordexa; status Terhubung / Tidak dihubungkan; ringkasan jumlah, banner hanya untuk menu Ordexa tanpa produk POS, tombol Perbarui Produk dari POS. |
| 1.10.2 | 9 Nov 2026 | Aturan pagination: tabel dan daftar panjang di dasbor Owner dan Super Admin maksimal 5 data per halaman; komponen `pagination` ditambahkan di 8.8. |
| 1.10.3 | 9 Nov 2026 | Pill status POS dihapus dari topbar Owner; daftar Pesanan aktif di Ringkasan (T-01) tanpa status pesanan lama (Diproses, Siap Disajikan), hanya status Ke kasir. |
| 1.10.4 | 9 Nov 2026 | Ringkasan Owner (T-01) disusun ulang: blok Perlu tindakan menggantikan banner tunggal, Pesanan terbaru tanpa status pesanan, kartu Status sistem (POS + Langganan) menggantikan Integrasi POS. |
| 1.10.5 | 9 Nov 2026 | Pengecualian pagination: grid kartu meja T-07 maksimal 12 kartu per halaman (4x3). |
| 1.10.6 | 9 Nov 2026 | Dokumentasi Buttons di Figma: ditambah varian icon button Ubah dan Hapus (hanya ikon, tanpa teks) beserta warna ikon dan kontrasnya. |
| 1.10.7 | 10 Nov 2026 | Halaman Log Sinkronisasi (T-11) dihapus: tab Pengaturan POS Kasir jadi dua (Koneksi, Pemetaan Menu); komponen `sync-log-table` dihapus; log tetap dicatat di basis data. |
| 1.10.8 | 10 Nov 2026 | Status Diproses dan Siap Disajikan dihapus (dapur memakai struk cetak POS di luar sistem): pelacak C-07 jadi 3 langkah, filter riwayat C-11 dan badge status disesuaikan. |
| 1.10.9 | 10 Nov 2026 | Kolom "Pesanan Okt" dihapus dari tabel S-02 (angka pesanan sudah ada di S-01); kolom tabel jadi Tenant, Paket, Status, Langganan berakhir, Integrasi POS, aksi. |
| 1.10.10 | 10 Nov 2026 | Kolom "Ke kasir" diganti "Terkirim ke POS" dengan nilai Berhasil atau Gagal (Mengirim… hanya sementara); filter jadi "Semua status POS", menu jadi "Kirim ulang ke POS"; percobaan ulang otomatis berjeda bertahap sampai batas waktu (bukan 3 kali). |
| 1.10.11 | 10 Nov 2026 | Nilai kolom Terkirim ke POS di T-02 dan T-10 memakai badge (Berhasil success, Gagal error tanpa ikon), bukan teks biasa. |
| 1.10.12 | 10 Nov 2026 | Daftar Pesanan terbaru di T-01 ikut memakai badge (dot dan ikon info dihapus), dengan teks lengkap karena tanpa header kolom. |
| 1.10.13 | 10 Nov 2026 | Ditambah spesifikasi setup-banner (banner progres dan "Langkah n selesai") di halaman tujuan langkah setup, beserta kondisi munculnya. |
| 1.10.14 | 10 Nov 2026 | Spesifikasi banner dirapikan: posisi, varian sukses, warning/error tidak bisa ditutup, merujuk daftar banner B-01 s.d. B-09 di ATURAN 1.6; teks setup-banner disamakan dengan Figma. |
| 1.11.0 | 10 Nov 2026 | Virtual Account dihapus dari pembayaran langganan (keterbatasan SDM tim): P-03 dan T-13 langsung ke modal QRIS tanpa pilih metode atau pilih bank; komponen payment-method-option-langganan, bank-select-list, va-panel, dan logo bank dihapus, diganti subscription-qris-modal (8.11). 11 frame Figma dihapus (3 di Registrasi, 8 di Langganan). |
| 1.12.0 | 11 Nov 2026 | Tabel T-02 dan T-10 ditambah kolom Status (badge Pesanan Diterima / Selesai); kolom Terkirim ke POS kembali teks biasa (Berhasil muted, Gagal tebal) agar badge hanya untuk status pesanan. Menu belum dipetakan tidak tampil di menu Customer; teks banner menu belum dipetakan di T-05 dan T-14 disesuaikan. |
| 1.13.0 | 12 Nov 2026 | S-02: kolom Integrasi POS dan filter "Semua status POS" dihapus (status POS ada di S-01 dan S-03). S-03: tombol Ubah Paket dihapus; Super Admin tidak mengganti paket tenant, ganti paket hanya oleh Owner di T-13. |
| 1.14.0 | 12 Nov 2026 | Super Admin tidak memantau integrasi POS (PLT-6 dihapus): KPI S-01 jadi Tenant aktif, Tenant baru, Pendapatan langganan, Pesanan; item POS dihapus dari Perlu perhatian; kartu Integrasi POS dihapus dari S-03 (Profil usaha dan Langganan jadi dua kolom). |
| 1.14.1 | 12 Nov 2026 | S-01: Perlu perhatian maks 4 item ringkas (dua baris) dan Pendaftaran terbaru maks 4 baris; tautan "Lihat semua" pindah ke pojok kanan atas kartu. |
| 1.14.2 | 12 Nov 2026 | Kartu "Perlu perhatian" di S-01 diganti nama "Daftar tenant"; tiap item membuka S-03 detail tenant, "Lihat semua" membuka S-02. |
| 1.15.0 | 20 Nov 2026 | Tambah meja (T-07) diganti dari form satu meja menjadi input jumlah meja: komponen `table-add-modal` (8.8) dengan pratinjau nomor lanjutan dari nomor tertinggi dan info sisa kuota paket. |
| 1.16.0 | 22 Nov 2026 | Microcopy dipersingkat (modal Tambah Meja tanpa helper, 'Meja baru', 'Sisa kuota: n meja'; modal impor tanpa rincian data yang diambil). Impor menu dari Pawoon: komponen `menu-import-modal`, `menu-empty-state`, dan `menu-header-actions` (8.8); urutan onboarding jadi profil, POS, menu, pemetaan, meja (`setup-checklist`, `setup-banner`), termasuk banner "Langkah 3 dan 4 selesai". |
| 1.17.0 | 22 Nov 2026 | Library Figma dilengkapi: 64 ikon, 116 komponen dengan varian (Actions, Forms, Feedback, Navigasi, Data Display, Overlay, pola Customer, Owner, Super Admin, Publik & Auth), alias warna ikon/grafik/tautan/nonaktif, 7 text style tambahan (strong dan mono), koleksi Motion dan token layout tambahan, serta section Panduan Pemakaian dan indeks komponen. Bagian 2, 3.1, 4, 5, 7, 9, dan 12 disesuaikan. |
| 1.17.1 | 22 Nov 2026 | Logo Ordexa memakai aset asli (varian Wordmark dan Mark). Aksi pada banner, setup banner, dan item Perlu tindakan mengikuti warna tema (tombol Tombol Kecil Success untuk setup banner selesai). Section library ditata 5 kolom. |
