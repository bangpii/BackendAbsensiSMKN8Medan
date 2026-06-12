<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'siswa_id',
        'waktu_id',
        'tanggal',
        'jam_masuk',
        'jam_pulang',
        'status',
        'lat_masuk',
        'lng_masuk',
        'lat_pulang',
        'lng_pulang',
        'keterangan',
    ];

    protected $casts = [
        'tanggal'    => 'date',
        'jam_masuk'  => 'datetime:H:i',
        'jam_pulang' => 'datetime:H:i',
    ];

    // ==================== RELASI ====================
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function media()
    {
        return $this->hasOne(AbsensiMedia::class);
    }

    public function mediaPulang()
    {
        return $this->hasOne(AbsensiMediaPulang::class);
    }

    // ==================== ACCESSORS ====================
    public function getBuktiAbsensiUrlAttribute(): ?string
    {
        return $this->media?->media_url;
    }

    public function getTipeAbsensiAttribute(): ?string
    {
        return $this->media?->tipe;
    }

    public function getBuktiAbsensiPulangUrlAttribute(): ?string
    {
        return $this->mediaPulang?->media_url_pulang;
    }

    // ==================== HELPER METHODS ====================
    public function isSudahMasuk(): bool
    {
        return !is_null($this->jam_masuk);
    }

    public function isSudahPulang(): bool
    {
        return !is_null($this->jam_pulang);
    }

    public function isCameraAbsensi(): bool
    {
        return $this->tipe_absensi === 'camera';
    }

    public function isBarcodeAbsensi(): bool
    {
        return $this->tipe_absensi === 'barcode';
    }

    public function isLibur(): bool
    {
        return \App\Models\Libur::isLibur($this->tanggal);
    }

    public function waktu()
    {
        return $this->belongsTo(Waktu::class);
    }
}
