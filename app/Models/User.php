<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Mail\PasswordResetMail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use SensitiveParameter;

/**
 * pengguna: Super Admin dan Owner (Customer tidak punya akun).
 * Sengaja tanpa scope tenant: login terjadi sebelum tenant diketahui.
 * peran dan id_tenant tidak mass assignable supaya tidak bisa diisi dari input form.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_pengguna';

    /** Kolom kata sandi mengikuti model data: kata_sandi_hash. */
    protected $authPasswordName = 'kata_sandi_hash';

    // Kolom yang boleh diisi dari form.
    protected $fillable = [
        'nama',
        'email',
        'kata_sandi_hash',
    ];

    // Kata sandi dan token ingat saya tidak ikut tampil.
    protected $hidden = [
        'kata_sandi_hash',
        'remember_token',
    ];

    // Kata sandi otomatis di-hash saat disimpan.
    protected function casts(): array
    {
        return [
            'kata_sandi_hash' => 'hashed',
            'peran' => UserRole::class,
            'email_terverifikasi_pada' => 'datetime',
            'terakhir_buka_pesanan' => 'datetime',
        ];
    }

    // Usaha milik akun ini; kosong untuk Super Admin.
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'id_tenant', 'id_tenant');
    }

    /** Dipanggil Password broker (P-05). Tautan memakai APP_URL, bukan header Host dari permintaan. */
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $path = route('password.reset', ['token' => $token, 'email' => $this->email], absolute: false);
        $broker = (string) config('auth.defaults.passwords');

        Mail::to($this->email)->queue(new PasswordResetMail(
            rtrim((string) config('app.url'), '/').$path,
            (int) config("auth.passwords.{$broker}.expire"),
        ));
    }

    // Pengecekan peran untuk membatasi akses.
    public function isSuperAdmin(): bool
    {
        return $this->peran === UserRole::SuperAdmin;
    }

    // Pengecekan peran Owner.
    public function isOwner(): bool
    {
        return $this->peran === UserRole::Owner;
    }
}
