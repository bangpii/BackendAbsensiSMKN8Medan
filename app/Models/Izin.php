<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Izin extends Model
{
    protected $fillable = [
        'user_id',
        'siswa_id',
        'nama_lengkap',
        'nisn',
        'kelas',
        'jurusan',
        'tanggal_izin',
        'jenis_izin',
        'keterangan',
        'status',
        'disetujui_oleh',
        'disetujui_pada',
    ];

    protected $casts = [
        'tanggal_izin' => 'date',
        'disetujui_pada' => 'datetime',
    ];

    // ================= RELASI =================

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'disetujui_oleh');
    }

    public function pesans()
    {
        return $this->hasMany(IzinPesan::class);
    }

    // ================= HELPER =================

    public function isDisetujui(): bool
    {
        return $this->status === 'disetujui';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isDitolak(): bool
    {
        return $this->status === 'ditolak';
    }
}
