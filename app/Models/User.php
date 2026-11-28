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

    protected $fillable = [
        'nama',
        'email',
        'kata_sandi_hash',
    ];

    protected $hidden = [
        'kata_sandi_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'kata_sandi_hash' => 'hashed',
            'peran' => UserRole::class,
            'terakhir_buka_pesanan' => 'datetime',
        ];
    }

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

    public function isSuperAdmin(): bool
    {
        return $this->peran === UserRole::SuperAdmin;
    }

    public function isOwner(): bool
    {
        return $this->peran === UserRole::Owner;
    }
}
