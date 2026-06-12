<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\Izin;
use App\Models\IzinPesan;
use App\Models\Absensi;

use App\Events\IzinEvent;
use App\Events\IzinPesanEvent;

class IzinController extends Controller
{
    /**
     * LIST SEMUA IZIN SISWA
     */
    public function index()
    {
        $data = Izin::with([
                'pesans.sender',
                'admin',
                'siswa'
            ])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'total'   => $data->count(),
            'data'    => $data
        ]);
    }

    /**
     * DETAIL IZIN + CHAT
     */
    public function show($id)
    {
        $izin = Izin::with([
                'pesans.sender',
                'admin',
                'siswa'
            ])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $izin
        ]);
    }

    /**
     * TERIMA / TOLAK IZIN
     */
    public function approve(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'pesan'  => 'nullable|string'
        ]);

        $adminUser = Auth::user();

        $izin = Izin::findOrFail($id);

        $izin->update([
            'status'         => $request->status,
            'disetujui_oleh' => $adminUser->admin?->id,
            'disetujui_pada' => now(),
        ]);

        $templatePesan = $request->status === 'disetujui'
            ? 'Izin kamu diterima. Tetap jaga kesehatan dan segera kembali mengikuti kegiatan belajar.'
            : 'Mohon maaf, izin kamu ditolak. Jika ada kesalahan data silakan hubungi wali kelas.';

        $pesan = IzinPesan::create([
            'izin_id'     => $izin->id,
            'sender_id'   => $adminUser->id,
            'sender_type' => 'admin',
            'pesan'       => $request->pesan ?: $templatePesan,
        ]);

        broadcast(new IzinPesanEvent($pesan))->toOthers();

        if ($request->status === 'disetujui') {

            Absensi::updateOrCreate(
                [
                    'user_id' => $izin->user_id,
                    'tanggal' => $izin->tanggal_izin
                ],
                [
                    'siswa_id'   => $izin->siswa_id,
                    'status'     => 'izin',
                    'keterangan' => 'Izin disetujui admin'
                ]
            );
        }

        broadcast(
            new IzinEvent(
                $izin->fresh(),
                $request->status
            )
        )->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Izin berhasil diproses',
            'data'    => $izin->fresh()
        ]);
    }

    /**
     * BALAS PESAN SISWA
     */
    public function kirimPesan(Request $request, $id)
    {
        $request->validate([
            'pesan' => 'required|string'
        ]);

        $adminUser = Auth::user();

        $izin = Izin::findOrFail($id);

        $pesan = IzinPesan::create([
            'izin_id'     => $izin->id,
            'sender_id'   => $adminUser->id,
            'sender_type' => 'admin',
            'pesan'       => $request->pesan,
        ]);

        broadcast(
            new IzinPesanEvent($pesan)
        )->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil dikirim',
            'data'    => $pesan
        ]);
    }

    /**
     * TANDAI CHAT SUDAH DIBACA
     */
    public function markAsRead($id)
    {
        $user = Auth::user();

        $izin = Izin::findOrFail($id);

        $pesans = IzinPesan::where('izin_id', $izin->id)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->get();

        foreach ($pesans as $pesan) {

            $pesan->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

            broadcast(
                new IzinPesanEvent(
                    $pesan,
                    'read'
                )
            )->toOthers();
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesan sudah dibaca'
        ]);
    }
}
