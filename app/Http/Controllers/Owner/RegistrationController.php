<?php

namespace App\Http\Controllers\Owner;

use App\Enums\PaymentStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\RegisterRequest;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\SubscriptionBilling;
use App\Services\Midtrans\MidtransException;
use App\Support\LoginAccess;
use App\Support\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * P-01 Landing, P-02 dan P-03 Registrasi.
 * P-03 mengenali akun dari P-02 lewat sesi "daftar.tenant", tanpa masuk (I-16, TBD: KT-20).
 */
class RegistrationController extends Controller
{
    /** Alamat yang sudah dipakai aplikasi, tidak boleh menjadi slug tenant (rute Customer /{tenant}). */
    private const SLUG_TERPAKAI = ['admin', 'build', 'daftar', 'dashboard', 'keluar', 'lupa-sandi', 'masuk', 'pembayaran', 'reset-sandi', 'storage', 'up', 'webhook'];

    /** Sesudah lunas, sesi pendaftaran hanya boleh memasukkan Owner dalam selang ini (menit). */
    private const BATAS_MASUK_OTOMATIS = 30;

    public function __construct(
        private readonly SubscriptionBilling $billing,
        private readonly TenantContext $konteks,
    ) {}

    /** P-01: hanya paket berstatus Aktif, termurah lebih dulu. */
    public function landing(): View
    {
        $plans = $this->paketAktif()->map(fn (SubscriptionPlan $paket): array => [
            'nama_paket' => $paket->nama_paket,
            'harga' => $paket->harga,
            'deskripsi' => $paket->deskripsi,
            'populer' => $paket->populer,
            'fitur' => $paket->daftarFitur(),
        ])->all();

        return view('owner.landing', ['plans' => $plans]);
    }

    /** P-02. Saat kembali dari P-03, isian (kecuali kata sandi) sudah terisi. */
    public function account(Request $request): View
    {
        $tenant = $this->pendaftar($request);

        if ($tenant?->status === TenantStatus::MenungguPembayaran && ! $request->session()->hasOldInput()) {
            $owner = $this->owner($tenant);
            $request->session()->now('_old_input', ['nama_usaha' => $tenant->nama_usaha, 'nama' => $owner?->nama, 'email' => $owner?->email]);
        }

        return view('owner.register.account');
    }

    /** P-02: simpan Owner dan tenant "menunggu pembayaran", lalu ke P-03. */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tenant = $this->pendaftar($request);
        $tenant = $tenant?->status === TenantStatus::MenungguPembayaran ? $tenant : null;

        try {
            $tenant = DB::transaction(function () use ($data, $tenant): Tenant {
                $owner = $tenant === null ? new User : $this->owner($tenant);

                if ($tenant === null) {
                    $tenant = new Tenant;
                    $tenant->forceFill(['status' => TenantStatus::MenungguPembayaran]);
                }
                if ($tenant->nama_usaha !== $data['nama_usaha']) {
                    $tenant->fill(['nama_usaha' => $data['nama_usaha'], 'slug' => $this->slug($data['nama_usaha'], $tenant)]);
                }
                $tenant->save();

                $owner->fill(['nama' => $data['nama'], 'email' => $data['email'], 'kata_sandi_hash' => $data['password']])
                    ->forceFill(['id_tenant' => $tenant->getKey(), 'peran' => UserRole::Owner])
                    ->save();

                return $tenant;
            });
        } catch (UniqueConstraintViolationException) {
            // Dua pendaftaran bersamaan lolos pemeriksaan "unik" lalu bentrok di database.
            throw ValidationException::withMessages(['email' => __('validation.custom.email.unique')]);
        }

        $request->session()->regenerate();
        $request->session()->put('daftar.tenant', $tenant->getKey());

