<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Libur extends Model
{
    use HasFactory;

    protected $table = 'liburs';

    protected $fillable = [
        'tanggal',
        'nama',
        'keterangan',
        'tipe',
        'is_active',
    ];

    protected $casts = [
        'tanggal'   => 'date',
        'is_active' => 'boolean',
    ];

    // =========================
    // 🔥 HELPER UTAMA
    // =========================

    /**
     * Cek apakah tanggal tertentu libur
     */
    public static function isLibur($tanggal): bool
{
    $date = \Carbon\Carbon::parse($tanggal);

    if ($date->isWeekend()) {
        return true;
    }

    return self::whereDate('tanggal', $tanggal)
        ->where('is_active', true)
        ->exists();
}
    // public static function isLibur($tanggal): bool
    // {
    //     return self::whereDate('tanggal', $tanggal)
    //         ->where('is_active', true)
    //         ->exists();
    // }

    /**
     * Ambil data libur di tanggal tertentu
     */
    public static function getLibur($tanggal)
    {
        return self::whereDate('tanggal', $tanggal)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Scope: hanya yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: filter berdasarkan tipe
     */
    public function scopeByTipe($query, $tipe)
    {
        return $query->where('tipe', $tipe);
    }
}
