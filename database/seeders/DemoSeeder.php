<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PosConnectionStatus;
use App\Enums\PosSyncStatus;
use App\Enums\ReceiptStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Menu;
use App\Models\MenuOptionGroup;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PosIntegration;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Table;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Data contoh untuk komputer pengembang: dua tenant (untuk memeriksa isolasi).
 * Owner: dimas@kedairimbun.test dan sari@seduhpagi.test, kata sandi "password".
 * Koneksi POS sengaja "belum terhubung": tidak ada kredensial palsu.
 */
class DemoSeeder extends Seeder
{
    public function run(TenantContext $konteks): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->tenant($konteks, 'Kedai Rimbun', 'kedai-rimbun', 'Dimas Prasetyo', 'dimas@kedairimbun.test', 'Basic', 12);
        $this->tenant($konteks, 'Seduh Pagi', 'seduh-pagi', 'Sari Lestari', 'sari@seduhpagi.test', 'Starter', 4);
    }

    private function tenant(TenantContext $konteks, string $usaha, string $slug, string $pemilik, string $email, string $namaPaket, int $jumlahMeja): void
    {
        if (Tenant::query()->where('slug', $slug)->exists()) {
            return;
        }

        $paket = SubscriptionPlan::query()->where('nama_paket', $namaPaket)->firstOrFail();

        $tenant = Tenant::query()->forceCreate([
            'nama_usaha' => $usaha,
            'slug' => $slug,
            'alamat' => 'Jl. Kaliurang Km 5, Depok, Sleman, Yogyakarta',
            'jam_operasional' => collect(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'])
                ->mapWithKeys(fn (string $hari) => [$hari => ['buka' => true, 'mulai' => '08:00', 'selesai' => '22:00']])->all(),
            'status' => TenantStatus::Aktif,
            'id_paket' => $paket->id_paket,
        ]);

        User::query()->forceCreate([
            'id_tenant' => $tenant->id_tenant,
            'nama' => $pemilik,
            'email' => $email,
            'kata_sandi_hash' => 'password',
            'peran' => UserRole::Owner,
        ]);

        $konteks->run($tenant, function () use ($tenant, $paket, $jumlahMeja): void {
            $this->langganan($paket);

            foreach (range(1, $jumlahMeja) as $nomor) {
                Table::query()->create(['nomor_meja' => sprintf('Meja %02d', $nomor), 'kode_qr' => Str::lower(Str::random(16))]);
            }

            $menu = collect([
                ['Es Kopi Susu Aren', 'Kopi', 25000, 'Espresso, susu segar, dan gula aren.'],
                ['Cafe Latte', 'Kopi', 28000, null],
                ['Kopi Tubruk', 'Kopi', 15000, null],
                ['Croissant Butter', 'Makanan', 22000, null],
                ['Kentang Goreng Truffle', 'Makanan', 26000, null],
            ])->map(fn (array $m) => Menu::query()->create([
                'nama_menu' => $m[0], 'kategori' => $m[1], 'harga' => $m[2], 'deskripsi' => $m[3], 'tersedia' => true,
            ]));

            $ukuran = MenuOptionGroup::query()->create(['id_menu' => $menu[0]->id_menu, 'nama_grup' => 'Ukuran', 'wajib' => true, 'min_pilih' => 1, 'maks_pilih' => 1]);
            $ukuran->opsi()->create(['nama_opsi' => 'Regular', 'tambahan_harga' => 0]);
            $ukuran->opsi()->create(['nama_opsi' => 'Large', 'tambahan_harga' => 5000]);

            PosIntegration::query()->create(['status_koneksi' => PosConnectionStatus::BelumTerhubung]);

            $this->pesanan($tenant, $menu->all());
        });
    }

    /** Tiga periode langganan lunas untuk riwayat tagihan T-13. */
    private function langganan(SubscriptionPlan $paket): void
    {
        $akhirIni = Carbon::today()->addDays(24);

        foreach ([2, 1, 0] as $mundur) {
            $selesai = $akhirIni->copy()->subMonthsNoOverflow($mundur);
            $mulai = $selesai->copy()->subMonthNoOverflow()->addDay();

            $langganan = Subscription::query()->create([
                'id_paket' => $paket->id_paket,
                'tanggal_mulai' => $mulai,
                'tanggal_berakhir' => $selesai,
                'status' => $mundur === 0 ? SubscriptionStatus::Aktif : SubscriptionStatus::Berakhir,
            ]);

            Payment::query()->create([
                'id_pesanan_atau_langganan' => $langganan->id_langganan,
                'jenis_pembayaran' => PaymentType::Langganan,
                'metode' => PaymentMethod::Qris,
                'status_pembayaran' => PaymentStatus::Dibayar,
                'jumlah' => $paket->harga,
                'referensi_gateway' => 'LGN-'.str_pad((string) $langganan->id_langganan, 4, '0', STR_PAD_LEFT).'-1',
                'waktu_bayar' => $mulai->copy()->subDay()->setTime(10, 15),
            ]);
        }
    }

    /** @param  list<Menu>  $menu */
    private function pesanan(Tenant $tenant, array $menu): void
    {
        $contoh = [
            [OrderStatus::PesananDiterima, PosSyncStatus::Berhasil, PaymentMethod::Qris],
            [OrderStatus::PesananDiterima, PosSyncStatus::Gagal, PaymentMethod::Qris],
            [OrderStatus::Selesai, PosSyncStatus::Berhasil, PaymentMethod::Tunai],
        ];

        foreach ($contoh as $i => [$status, $sinkron, $metode]) {
            $meja = Table::query()->orderBy('id_meja')->skip($i)->firstOrFail();
            $item = $menu[$i];
            $jumlah = $i + 1;
            $waktu = Carbon::now()->subMinutes(15 * ($i + 1));
            $kode = $tenant->kodePesananBerikutnya();

            $pesanan = Order::query()->create([
                'id_meja' => $meja->id_meja,
                'nomor_meja' => $meja->nomor_meja,
                'kode_pesanan' => $kode,
                'status_pesanan' => $status,
                'status_sinkron_pos' => $sinkron,
                'status_struk' => ReceiptStatus::Terkirim,
                'email_customer' => 'pelanggan@contoh.test',
                'total_harga' => $item->harga * $jumlah,
                'waktu_dibuat' => $waktu,
            ]);

            $pesanan->item()->create([
                'id_menu' => $item->id_menu, 'nama_menu' => $item->nama_menu, 'jumlah' => $jumlah, 'harga_satuan' => $item->harga,
            ]);

            Payment::query()->create([
                'id_pesanan_atau_langganan' => $pesanan->id_pesanan,
                'jenis_pembayaran' => PaymentType::Pesanan,
                'metode' => $metode,
                'status_pembayaran' => PaymentStatus::Dibayar,
                'jumlah' => $pesanan->total_harga,
                'referensi_gateway' => $metode === PaymentMethod::Qris ? 'PSN-'.str_pad((string) $pesanan->id_pesanan, 4, '0', STR_PAD_LEFT).'-1' : null,
                'waktu_bayar' => $waktu->copy()->addMinutes(2),
            ]);
        }
    }
}
