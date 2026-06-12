<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsHomeSection extends Model
{
    protected $table = 'cms_home_sections';

    protected $fillable = [

        'section_type',
        'ref_id',
        'is_active',
        'urutan',

    ];

    protected $casts = [

        'is_active' => 'boolean',

    ];

    // helper ambil data
    public function data()
    {
        return match ($this->section_type) {

            'event' =>
                CmsEvent::find($this->ref_id),

            'pengumuman' =>
                CmsPengumuman::find($this->ref_id),

            default => null,
        };
    }
}
