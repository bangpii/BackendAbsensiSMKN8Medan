<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Lokasi;
use Illuminate\Http\Request;

class LokasiController extends Controller
{
    /**
     * Ambil lokasi aktif untuk Flutter
     */
    public function aktif()
    {
        $lokasi = Lokasi::where('is_active', true)->first();

        if (!$lokasi) {
            return response()->json([
                'success' => false,
                'message' => 'Lokasi aktif tidak ditemukan',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lokasi aktif berhasil diambil',
            'data' => [
                'id'          => $lokasi->id,
                'nama_lokasi' => $lokasi->nama_lokasi,
                'maps_url'    => $lokasi->maps_url,
                'lat_min'     => $lokasi->lat_min,
                'lat_max'     => $lokasi->lat_max,
                'lng_min'     => $lokasi->lng_min,
                'lng_max'     => $lokasi->lng_max,
                'is_active'   => $lokasi->is_active,
                'updated_at'  => $lokasi->updated_at,
            ]
        ]);
    }
}
