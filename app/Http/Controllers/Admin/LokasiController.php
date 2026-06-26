<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Lokasi;
use App\Events\LokasiEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;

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

    // SEARCH GOOGLE MAPS

    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string',
        ]);

        /** @var Response $response */
        $response = Http::withHeaders([
            'X-Goog-Api-Key' => config('services.google_maps.key'),
            'X-Goog-FieldMask' =>
                'places.displayName,places.formattedAddress,places.location',
        ])->post(
            'https://places.googleapis.com/v1/places:searchText',
            [
                'textQuery' => $request->input('query'),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $response->json(),
        ]);
    }

    /**
     * UPDATE LOKASI
     */
    public function update(Request $request)
    {
        $request->validate([
            'nama_lokasi' => 'required|string|max:255',

            'maps_url'    => 'nullable|string|max:255',

            'lat_min'     => 'required|numeric',
            'lat_max'     => 'required|numeric',
            'lng_min'     => 'required|numeric',
            'lng_max'     => 'required|numeric',
        ]);

        $lokasi = Lokasi::firstOrFail();

        $lokasi->update([
            'nama_lokasi' => $request->nama_lokasi,

            'maps_url'    => $request->maps_url,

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
