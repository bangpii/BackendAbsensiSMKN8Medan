<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name',
        'identifier',
        'email',
        'password',
        'role',
        'photo',
        'is_online',
        'last_seen',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',

            // 🔥 TAMBAHAN PENTING
            'last_seen' => 'datetime',
            'is_online' => 'boolean',
        ];
    }

    // 🔥 RELASI
    public function siswa()
    {
        return $this->hasOne(Siswa::class);
    }

    public function admin()
    {
        return $this->hasOne(Admin::class);
    }

    // 🔥 HELPER ONLINE STATUS
    public function isOnline()
    {
        return $this->is_online && $this->last_seen && $this->last_seen >= now()->subSeconds(30);
    }

    public function otpCodes()
    {
        return $this->hasMany(OtpCode::class);
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function izins()
    {
        return $this->hasMany(Izin::class);
    }
}
