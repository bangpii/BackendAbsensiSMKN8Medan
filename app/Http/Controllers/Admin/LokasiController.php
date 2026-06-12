<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Lokasi;
use App\Events\LokasiEvent;

class LokasiController extends Controller
{
    /**
     * LOKASI AKTIF
     */
    public function index()
    {
        $lokasi = Lokasi::first();

        return response()->json([
            'success' => true,
            'data'    => $lokasi
        ]);
    }

    /**
     * DETAIL LOKASI
     */
    public function show()
    {
        $lokasi = Lokasi::firstOrFail();

        return response()->json([
            'success' => true,
            'data'    => $lokasi
        ]);
    }

    /**
     * UPDATE LOKASI
     */
    public function update(Request $request)
    {
        $request->validate([
            'nama_lokasi' => 'required|string|max:255',
            'lat_min'     => 'required|numeric',
            'lat_max'     => 'required|numeric',
            'lng_min'     => 'required|numeric',
            'lng_max'     => 'required|numeric',
        ]);

        $lokasi = Lokasi::firstOrFail();

        $lokasi->update([
            'nama_lokasi' => $request->nama_lokasi,
            'lat_min'     => $request->lat_min,
            'lat_max'     => $request->lat_max,
            'lng_min'     => $request->lng_min,
            'lng_max'     => $request->lng_max,
        ]);

        broadcast(
            new LokasiEvent(
                $lokasi->fresh(),
                'updated'
            )
        )->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Lokasi berhasil diperbarui',
            'data'    => $lokasi->fresh()
        ]);
    }
}
