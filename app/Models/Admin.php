<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $fillable = [
        'user_id',
        'name',
    ];

    // 🔥 RELATION USER
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 🔥 IZIN YANG DISETUJUI
    public function izinsDisetujui()
    {
        return $this->hasMany(Izin::class, 'disetujui_oleh');
    }

    // ═══════════════════════════════════════════════
    // CMS EVENT
    // ═══════════════════════════════════════════════

    public function cmsEvents()
    {
        return $this->hasMany(CmsEvent::class);
    }

    // ═══════════════════════════════════════════════
    // CMS PENGUMUMAN
    // ═══════════════════════════════════════════════

    public function cmsPengumumans()
    {
        return $this->hasMany(CmsPengumuman::class);
    }
}
