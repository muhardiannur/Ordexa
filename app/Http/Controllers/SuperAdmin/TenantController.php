<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Table;
use App\Models\Tenant;
use App\Models\User;
use App\Support\JamOperasional;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * S-02 Daftar Tenant, S-03 Detail Tenant, dan perubahan status tenant (PLT-2, PLT-3).
 * Tidak ada data integrasi POS, kredensial, atau ganti paket: itu bukan urusan Super Admin.
 */
class TenantController extends Controller
{
    private const PER_HALAMAN = 7;

    /** Tab S-02 dan statusnya; "semua" tanpa saringan. */
    private const TAB = [
        'semua' => 'Semua',
        'aktif' => 'Aktif',
        'ditangguhkan' => 'Ditangguhkan',
        'nonaktif' => 'Nonaktif',
    ];

    /** Aksi per status tenant (tenant.md 4). Tenant yang belum membayar tidak punya aksi. */
    private const AKSI = [
        'aktif' => ['tangguhkan', 'nonaktifkan'],
        'ditangguhkan' => ['aktifkan', 'nonaktifkan'],
        'nonaktif' => ['aktifkan'],
    ];

    /** Status tujuan tiap aksi. */
    private const TUJUAN = [
        'tangguhkan' => TenantStatus::Ditangguhkan,
        'nonaktifkan' => TenantStatus::Nonaktif,
        'aktifkan' => TenantStatus::Aktif,
    ];

