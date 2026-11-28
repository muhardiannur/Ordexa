<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Jobs\Middleware\UseTenant;
use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Models\MenuPosMapping;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SyncLog;
use App\Models\Table;
use App\Models\Tenant;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/** Isolasi data tenant (docs/data-dan-status.md 1.1), diuji dengan dua tenant dari seeder. */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private const MODELS = [
        Menu::class, MenuOptionGroup::class, MenuOption::class, Table::class, Order::class, OrderItem::class,
        Subscription::class, Payment::class, PosIntegration::class, PosProduct::class, MenuPosMapping::class, SyncLog::class,
    ];

    private Tenant $a;

    private Tenant $b;

    private TenantContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->a = Tenant::query()->where('slug', 'kedai-rimbun')->firstOrFail();
        $this->b = Tenant::query()->where('slug', 'seduh-pagi')->firstOrFail();
        $this->context = app(TenantContext::class);

        // Lengkapi model yang tidak dibuat seeder, untuk kedua tenant.
        foreach ([$this->a, $this->b] as $tenant) {
            $this->context->run($tenant, function (): void {
                $menu = Menu::query()->firstOrFail();
                PosProduct::query()->create(['id_produk_pos' => 'p-1', 'nama' => 'Produk', 'harga' => 1000]);
                MenuPosMapping::query()->create(['id_menu' => $menu->id_menu, 'id_produk_pos' => 'p-1']);
                Order::query()->firstOrFail()->logSinkron()->create(['jenis_aksi' => 'kirim_pesanan', 'status' => 'berhasil', 'waktu' => now()]);
            });
        }
    }

    public function test_tanpa_konteks_tidak_ada_data_tenant(): void
    {
        $this->assertNull($this->context->id());

        foreach (self::MODELS as $model) {
            $this->assertSame(0, $model::query()->count(), $model);
        }
    }

    public function test_setiap_model_hanya_mengembalikan_milik_tenant_aktif(): void
    {
        foreach (self::MODELS as $model) {
            $countA = $this->context->run($this->a, fn () => $model::query()->count());
            $countB = $this->context->run($this->b, fn () => $model::query()->count());
            $total = $model::query()->withoutGlobalScopes()->count();

            $this->assertGreaterThan(0, $countA, "$model tenant A");
            $this->assertGreaterThan(0, $countB, "$model tenant B");
            $this->assertSame($total, $countA + $countB, "$model tumpang tindih");
        }
    }

    public function test_data_tenant_lain_tidak_bisa_dicari_lewat_id(): void
    {
        foreach (self::MODELS as $model) {
            $other = $this->context->run($this->b, fn () => $model::query()->firstOrFail());

            $this->context->run($this->a, function () use ($model, $other): void {
                $this->assertNull($model::query()->find($other->getKey()), $model);
                $this->assertSame(0, $model::query()->whereKey($other->getKey())->delete(), "$model terhapus lintas tenant");
            });
            $this->assertNotNull($model::query()->withoutGlobalScopes()->find($other->getKey()), $model);
        }
    }

    public function test_menulis_ke_tenant_lain_ditolak(): void
    {
        $menuB = $this->context->run($this->b, fn () => Menu::query()->firstOrFail());
        $orderB = $this->context->run($this->b, fn () => Order::query()->firstOrFail());
        $groupB = $this->context->run($this->b, fn () => MenuOptionGroup::query()->firstOrFail());

        // Nama disimpan dulu: objek di memori tetap berubah walau penyimpanan ditolak.
        $namaAsli = $menuB->nama_menu;

        $this->context->run($this->a, function () use ($menuB, $orderB, $groupB): void {
            $attempts = [
                'ubah objek' => fn () => $menuB->update(['nama_menu' => 'Dibajak']),
                'hapus objek' => fn () => $menuB->delete(),
                'buat untuk tenant lain' => fn () => (new Menu(['nama_menu' => 'X', 'kategori' => 'Y', 'harga' => 1]))->forceFill(['id_tenant' => $this->b->id_tenant])->save(),
                'item ke pesanan lain' => fn () => OrderItem::query()->create(['id_pesanan' => $orderB->id_pesanan, 'nama_menu' => 'X', 'jumlah' => 1, 'harga_satuan' => 1]),
                'grup ke menu lain' => fn () => MenuOptionGroup::query()->create(['id_menu' => $menuB->id_menu, 'nama_grup' => 'X']),
                'opsi ke grup lain' => fn () => MenuOption::query()->create(['id_grup' => $groupB->id_grup, 'nama_opsi' => 'X']),
                'pemetaan menu lain' => fn () => MenuPosMapping::query()->create(['id_menu' => $menuB->id_menu, 'id_produk_pos' => 'p-9']),
                'bayar pesanan lain' => fn () => Payment::query()->create(['id_pesanan_atau_langganan' => $orderB->id_pesanan, 'jenis_pembayaran' => PaymentType::Pesanan, 'metode' => PaymentMethod::Qris, 'jumlah' => 1]),
            ];

            foreach ($attempts as $name => $attempt) {
                try {
                    $attempt();
                    $this->fail("$name tidak ditolak");
                } catch (LogicException|ModelNotFoundException) {
                    $this->addToAssertionCount(1);
                }
            }
        });

        $this->assertSame($namaAsli, Menu::query()->withoutGlobalScope(TenantScope::class)->findOrFail($menuB->id_menu)->nama_menu);
    }

    public function test_data_baru_otomatis_milik_tenant_aktif_dan_tanpa_konteks_ditolak(): void
    {
        $menu = $this->context->run($this->a, fn () => Menu::query()->create(['nama_menu' => 'Baru', 'kategori' => 'Kopi', 'harga' => 1000]));
        $this->assertSame($this->a->id_tenant, $menu->id_tenant);

        $this->expectException(LogicException::class);
        Menu::query()->create(['nama_menu' => 'Liar', 'kategori' => 'Kopi', 'harga' => 1000]);
    }

    public function test_job_memasang_tenant_lalu_memulihkan_konteks(): void
    {
        $seen = null;
        (new UseTenant($this->b->id_tenant))->handle(new \stdClass, function () use (&$seen): void {
            $seen = Order::query()->pluck('id_tenant')->unique()->all();
        });

        $this->assertSame([$this->b->id_tenant], $seen);
        $this->assertNull($this->context->id());
    }

    public function test_konteks_dipulihkan_walau_terjadi_galat_dan_perulangan_per_tenant(): void
    {
        try {
            $this->context->run($this->a, fn () => throw new \RuntimeException('x'));
        } catch (\RuntimeException) {
        }
        $this->assertNull($this->context->id());

        $visited = [];
        $this->context->forEachTenant(function (Tenant $tenant) use (&$visited): void {
            $visited[$tenant->slug] = Table::query()->count();
        });

        $this->assertSame(['kedai-rimbun' => 12, 'seduh-pagi' => 4], $visited);
        $this->assertNull($this->context->id());
    }

    public function test_status_dibaca_sebagai_enum(): void
    {
        $order = $this->context->run($this->a, fn () => Order::query()->firstOrFail());

        $this->assertInstanceOf(OrderStatus::class, $order->status_pesanan);
    }
}
