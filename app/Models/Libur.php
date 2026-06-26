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
        'tanggal_mulai',
        'tanggal_selesai',
        'nama',
        'keterangan',
        'tipe',
        'is_active',
    ];

    protected $casts = [
        'tanggal'   => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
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

    // sabtu & minggu
    if ($date->isWeekend()) {
        return true;
    }

    return self::where('is_active', true)
        ->where(function ($query) use ($tanggal) {

            // data lama
            $query->whereDate('tanggal', $tanggal)

            // data baru rentang tanggal
            ->orWhere(function ($q) use ($tanggal) {

                $q->whereNotNull('tanggal_mulai')
                  ->whereNotNull('tanggal_selesai')
                  ->where('tanggal_mulai', '<=', $tanggal)
                  ->where('tanggal_selesai', '>=', $tanggal);
            });

        })
        ->exists();
}

public static function getLibur($tanggal)
{
    return self::where('is_active', true)
        ->where(function ($query) use ($tanggal) {

            $query->whereDate('tanggal', $tanggal)

            ->orWhere(function ($q) use ($tanggal) {

                $q->whereNotNull('tanggal_mulai')
                  ->whereNotNull('tanggal_selesai')
                  ->where('tanggal_mulai', '<=', $tanggal)
                  ->where('tanggal_selesai', '>=', $tanggal);
            });

        })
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
