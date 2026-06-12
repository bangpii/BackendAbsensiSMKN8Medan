<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Absensi;
use App\Models\Siswa;

class AbsensiAdminController extends Controller
{
    /**
     * LIST ABSENSI
     */
    public function index(Request $request)
    {
        $query = Absensi::with([
            'user',
            'siswa',
            'media',
            'mediaPulang',
            'waktu'
        ]);

        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->status
            );
        }

        if ($request->filled('kelas')) {

            $query->whereHas(
                'siswa',
                function ($q) use ($request) {

                    $q->where(
                        'kelas',
                        'like',
                        $request->kelas . '%'
                    );

                }
            );
        }

        if ($request->filled('tanggal')) {

            $query->whereDate(
                'tanggal',
                $request->tanggal
            );
        }

        $data = $query
            ->latest()
            ->paginate(
                $request->per_page ?? 20
            );

        return response()->json([
            'success' => true,
            'data'    => $data
        ]);
    }

    /**
     * DETAIL ABSENSI
     */
    public function show($id)
    {
        $absensi = Absensi::with([
            'user',
            'siswa',
            'media',
            'mediaPulang',
            'waktu'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $absensi
        ]);
    }

    /**
     * UPDATE ABSENSI
     */
    public function update(
        Request $request,
        $id
    ) {
        $request->validate([
            'status' => 'required|in:hadir,terlambat,izin,alpa',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $absensi = Absensi::findOrFail($id);

        $absensi->update([
            'status' => $request->status,
            'keterangan' => $request->keterangan,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Absensi berhasil diperbarui',
            'data'    => $absensi->fresh()
        ]);
    }

    /**
     * HAPUS ABSENSI
     */
    public function destroy($id)
    {
        $absensi = Absensi::findOrFail($id);

        $absensi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Absensi berhasil dihapus'
        ]);
    }

    /**
     * STATISTIK SISWA
     */
    public function statistik()
    {
        $siswas = Siswa::with('user')
            ->get();

        $data = $siswas->map(function ($siswa) {

            return [
                'siswa_id'   => $siswa->id,
                'nama'       => $siswa->name,
                'kelas'      => $siswa->kelas,
                'jurusan'    => $siswa->jurusan,

                'hadir' => Absensi::where(
                    'siswa_id',
                    $siswa->id
                )->where(
                    'status',
                    'hadir'
                )->count(),

                'terlambat' => Absensi::where(
                    'siswa_id',
                    $siswa->id
                )->where(
                    'status',
                    'terlambat'
                )->count(),

                'izin' => Absensi::where(
                    'siswa_id',
                    $siswa->id
                )->where(
                    'status',
                    'izin'
                )->count(),

                'alpa' => Absensi::where(
                    'siswa_id',
                    $siswa->id
                )->where(
                    'status',
                    'alpa'
                )->count(),
            ];
        });

        return response()->json([
            'success' => true,
            'total'   => $data->count(),
            'data'    => $data
        ]);
    }
}
