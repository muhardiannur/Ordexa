# Modul Super Admin: Ringkasan dan Tenant (S-01, S-02, S-03)

Super Admin memantau penggunaan platform dan mengelola status tenant (tangguhkan, nonaktifkan, aktifkan kembali). Super Admin **tidak** melihat integrasi POS tenant, tidak melihat kredensial, dan tidak mengganti paket tenant.

| Kode | Halaman | Tipe | Device | Aktor | Rute |
| --- | --- | --- | --- | --- | --- |
| S-01 | Dashboard Platform (Ringkasan Penggunaan) | Halaman penuh | Desktop | Super Admin | `/admin` |
| S-02 | Daftar Tenant | Halaman penuh + dialog konfirmasi | Desktop | Super Admin | `/admin/tenant` |
| S-03 | Detail Tenant | Halaman penuh | Desktop | Super Admin | `/admin/tenant/{id}` |

Sprint: 4 (S-01 Penting, boleh digeser). Kode: `SuperAdmin\DashboardController`, `SuperAdmin\TenantController`, `routes/super_admin.php` (prefix `/admin`, middleware `auth`, `role:super-admin`), layout `admin`; view `super-admin/dashboard`, `super-admin/tenants/{index,show}`.

Navigasi Super Admin: sidebar **Ringkasan Penggunaan, Tenant, Paket Langganan**; tombol Keluar di bawah sidebar; top bar hanya nama dan avatar (tanpa dropdown, tanpa lonceng). Setiap halaman hanya punya state sukses dan kosong; **tidak ada state gagal**.

---

## 1. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| PLT-1 | Super Admin login ke dasbor (login di [login-sandi.md](../publik/login-sandi.md)) | Wajib |
| PLT-2 | Super Admin melihat daftar tenant beserta status langganannya | Wajib |
| PLT-3 | Super Admin mengaktifkan, menonaktifkan, atau menangguhkan tenant | Wajib |
| PLT-5 | Super Admin melihat ringkasan penggunaan (tenant aktif, tenant baru, pendapatan langganan, jumlah pesanan) pada periode yang dipilih | Penting |
| PLT-6 | **Dihapus 12 Nov 2026.** Super Admin tidak memantau integrasi POS; kendala POS ditangani Owner lewat Pengaturan POS Kasir, Ringkasan, dan notifikasi. Nomor dipertahankan | — |

PLT-4 (paket) ada di [paket.md](paket.md).

---

## 2. Alur

```mermaid
flowchart TD
  P04["P-04 Login"] --> S01["S-01 Dashboard Platform"]
  S01 -->|"item di kartu Daftar tenant"| S03["S-03 Detail Tenant"]
  S01 -->|"Lihat semua (Daftar tenant / Pendaftaran terbaru)"| S02["S-02 Daftar Tenant"]
  S02 -->|"Lihat detail"| S03
  S02 -->|"Tangguhkan atau Nonaktifkan"| DLG["Dialog konfirmasi dan alasan"]
  DLG -->|"Ya"| S02
  S03 -->|"Tangguhkan atau Nonaktifkan"| DLG
  S01 -->|"menu samping, Paket Langganan"| S04["S-04 Paket Langganan"]
```

---

## 3. S-01 Ringkasan Penggunaan

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada data | `S-01 · Ringkasan Penggunaan` | Platform punya tenant | Empat KPI: Tenant aktif ("dari n tenant terdaftar"), Tenant baru (dibanding periode lalu), Pendapatan langganan (total pembayaran paket lunas), Pesanan (seluruh tenant, dibanding periode lalu). Grafik pesanan per hari, kartu Daftar tenant, Pendaftaran terbaru, pilihan periode | Item Daftar tenant: S-03 tenant itu. Lihat semua: S-02 |
| Kosong | `S-01 · Ringkasan Penggunaan (kosong)` | Belum ada tenant | KPI nol (Pendapatan "Rp0 · Belum ada pembayaran"), empty state | — |

Aturan:
- **Periode:** satu bulan kalender (frame "Oktober 2026", parameter `bulan`). Tenant baru, Pendapatan langganan, Pesanan, dan grafik mengikuti bulan terpilih, dibandingkan dengan bulan sebelumnya. Tenant aktif selalu kondisi terkini. Label KPI tidak menyebut bulan (bukan "Pesanan bulan ini").
- Kartu **Daftar tenant** (dulu "Perlu perhatian") hanya tenant yang butuh tindakan: Ditangguhkan, langganan Masa Tenggang, atau akan berakhir dalam 30 hari **[Usulan]**. Urut paling mendesak. **Maksimal 4 item**, tanpa angka di samping judul; "Lihat semua" pojok kanan atas ke S-02. Item dua baris: nama tenant, lalu keterangan dan tanggal. Menekan item membuka S-03 tenant itu (di prototype semua ke satu contoh S-03).
- Kartu **Pendaftaran terbaru**: maksimal 4 tenant terbaru (tenant, paket, tanggal daftar, status), "Lihat semua" ke S-02.
- Frame setinggi 976 agar kedua kartu muat.
- **Tidak ada status integrasi POS** (PLT-6 dihapus).

---