        return redirect()->route('register.plan');
    }

    /** P-03: pilih paket, modal QRIS (flash "bayar"), atau Pembayaran Berhasil. */
    public function plan(Request $request): View|RedirectResponse
    {
        $tenant = $this->pendaftar($request);

        if ($tenant === null) {
            return $request->user()
                ? redirect(LoginAccess::home($request->user()))
                : redirect()->route('register.account');
        }

        if ($tenant->status === TenantStatus::Aktif) {
            return $this->selesai($request, $tenant);
        }

        if ($tenant->status !== TenantStatus::MenungguPembayaran) {
            $request->session()->forget('daftar');

            return redirect()->route('login')->withErrors(['auth' => __('auth.tenant_inactive')]);
        }

        $payment = null;
        if ($id = $request->session()->get('bayar')) {
            $baris = $this->konteks->run($tenant, fn () => Payment::query()->find($id));
            $payment = $baris === null ? null : $this->billing->checkoutData($tenant, $baris);
        }

        return view('owner.register.plan', ['plans' => $this->pilihanPaket(), 'payment' => $payment]);
    }

    /** P-03: tombol "Bayar & Aktifkan Akun" dan "Coba Lagi". */
    public function pay(Request $request): RedirectResponse
    {
        $tenant = $this->pendaftar($request);

        if ($tenant?->status !== TenantStatus::MenungguPembayaran) {
            return redirect()->route('register.plan');
        }

        // teks sendiri: tidak ada di Figma
        $request->validate(['id_paket' => ['required', 'integer']], ['id_paket.required' => 'Pilih satu paket untuk melanjutkan.']);
        $paket = SubscriptionPlan::query()->aktif()->find($request->integer('id_paket'));

        if ($paket === null) {
            throw ValidationException::withMessages(['id_paket' => 'Paket ini sudah tidak tersedia. Pilih paket lain.']);
        }

        try {
            $payment = $this->billing->startPayment($tenant, $paket);
        } catch (MidtransException $e) {
            report($e);

            return redirect()->route('register.plan')->withInput()
                ->withErrors(['payment' => 'Layanan pembayaran sedang tidak bisa dihubungi. Coba lagi beberapa saat.']);
        }

        $request->session()->put('daftar.pembayaran', $payment->getKey());

        return redirect()->route('register.plan')->withInput()->with('bayar', $payment->getKey());
    }

    /** Pembayaran sudah masuk: masukkan Owner (sesi yang sama dengan yang membayar), tampilkan berhasil. */
    private function selesai(Request $request, Tenant $tenant): View|RedirectResponse
    {
        $owner = $this->owner($tenant);
        $user = $request->user();

        if ($user === null) {
            $lunas = $this->konteks->run($tenant, fn () => Payment::query()
                ->whereKey($request->session()->get('daftar.pembayaran'))
                ->where('status_pembayaran', PaymentStatus::Dibayar)
                ->where('updated_at', '>=', now()->subMinutes(self::BATAS_MASUK_OTOMATIS))
                ->exists());

            if (! $lunas || $owner === null) {
                $request->session()->forget('daftar');

                return redirect()->route('login');
            }

            Auth::login($owner);
            $request->session()->regenerate();
        } elseif ($user->id_tenant !== $tenant->getKey()) {
            $request->session()->forget('daftar');

            return redirect(LoginAccess::home($user));
        }

        $request->session()->forget('daftar');

        return view('owner.register.plan', [
            'plans' => $this->pilihanPaket(),
            'selected' => $tenant->id_paket,
            'success' => ['nama_usaha' => $tenant->nama_usaha, 'email' => $owner?->email],
        ]);
    }

    private function pendaftar(Request $request): ?Tenant
    {
        $id = $request->session()->get('daftar.tenant');

        return $id === null ? null : Tenant::query()->find($id);
    }

    private function owner(Tenant $tenant): ?User
    {
        return $tenant->pengguna()->oldest('id_pengguna')->first();
    }

    private function slug(string $namaUsaha, Tenant $tenant): string
    {
        $dasar = rtrim(Str::limit(Str::slug($namaUsaha), 90, ''), '-') ?: 'usaha';

        for ($slug = $dasar, $i = 2; ; $slug = $dasar.'-'.$i++) {
            if (! in_array($slug, self::SLUG_TERPAKAI, true)
                && ! Tenant::query()->where('slug', $slug)->whereKeyNot($tenant->getKey() ?? 0)->exists()) {
                return $slug;
            }
        }
    }

    private function paketAktif()
    {
        return SubscriptionPlan::query()->aktif()->orderBy('harga')->orderBy('id_paket')->get();
    }

    /** @return list<array<string, mixed>> */
    private function pilihanPaket(): array
    {
        return $this->paketAktif()->map(fn (SubscriptionPlan $paket): array => [
            'id_paket' => $paket->id_paket,
            'nama_paket' => $paket->nama_paket,
            'harga' => $paket->harga,
            'ringkasan' => $paket->ringkasan(),
        ])->all();
    }
}
