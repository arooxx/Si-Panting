<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const PERAN = ['ibu', 'kader', 'bidan'];

    /** Peran yang boleh dibuat dan dikelola kader lewat web. Akun bidan hanya lewat seeder. */
    public const PERAN_DIKELOLA_KADER = ['ibu', 'kader'];

    protected $fillable = ['nama', 'username', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function label(): string
    {
        return match ($this->role) {
            'ibu' => 'Ibu / Wali',
            'kader' => 'Kader Posyandu',
            'bidan' => 'Bidan',
            default => $this->role,
        };
    }
}
