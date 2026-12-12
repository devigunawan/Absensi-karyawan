<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_HR_ADMIN = 'hr_admin';
    public const ROLE_KARYAWAN = 'karyawan';

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_HR_ADMIN], true);
    }

    /** Atasan = karyawan yang punya bawahan. */
    public function isSupervisor(): bool
    {
        return $this->employee?->subordinates()->exists() ?? false;
    }

    /**
     * Id karyawan yang datanya boleh dilihat user ini di panel admin.
     * null = semua (admin); selain itu hanya bawahan langsung.
     */
    public function visibleEmployeeIds(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }

        return $this->employee?->subordinates()->pluck('id')->all() ?? [];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ($this->isAdmin() || $this->isSupervisor());
    }
}