    // S-02: tab status, pencarian nama atau email Owner, filter paket; disaring dulu baru dipaginasi.
    public function index(Request $request): View|RedirectResponse
    {
        $tab = is_string($request->query('tab')) && isset(self::TAB[$request->query('tab')]) ? $request->query('tab') : 'semua';
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $paket = ctype_digit((string) $request->query('paket')) ? (int) $request->query('paket') : null;

        $query = Tenant::query()
            ->when($tab !== 'semua', fn (Builder $b) => $b->where('status', $tab))
            ->when($paket !== null, fn (Builder $b) => $b->where('id_paket', $paket))
            ->when($q !== '', function (Builder $b) use ($q): void {
                $pola = '%'.mb_strtolower(strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_'])).'%';
                $b->where(fn (Builder $w) => $w->whereRaw("lower(nama_usaha) like ? escape '!'", [$pola])
                    ->orWhereIn('id_tenant', User::query()->where('peran', UserRole::Owner)->whereRaw("lower(email) like ? escape '!'", [$pola])->select('id_tenant')));
            });

        $tenant = $query->with('paket:id_paket,nama_paket')->latest('created_at')->latest('id_tenant')
            ->paginate(self::PER_HALAMAN)->withQueryString();

        // Halaman di luar jangkauan (misalnya setelah filter) kembali ke halaman terakhir.
        if ($tenant->isEmpty() && $tenant->total() > 0) {
            return redirect()->to($tenant->url($tenant->lastPage()));
        }

        return view('super-admin.tenants.index', [
            'tenant' => $this->baris($tenant),
            'tab' => $tab,
            'tabs' => collect(self::TAB)->map(fn (string $label, string $kunci): array => [
                'label' => $label,
                'jumlah' => $kunci === 'semua' ? Tenant::query()->count() : Tenant::query()->where('status', $kunci)->count(),
            ])->all(),
            'filter' => ['q' => $q, 'paket' => $paket],
            'pilihanPaket' => SubscriptionPlan::query()->orderBy('nama_paket')->get(['id_paket', 'nama_paket']),
            'adaTenant' => Tenant::query()->exists(),
        ]);
    }

    // S-03: profil usaha, langganan (baca saja), dan ringkasan pesanan lunas.
    public function show(int $tenant): View
    {
        $t = Tenant::query()->with('paket:id_paket,nama_paket')->findOrFail($tenant);
        $owner = User::query()->where('id_tenant', $t->id_tenant)->where('peran', UserRole::Owner)->oldest('id_pengguna')->first();
        $langganan = $this->langgananTerkini([$t->id_tenant])[$t->id_tenant] ?? null;

        $lunas = Order::query()->withoutGlobalScopes()->where('id_tenant', $t->id_tenant)
            ->whereIn('status_pesanan', [OrderStatus::PesananDiterima, OrderStatus::Selesai]);

        return view('super-admin.tenants.show', [
            'tenant' => [
                'id_tenant' => $t->id_tenant,
                'nama' => $t->nama_usaha,
                'slug' => $t->slug,
                'alamat' => $t->alamat,
                'status' => $t->status,
                'catatan' => $t->catatan,
                'terdaftar' => $t->created_at,
                'jam_buka' => $this->ringkasJam($t->jam_operasional),
                'owner_nama' => $owner?->nama,
                'owner_email' => $owner?->email,
            ],
            'langganan' => $langganan === null ? null : [
                'paket' => $langganan->paket->nama_paket,
                'harga' => (int) $langganan->paket->harga,
                'status' => $langganan->status,
                'masa_coba' => $langganan->masa_coba,
                'tanggal_mulai' => $langganan->tanggal_mulai,
                'tanggal_berakhir' => $langganan->tanggal_berakhir,
            ],
            // TBD: tenant.md 7, metrik "ringkasan pesanan" di S-03; usulan jumlah dan pendapatan pesanan lunas.
            'ringkasanPesanan' => [
                'jumlah' => (clone $lunas)->count(),
                'pendapatan' => (int) (clone $lunas)->sum('total_harga'),
                // Kartu statistik S-03: pesanan lunas bulan berjalan, menu, dan meja tenant ini.
                'bulan_ini' => (clone $lunas)->whereBetween('waktu_dibuat', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                'nama_bulan' => now()->locale('id')->isoFormat('MMMM'),
            ],
            'menuAktif' => Menu::query()->withoutGlobalScopes()->where('id_tenant', $t->id_tenant)->count(),
            'jumlahMeja' => Table::query()->withoutGlobalScopes()->where('id_tenant', $t->id_tenant)->count(),
            // Riwayat langganan tenant: satu baris per langganan yang sudah dibayar, terbaru dulu.
            'riwayat' => Subscription::query()->withoutGlobalScopes()->with('paket:id_paket,nama_paket')
                ->where('id_tenant', $t->id_tenant)->where('status', '!=', SubscriptionStatus::Menunggu)
                ->orderByDesc('tanggal_mulai')->orderByDesc('id_langganan')->get()
                ->map(fn (Subscription $l): array => [
                    'mulai' => $l->tanggal_mulai,
                    'berakhir' => $l->tanggal_berakhir,
                    'paket' => $l->paket?->nama_paket,
                    'masa_coba' => $l->masa_coba,
                    'nominal' => (int) (Payment::query()->withoutGlobalScope('tenant')->where('jenis_pembayaran', PaymentType::Langganan)
                        ->where('id_pesanan_atau_langganan', $l->id_langganan)->where('status_pembayaran', PaymentStatus::Dibayar)->value('jumlah') ?? 0),
                    'dibayar' => Payment::query()->withoutGlobalScope('tenant')->where('jenis_pembayaran', PaymentType::Langganan)
                        ->where('id_pesanan_atau_langganan', $l->id_langganan)->where('status_pembayaran', PaymentStatus::Dibayar)->value('waktu_bayar'),
                ])->all(),
            'aksi' => self::AKSI[$t->status->value] ?? [],
        ]);
    }

    // Jam buka satu baris ("07.00-21.00") bila semua hari buka memakai jam sama; selain itu "Jam berbeda tiap hari".
    private function ringkasJam(?array $jam): string
    {
        $buka = collect(JamOperasional::lengkapi($jam))->filter(fn (array $h): bool => $h['buka'] && $h['mulai'] && $h['selesai']);

        if ($buka->isEmpty()) {
            return '-';
        }

        $unik = $buka->map(fn (array $h): string => str_replace(':', '.', $h['mulai']).'-'.str_replace(':', '.', $h['selesai']))->unique();

        return $unik->count() === 1 ? $unik->first() : 'Jam berbeda tiap hari';
    }

    // Tangguhkan, nonaktifkan, atau aktifkan kembali. Aksi harus sesuai tabel per status; alasan opsional (TBD: KT-16).
    public function changeStatus(Request $request, int $tenant): RedirectResponse
    {
        $data = $request->validate([
            'aksi' => ['required', Rule::in(array_keys(self::TUJUAN))],
            'alasan' => ['nullable', 'string', 'max:500'],
        ], [
            'alasan.max' => 'Alasan terlalu panjang. Maksimal 500 karakter.',
        ]);

        $t = Tenant::query()->findOrFail($tenant);
        $kembali = $request->input('dari') === 'detail' ? route('admin.tenants.show', $t->id_tenant) : route('admin.tenants.index', $request->only('tab', 'q', 'paket', 'page'));

        if (! in_array($data['aksi'], self::AKSI[$t->status->value] ?? [], true)) {
            // teks sendiri: tidak ada di Figma
            return redirect($kembali)->with('toast', ['variant' => 'error', 'message' => "Aksi ini tidak bisa dilakukan untuk tenant {$t->nama_usaha}."]);
        }

        // Status tidak ada di fillable, jadi diisi eksplisit. Alasan terakhir disimpan di catatan.
        $alasan = trim((string) ($data['alasan'] ?? ''));
        $t->forceFill([
            'status' => self::TUJUAN[$data['aksi']],
            // Alasan baru menggantikan catatan lama; diaktifkan kembali tanpa alasan membersihkan catatan penangguhan.
            'catatan' => $alasan !== '' ? $alasan : ($data['aksi'] === 'aktifkan' ? null : $t->catatan),
        ])->save();

        // Teks toast dari Figma: "Warung Bu Tini ditangguhkan", "... dinonaktifkan", "... aktif kembali".
        $pesan = $t->nama_usaha.match ($data['aksi']) {
            'tangguhkan' => ' ditangguhkan',
            'nonaktifkan' => ' dinonaktifkan',
            default => ' aktif kembali',
        };

        return redirect($kembali)->with('toast', ['variant' => 'success', 'message' => $pesan]);
    }

    // Baris S-02 dengan status langganan terkini tiap tenant (satu query untuk satu halaman).
    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    private function baris(LengthAwarePaginator $tenant): LengthAwarePaginator
    {
        $ids = $tenant->getCollection()->pluck('id_tenant')->all();
        $langganan = $this->langgananTerkini($ids);
        $email = User::query()->where('peran', UserRole::Owner)->whereIn('id_tenant', $ids)->oldest('id_pengguna')->get(['id_tenant', 'email'])
            ->unique('id_tenant')->pluck('email', 'id_tenant');

        return $tenant->through(fn (Tenant $t): array => [
            'id_tenant' => $t->id_tenant,
            'nama' => $t->nama_usaha,
            'email' => $email[$t->id_tenant] ?? null,
            'paket' => ($langganan[$t->id_tenant] ?? null)?->masa_coba ? 'Masa coba' : $t->paket?->nama_paket,
            'status' => $t->status,
            'langganan' => $langganan[$t->id_tenant]?->status ?? null,
            'berakhir' => $langganan[$t->id_tenant]?->tanggal_berakhir ?? null,
            'aksi' => self::AKSI[$t->status->value] ?? [],
        ]);
    }

    // Langganan yang berlaku tiap tenant: yang masih berjalan, kalau tidak ada yang terakhir berakhir. Sama dengan Subscription::terkini().
    /** @param  list<int>  $ids
     * @return array<int, Subscription> */
    private function langgananTerkini(array $ids): array
    {
        $semua = Subscription::query()->withoutGlobalScopes()->with('paket:id_paket,nama_paket,harga')
            ->whereIn('id_tenant', $ids)->where('status', '!=', SubscriptionStatus::Menunggu)
            ->orderByDesc('tanggal_berakhir')->orderByDesc('id_langganan')->get();

        $hasil = [];

        foreach ($semua->groupBy('id_tenant') as $idTenant => $kumpulan) {
            $hasil[(int) $idTenant] = $kumpulan->first(fn (Subscription $l): bool => $l->status !== SubscriptionStatus::Berakhir) ?? $kumpulan->first();
        }

        return $hasil;
    }
}
