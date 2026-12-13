<?php

namespace App\Http\Controllers\Owner;

use App\Enums\PaymentStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\RegisterRequest;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Auth\KodeVerifikasiEmail;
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
 * Email harus diverifikasi dengan kode sebelum P-03 bisa dipakai.
 */
class RegistrationController extends Controller
{
    /** Alamat yang sudah dipakai aplikasi, tidak boleh menjadi slug tenant (rute Customer /{tenant}). */
    private const SLUG_TERPAKAI = ['admin', 'build', 'daftar', 'dashboard', 'keluar', 'lupa-sandi', 'masuk', 'pembayaran', 'reset-sandi', 'storage', 'up', 'webhook'];

    /** Sesudah lunas, sesi pendaftaran hanya boleh memasukkan Owner dalam selang ini (menit). */
    private const BATAS_MASUK_OTOMATIS = 30;

    /** Nilai pilihan "Coba gratis" di P-03, pengganti id_paket. */
    private const COBA = 'coba';

    // Layanan penagihan, pengatur tenant aktif, dan kode verifikasi email.
    public function __construct(
        private readonly SubscriptionBilling $billing,
        private readonly TenantContext $konteks,
        private readonly KodeVerifikasiEmail $kode,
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
        $verifikasi = null;

        if ($tenant?->status === TenantStatus::MenungguPembayaran) {
            $owner = $this->owner($tenant);

            if (! $request->session()->hasOldInput('email')) {
                $request->session()->now('_old_input', ['nama_usaha' => $tenant->nama_usaha, 'nama' => $owner?->nama, 'email' => $owner?->email]);
            }

            // Email belum terbukti: tampilkan modal kode di atas form.
            // Galat isian form (bukan kode) didahulukan supaya tidak tertutup modal.
            $galat = $request->session()->get('errors');

            if ($owner !== null && $owner->email_terverifikasi_pada === null && (! $galat?->any() || $galat->has('kode'))) {
                $hasil = $this->kode->siapkan($owner);
                $verifikasi = [
                    'email' => $owner->email,
                    'jeda' => $this->kode->jedaDetik($owner),
                    'galat' => $galat?->first('kode') ?: $this->pesanKirim($hasil),
                    'info' => $request->session()->get('kode_info'),
                ];
            }
        }

        return view('owner.register.account', ['verifikasi' => $verifikasi]);
    }

    /** P-02: simpan Owner dan tenant "menunggu pembayaran", lalu ke P-03. */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tenant = $this->pendaftar($request);
        $tenant = $tenant?->status === TenantStatus::MenungguPembayaran ? $tenant : null;

        try {
            // Owner dan tenant disimpan sekaligus; kalau salah satu gagal, keduanya batal.
            $tenant = DB::transaction(function () use ($data, $tenant): Tenant {
                $owner = $tenant === null ? new User : $this->owner($tenant);

                if ($tenant === null) {
                    $tenant = new Tenant;
                    $tenant->forceFill(['status' => TenantStatus::MenungguPembayaran]);
                }

                // Slug dibuat ulang hanya saat nama usaha berubah.
                if ($tenant->nama_usaha !== $data['nama_usaha']) {
                    $tenant->fill(['nama_usaha' => $data['nama_usaha'], 'slug' => $this->slug($data['nama_usaha'], $tenant)]);
                }
                $tenant->save();

                $owner->fill(['nama' => $data['nama'], 'email' => $data['email'], 'kata_sandi_hash' => $data['password']])
                    ->forceFill(['id_tenant' => $tenant->getKey(), 'peran' => UserRole::Owner]);

                // Email diganti: harus dibuktikan lagi.
                if ($owner->isDirty('email')) {
                    $owner->forceFill(['email_terverifikasi_pada' => null]);
                }

                $owner->save();

                return $tenant;
            });
        } catch (UniqueConstraintViolationException) {
            // Dua pendaftaran bersamaan lolos pemeriksaan "unik" lalu bentrok di database.
            throw ValidationException::withMessages(['email' => __('validation.custom.email.unique')]);
        }

        $request->session()->regenerate();

        // Ingat pendaftar ini untuk langkah pilih paket.
        $request->session()->put('daftar.tenant', $tenant->getKey());

