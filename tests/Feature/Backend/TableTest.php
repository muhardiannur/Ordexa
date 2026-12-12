<?php

namespace Tests\Feature\Backend;

use App\Models\Table;
use App\Models\User;
use App\Services\QrCode\TableQrGenerator;

/** T-07 Meja & QR dan T-08 Cetak Kode QR. */
class TableTest extends Sprint2TestCase
{
    private function tambah(int|string $jumlah)
    {
        return $this->from('/dashboard/meja')->post('/dashboard/meja', ['jumlah' => $jumlah]);
    }

    private function meja(User $owner)
    {
        return $this->sebagai($owner, fn () => Table::query()->orderBy('id_meja')->get());
    }

    public function test_tambah_meja_menomori_berurutan_dengan_kode_unik(): void
    {
        $owner = $this->owner(pos: false);
        $this->get('/dashboard/meja')->assertOk()->assertViewHas('namaBerikutnya', 'Meja 01')->assertSee('Belum ada meja');

        $this->tambah(1)->assertRedirect('/dashboard/meja')->assertSessionHas('toast.message', 'Meja 01 ditambahkan, QR siap diunduh');
        $this->tambah(3)->assertSessionHas('toast.message', '3 meja ditambahkan (Meja 02-04)');

        $meja = $this->meja($owner);
        $this->assertSame(['Meja 01', 'Meja 02', 'Meja 03', 'Meja 04'], $meja->pluck('nomor_meja')->all());
        $this->assertCount(4, $meja->pluck('kode_qr')->unique());
        $this->assertMatchesRegularExpression('/^[abcdefghjkmnpqrstuvwxyz23456789]{12}$/', $meja[0]->kode_qr);

        // Nomor yang dihapus tidak diisi ulang.
        $this->delete("/dashboard/meja/{$meja[1]->id_meja}")->assertSessionHas('toast.message', 'Meja 02 dihapus');
        $this->tambah(1)->assertSessionHas('toast.message', 'Meja 05 ditambahkan');
    }

    public function test_kartu_meja_menampilkan_alamat_dari_app_url_dan_tanda_baru(): void
    {
        $owner = $this->owner(pos: false);
        $this->tambah(13);

        $halaman = $this->get('/dashboard/meja', ['Host' => 'palsu.contoh'])->assertOk();
        $this->assertCount(12, $halaman->viewData('meja'));
        $kartu = $halaman->viewData('meja')->first();
        $this->assertSame(rtrim(config('app.url'), '/').'/'.$this->tenant($owner)->slug.'/meja/'.$kartu['kode'], $kartu['alamat']);
        $this->assertStringStartsWith('<svg', (string) $kartu['qr']);
        $this->assertTrue($kartu['baru']);
        $this->assertTrue($this->get('/dashboard/meja?page=2')->viewData('meja')->first()['baru']);
        $this->assertSame(1, $this->get('/dashboard/meja?q=meja+13')->viewData('meja')->total());
        $this->get('/dashboard/meja?q[]=x')->assertOk();

        $this->travel(11)->minutes();
        $this->assertFalse($this->get('/dashboard/meja')->viewData('meja')->first()['baru']);
    }

    public function test_kuota_paket_dan_batas_sekali_tambah(): void
    {
        $owner = $this->owner('Starter', pos: false);

        $this->tambah(9)->assertSessionHasErrors(['jumlah' => 'Melebihi sisa kuota paket (8 meja)']);
        $this->tambah(8)->assertSessionHasNoErrors();
        $this->tambah(1)->assertSessionHasErrors('jumlah');
        $this->tambah(0)->assertSessionHasErrors('jumlah');
        $this->tambah('dua')->assertSessionHasErrors('jumlah');
        $this->assertCount(8, $this->meja($owner));
        $this->get('/dashboard/meja')->assertViewHas('sisaKuota', 0);

        $paket = $this->paket('Starter');
        $paket->update(['batas_fitur' => ['maks_meja' => null] + $paket->batas_fitur]);
        $this->get('/dashboard/meja')->assertViewHas('sisaKuota', null)->assertViewHas('maksSekali', 50);
        $this->tambah(51)->assertSessionHasErrors('jumlah');
        $this->tambah(50)->assertSessionHasNoErrors();
        $this->assertCount(58, $this->meja($owner));
    }

    public function test_ganti_nama_mempertahankan_kode_dan_menolak_nama_kembar(): void
    {
        $owner = $this->owner(pos: false);
        $this->tambah(2);
        [$satu, $dua] = $this->meja($owner)->all();
        $url = "/dashboard/meja/{$satu->id_meja}";

        $this->from('/dashboard/meja')->put($url, ['nomor_meja' => 'meja 02'])->assertSessionHasErrors('nomor_meja');
        $this->put($url, ['nomor_meja' => ''])->assertSessionHasErrors('nomor_meja');
        $this->put($url, ['nomor_meja' => str_repeat('x', 51)])->assertSessionHasErrors('nomor_meja');
        $this->put($url, ['nomor_meja' => 'MEJA 01', 'kode_qr' => 'ganti'])->assertSessionHasNoErrors();
        $this->put($url, ['nomor_meja' => 'Teras'])->assertSessionHas('toast.message', 'MEJA 01 diubah menjadi Teras');

        $baru = $this->meja($owner)->first();
        $this->assertSame(['Teras', $satu->kode_qr], [$baru->nomor_meja, $baru->kode_qr]);
        // Meja berikutnya melanjutkan nomor tertinggi yang masih berpola.
        $this->tambah(1)->assertSessionHas('toast.message', 'Meja 03 ditambahkan');
    }

