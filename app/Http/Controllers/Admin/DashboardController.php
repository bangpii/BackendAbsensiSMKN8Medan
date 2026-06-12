<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Siswa;
use App\Models\CmsPengumuman;
use App\Models\CmsEvent;
use App\Models\Izin;
use App\Models\Absensi;

use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        /*
        |--------------------------------------------------------------------------
        | SUMMARY
        |--------------------------------------------------------------------------
        */

        $totalSiswa = Siswa::count();

        $totalPengumumanAktif = CmsPengumuman::where(
            'is_active',
            true
        )->count();

        $totalEventAktif = CmsEvent::where(
            'is_active',
            true
        )->count();

        $totalIzinHariIni = Izin::whereDate(
            'tanggal_izin',
            $today
        )
        ->where(
            'status',
            'disetujui'
        )
        ->count();

        /*
        |--------------------------------------------------------------------------
        | EVENT AKTIF
        |--------------------------------------------------------------------------
        */

        $events = CmsEvent::with('admin')
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($event) {

                return [

                    'id' => $event->id,

                    'admin_id' => $event->admin_id,

                    'judul' => $event->judul,

                    'deskripsi' => $event->deskripsi,

                    'kategori' => $event->kategori,

                    'warna' => $event->warna,

                    'gambar_url' => $event->gambar_url,

                    'tanggal_mulai' => $event->tanggal_mulai,

                    'tanggal_selesai' => $event->tanggal_selesai,

                    'is_active' => $event->is_active,

                    'urutan' => $event->urutan,

                    'admin' => [
                        'id'   => $event->admin?->id,
                        'name' => $event->admin?->name,
                    ],

                    'created_at' => $event->created_at,

                    'updated_at' => $event->updated_at,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | ABSENSI TERBARU
        |--------------------------------------------------------------------------
        */

        $absensiTerbaru = Absensi::with([
            'siswa',
            'media',
            'mediaPulang',
            'waktu'
        ])
        ->latest()
        ->take(20)
        ->get()
        ->map(function ($item) {

            return [

                'id' => $item->id,

                'user_id' => $item->user_id,

                'siswa_id' => $item->siswa_id,

                'nama_siswa' => $item->siswa?->name,

                'kelas' => $item->siswa?->kelas,

                'jurusan' => $item->siswa?->jurusan,

                'tanggal' => $item->tanggal,

                'jam_masuk' => $item->jam_masuk,

                'jam_pulang' => $item->jam_pulang,

                'status' => $item->status,

                'keterangan' => $item->keterangan,

                'lat_masuk' => $item->lat_masuk,

                'lng_masuk' => $item->lng_masuk,

                'lat_pulang' => $item->lat_pulang,

                'lng_pulang' => $item->lng_pulang,

                'metode' =>
                    $item->media?->tipe
                    ?? $item->mediaPulang?->tipe_pulang
                    ?? '-',

                'foto_absensi' =>
                    $item->media?->media_url,

                'foto_pulang' =>
                    $item->mediaPulang?->media_url_pulang,
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([

            'success' => true,

            'summary' => [

                'total_siswa' => $totalSiswa,

                'total_pengumuman_aktif' =>
                    $totalPengumumanAktif,

                'total_event_aktif' =>
                    $totalEventAktif,

                'total_izin_hari_ini' =>
                    $totalIzinHariIni,

            ],

            'events' => $events,

            'absensi_terbaru' => $absensiTerbaru,

        ]);
    }
}
