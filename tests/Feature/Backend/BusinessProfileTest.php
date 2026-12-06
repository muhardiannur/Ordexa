<?php

namespace Tests\Feature\Backend;

use App\Models\Tenant;
use App\Models\User;
use App\Support\JamOperasional;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** T-12 Profil Usaha: simpan profil, unggah logo, jam operasional, dan isolasi tenant. */
class BusinessProfileTest extends BillingTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    // Isian lengkap seperti yang dikirim form: Senin buka, hari lain tanpa saklar berarti libur.
    private function isian(array $ubah = []): array
    {
        $jam = [];

        foreach (array_keys(JamOperasional::HARI) as $hari) {
            $jam[$hari] = ['mulai' => '', 'selesai' => ''];
        }

        $jam['senin'] = ['buka' => '1', 'mulai' => '08.00', 'selesai' => '22.00'];

        return $ubah + ['nama_usaha' => 'Kedai Rimbun', 'alamat' => 'Jalan Kaliurang 12, Sleman', 'jam' => $jam];
    }

    private function simpan(User $owner, array $isian)
    {
        return $this->actingAs($owner)->from('/dashboard/profil')->put('/dashboard/profil', $isian);
    }

    public function test_halaman_menandai_profil_belum_lengkap_dan_menampilkan_tautan_menu(): void
    {
        $owner = $this->ownerAktif();
        $tenant = $this->tenant($owner);

        $this->actingAs($owner)->get('/dashboard/profil')
            ->assertOk()
            ->assertViewHas('belumLengkap', true)
            ->assertViewHas('tautan', url($tenant->slug))
            ->assertSee('Lengkapi alamat dan jam operasional');
    }

    public function test_profil_tersimpan_lengkap_dan_slug_tidak_berubah(): void
    {
        $owner = $this->ownerAktif();
        $slug = $this->tenant($owner)->slug;

        $this->simpan($owner, $this->isian(['slug' => 'slug-baru', 'status' => 'nonaktif', 'logo' => UploadedFile::fake()->image('Logo Kedai.png')]))
            ->assertRedirect('/dashboard/profil')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast.message', 'Profil usaha berhasil disimpan')
            ->assertSessionHas('profil_tersimpan');

        $tenant = $this->tenant($owner);
        $this->assertSame($slug, $tenant->slug);
        $this->assertSame('aktif', $tenant->status->value);
        $this->assertSame('Kedai Rimbun', $tenant->nama_usaha);
        $this->assertTrue($tenant->profilLengkap());
        $this->assertSame(['buka' => true, 'mulai' => '08:00', 'selesai' => '22:00'], $tenant->jam_operasional['senin']);
        $this->assertFalse($tenant->jam_operasional['minggu']['buka']);
        $this->assertStringNotContainsString('Logo', $tenant->logo);
        Storage::disk('public')->assertExists($tenant->logo);

        $this->get('/dashboard/profil')->assertOk()->assertViewHas('belumLengkap', false);
    }

    public function test_logo_baru_menggantikan_yang_lama_dan_tanpa_unggahan_logo_tetap(): void
    {
        $owner = $this->ownerAktif();

        $this->simpan($owner, $this->isian(['logo' => UploadedFile::fake()->image('a.png')]));
        $lama = $this->tenant($owner)->logo;

        $this->simpan($owner, $this->isian());
        $this->assertSame($lama, $this->tenant($owner)->logo);

        $this->simpan($owner, $this->isian(['logo' => UploadedFile::fake()->image('b.jpg')]));
        $baru = $this->tenant($owner)->logo;
        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);
    }

    public function test_logo_terlalu_besar_atau_jenis_lain_ditolak(): void
    {
        $owner = $this->ownerAktif();
        $palsu = tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($palsu, '<?php echo 1;');
        $berkas = [
            UploadedFile::fake()->image('besar.png')->size(1025),
            UploadedFile::fake()->image('bergerak.gif'),
            UploadedFile::fake()->createWithContent('skrip.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'),
            // Berkas sungguhan: jenisnya dibaca dari isi, bukan dari akhiran nama.
            new UploadedFile($palsu, 'palsu.png', 'image/png', test: true),
        ];

        foreach ($berkas as $logo) {
            $this->flushSession();
            $this->simpan($owner, $this->isian(['logo' => $logo]));
            $this->assertTrue(session()->has('errors'), 'Diterima: '.$logo->getClientOriginalName());
        }

        $this->assertNull($this->tenant($owner)->logo);
        $this->assertSame([], Storage::disk('public')->allFiles());
        @unlink($palsu);
    }

    public function test_nama_alamat_dan_jam_divalidasi(): void
    {
        $owner = $this->ownerAktif();
        $namaAwal = $this->tenant($owner)->nama_usaha;

        $this->simpan($owner, ['nama_usaha' => '', 'alamat' => ''])->assertSessionHasErrors(['nama_usaha', 'alamat', 'jam']);
        $this->simpan($owner, $this->isian(['alamat' => str_repeat('a', 501)]))->assertSessionHasErrors('alamat');

        $isian = $this->isian();
        $isian['jam']['selasa'] = ['buka' => '1', 'mulai' => '', 'selesai' => '25.00'];
        $isian['jam']['rabu'] = ['buka' => '1', 'mulai' => '09.00', 'selesai' => '09.00'];
        $this->simpan($owner, $isian)->assertSessionHasErrors(['jam.selasa.mulai', 'jam.selasa.selesai', 'jam.rabu.selesai']);

        $this->assertSame($namaAwal, $this->tenant($owner)->nama_usaha);
    }

    public function test_jam_tutup_lewat_tengah_malam_diterima(): void
    {
        $owner = $this->ownerAktif();
        $isian = $this->isian();
        $isian['jam']['sabtu'] = ['buka' => '1', 'mulai' => '17:00', 'selesai' => '02:00'];

        $this->simpan($owner, $isian)->assertSessionHasNoErrors();

        $this->assertSame('02:00', $this->tenant($owner)->jam_operasional['sabtu']['selesai']);
    }

    public function test_owner_hanya_bisa_mengubah_usahanya_sendiri(): void
    {
        $satu = $this->ownerAktif();
        $dua = $this->ownerAktif(email: 'sari@contoh.test');
        $namaSatu = $this->tenant($satu)->nama_usaha;

        $this->simpan($dua, $this->isian(['id_tenant' => $satu->id_tenant]))->assertSessionHasNoErrors();

        $this->assertSame($namaSatu, $this->tenant($satu)->nama_usaha);
        $this->assertSame('Kedai Rimbun', $this->tenant($dua)->nama_usaha);
    }

    public function test_tamu_dan_super_admin_tidak_bisa_membuka(): void
    {
        $this->get('/dashboard/profil')->assertRedirect('/masuk');

        $this->actingAs(User::factory()->superAdmin()->create())->put('/dashboard/profil', $this->isian())->assertForbidden();
        $this->assertSame(0, Tenant::query()->count());
    }
}