    public function test_unduh_qr_png_bisa_dibaca_sebagai_gambar(): void
    {
        $owner = $this->owner(pos: false);
        $this->tambah(1);
        $meja = $this->meja($owner)->first();

        $balasan = $this->get("/dashboard/meja/{$meja->id_meja}/qr")->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'attachment; filename="qr-meja-01.png"');
        $ukuran = getimagesizefromstring($balasan->getContent());
        $this->assertSame('image/png', $ukuran['mime']);
        $this->assertGreaterThan(400, $ukuran[0]);
        $this->assertSame($ukuran[0], $ukuran[1]);
    }

    public function test_cetak_pdf_semua_atau_pilihan_dengan_isi_kartu(): void
    {
        $owner = $this->owner(pos: false);
        $this->tambah(8);
        $meja = $this->meja($owner);
        $this->put("/dashboard/meja/{$meja[0]->id_meja}", ['nomor_meja' => 'Teras (A)']);

        $semua = $this->get('/dashboard/meja/cetak?unduh=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('attachment;', $semua->headers->get('Content-Disposition'));
        $isi = $semua->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $isi);
        $this->assertStringContainsString('/Count 2', $isi);
        $this->assertStringContainsString('Teras \\(A\\)', $isi);
        $this->assertStringContainsString('Meja 05', $isi);
        $this->assertStringContainsString('Scan untuk lihat menu & pesan', $isi);
        $this->assertStringContainsString('Usaha dimas@contoh.test', $isi);

        // Posisi tabel silang harus menunjuk objek yang benar.
        preg_match('/startxref\n(\d+)/', $isi, $awal);
        $this->assertSame('xref', substr($isi, (int) $awal[1], 4));
        preg_match_all('/^(\d{10}) 00000 n /m', $isi, $posisi);

        foreach ($posisi[1] as $i => $p) {
            $this->assertStringStartsWith(($i + 1).' 0 obj', substr($isi, (int) $p, 12));
        }

        $pilih = $this->get('/dashboard/meja/cetak?'.http_build_query(['cakupan' => 'pilih', 'meja' => [$meja[1]->id_meja], 'unduh' => 0, 'nama_usaha' => 0, 'petunjuk' => 0]))->assertOk();
        $this->assertStringStartsWith('inline;', $pilih->headers->get('Content-Disposition'));
        $this->assertStringContainsString('/Count 1', $pilih->getContent());
        $this->assertStringContainsString('Meja 02', $pilih->getContent());
        $this->assertStringNotContainsString('Meja 03', $pilih->getContent());
        $this->assertStringNotContainsString('Scan untuk', $pilih->getContent());
        $this->assertStringNotContainsString('Usaha dimas', $pilih->getContent());

        $this->get('/dashboard/meja/cetak?cakupan=pilih')->assertRedirect('/dashboard/meja')->assertSessionHasErrors('meja');
    }

    public function test_meja_tenant_lain_tidak_terjangkau(): void
    {
        $lain = $this->owner(email: 'lain@contoh.test', pos: false);
        $this->tambah(1);
        $punyaLain = $this->meja($lain)->first();
        $this->put("/dashboard/meja/{$punyaLain->id_meja}", ['nomor_meja' => 'Rahasia Tetangga']);

        $saya = $this->owner(pos: false);
        // Nama yang sama dengan milik tenant lain boleh dipakai.
        $this->tambah(1);
        $this->put('/dashboard/meja/'.$this->meja($saya)->first()->id_meja, ['nomor_meja' => 'Rahasia Tetangga'])->assertSessionHasNoErrors();

        $url = "/dashboard/meja/{$punyaLain->id_meja}";
        $this->get("{$url}/qr")->assertNotFound();
        $this->put($url, ['nomor_meja' => 'Bajak'])->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->get('/dashboard/meja/cetak?'.http_build_query(['cakupan' => 'pilih', 'meja' => [$punyaLain->id_meja]]))
            ->assertRedirect('/dashboard/meja')->assertSessionHas('toast.variant', 'error');
        $this->assertStringNotContainsString($punyaLain->kode_qr, $this->get('/dashboard/meja')->getContent());
        $this->assertCount(1, $this->meja($lain));
    }

    public function test_kode_baru_tidak_bergantung_tenant_aktif(): void
    {
        $this->assertSame(12, strlen(app(TableQrGenerator::class)->kodeBaru()));
    }
}
