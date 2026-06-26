<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Libur;
use App\Events\LiburEvent;
use Illuminate\Http\Request;

class LiburController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => Libur::latest('tanggal_mulai')->get()
        ]);
    }

    public function show($id)
    {
        return response()->json([
            'success' => true,
            'data' => Libur::findOrFail($id)
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',

            'nama' => 'required|string|max:255',
            'keterangan' => 'nullable|string|max:255',
            'tipe' => 'required|in:nasional,sekolah,custom'
        ]);

        $libur = Libur::create([

            // untuk kompatibilitas data lama
            'tanggal' => $request->tanggal_mulai,

            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,

            'nama' => $request->nama,
            'keterangan' => $request->keterangan,
            'tipe' => $request->tipe,

            'is_active' => true,
        ]);

        broadcast(new LiburEvent($libur, 'created'))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Libur berhasil ditambahkan',
            'data' => $libur
        ]);
    }

    public function update(Request $request, $id)
    {
        $libur = Libur::findOrFail($id);

        $request->validate([
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',

            'nama' => 'required|string|max:255',
            'keterangan' => 'nullable|string|max:255',
            'tipe' => 'required|in:nasional,sekolah,custom'
        ]);

        $libur->update([

            'tanggal' => $request->tanggal_mulai,

            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,

            'nama' => $request->nama,
            'keterangan' => $request->keterangan,
            'tipe' => $request->tipe,
        ]);

        broadcast(new LiburEvent($libur->fresh(), 'updated'))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Libur berhasil diperbarui',
            'data' => $libur->fresh()
        ]);
    }

    public function destroy($id)
    {
        $libur = Libur::findOrFail($id);

        broadcast(new LiburEvent($libur, 'deleted'))->toOthers();

        $libur->delete();

        return response()->json([
            'success' => true,
            'message' => 'Libur berhasil dihapus'
        ]);
    }

    public function toggle($id)
    {
        $libur = Libur::findOrFail($id);

        $libur->update([
            'is_active' => !$libur->is_active
        ]);

        broadcast(new LiburEvent($libur->fresh(), 'toggled'))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Status libur berhasil diubah',
            'data' => $libur->fresh()
        ]);
    }
}
