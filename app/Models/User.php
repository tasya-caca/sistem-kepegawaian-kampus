<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'nip_nidn',
        'name',
        'email',
        'password',
        'must_change_password',
        'is_active',
        'last_login_at',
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
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'user_id');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id')->latest();
    }

    public function roleLabel(): string
    {
        return match ($this->getRoleNames()->first()) {
            'super_admin' => 'Super Admin (BMSI)',
            'admin_sdm' => 'Admin SDM (LPSDM)',
            'admin_payroll' => 'Admin Payroll (BAK)',
            'atasan' => 'Atasan Unit',
            'pimpinan' => 'Pimpinan Universitas',
            'pegawai' => 'Pegawai',
            default => 'Pegawai',
        };
    }

    public function canViewGaji(Pegawai $target): bool
    {
        if ($this->hasAnyRole(['pimpinan', 'admin_payroll'])) {
            return true;
        }

        return $this->pegawai && $this->pegawai->id === $target->id;
    }
}
