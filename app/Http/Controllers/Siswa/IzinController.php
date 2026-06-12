<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\Izin;
use App\Models\IzinPesan;
use App\Models\Absensi;
use App\Events\IzinPesanEvent;
use App\Events\IzinEvent;

class IzinController extends Controller
{
    /**
     * 🔥 BUAT IZIN (AUTO ISI DATA LMS)
     */
    public function store(Request $request)
    {
        $request->validate([
            'tanggal_izin' => 'required|date',
            'jenis_izin'   => 'required|in:sakit,izin,lainnya',
            'keterangan'   => 'nullable|string',
        ]);

        $user = Auth::user();

        // 🔥 CEK SUDAH PERNAH IZIN DI TANGGAL INI
        $sudahIzin = Izin::where('user_id', $user->id)
        ->whereDate('tanggal_izin', $request->tanggal_izin)
        ->exists();

        if ($sudahIzin) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah mengajukan izin di tanggal ini'
            ], 400);
        }

        // 🔥 AMBIL DATA DARI LMS
        $response = Http::post(
            'https://backendlms.smkn8medan.sch.id/api/service/student-full-data',
            [
                'login' => $user->identifier
            ]
        );

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Gagal ambil data siswa'
            ], 500);
        }

        $lms = $response->json();

        $student = $lms['data']['student'] ?? [];
        $kelas   = $lms['data']['class']['name'] ?? null;
        $jurusan = $lms['data']['department']['name'] ?? null;

        // 🔥 SIMPAN IZIN
        $izin = Izin::create([
            'user_id'       => $user->id,
            'siswa_id'      => $user->siswa?->id,
            'nama_lengkap'  => $student['name'] ?? $user->name,
            'nisn'          => $student['nisn'] ?? null,
            'kelas'         => $kelas,
            'jurusan'       => $jurusan,
            'tanggal_izin'  => $request->tanggal_izin,
            'jenis_izin'    => $request->jenis_izin,
            'keterangan'    => $request->keterangan,
            'status'        => 'pending',
        ]);

        // 🔥 PESAN AWAL (CHAT)
        $pesan = IzinPesan::create([
            'izin_id'     => $izin->id,
            'sender_id'   => $user->id,
            'sender_type' => 'siswa',
            'pesan'       => $request->keterangan ?? 'Mengajukan izin',
        ]);

        broadcast(new IzinPesanEvent($pesan))->toOthers();

        // 🔥 REALTIME
        broadcast(new IzinEvent($izin, 'created'))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Izin berhasil dikirim',
            'data'    => $izin
        ]);
    }

    /**
     * 🔥 APPROVE / TOLAK IZIN (ADMIN)
     */
    public function approve(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'pesan'  => 'nullable|string'
        ]);

        $user = Auth::user(); // admin

        $izin = Izin::findOrFail($id);

        $izin->update([
            'status'           => $request->status,
            'disetujui_oleh'   => $user->admin?->id,
            'disetujui_pada'   => now(),
        ]);

        // 🔥 AUTO MASUK KE IZIN PESAN
        $pesan = IzinPesan::create([
            'izin_id'     => $izin->id,
            'sender_id'   => $user->id,
            'sender_type' => 'admin',
            'pesan'       => $request->pesan ?? ($request->status === 'disetujui'
                            ? 'Izin disetujui'
                            : 'Izin ditolak'),
        ]);

        broadcast(new IzinPesanEvent($pesan))->toOthers();

        // 🔥 JIKA DISETUJUI → SET ABSENSI IZIN
        if ($request->status === 'disetujui') {

            Absensi::updateOrCreate(
                [
                    'user_id' => $izin->user_id,
                    'tanggal' => $izin->tanggal_izin
                ],
                [
                    'siswa_id' => $izin->siswa_id,
                    'status'   => 'izin',
                    'keterangan' => 'Izin disetujui'
                ]
            );
        }

        broadcast(new IzinEvent($izin->fresh(), $request->status))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'Izin berhasil diproses',
            'data'    => $izin
        ]);
    }

    /**
     * 🔥 KIRIM PESAN (CHAT)
     */
    public function kirimPesan(Request $request, $izinId)
    {
        $request->validate([
            'pesan' => 'required|string'
        ]);

        $user = Auth::user();

        $izin = Izin::findOrFail($izinId);

        $pesan = IzinPesan::create([
            'izin_id'     => $izin->id,
            'sender_id'   => $user->id,
            'sender_type' => $user->role === 'admin' ? 'admin' : 'siswa',
            'pesan'       => $request->pesan,
        ]);

        broadcast(new IzinPesanEvent($pesan))->toOthers();

        return response()->json([
            'success' => true,
            'data'    => $pesan
        ]);
    }

    public function markAsRead($izinId)
    {
        $user = Auth::user();

        $izin = Izin::findOrFail($izinId);

        // 🔥 Ambil pesan lawan (bukan milik user ini)
        $pesans = IzinPesan::where('izin_id', $izin->id)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->get();

        foreach ($pesans as $pesan) {
            $pesan->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

            // 🔥 Broadcast realtime READ
            broadcast(new IzinPesanEvent($pesan, 'read'))->toOthers();
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesan sudah dibaca'
        ]);
    }

    /**
     * 🔥 LIST IZIN USER
     */
    public function index()
    {
        $user = Auth::user();

        $data = Izin::with('pesans')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }
}
