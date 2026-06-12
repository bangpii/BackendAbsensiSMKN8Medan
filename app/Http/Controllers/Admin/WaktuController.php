<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Waktu;
use App\Events\WaktuEvent;

class WaktuController extends Controller
{
    /**
     * LIST
     */
    public function index()
    {
        $data = Waktu::orderBy('id')->get();

        return response()->json([
            'success' => true,
            'total' => $data->count(),
            'data' => $data,
        ]);
    }

    /**
     * DETAIL
     */
    public function show($id)
    {
        $waktu = Waktu::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $waktu,
        ]);
    }

    /**
     * CREATE
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'hari' => 'required|in:senin,selasa,rabu,kamis,jumat,sabtu,minggu',
            'jam_masuk_mulai' => 'required',
            'jam_pulang_mulai' => 'required',
            'batas_terlambat_pulang' => 'required',
            'batas_terlambat' => 'required',
        ]);

        $waktu = Waktu::create([
            'nama' => $request->nama,
            'hari' => $request->hari,
            'jam_masuk_mulai' => $request->jam_masuk_mulai,
            'jam_pulang_mulai' => $request->jam_pulang_mulai,
            'batas_terlambat_pulang' => $request->batas_terlambat_pulang,
            'batas_terlambat' => $request->batas_terlambat,
            'is_active' => true,
        ]);

        broadcast(
            new WaktuEvent($waktu, 'created')
        )->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Waktu berhasil ditambahkan',
            'data' => $waktu,
        ]);
    }

    /**
     * UPDATE
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'hari' => 'required|in:senin,selasa,rabu,kamis,jumat,sabtu,minggu',
            'jam_masuk_mulai' => 'required',
            'jam_pulang_mulai' => 'required',
            'batas_terlambat_pulang' => 'required',
            'batas_terlambat' => 'required',
        ]);

        $waktu = Waktu::findOrFail($id);

        $waktu->update([
            'nama' => $request->nama,
            'hari' => $request->hari,
            'jam_masuk_mulai' => $request->jam_masuk_mulai,
            'jam_pulang_mulai' => $request->jam_pulang_mulai,
            'batas_terlambat_pulang' => $request->batas_terlambat_pulang,
            'batas_terlambat' => $request->batas_terlambat,
        ]);

        broadcast(
            new WaktuEvent($waktu, 'updated')
        )->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Waktu berhasil diperbarui',
            'data' => $waktu->fresh(),
        ]);
    }

    /**
     * DELETE
     */
    public function destroy($id)
    {
        $waktu = Waktu::findOrFail($id);

        $data = $waktu->toArray();

        $waktu->delete();

        broadcast(
            new WaktuEvent(
                new Waktu($data),
                'deleted'
            )
        )->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Waktu berhasil dihapus',
        ]);
    }

    /**
     * TOGGLE AKTIF/NONAKTIF
     */
    public function toggle($id)
    {
        $waktu = Waktu::findOrFail($id);

        $waktu->update([
            'is_active' => !$waktu->is_active,
        ]);

        broadcast(
            new WaktuEvent(
                $waktu,
                'toggled'
            )
        )->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diubah',
            'data' => $waktu->fresh(),
        ]);
    }
}
