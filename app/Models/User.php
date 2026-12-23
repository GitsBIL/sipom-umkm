<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

class User extends Authenticatable
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_OWNER = 'owner';

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'username',
        'password',
        'role',
        'status_aktif',
        'failed_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime',
        ];
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isAktif(): bool
    {
        return (bool) ($this->status_aktif ?? true);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null
            && $this->locked_until->isFuture();
    }

    public function remainingLockMinutes(): int
    {
        if (! $this->isLocked()) {
            return 0;
        }

        $seconds = Carbon::now('Asia/Jakarta')->diffInSeconds($this->locked_until, false);

        return max(1, (int) ceil($seconds / 60));
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_user', 'id_user');
    }

    public function pembayaranTerverifikasi(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'verified_by', 'id_user');
    }

    public function logStatusPesanan(): HasMany
    {
        return $this->hasMany(LogStatusPesanan::class, 'changed_by', 'id_user');
    }

    public function biayaOperasional(): HasMany
    {
        return $this->hasMany(BiayaOperasional::class, 'id_user', 'id_user');
    }
}