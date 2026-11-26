<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_MANAGER = 'manager';
    public const ROLE_STAFF_GUDANG = 'staff_gudang';
    public const ROLE_PURCHASING = 'purchasing';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    public function canApprovePo(): bool
    {
        return $this->hasRole([self::ROLE_ADMIN, self::ROLE_MANAGER]);
    }

    public function canManageMaster(): bool
    {
        return $this->hasRole([self::ROLE_ADMIN, self::ROLE_STAFF_GUDANG, self::ROLE_PURCHASING]);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_MANAGER => 'Manager / Pimpinan',
            self::ROLE_STAFF_GUDANG => 'Staff Gudang',
            self::ROLE_PURCHASING => 'Staff Purchasing',
            default => ucfirst($this->role),
        };
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }
}
