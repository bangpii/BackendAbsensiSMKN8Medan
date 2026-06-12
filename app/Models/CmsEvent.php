<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsEvent extends Model
{
    protected $table = 'cms_events';

    protected $fillable = [

        'admin_id',
        'judul',
        'deskripsi',
        'kategori',
        'warna',
        'gambar_url',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
        'urutan',

    ];

    protected $casts = [

        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'is_active' => 'boolean',

    ];

    // relasi admin
    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
