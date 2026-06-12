<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Waktu extends Model
{
    use HasFactory;

    protected $table = 'waktus';

    protected $fillable = [
        'nama',
        'hari',
        'jam_masuk_mulai',
        'jam_pulang_mulai',
        'batas_terlambat_pulang',
        'batas_terlambat',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ================= RELASI =================

    // 1 waktu bisa dipakai banyak absensi
    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    // ================= HELPER =================

    /**
     * Ambil waktu berdasarkan hari
     */
    public static function byHari(string $hari)
    {
        return self::where('hari', strtolower($hari))
            ->where('is_active', true)
            ->first();
    }

    /**
     * Cek apakah sekarang dalam jam masuk
     */
    public function isJamMasuk(string $nowTime): bool
    {
        return $nowTime >= $this->jam_masuk_mulai;
    }

    /**
     * Cek apakah sudah boleh pulang
     */
    public function isJamPulang(string $nowTime): bool
    {
        return $nowTime >= $this->jam_pulang_mulai
            && $nowTime <= $this->batas_terlambat_pulang;
    }

    /**
     * Cek status hadir / terlambat
     */
    public function getStatus(string $nowTime): string
    {
        return $nowTime > $this->batas_terlambat
            ? 'terlambat'
            : 'hadir';
    }

    public static function isHariLibur(string $tanggal): bool
    {
        return \App\Models\Libur::isLibur($tanggal);
    }
}
