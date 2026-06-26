<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    use HasFactory;

    protected $table = 'lokasis';

    protected $fillable = [
        'nama_lokasi',
        'maps_url',
        'lat_min',
        'lat_max',
        'lng_min',
        'lng_max',
        'is_active',
    ];

    protected $casts = [
        'lat_min'  => 'float',
        'lat_max'  => 'float',
        'lng_min'  => 'float',
        'lng_max'  => 'float',
        'is_active'=> 'boolean',
    ];
}
