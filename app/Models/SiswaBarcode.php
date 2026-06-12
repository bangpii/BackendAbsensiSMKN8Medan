<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiswaBarcode extends Model
{
    use HasFactory;

    protected $table = 'siswa_barcodes';

    protected $fillable = [
        'siswa_id',
        'barcode_value',
        'qr_image_url',
        'qr_public_id',
        'generated_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
