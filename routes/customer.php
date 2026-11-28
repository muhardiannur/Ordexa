<?php

/*
 * Area Customer (tanpa akun). Controller di app/Http/Controllers/Customer/.
 * Prefix /{tenant} dengan middleware "tenant" (slug). Dimuat PALING AKHIR supaya tidak menelan
 * rute statis. Belum ada rute; dibuat bersama controllernya di Sprint 3:
 *
 *   /{tenant}/meja/{kode_meja}                C-01, C-02, C-10
 *   /{tenant}/keranjang                       C-03
 *   /{tenant}/checkout                        C-04
 *   /{tenant}/bayar/{kode_pesanan}/qris       C-05
 *   /{tenant}/bayar/{kode_pesanan}/kasir      C-06
 *   /{tenant}/bayar/{kode_pesanan}/gagal      C-08
 *   /{tenant}/pesanan/{kode_pesanan}          C-07
 *   /{tenant}/riwayat/akses                   C-12 (daftarkan sebelum {kode_pesanan}, I-24)
 *   /{tenant}/riwayat                         C-11
 *   /{tenant}/riwayat/{kode_pesanan}          C-09
 */
