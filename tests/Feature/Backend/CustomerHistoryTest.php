<?php

namespace Tests\Feature\Backend;

use App\Mail\HistoryAccessMail;
use Illuminate\Support\Facades\Mail;

/** Sprint 3.6: C-11 dan C-12. */
class CustomerHistoryTest extends CustomerTestCase
{
    // Satu pesanan lunas, satu dibatalkan, satu masih menunggu.
    private function isiRiwayat(): array
    {
        $lunas = $this->pesan();
        $this->notifikasi($this->terakhir())->assertOk();
        $batal = $this->pesan();
        $this->post($this->url('/bayar/'.$batal->kode_pesanan.'/batal'));
        $menunggu = $this->pesan('tunai');

        return [$lunas->kode_pesanan, $batal->kode_pesanan, $menunggu->kode_pesanan];
    }

    private function kode(string $query = ''): array
    {
        return $this->get($this->url('/riwayat'.$query))->assertOk()->viewData('transaksi')->pluck('kode_pesanan')->all();
    }

    private function minta(string $email = 'tamu@contoh.test')
    {
        return $this->post($this->url('/riwayat/akses'), ['email' => $email]);
    }

    // Path relatif tautan dari email terakhir.
    private function tautan(): string
    {
        $url = Mail::queued(HistoryAccessMail::class)->last()->url;

        return substr($url, strlen(rtrim((string) config('app.url'), '/')));
    }

    public function test_perangkat_pemesan_melihat_pesanannya_dan_filter_bekerja(): void
    {
        $this->get($this->url('/riwayat'))->assertRedirect($this->url('/riwayat/akses'));
        [$lunas, $batal, $menunggu] = $this->isiRiwayat();

        // Terbaru di atas; yang belum dibayar bukan transaksi.
        $this->assertSame([$batal, $lunas], $this->kode());
        $this->assertSame([$lunas], $this->kode('?status=lunas'));
        $this->assertSame([$batal], $this->kode('?status=dibatalkan'));
        $this->assertSame([$batal, $lunas], $this->kode('?periode=hari_ini'));
        $this->assertSame([], $this->kode('?dari=2000-01-01&sampai=2000-01-31'));
        $this->assertSame([$batal, $lunas], $this->kode('?status[]=x&dari=kacau&periode=99'));
    }

    public function test_tautan_email_membuka_semua_pesanan_email_itu_saja(): void
    {
        Mail::fake();
        [$lunas, $batal] = $this->isiRiwayat();
        $this->pindai();
        $this->tambah();
        $this->bayar('tunai', ['email' => 'orang-lain@contoh.test']);
        $this->perangkatBaru();

        $this->minta(' Tamu@Contoh.test ')->assertRedirect($this->url('/riwayat/akses'));
        $this->get($this->url('/riwayat/akses'))->assertOk()->assertSee('Cek email kamu');
        Mail::assertQueued(HistoryAccessMail::class, fn (HistoryAccessMail $m): bool => $m->hasTo('tamu@contoh.test') && str_starts_with($m->url, config('app.url')));

        $this->get($this->tautan())->assertRedirect($this->url('/riwayat'));
        $this->assertSame([$batal, $lunas], $this->kode());
        // Struk pesanan email itu kini bisa dibuka, milik email lain tetap tidak.
        $this->get($this->url('/riwayat/'.$lunas))->assertOk();
        $this->get($this->url('/riwayat/'.$this->pesananTerakhir()->kode_pesanan))->assertNotFound();
    }

    public function test_tautan_kedaluwarsa_diubah_atau_dipakai_di_toko_lain_ditolak(): void
    {
        Mail::fake();
        $this->isiRiwayat();
        [, $tokoLain] = $this->bukaToko('sari@contoh.test', 'mejadua');
        $this->perangkatBaru();
        $this->minta();
        $tautan = $this->tautan();
        $ditolak = $this->url('/riwayat/akses');

        $this->get(str_replace('tamu%40', 'bos%40', $tautan))->assertRedirect($ditolak);
        $this->get(str_replace($this->toko->slug, $tokoLain->slug, $tautan))->assertRedirect('/'.$tokoLain->slug.'/riwayat/akses');
        $this->travel(16)->minutes();
        $this->get($tautan)->assertRedirect($ditolak);
        $this->get($ditolak)->assertSee('Tautan sudah tidak berlaku');
        $this->get($this->url('/riwayat'))->assertRedirect($ditolak);
    }

    public function test_jawaban_sama_untuk_email_tanpa_transaksi_dan_ada_jeda(): void
    {
        // Jam dibekukan supaya sisa jeda tidak bergeser saat detik berganti.
        $this->freezeTime();

        Mail::fake();
        $this->isiRiwayat();
        $this->perangkatBaru();

        $kosong = $this->minta('tidak-ada@contoh.test')->assertRedirect($this->url('/riwayat/akses'));
        $kosong->assertSessionHas('akses', 'terkirim')->assertSessionHas('akses_jeda', 45);
        Mail::assertNothingQueued();

        $this->minta()->assertSessionHas('akses', 'terkirim')->assertSessionHas('akses_jeda', 45);
        $this->minta()->assertSessionHas('akses', 'terkirim');
        Mail::assertQueued(HistoryAccessMail::class, 1);

        $this->travel(46)->seconds();
        $this->minta();
        Mail::assertQueued(HistoryAccessMail::class, 2);

        $this->minta('bukan-email')->assertSessionHasErrors('email');
    }
}
