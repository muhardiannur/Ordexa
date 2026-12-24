<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PosSyncStatus;
use App\Enums\ReceiptStatus;
use App\Enums\SyncAction;
use App\Jobs\ResendDigitalReceipt;
use App\Mail\ReceiptMail;
use App\Models\SyncLog;
use App\Services\Order\PembayaranPesanan;
use App\Support\PelacakPesanan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

/** Sprint 3.4 dan 3.5: pelacak C-07, pesanan susulan, struk email, dan C-09. */
class CustomerStatusTest extends CustomerTestCase
{
    private function lunasi(): void
    {
        $this->notifikasi($this->terakhir())->assertOk();
    }

    // Tiru hasil kirim ke POS (baru dibuat di Sprint 4).
    private function ubahPesanan(array $ubah): void
    {
        $this->sebagai($this->pemilik, fn () => $this->pesananTerakhir()->update($ubah));
    }

    private function lacak(): array
    {
        return $this->getJson($this->url('/pesanan/'.$this->pesananTerakhir()->kode_pesanan.'/status'))->assertOk()->json();
    }

    private function halaman(string $awalan, string $sisa = ''): string
    {
        return $this->url("/{$awalan}/".$this->pesananTerakhir()->kode_pesanan.$sisa);
    }

    public function test_pelacak_qris_mengikuti_pembayaran_dan_kirim_ke_pos(): void
    {
        $this->freezeTime();
        Mail::fake();
        $this->pesan();

        $status = $this->lacak();
        $this->assertSame(['Belum Dibayar', 1, false, false], [$status['judul'], $status['langkah_aktif'], $status['tercatat_di_pos'], $status['selesai']]);
        $this->assertNull($status['langkah'][1]['waktu']);
        $this->get($this->halaman('pesanan'))->assertOk()->assertSee('Kembali ke Pembayaran')->assertDontSee('Struk dikirim ke');

        $this->lunasi();
        $status = $this->lacak();
        $this->assertSame(['Pembayaran Berhasil', 2, 'dibayar'], [$status['judul'], $status['langkah_aktif'], $status['status_bayar']]);
        $this->assertNotNull($status['langkah'][1]['waktu']);
        $this->assertNull($status['langkah'][2]['waktu']);

        // Gagal kirim tidak terlihat oleh pelanggan.
        $this->ubahPesanan(['status_sinkron_pos' => PosSyncStatus::Gagal]);
        $status = $this->lacak();
        $this->assertSame(2, $status['langkah_aktif']);
        $this->assertArrayNotHasKey('status_sinkron_pos', $status);

        $this->ubahPesanan(['status_sinkron_pos' => PosSyncStatus::Berhasil]);
        $this->sebagai($this->pemilik, fn () => SyncLog::query()->create([
            'id_pesanan' => $this->pesananTerakhir()->id_pesanan, 'jenis_aksi' => SyncAction::KirimPesanan,
            'status' => PosSyncStatus::Berhasil, 'pesan_galat' => 'RAHASIA-LOG', 'waktu' => now()->addMinute(),
        ]));
        // "Pembayaran Berhasil" tampil dulu minimal 5 detik.
        $status = $this->lacak();
        $this->assertSame(['Pembayaran Berhasil', 2, false], [$status['judul'], $status['langkah_aktif'], $status['selesai']]);
        $this->assertNull($status['langkah'][2]['waktu']);

        $this->travel(5)->seconds();
        $status = $this->lacak();
        $this->assertSame(['Pesanan Diterima', 3, false], [$status['judul'], $status['langkah_aktif'], $status['selesai']]);
        $this->assertNotNull($status['langkah'][2]['waktu']);
        $this->assertNull($status['langkah'][3]['waktu']);
        $this->get($this->halaman('pesanan'))->assertSee('Tunggu konfirmasinya ya.')->assertDontSee('Tunggu di mejamu');
        $this->assertStringNotContainsString('RAHASIA-LOG', json_encode($status));

        // Kasir mengonfirmasi di POS: langkah keempat.
        $this->ubahPesanan(['status_pesanan' => OrderStatus::Selesai]);
        $status = $this->lacak();
        $this->assertSame(['Selesai', 4, true], [$status['judul'], $status['langkah_aktif'], $status['selesai']]);
        $this->assertNotNull($status['langkah'][3]['waktu']);
        $this->get($this->halaman('pesanan'))->assertSee('Tunggu di mejamu ya.')->assertSee('Lihat Struk')->assertSee('Struk dikirim ke tamu@contoh.test');
    }

