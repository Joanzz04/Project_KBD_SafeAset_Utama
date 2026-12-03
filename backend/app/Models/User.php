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
        'email_hash', // Tambahan untuk pencarian login email
        'phone',
        'password_hash',
        'status',
        'must_change_password', // <--- BARU
        'failed_login_attempts',
        'lockout_until',
    ];

    protected $hidden = [
        'password_hash',
        'email_hash',
    ];

    // Otomatis mengenkripsi email & phone di database, dan mendekripsinya saat dipanggil di web
    protected function casts(): array
    {
        return [
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'must_change_password' => 'boolean', // <--- BARU
        ];
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id')
            ->withPivot('status');
    }

    // ====== METHOD LAMA DIGANTI & DITAMBAH ======
    public function hasRole($roleName): bool
    {
        return $this->roles()
            ->where('role_name', $roleName)
            ->wherePivot('status', 'ACTIVE')
            ->exists();
    }

    public function hasAnyRole(array $roleNames): bool
    {
        return $this->roles()
            ->whereIn('role_name', $roleNames)
            ->wherePivot('status', 'ACTIVE')
            ->exists();
    }

    public function isAgent(): bool
    {
        return $this->hasRole('AGENT');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('ADMIN');
    }
}