        // Email yang belum terbukti dialihkan lagi ke P-02, di sana kodenya dikirim.
        return redirect()->route('register.plan');
    }

    /** P-02: cocokkan kode dari modal verifikasi email. */
    public function verify(Request $request): RedirectResponse
    {
        $owner = $this->belumTerverifikasi($request);

        if ($owner === null) {
            return redirect()->route('register.plan');
        }

        // teks sendiri: tidak ada di Figma
        // Galat tanpa withInput supaya isian form di belakang modal tetap utuh.
        $kode = preg_replace('/\s+/', '', (string) $request->input('kode'));

        if (! preg_match('/^\d{6}$/', $kode)) {
            return redirect()->route('register.account')->withErrors(['kode' => 'Masukkan 6 angka kode verifikasi.']);
        }

        $pesan = match ($this->kode->periksa($owner, $kode)) {
            KodeVerifikasiEmail::BENAR => null,
            KodeVerifikasiEmail::SALAH => 'Kode salah. Sisa '.$this->kode->sisaPercobaan($owner).' percobaan.',
            KodeVerifikasiEmail::HABIS => 'Terlalu banyak percobaan. Tekan Kirim ulang untuk kode baru.',
            default => 'Kode sudah kedaluwarsa. Tekan Kirim ulang untuk kode baru.',
        };

        return $pesan === null
            ? redirect()->route('register.plan')
            : redirect()->route('register.account')->withErrors(['kode' => $pesan]);
    }

    /** P-02: tombol "Kirim ulang" di modal verifikasi email. */
    public function resendCode(Request $request): RedirectResponse
    {
        $owner = $this->belumTerverifikasi($request);

        if ($owner === null) {
            return redirect()->route('register.plan');
        }

        $hasil = $this->kode->kirim($owner);

        // teks sendiri: tidak ada di Figma
        return $hasil === KodeVerifikasiEmail::TERKIRIM
            ? redirect()->route('register.account')->with('kode_info', 'Kode baru sudah dikirim.')
            : redirect()->route('register.account')->withErrors(['kode' => $this->pesanKirim($hasil)]);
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

        // Sudah lunas: tampilkan Pembayaran Berhasil.
        if ($tenant->status === TenantStatus::Aktif) {
            return $this->selesai($request, $tenant);
        }

        // Tenant yang ditangguhkan atau nonaktif tidak boleh melanjutkan pendaftaran.
        if ($tenant->status !== TenantStatus::MenungguPembayaran) {
            $request->session()->forget('daftar');

            return redirect()->route('login')->withErrors(['auth' => __('auth.tenant_inactive')]);
        }

        // Paket baru bisa dipilih setelah email terbukti.
        if ($this->belumTerverifikasi($request) !== null) {
            return redirect()->route('register.account');
        }

        // Siapkan data modal QRIS bila tombol bayar baru saja ditekan.
        $payment = null;
        if ($id = $request->session()->get('bayar')) {
            $baris = $this->konteks->run($tenant, fn () => Payment::query()->find($id));
            $payment = $baris === null ? null : $this->billing->checkoutData($tenant, $baris);
        }

        return view('owner.register.plan', ['plans' => $this->pilihanPaket(), 'payment' => $payment]);
    }

    /** P-03: tombol "Bayar & Aktifkan Akun", "Mulai Coba Gratis", dan "Coba Lagi". */
    public function pay(Request $request): RedirectResponse
    {
        $tenant = $this->pendaftar($request);

        if ($tenant?->status !== TenantStatus::MenungguPembayaran) {
            return redirect()->route('register.plan');
        }

        if ($this->belumTerverifikasi($request) !== null) {
            return redirect()->route('register.account');
        }

        // Masa coba gratis langsung aktif tanpa QRIS.
        if ($request->input('id_paket') === self::COBA && ($paketCoba = SubscriptionPlan::untukCoba()) !== null) {
            $this->billing->startTrial($tenant, $paketCoba);
            $request->session()->put('daftar.coba', now()->timestamp);

            return redirect()->route('register.plan');
        }

        // teks sendiri: tidak ada di Figma
        // Pastikan paket dipilih dan masih dijual.
        $request->validate(['id_paket' => ['required', 'integer']], ['id_paket.required' => 'Pilih satu paket untuk melanjutkan.']);
        $paket = SubscriptionPlan::query()->aktif()->find($request->integer('id_paket'));

        if ($paket === null) {
            throw ValidationException::withMessages(['id_paket' => 'Paket ini sudah tidak tersedia. Pilih paket lain.']);
        }

        try {
            // Buat tagihan QRIS; kalau Midtrans tidak bisa dihubungi, tampilkan pesan galat.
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
            // Masuk otomatis hanya bila sesi ini baru saja memulai masa coba atau pembayarannya lunas.
            $lunas = (int) $request->session()->get('daftar.coba') >= now()->subMinutes(self::BATAS_MASUK_OTOMATIS)->timestamp
                || $this->konteks->run($tenant, fn () => Payment::query()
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
        // Dialog berhasil menyesuaikan: masa coba atau pembayaran.
        $coba = (bool) $this->konteks->run($tenant, fn () => Subscription::terkini()?->masa_coba);

        return view('owner.register.plan', [
            'plans' => $this->pilihanPaket(),
            'selected' => $coba ? self::COBA : $tenant->id_paket,
            'success' => ['nama_usaha' => $tenant->nama_usaha, 'email' => $owner?->email, 'coba' => $coba],
        ]);
    }

    // Tenant yang sedang mendaftar di sesi ini.
    private function pendaftar(Request $request): ?Tenant
    {
        $id = $request->session()->get('daftar.tenant');

        return $id === null ? null : Tenant::query()->find($id);
    }

    // Owner yang sedang mendaftar dan emailnya belum terbukti; kosong bila tidak ada.
    private function belumTerverifikasi(Request $request): ?User
    {
        $tenant = $this->pendaftar($request);

        if ($tenant?->status !== TenantStatus::MenungguPembayaran) {
            return null;
        }

        $owner = $this->owner($tenant);

        return $owner?->email_terverifikasi_pada === null ? $owner : null;
    }

    // Pesan bila email kode tidak jadi dikirim; kosong bila terkirim. teks sendiri: tidak ada di Figma
    private function pesanKirim(string $hasil): ?string
    {
        return match ($hasil) {
            KodeVerifikasiEmail::GAGAL => 'Email belum bisa dikirim. Periksa koneksi lalu tekan Kirim ulang.',
            KodeVerifikasiEmail::BATAS => 'Terlalu sering meminta kode. Coba lagi dalam satu jam.',
            KodeVerifikasiEmail::TUNGGU => 'Tunggu sebentar sebelum meminta kode baru.',
            default => null,
        };
    }

    // Akun pertama tenant dianggap Owner-nya.
    private function owner(Tenant $tenant): ?User
    {
        return $tenant->pengguna()->oldest('id_pengguna')->first();
    }

    // Alamat unik tenant dari nama usaha, diberi angka bila sudah dipakai.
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

    // Paket yang masih dijual, urut dari termurah.
    private function paketAktif()
    {
        return SubscriptionPlan::query()->aktif()->orderBy('harga')->orderBy('id_paket')->get();
    }

    // Data paket untuk kartu pilihan di P-03.
    /** @return list<array<string, mixed>> */
    private function pilihanPaket(): array
    {
        $paket = $this->paketAktif()->map(fn (SubscriptionPlan $paket): array => [
            'id_paket' => $paket->id_paket,
            'nama_paket' => $paket->nama_paket,
            'harga' => $paket->harga,
            'ringkasan' => $paket->ringkasan(),
        ])->all();

        // Masa coba tampil paling atas dan terpilih sejak awal. teks sendiri: tidak ada di Figma
        $paketCoba = SubscriptionPlan::untukCoba();

        return $paketCoba === null ? $paket : [[
            'id_paket' => self::COBA,
            'nama_paket' => 'Coba gratis '.config('ordexa.langganan.coba_hari').' hari',
            'harga' => 0,
            'ringkasan' => 'Fitur paket '.$paketCoba->nama_paket.'. Tanpa bayar, dihitung mulai hari ini.',
        ], ...$paket];
    }
}