    public function test_pelacak_tunai_dan_dibatalkan(): void
    {
        $this->pesan('tunai');
        $status = $this->lacak();
        $this->assertSame(['Meneruskan Pesanan', 0], [$status['judul'], $status['langkah_aktif']]);
        $this->assertNull($status['langkah'][0]['waktu']);

        $this->ubahPesanan(['status_sinkron_pos' => PosSyncStatus::Berhasil]);
        $this->assertSame(['Belum Dibayar', 1], [$this->lacak()['judul'], $this->lacak()['langkah_aktif']]);

        // Kasir menekan terima: tunai maju ke Pesanan Diterima walau belum dibayar.
        $this->sebagai($this->pemilik, fn () => SyncLog::query()->create([
            'id_pesanan' => $this->pesananTerakhir()->id_pesanan, 'jenis_aksi' => SyncAction::BacaStatus,
            'status' => PosSyncStatus::Berhasil, 'pesan_galat' => PelacakPesanan::CATATAN_DITERIMA, 'waktu' => now(),
        ]));
        $status = $this->lacak();
        $this->assertSame(['Pesanan Diterima', 2, false], [$status['judul'], $status['langkah_aktif'], $status['selesai']]);
        $this->assertSame(['Belum Dibayar', 'Pesanan Diterima', 'Pembayaran Berhasil', 'Selesai'], array_column($status['langkah'], 'label'));
        $this->assertNotNull($status['langkah'][1]['waktu']);
        $this->assertNull($status['langkah'][2]['waktu']);
        $this->get($this->halaman('pesanan'))->assertSee('Status berubah dalam beberapa menit.')->assertDontSee('Struk dikirim ke');

        $this->ubahPesanan(['status_pesanan' => OrderStatus::Dibatalkan]);
        $status = $this->lacak();
        $this->assertSame([null, true], [$status['langkah_aktif'], $status['selesai']]);
        $this->get($this->halaman('pesanan'))->assertSee('Pesanan Dibatalkan')->assertSee('Pesan Lagi');

        $this->perangkatBaru();
        $this->get($this->halaman('pesanan', '/status'))->assertNotFound();
    }

    public function test_pelacak_tunai_sesudah_dibayar(): void
    {
        $this->freezeTime();
        $this->pesan('tunai');
        $this->ubahPesanan(['status_sinkron_pos' => PosSyncStatus::Berhasil]);
        $this->sebagai($this->pemilik, fn () => $this->assertTrue(
            app(PembayaranPesanan::class)->konfirmasiTunai($this->pesananTerakhir())
        ));

        // Baru dibayar: Pembayaran Berhasil di langkah ketiga.
        $status = $this->lacak();
        $this->assertSame(['Pembayaran Berhasil', 3, false], [$status['judul'], $status['langkah_aktif'], $status['selesai']]);
        $this->assertNotNull($status['langkah'][2]['waktu']);

        // Sudah Selesai pun, Pembayaran Berhasil tampil dulu 2 detik.
        $this->ubahPesanan(['status_pesanan' => OrderStatus::Selesai]);
        $status = $this->lacak();
        $this->assertSame(['Pembayaran Berhasil', 3], [$status['judul'], $status['langkah_aktif']]);
        $this->assertNull($status['langkah'][3]['waktu']);

        $this->travel(2)->seconds();
        $status = $this->lacak();
        $this->assertSame(['Selesai', 4, true], [$status['judul'], $status['langkah_aktif'], $status['selesai']]);
        $this->get($this->halaman('pesanan'))->assertSee('Tunggu di mejamu ya.')->assertSee('Lihat Struk');
    }

    // KT-122: banner B-09 untuk pesanan Diterima hilang 30 menit sesudah dibayar; menunggu bayar tetap tampil.
    public function test_banner_pesanan_diterima_hilang_setelah_30_menit(): void
    {
        $this->freezeTime();
        Mail::fake();
        $kode = $this->pesan()->kode_pesanan;

        // Belum dibayar: banner tampil dengan waktu relatif.
        $this->pindai()->assertSee($kode)->assertSee('Lihat status')->assertSee('Baru saja');

        $this->lunasi();
        $this->travel(29)->minutes();
        $this->pindai()->assertSee('Lihat status')->assertSee('29 menit lalu');

        $this->travel(1)->minutes();
        $this->pindai()->assertDontSee('Lihat status');
    }

