<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsPengumuman extends Model
{
    protected $table = 'cms_pengumumans';

    protected $fillable = [

        'admin_id',
        'judul',
        'isi',
        'icon',
        'warna',
        'is_active',
        'is_pinned',
        'urutan',

    ];

    protected $casts = [

        'is_active' => 'boolean',
        'is_pinned' => 'boolean',

    ];

    // relasi admin
    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
