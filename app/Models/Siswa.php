<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $fillable = [
        'user_id',
        'nisn',
        'name',
        'kelas',
        'tingkat',
        'jurusan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function barcode()
    {
        return $this->hasOne(SiswaBarcode::class);
    }

    public function izins()
    {
        return $this->hasMany(Izin::class);
    }
}