    // KT-46: banner pesanan lunas yang dibatalkan kasir hilang 15 menit sejak dibatalkan, bukan sejak dibayar.
    public function test_banner_pesanan_ditolak_hilang_15_menit_sejak_dibatalkan(): void
    {
        $this->freezeTime();
        Mail::fake();
        $this->pesan();
        $this->lunasi();
        $this->travel(20)->minutes();
        $this->sebagai($this->pemilik, fn () => SyncLog::query()->create([
            'id_pesanan' => $this->pesananTerakhir()->id_pesanan, 'jenis_aksi' => SyncAction::BacaStatus,
            'status' => PosSyncStatus::Berhasil, 'pesan_galat' => PelacakPesanan::CATATAN_DITOLAK, 'waktu' => now(),
        ]));

        $this->travel(14)->minutes();
        $this->pindai()->assertSee('Tidak Bisa Diproses')->assertSee('Lihat status');

        $this->travel(1)->minutes();
        $this->pindai()->assertDontSee('Lihat status');
    }

    // KT-125: dua pesanan berjalan jadi satu banner dengan daftar; yang tunai tidak tenggelam.
    public function test_banner_menampilkan_daftar_bila_ada_dua_pesanan_berjalan(): void
    {
        $tunai = $this->pesan('tunai');
        $this->pindai()->assertSee($tunai->kode_pesanan)->assertDontSee('pesanan belum selesai');

        $this->tambah();
        $this->bayar('qris')->assertSessionHasNoErrors();
        $qris = $this->pesananTerakhir();

        $this->pindai()->assertSee('2 pesanan belum selesai')->assertSee('Pesananmu')
            ->assertSee($this->url('/pesanan/'.$tunai->kode_pesanan))->assertSee($this->url('/pesanan/'.$qris->kode_pesanan))
            ->assertSee('Bayar di kasir')->assertSee('QRIS');
    }

    public function test_pesanan_susulan_mendapat_kode_baru_di_meja_yang_sama(): void
    {
        $pertama = $this->pesan('tunai');
        $this->get($this->halaman('pesanan'))->assertOk();
        $this->pindai()->assertOk();
        $this->tambah(jumlah: 3);
        // Pesanan pertama belum dibayar, jadi susulannya lewat QRIS (KT-124).
        $this->bayar('qris')->assertSessionHasNoErrors();
        $kedua = $this->pesananTerakhir();

        $this->assertNotSame($pertama->kode_pesanan, $kedua->kode_pesanan);
        $this->assertSame($pertama->id_meja, $kedua->id_meja);
        $this->assertSame([20000, 60000], [$pertama->fresh()?->total_harga ?? $pertama->total_harga, $kedua->total_harga]);
        // Keduanya tetap bisa dibuka dari perangkat ini.
        $this->get($this->url('/pesanan/'.$pertama->kode_pesanan))->assertOk();
    }

    public function test_struk_dikirim_sekali_setelah_lunas_dengan_lampiran_pdf(): void
    {
        Mail::fake();
        $this->pindai();
        $this->tambah(ubah: ['catatan' => 'tanpa gula']);
        $this->bayar();
        Mail::assertNothingSent();

        $this->lunasi();
        $this->lunasi();

        Mail::assertSent(ReceiptMail::class, 1);
        Mail::assertSent(ReceiptMail::class, function (ReceiptMail $mail): bool {
            $isi = $mail->render();
            $lampiran = $mail->attachments()[0];
            $pdf = $lampiran->attachWith(fn () => '', fn (\Closure $data) => $data());

            return $mail->hasTo('tamu@contoh.test')
                && str_contains($isi, 'Kopi Susu') && str_contains($isi, 'tanpa gula') && str_contains($isi, 'Rp20.000')
                && str_starts_with($pdf, '%PDF') && str_contains($pdf, 'tanpa gula') && str_contains($pdf, $mail->struk['kode_pesanan']);
        });
        $this->assertSame(ReceiptStatus::Terkirim, $this->pesananTerakhir()->status_struk);
    }

    public function test_struk_gagal_ditandai_dan_diulang_tanpa_mengganggu_pembayaran(): void
    {
        $this->pesan();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp mati'));

        $this->lunasi();

        $this->assertSame(OrderStatus::PesananDiterima, $this->pesananTerakhir()->status_pesanan);
        $this->assertSame(ReceiptStatus::Gagal, $this->pesananTerakhir()->status_struk);
        $this->get($this->halaman('riwayat'))->assertOk()->assertSee('Struk belum terkirim ke email');

        $job = new ResendDigitalReceipt(1, 1);
        $this->assertSame([4, [60, 300, 900]], [$job->tries, $job->backoff()]);
    }

