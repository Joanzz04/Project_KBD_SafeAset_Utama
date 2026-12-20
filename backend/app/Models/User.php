<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'username',
        'email',
        'email_hash',
        'phone',
        'password_hash',
        'status',
        'must_change_password',
        'failed_login_attempts',
        'lockout_until',
        'last_login_at',
    ];

    protected $hidden = [
        'password_hash',
        'email_hash',
    ];

    protected function casts(): array
    {
        return [
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    /**
     * Pengguna ACTIVE yang memegang role tertentu dengan status role ACTIVE.
     * Contoh: User::withActiveRole('AGENT')->get();
     */
    public function scopeWithActiveRole($query, string $roleName)
    {
        return $query->where('users.status', 'ACTIVE')
            ->whereHas('roles', fn ($q) => $q
                ->where('role_name', $roleName)
                ->where('user_roles.status', 'ACTIVE'));
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id')
            ->withPivot('status');
    }

    public function hasRole($roleName): bool
    {
        if ($this->status !== 'ACTIVE') {
            return false;
        }

        return $this->roles()
            ->where('role_name', $roleName)
            ->wherePivot('status', 'ACTIVE')
            ->exists();
    }

    public function hasAnyRole(array $roleNames): bool
    {
        if ($this->status !== 'ACTIVE') {
            return false;
        }

        return $this->roles()
            ->whereIn('role_name', $roleNames)
            ->wherePivot('status', 'ACTIVE')
            ->exists();
    }

    /**
     * Cek apakah user punya role ADMIN yang masih ACTIVE.
     * Dipakai middleware `admin` dan gating menu di view.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('ADMIN');
    }

    /**
     * Cek apakah user punya role SELLER yang masih ACTIVE.
     * Dipakai untuk membatasi pembuatan listing properti.
     */
    public function isSeller(): bool
    {
        return $this->hasRole('SELLER');
    }

    public function isAgent(): bool
    {
        return $this->hasRole('AGENT');
    }

    public function latestSellerApplication()
    {
        return $this->hasOne(SellerApplication::class, 'user_id')->latestOfMany();
    }
}
