<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiMedia extends Model
{
    use HasFactory;

    protected $table = 'absensi_media';

    protected $fillable = [
        'absensi_id',
        'tipe',
        'media_url',
        'public_id',
        'file_size',
        'file_size_readable',
        'mime_type',
        'metadata',
    ];

    protected $casts = [
        'metadata'   => 'array',
        'file_size'  => 'integer',
        'tipe'       => 'string',   // tambahan agar lebih aman
    ];

    // ==================== RELASI ====================
    public function absensi(): BelongsTo
    {
        return $this->belongsTo(Absensi::class);
    }

    // ==================== HELPER METHODS ====================
    public function isCamera(): bool
    {
        return $this->tipe === 'camera';
    }

    public function isBarcode(): bool
    {
        return $this->tipe === 'barcode';
    }

    public function getFileSizeInMB(): float
    {
        if (!$this->file_size) return 0.0;
        return round($this->file_size / (1024 * 1024), 2);
    }

    public function getBarcodeValueAttribute(): ?string
    {
        return $this->metadata['scan_value'] ?? null;
    }

    // Bonus: akses mudah ke metadata
    public function getMetadataValue(string $key, $default = null)
    {
        return $this->metadata[$key] ?? $default;
    }
}