    public function test_c09_dan_kirim_ulang_hanya_ke_email_pesanan_dengan_batas(): void
    {
        Queue::fake();
        $this->pesan();
        $this->get($this->halaman('riwayat'))->assertOk()->assertSee('Detail Transaksi')->assertDontSee('Kirim Ulang Struk');
        $this->post($this->halaman('riwayat', '/struk'));
        Queue::assertNothingPushed();

        $this->lunasi();
        $this->get($this->halaman('riwayat'))->assertOk()->assertSee('Struk Digital')->assertSee('Kirim Ulang Struk ke Email');

        foreach (range(1, 3) as $ke) {
            $this->post($this->halaman('riwayat', '/struk'), ['email' => 'penipu@contoh.test'])
                ->assertSessionHas('toast.message', 'Struk dikirim ulang ke email kamu');
        }
        $this->post($this->halaman('riwayat', '/struk'))->assertSessionHas('toast.variant', 'warning');
        // Satu dari pelunasan, tiga permintaan pelanggan.
        Queue::assertPushed(ResendDigitalReceipt::class, 4);

        $this->perangkatBaru();
        $this->get($this->halaman('riwayat'))->assertNotFound();
        $this->post($this->halaman('riwayat', '/struk'))->assertNotFound();
    }

    // Tombol kembali di struk pulang ke halaman asalnya, juga sesudah kirim ulang.
    public function test_kembali_dari_struk_mengikuti_halaman_asal(): void
    {
        Queue::fake();
        $this->pesan();
        $this->lunasi();
        $status = $this->halaman('pesanan');
        $riwayat = $this->url('/riwayat');
        $dariStatus = $this->halaman('riwayat', '?dari=status');

        $this->get($status)->assertSee($dariStatus);
        $this->get($dariStatus)->assertSee('href="'.url($status).'"', false)->assertDontSee('href="'.url($riwayat).'"', false);
        $this->get($this->halaman('riwayat'))->assertSee('href="'.url($riwayat).'"', false);
        $this->post($this->halaman('riwayat', '/struk?dari=status'))->assertRedirect($dariStatus);
    }

    public function test_kembali_dari_riwayat_ke_status_pesanan_asalnya(): void
    {
        Queue::fake();
        $this->pesan();
        $this->lunasi();
        $kode = $this->pesananTerakhir()->kode_pesanan;
        $status = url($this->halaman('pesanan'));
        $riwayat = url($this->url('/riwayat?asal='.$kode));
        $struk = url($this->halaman('riwayat', '?asal='.$kode));

        $this->get($status)->assertSee('href="'.$riwayat.'"', false);
        $this->get($riwayat.'&status=lunas')->assertSee('href="'.$status.'"', false)
            ->assertSee('href="'.$struk.'"', false)->assertSee('name="asal" value="'.$kode.'"', false);
        $this->get($struk)->assertSee('href="'.$riwayat.'"', false);

        // Isian asal yang tidak dikenali diabaikan.
        $this->get($this->url('/riwayat?asal=//jahat.test'))->assertOk()->assertDontSee('jahat.test');
    }

    public function test_tautan_struk_di_email_dan_catatan_tidak_jadi_tautan(): void
    {
        Mail::fake();
        $this->pindai();
        $this->tambah(ubah: ['catatan' => '[klik](http://jahat.test)']);
        $this->bayar();
        $this->lunasi();
        $alamat = $this->halaman('riwayat').'?dari=email';

        Mail::assertSent(ReceiptMail::class, function (ReceiptMail $mail): bool {
            $isi = $mail->render();

            return str_ends_with($mail->url, '/riwayat/'.$mail->struk['kode_pesanan'].'?dari=email')
                && str_contains($isi, 'Lihat Struk') && ! str_contains($isi, 'href="http://jahat.test"');
        });
        $this->get($alamat)->assertOk()->assertSee('Struk Digital');

        // Perangkat lain diarahkan minta tautan akses, sama untuk kode yang tidak ada.
        $this->perangkatBaru();
        $akses = $this->url('/riwayat/akses');
        $this->get($alamat)->assertRedirect($akses);
        $this->get($this->url('/riwayat/ODX-9999?dari=email'))->assertRedirect($akses);
    }

    public function test_struk_panjang_tidak_terpotong(): void
    {
        Mail::fake();
        $this->pindai();
        foreach (range(1, 30) as $i) {
            $this->tambah(ubah: ['catatan' => "catatan-{$i}"]);
        }
        $this->bayar();
        $this->lunasi();

        Mail::assertSent(ReceiptMail::class, function (ReceiptMail $mail): bool {
            $pdf = $mail->attachments()[0]->attachWith(fn () => '', fn (\Closure $data) => $data());
            preg_match_all('/ (-?\d+) Td/', $pdf, $posisi);

            return str_contains($pdf, 'catatan-30') && min($posisi[1]) > 0;
        });
    }
}