## 4. S-02 Daftar Tenant

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Ada data | `S-02 · Daftar Tenant` | Ada tenant | Tab Semua, Aktif, Ditangguhkan, Nonaktif (+ jumlah). Pencarian, filter paket. Kolom Tenant (logo + nama + email), Paket, Status, Langganan berakhir, menu aksi. **Tanpa** kolom jumlah pesanan dan Integrasi POS | Menu aksi baris |
| Halaman 2 | `S-02 · Daftar Tenant (halaman 2)` | Navigasi pagination | Baris halaman 2 (jalur ke menu aksi Warung Bu Tini) | |
| Menu aksi | `Menu aksi baris (overlay)` | Titik tiga | Lihat detail, Tangguhkan, Nonaktifkan, atau Aktifkan kembali sesuai status | Lihat detail: S-03. Lainnya: dialog |
| Dialog Tangguhkan | `Dialog Tangguhkan (dari daftar)` | Pilih Tangguhkan | Konfirmasi dan alasan | Ya: toast, baris Ditangguhkan. Batal |
| Dialog Nonaktifkan | `Dialog Nonaktifkan (dari daftar)` | Pilih Nonaktifkan | Konfirmasi dan alasan | Ya: toast, baris Nonaktif. Batal |
| Setelah ditangguhkan | `S-02 · Daftar Tenant (Warung Bu Tini ditangguhkan)` | Disetujui | Baris Ditangguhkan (warning), toast; tampil di halaman 2 | Aktifkan kembali |
| Setelah dinonaktifkan | `S-02 · Daftar Tenant (Warung Bu Tini nonaktif)` | Disetujui | Baris Nonaktif (netral), toast | Aktifkan kembali |
| Toast | `Toast · Tenant ditangguhkan`, `Toast · Tenant dinonaktifkan`, `Toast · Tenant diaktifkan` | Setelah aksi | Pesan singkat | |
| Kosong | `S-02 · Daftar Tenant (kosong)` | Belum ada tenant | Empty state | |

Aksi per status tenant:

| Status | Aksi | Catatan |
| --- | --- | --- |
| Aktif | Lihat detail, Tangguhkan, Nonaktifkan | |
| Ditangguhkan | Lihat detail, Aktifkan kembali, Nonaktifkan | Kombinasi **[Usulan]** |
| Nonaktif | Lihat detail, Aktifkan kembali | |

Aturan:
- Perubahan status **selalu lewat dialog konfirmasi** dan diakhiri toast.
- Alasan di dialog untuk pencatatan, disimpan di `tenants.catatan`; wajib diisi atau tidak **[TBD]** (KT-16, usulan opsional).
- Efek ke Customer: Ditangguhkan atau Nonaktif → C-10 tenant nonaktif. Efek ke dasbor Owner **[TBD]**.
- Pagination 7 baris; tab dan pencarian difilter dulu.
- Status langganan tenant (Aktif, Masa Tenggang, Berakhir) tampil baca saja.

---

## 5. S-03 Detail Tenant

| State | Frame Figma | Kapan tampil | Yang tampil | Aksi dan tujuan |
| --- | --- | --- | --- | --- |
| Aktif | `S-03 · Detail Tenant` | Tenant Aktif | Kartu Profil usaha dan Langganan (paket, status, tanggal berakhir) dua kolom 556, ringkasan pesanan; tanpa kartu Integrasi POS. Tombol Tangguhkan dan Nonaktifkan di header | Dialog |
| Dialog Tangguhkan | `Dialog Tangguhkan (dari detail)` | Tangguhkan | Konfirmasi dan alasan | Ya: Ditangguhkan |
| Dialog Nonaktifkan | `Dialog Nonaktifkan (dari detail)` | Nonaktifkan | Konfirmasi dan alasan | Ya: Nonaktif |
| Ditangguhkan | `S-03 · Detail Tenant (ditangguhkan)` | Setelah Tangguhkan | Badge Ditangguhkan, tombol Aktifkan kembali dan Nonaktifkan | Aktifkan kembali |
| Nonaktif | `S-03 · Detail Tenant (nonaktif)` | Setelah Nonaktifkan | Badge Nonaktif, tombol Aktifkan kembali | Aktifkan kembali |
| Diaktifkan kembali | `S-03 · Detail Tenant (diaktifkan kembali)` | Setelah Aktifkan kembali | Kembali Aktif, toast Tenant diaktifkan | Seperti Aktif |

Aturan:
- Status langganan tampil baca saja. **Tidak ada tombol Ubah Paket**: ganti paket hanya oleh Owner di T-13 karena selalu disertai pembayaran QRIS. Katalog paket dikelola di S-04.
- Kredensial POS tidak pernah ditampilkan.

---

## 6. Komponen UI

`dashboard.super-admin`, `kpi-card`, `bar-chart`, `card`, `tenant-table`, `tenant-detail`, `confirm-dialog` (dengan alasan), `subscription-status-chip`, `pagination`, toast. Lihat [design.md](../../design.md) 8.8, 8.10, 8.11.

---

## 7. TBD modul ini

- Akses dasbor Owner saat tenant Ditangguhkan atau Nonaktif (usulan: pesan penangguhan saja).
- Alasan wajib diisi atau tidak (disimpan di `tenants.catatan`).
- Kriteria "akan berakhir" di kartu Daftar tenant (usulan 30 hari).
- Keamanan tambahan Super Admin (2FA, batas IP).
- Isi "ringkasan pesanan" di S-03 (metrik apa saja).
