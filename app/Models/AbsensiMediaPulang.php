<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiMediaPulang extends Model
{
    use HasFactory;

    protected $table = 'absensi_media_pulang';

    protected $fillable = [
        'absensi_id',
        'tipe_pulang',
        'media_url_pulang',
        'public_id_pulang',
        'file_size_pulang',
        'file_size_readable_pulang',
        'mime_type_pulang',
        'metadata_pulang',
    ];

    protected $casts = [
        'metadata_pulang'   => 'array',
        'file_size_pulang'  => 'integer',
        'tipe_pulang'       => 'string',
    ];

    public function absensi(): BelongsTo
    {
        return $this->belongsTo(Absensi::class);
    }
}
