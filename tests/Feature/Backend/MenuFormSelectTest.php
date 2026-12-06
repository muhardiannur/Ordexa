<?php

namespace Tests\Feature\Backend;

/** T-06 dropdown kategori dan pemetaan. */
class MenuFormSelectTest extends Sprint2TestCase
{
    public function test_dropdown_form_tidak_punya_atribut_ganda(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Latte');
        $isi = $this->get('/dashboard/menu/baru')->assertOk()->getContent();

        preg_match_all('/<select\b[^>]*?(?:"[^"]*"[^>]*?)*>/s', $isi, $tag);

        foreach ($tag[0] as $select) {
            // Atribut kembar diam-diam membuang yang kedua di browser.
            $this->assertLessThanOrEqual(1, substr_count($select, 'x-on:change='), $select);
        }

        $this->assertStringContainsString('x-on:change="isiDariProduk()"', $isi);
        // Isian terkunci selama data produk masih dibaca.
        $this->assertStringContainsString('x-bind:inert="memuat"', $isi);
    }

    public function test_penanda_kategori_baru_ditolak_sebagai_nama(): void
    {
        $this->owner();

        $this->post('/dashboard/menu', ['nama_menu' => 'Teh', 'kategori' => '__baru', 'harga' => '5000'])
            ->assertSessionHasErrors(['kategori' => 'Ketik nama kategori baru.']);
    }
}
