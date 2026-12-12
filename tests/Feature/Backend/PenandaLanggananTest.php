<?php

namespace Tests\Feature\Backend;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use App\Support\PenandaLangganan;
use Illuminate\Support\Carbon;

/** Penanda sisa masa aktif di top bar Owner untuk paket berbayar: warna, teks, dan tombol per kondisi. */
class PenandaLanggananTest extends Sprint2TestCase
{
    // Atur langganan paket berbayar tenant uji: status dan tanggal berakhir.
    private function atur(User $owner, string $berakhir, SubscriptionStatus $status = SubscriptionStatus::Aktif): Subscription
    {
        return $this->sebagai($owner, function () use ($berakhir, $status): Subscription {
            $l = Subscription::query()->firstOrFail();
            $l->update(['status' => $status, 'masa_coba' => false, 'tanggal_berakhir' => $berakhir]);

            return Subscription::terkini();
        });
    }

    private function penanda(User $owner, string $berakhir, SubscriptionStatus $status = SubscriptionStatus::Aktif): array
    {
        return PenandaLangganan::penanda($this->atur($owner, $berakhir, $status));
    }

    // Masih lama: kartu netral berisi sisa hari, tanpa tombol.
    public function test_paket_lama_netral_tanpa_tombol(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $owner = $this->owner('Pro', pos: false);

        $p = $this->penanda($owner, '2026-12-30');
        $this->assertSame('Paket Pro aktif, sisa 20 hari', $p['teks']);
        $this->assertSame('neutral', $p['warna']);
        $this->assertNull($p['label']);
        $this->assertFalse($p['coba']);

        $this->get('/dashboard/menu')->assertOk()->assertSeeText('Paket Pro aktif, sisa 20 hari')->assertDontSee('>Perpanjang<', false);
    }

    // Tujuh hari atau kurang (batas pengingat KT-12): kuning dan muncul tombol Perpanjang.
    public function test_tujuh_hari_kuning_dengan_tombol(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $owner = $this->owner('Pro', pos: false);

        $this->assertSame('neutral', $this->penanda($owner, '2026-12-18')['warna']);
        $p = $this->penanda($owner, '2026-12-17');
        $this->assertSame('warning', $p['warna']);
        $this->assertSame('Perpanjang', $p['label']);
        $this->assertSame('Sisa 7 hari', $p['singkat']);

        $this->get('/dashboard/menu')->assertOk()->assertSeeText('Paket Pro aktif, sisa 7 hari')->assertSee('Perpanjang');
    }

    // Hari terakhir tertulis "berakhir hari ini", bukan "sisa 0 hari".
    public function test_hari_terakhir(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $owner = $this->owner('Pro', pos: false);

        $p = $this->penanda($owner, '2026-12-10');
        $this->assertSame('Paket Pro berakhir hari ini', $p['teks']);
        $this->assertSame('warning', $p['warna']);
        $this->assertSame('Perpanjang', $p['label']);
    }

    // Masa tenggang: merah dengan sisa hari tenggang; habis tenggang tertulis "tenggang habis hari ini".
    public function test_masa_tenggang(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $owner = $this->owner('Pro', pos: false);

        $p = $this->penanda($owner, '2026-12-08', SubscriptionStatus::MasaTenggang);
        $this->assertSame('Paket Pro berakhir, tenggang sisa 1 hari', $p['teks']);
        $this->assertSame('error', $p['warna']);
        $this->assertSame('Perpanjang', $p['label']);

        $p = $this->penanda($owner, '2026-12-07', SubscriptionStatus::MasaTenggang);
        $this->assertSame('Paket Pro berakhir, tenggang habis hari ini', $p['teks']);
    }

    // Sudah berakhir: merah dengan tombol Perpanjang.
    public function test_sudah_berakhir(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $owner = $this->owner('Pro', pos: false);

        $p = $this->penanda($owner, '2026-11-30', SubscriptionStatus::Berakhir);
        $this->assertSame('Paket Pro sudah berakhir', $p['teks']);
        $this->assertSame('error', $p['warna']);
        $this->assertSame('Perpanjang', $p['label']);
        $this->assertSame('Paket berakhir', $p['singkat']);
    }

    // Tanpa langganan sama sekali tidak ada penanda; Super Admin tidak memakainya.
    public function test_tanpa_langganan_tidak_ada_penanda(): void
    {
        $this->assertNull(PenandaLangganan::penanda(null));
    }
}
