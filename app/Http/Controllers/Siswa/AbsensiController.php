<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;
use App\Models\AbsensiMedia;
use App\Models\AbsensiMediaPulang;
use App\Models\Waktu;
use App\Models\Libur;
use App\Models\Izin;
use App\Models\Lokasi;
use App\Events\AbsensiEvent;
use Cloudinary\Cloudinary;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AbsensiController extends Controller
{
    public function __construct()
    {
        $lokasi = Lokasi::where(
            'is_active',
            true
        )->first();

        if (!$lokasi) {

            $this->lat_min = 3.565500;
            $this->lat_max = 3.567300;

            $this->lng_min = 98.645900;
            $this->lng_max = 98.647300;

            return;
        }

        $this->lat_min = $lokasi->lat_min;
        $this->lat_max = $lokasi->lat_max;

        $this->lng_min = $lokasi->lng_min;
        $this->lng_max = $lokasi->lng_max;
    }
    // /**
    //  * BATAS AREA SEKOLAH (Rectangle)
    //  */
    // private $lat_min = 3.565500;
    // private $lat_max = 3.567300;
    // private $lng_min = 98.645900;
    // private $lng_max = 98.647300;

    /**
     * BATAS AREA SEKOLAH (Rectangle)
     */
    private $lat_min;
    private $lat_max;
    private $lng_min;
    private $lng_max;

    private function isInsideArea($lat, $lng): bool
    {
        return (
            $lat >= $this->lat_min && $lat <= $this->lat_max &&
            $lng >= $this->lng_min && $lng <= $this->lng_max
        );
    }

    /**
     * ABSEN MASUK DENGAN FOTO
     */
    public function masuk(Request $request)
    {
        $request->validate([
            'lat'        => 'required|numeric',
            'lng'        => 'required|numeric',
            'temp_path'  => 'required|string',
            'tanggal'    => 'nullable|date',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();
        $today = now()->toDateString();
        $now = now();

        $izin = Izin::where('user_id', $user->id)
        ->whereDate('tanggal_izin', $today)
        ->where('status', 'disetujui')
        ->first();

        if ($izin) {
        return response()->json([
            'success' => false,
            'message' => 'Anda sedang izin hari ini'
        ], 403);
        }

        if (Libur::isLibur($today)) {
            return response()->json([
                'success' => false,
                'message' => 'Hari ini libur, tidak perlu absen'
            ], 403);
        }

        $mapHari = [
            'monday'    => 'senin',
            'tuesday'   => 'selasa',
            'wednesday' => 'rabu',
            'thursday'  => 'kamis',
            'friday'    => 'jumat',
            'saturday'  => 'sabtu',
            'sunday'    => 'minggu',
        ];

        $hari = $mapHari[strtolower(now()->format('l'))] ?? null;
        $waktu = $hari ? Waktu::byHari($hari) : null;
        $nowTime = now()->format('H:i:s');

        // Cek Lokasi Sekolah
        if (!$this->isInsideArea($request->lat, $request->lng)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda berada di luar area sekolah'
            ], 403);
        }

        // Cek sudah absen masuk hari ini
        $absensi = Absensi::where('user_id', $user->id)
            ->where('tanggal', $today)
            ->first();

        if ($absensi && $absensi->jam_masuk) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah absen masuk hari ini'
            ], 400);
        }

        // Validasi waktu masuk dari database
        if (!$waktu || $nowTime < $waktu->jam_masuk_mulai) {
            return response()->json([
                'success' => false,
                'message' => 'Absen belum dibuka (mulai ' . $waktu->jam_masuk_mulai . ')'
            ], 400);
        }

        // ❌ SUDAH LEWAT JAM PULANG → AUTO ALPA + BLOK MASUK
        if ($nowTime >= $waktu->jam_pulang_mulai) {

            $existing = Absensi::where('user_id', $user->id)
                ->where('tanggal', $today)
                ->first();

            // kalau belum ada absensi → jadikan ALPA
            if (!$existing) {
                Absensi::create([
                    'user_id'  => $user->id,
                    'siswa_id' => $user->siswa->id,
                    'waktu_id' => $waktu?->id,
                    'tanggal'  => $today,
                    'status'   => 'alpa',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Sudah melewati batas absensi masuk (anda alpa)'
            ], 403);
        }

        $tempPath = $request->temp_path;

        if (!file_exists($tempPath)) {
            return response()->json(['message' => 'File foto tidak ditemukan'], 404);
        }

        try {
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                    'api_key'    => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET'),
                ],
            ]);

            $uploadResult = $cloudinary->uploadApi()->upload($tempPath, [
                'folder' => 'absensi/siswa/foto',
            ]);

            $siswa = $user->siswa;
            $status = $waktu->getStatus($nowTime);

            $absensi = Absensi::updateOrCreate(
                ['user_id' => $user->id, 'tanggal' => $request->tanggal ?? $today],
                [
                    'waktu_id'   => $waktu->id,
                    'siswa_id'   => $siswa?->id,
                    'jam_masuk'  => $now->format('H:i:s'),
                    'status'     => $status,
                    'lat_masuk'  => $request->lat,
                    'lng_masuk'  => $request->lng,
                    'keterangan' => $request->keterangan,
                ]
            );

            // ==================== PERBAIKAN METADATA ====================
            AbsensiMedia::create([
                'absensi_id'         => $absensi->id,
                'tipe'               => 'camera',
                'media_url'          => $uploadResult['secure_url'],
                'public_id'          => $uploadResult['public_id'],
                'file_size'          => $uploadResult['bytes'] ?? filesize($tempPath),
                'file_size_readable' => $this->formatBytes($uploadResult['bytes'] ?? filesize($tempPath)),
                'mime_type'          => 'image/jpeg',
                'metadata'           => [
                    'width'            => $uploadResult['width'] ?? null,
                    'height'           => $uploadResult['height'] ?? null,
                    'format'           => $uploadResult['format'] ?? 'jpg',
                    'bytes'            => $uploadResult['bytes'] ?? null,
                    'compressed'       => true,
                    'compression_quality' => 85,
                ]
            ]);

            @unlink($tempPath);

            broadcast(new AbsensiEvent($absensi->fresh(), 'masuk'))->toOthers();

            return response()->json([
                'success'   => true,
                'message'   => $status === 'terlambat'
                                ? 'Absen masuk berhasil (Terlambat)'
                                : 'Absen masuk berhasil ✅',
                'data'      => $absensi->load('media'),
                'photo_url' => $uploadResult['secure_url']
            ]);

        } catch (\Exception $e) {
            @unlink($tempPath ?? '');
            Log::error('Absensi Masuk Error', ['error' => $e->getMessage(), 'user_id' => $user->id]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan absensi',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * ABSEN PULANG
     */
    public function pulang(Request $request)
    {
        $request->validate([
            'lat'       => 'required|numeric',
            'lng'       => 'required|numeric',
            'temp_path' => 'required|string',
        ]);

        $user = Auth::user();
        $today = now()->toDateString();
        $now = now();

        $izin = Izin::where('user_id', $user->id)
        ->whereDate('tanggal_izin', $today)
        ->where('status', 'disetujui')
        ->first();

        if ($izin) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sedang izin hari ini'
            ], 403);
        }

        if (Libur::isLibur($today)) {
            return response()->json([
                'success' => false,
                'message' => 'Hari ini libur, tidak perlu absen'
            ], 403);
        }

        $mapHari = [
            'monday'    => 'senin',
            'tuesday'   => 'selasa',
            'wednesday' => 'rabu',
            'thursday'  => 'kamis',
            'friday'    => 'jumat',
            'saturday'  => 'sabtu',
            'sunday'    => 'minggu',
        ];

        $hari = $mapHari[strtolower(now()->format('l'))] ?? null;
        $waktu = $hari ? Waktu::byHari($hari) : null;
        $nowTime = now()->format('H:i:s');

        // Cek Lokasi Sekolah untuk pulang juga
        if (!$this->isInsideArea($request->lat, $request->lng)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda berada di luar area sekolah'
            ], 403);
        }

        $absensi = Absensi::where('user_id', $user->id)
        ->where('tanggal', $today)
        ->first();

    // 🔥 PERBAIKAN: TIDAK WAJIB absen masuk dulu.
    // Cek "Anda belum melakukan absen masuk hari ini" DIHAPUS.
    // Tetap divalidasi via JAM (isJamPulang) & LOKASI (isInsideArea, sudah dicek di atas).
    if ($absensi && $absensi->jam_pulang) {
        return response()->json([
            'success' => false,
            'message' => 'Anda sudah absen pulang hari ini'
        ], 400);
    }

    // Validasi waktu pulang dari database — TETAP, tidak diubah
    if (!$waktu || !$waktu->isJamPulang($nowTime)) {

        return response()->json([
            'success' => false,
            'message' => 'Absen pulang hanya dapat dilakukan antara '
                . $waktu->jam_pulang_mulai
                . ' sampai '
                . $waktu->batas_terlambat_pulang
        ], 400);
    }

    $tempPath = $request->temp_path;

        if (!file_exists($tempPath)) {
            return response()->json(['message' => 'File foto tidak ditemukan'], 404);
        }

        try {
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                    'api_key'    => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET'),
                ],
            ]);

            $uploadResult = $cloudinary->uploadApi()->upload($tempPath, [
                'folder' => 'absensi/siswa/foto_pulang',
            ]);

            // Update data absensi
            // 🔥 PERBAIKAN: updateOrCreate supaya tetap jalan walau
            // record absensi hari ini BELUM ADA sama sekali
            // (siswa belum pernah absen masuk).
            $statusLama = $absensi?->status;

            $absensi = Absensi::updateOrCreate(
                ['user_id' => $user->id, 'tanggal' => $today],
                [
                    'siswa_id'   => $user->siswa?->id,
                    'waktu_id'   => $waktu->id,
                    'jam_pulang' => $now->format('H:i:s'),
                    'lat_pulang' => $request->lat,
                    'lng_pulang' => $request->lng,
                    // kalau record baru (belum pernah absen masuk),
                    // status diisi 'hadir' karena terbukti hadir
                    // saat melakukan absen pulang
                    'status'     => $statusLama ?? 'hadir',
                ]
            );

            // Simpan ke absensi_media_pulang
            AbsensiMediaPulang::create([
                'absensi_id'                => $absensi->id,
                'tipe_pulang'               => 'camera',
                'media_url_pulang'          => $uploadResult['secure_url'],
                'public_id_pulang'          => $uploadResult['public_id'],
                'file_size_pulang'          => $uploadResult['bytes'] ?? filesize($tempPath),
                'file_size_readable_pulang' => $this->formatBytes($uploadResult['bytes'] ?? filesize($tempPath)),
                'mime_type_pulang'          => 'image/jpeg',
                'metadata_pulang'           => [
                    'width'               => $uploadResult['width'] ?? null,
                    'height'              => $uploadResult['height'] ?? null,
                    'format'              => $uploadResult['format'] ?? 'jpg',
                    'bytes'               => $uploadResult['bytes'] ?? null,
                    'compressed'          => true,
                    'compression_quality' => 85,
                ],
            ]);

            @unlink($tempPath);

            broadcast(new AbsensiEvent($absensi->fresh(), 'pulang'))->toOthers();

            return response()->json([
                'success'            => true,
                'message'            => 'Absen pulang berhasil ✅',
                'data'               => $absensi->load(['media', 'mediaPulang']),
                'photo_url_pulang'   => $uploadResult['secure_url'],
            ]);

        } catch (\Exception $e) {
            @unlink($tempPath ?? '');
            Log::error('Absensi Pulang Error', ['error' => $e->getMessage(), 'user_id' => $user->id]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan absensi pulang',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function hariIni(Request $request)
{
    $user = Auth::user();

    // mapping hari
    $mapHari = [
        'monday'    => 'senin',
        'tuesday'   => 'selasa',
        'wednesday' => 'rabu',
        'thursday'  => 'kamis',
        'friday'    => 'jumat',
        'saturday'  => 'sabtu',
        'sunday'    => 'minggu',
    ];

    $hari = $mapHari[strtolower(now()->format('l'))] ?? null;

    // ambil waktu berdasarkan hari
    $waktu = $hari ? Waktu::byHari($hari) : null;

    // ambil absensi (boleh null)
    $absensi = Absensi::with(['media', 'waktu'])
        ->where('user_id', $user->id)
        ->whereDate('tanggal', now()->toDateString())
        ->first();

    $isLibur = Libur::isLibur(now()->toDateString());

    // 🔥 LOGIKA STATUS UI (TIDAK MENGGANGGU DATABASE)
    $nowTime = now()->format('H:i:s');

    $statusLabel = 'Belum Absensi Masuk';
    $statusColor = '#22C55E'; // semua hijau sesuai request

    // 🔥 CEK IZIN UNTUK UI
    $izin = \App\Models\Izin::where('user_id', $user->id)
    ->whereDate('tanggal_izin', now()->toDateString())
    ->where('status', 'disetujui')
    ->first();

    if ($izin) {
        return response()->json([
            'data'      => $absensi,
            'waktu'     => $waktu,
            'hari'      => $hari,
            'is_libur'  => false,
            'is_izin'   => true,

            'status_ui' => [
                'label' => 'Izin',
                'color' => '#22C55E'
            ]
        ]);
    }

    if (!$isLibur && $waktu) {

        if (!$absensi) {

            // belum absen sama sekali
            if ($nowTime >= $waktu->jam_masuk_mulai && $nowTime < $waktu->jam_pulang_mulai) {
                $statusLabel = 'Belum Absensi Masuk';
            }

            // sudah lewat jam pulang
            if ($nowTime >= $waktu->jam_pulang_mulai) {
                $statusLabel = 'Belum Absensi Pulang';
            }

        } else {

            // 🔥 kalau sudah pulang
            if ($absensi->jam_pulang) {

                $statusLabel = 'Absensi Selesai';

            } else {

                // 🔥 BELUM PULANG
                if ($waktu->batas_terlambat_pulang && $nowTime > $waktu->batas_terlambat_pulang) {
                    $statusLabel = 'Batas Absensi Pulang Berakhir';
                } elseif ($nowTime >= $waktu->jam_pulang_mulai) {
                    $statusLabel = 'Belum Absensi Pulang';
                } else {
                    $statusLabel = 'Sudah Absensi Masuk';
                }
            }
        }
    }

    return response()->json([
        'data'      => $absensi,
        'waktu'     => $waktu,
        'hari'      => $hari,
        'is_libur'  => $isLibur || !$waktu,

        // 🔥 UI READY (FINAL)
        'status_ui' => [
            'label' => $statusLabel,
            'color' => $statusColor,
        ]
    ]);
}

    private function formatBytes($bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        return round($bytes / 1024, 2) . ' KB';
    }

    private function getSemesterAkademik($tanggal): array
    {
        $date = \Carbon\Carbon::parse($tanggal);

        $bulan = (int) $date->format('m');
        $tahun = (int) $date->format('Y');

        /**
         * SEMESTER 1
         * JULI - DESEMBER
         */
        if ($bulan >= 7) {

            return [
                'semester'      => 1,
                'tahun_ajaran'  => $tahun . '/' . ($tahun + 1),
                'tanggal_mulai' => $tahun . '-07-01',
                'tanggal_selesai' => $tahun . '-12-31',
            ];
        }

        /**
         * SEMESTER 2
         * JANUARI - JUNI
         */
        return [
            'semester'      => 2,
            'tahun_ajaran'  => ($tahun - 1) . '/' . $tahun,
            'tanggal_mulai' => $tahun . '-01-01',
            'tanggal_selesai' => $tahun . '-06-30',
        ];
    }

    /**
     * ABSEN MASUK VIA SCAN BARCODE
     */
    /**
     * ABSEN MASUK VIA SCAN BARCODE
     */
    public function scanBarcodeMasuk(Request $request)
    {
        $request->validate([
            'barcode_value' => 'required|string',
            'lat'           => 'required|numeric',
            'lng'           => 'required|numeric',
        ]);

        // Cari barcode
        $barcode = \App\Models\SiswaBarcode::where('barcode_value', $request->barcode_value)->first();

        if (!$barcode) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode tidak valid atau tidak terdaftar di sistem ❌'
            ], 404);
        }

        $siswa = $barcode->siswa;
        $ownerUser = $siswa?->user;

        // 🔥🔥🔥 VALIDASI KEPEMILIKAN BARCODE — INTI PERBAIKAN 🔥🔥🔥
        // Barcode yang di-scan WAJIB milik akun yang sedang login.
        // Tanpa ini, siapa pun bisa absen pakai barcode siswa lain
        // (difoto / screenshot / dll) asal valid di DB.
        $loggedInUser = Auth::user();

        if (!$ownerUser || $ownerUser->id !== $loggedInUser->id) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode ini bukan milik akun Anda. Absensi ditolak ❌'
            ], 403);
        }

        $user = $loggedInUser; // dari sini tetap pakai $user seperti logika lama

        $today = now()->toDateString();
        $now = now();

        $izin = Izin::where('user_id', $user->id)
        ->whereDate('tanggal_izin', $today)
        ->where('status', 'disetujui')
        ->first();

        if ($izin) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sedang izin hari ini'
            ], 403);
        }

        if (Libur::isLibur($today)) {
            return response()->json([
                'success' => false,
                'message' => 'Hari ini libur'
            ], 403);
        }

        $mapHari = [
            'monday'    => 'senin',
            'tuesday'   => 'selasa',
            'wednesday' => 'rabu',
            'thursday'  => 'kamis',
            'friday'    => 'jumat',
            'saturday'  => 'sabtu',
            'sunday'    => 'minggu',
        ];

        $hari = $mapHari[strtolower(now()->format('l'))] ?? null;
        $waktu = $hari ? Waktu::byHari($hari) : null;
        $nowTime = now()->format('H:i:s');

        // Cek area sekolah
        if (!$this->isInsideArea($request->lat, $request->lng)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda berada di luar area sekolah ❌'
            ], 403);
        }

        // Cek sudah absen
        $absensi = Absensi::where('user_id', $user->id)
            ->where('tanggal', $today)
            ->first();

        if ($absensi && $absensi->jam_masuk) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah absen masuk hari ini'
            ], 400);
        }

        // Validasi waktu masuk dari database
        if (!$waktu || $nowTime < $waktu->jam_masuk_mulai) {
            return response()->json([
                'success' => false,
                'message' => 'Absen belum dibuka'
            ], 400);
        }

        // ❌ SUDAH LEWAT JAM PULANG → AUTO ALPA + BLOK MASUK
        if ($nowTime >= $waktu->jam_pulang_mulai) {

            $existing = Absensi::where('user_id', $user->id)
                ->where('tanggal', $today)
                ->first();

            if (!$existing) {
                Absensi::create([
                    'user_id'  => $user->id,
                    'siswa_id' => $siswa->id,
                    'waktu_id' => $waktu?->id,
                    'tanggal'  => $today,
                    'status'   => 'alpa',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Sudah melewati batas absensi masuk (anda alpa)'
            ], 403);
        }

        $status = $waktu->getStatus($nowTime);

        $absensi = Absensi::updateOrCreate(
            ['user_id' => $user->id, 'tanggal' => $today],
            [
                'waktu_id'   => $waktu->id,
                'siswa_id'   => $siswa->id,
                'jam_masuk'  => $now->format('H:i:s'),
                'status'     => $status,
                'lat_masuk'  => $request->lat,
                'lng_masuk'  => $request->lng,
                'keterangan' => 'Absen via Barcode',
            ]
        );

        // Simpan media tipe barcode
        AbsensiMedia::create([
            'absensi_id'         => $absensi->id,
            'tipe'               => 'barcode',
            'media_url'          => $barcode->qr_image_url,
            'public_id'          => $barcode->qr_public_id,
            'file_size'          => null,
            'file_size_readable' => null,
            'mime_type'          => 'image/png',
            'metadata'           => [
                'barcode_value' => $barcode->barcode_value,
                'scan_method'   => 'barcode',
            ]
        ]);

        broadcast(new AbsensiEvent($absensi->fresh()->load('media'), 'masuk'))->toOthers();

        return response()->json([
            'success' => true,
            'message' => $status === 'terlambat' ? 'Absen berhasil (Terlambat)' : 'Absen berhasil ✅',
            'data'    => $absensi->load('media'),
        ]);
    }

    /**
     * ABSEN PULANG VIA SCAN BARCODE
     */
    public function scanBarcodePulang(Request $request)
    {
        $request->validate([
            'barcode_value' => 'required|string',
            'lat'           => 'required|numeric',
            'lng'           => 'required|numeric',
        ]);

        $barcode = \App\Models\SiswaBarcode::where('barcode_value', $request->barcode_value)->first();

        if (!$barcode) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode tidak valid atau tidak terdaftar di sistem ❌'
            ], 404);
        }

        $siswa = $barcode->siswa;
        $ownerUser = $siswa?->user;

        // 🔥🔥🔥 VALIDASI KEPEMILIKAN BARCODE — INTI PERBAIKAN 🔥🔥🔥
        $loggedInUser = Auth::user();

        if (!$ownerUser || $ownerUser->id !== $loggedInUser->id) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode ini bukan milik akun Anda. Absensi ditolak ❌'
            ], 403);
        }

        $user = $loggedInUser;

        $today = now()->toDateString();
        $now = now();

        $izin = Izin::where('user_id', $user->id)
        ->whereDate('tanggal_izin', $today)
        ->where('status', 'disetujui')
        ->first();

        if ($izin) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sedang izin hari ini'
            ], 403);
        }

        if (Libur::isLibur($today)) {
            return response()->json([
                'success' => false,
                'message' => 'Hari ini libur'
            ], 403);
        }

        $mapHari = [
            'monday'    => 'senin',
            'tuesday'   => 'selasa',
            'wednesday' => 'rabu',
            'thursday'  => 'kamis',
            'friday'    => 'jumat',
            'saturday'  => 'sabtu',
            'sunday'    => 'minggu',
        ];

        $hari = $mapHari[strtolower(now()->format('l'))] ?? null;
        $waktu = $hari ? Waktu::byHari($hari) : null;
        $nowTime = now()->format('H:i:s');

        if (!$this->isInsideArea($request->lat, $request->lng)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda berada di luar area sekolah ❌'
            ], 403);
        }

        $absensi = Absensi::where('user_id', $user->id)
            ->where('tanggal', $today)
            ->first();

        // 🔥 PERBAIKAN: TIDAK WAJIB absen masuk dulu (samakan dgn kamera).
        // Cek "Anda belum melakukan absen masuk hari ini" DIHAPUS.
        if ($absensi && $absensi->jam_pulang) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah absen pulang hari ini'
            ], 400);
        }

        // Validasi JAM pulang — TETAP, tidak diubah
        if (!$waktu || !$waktu->isJamPulang($nowTime)) {
            return response()->json([
                'success' => false,
                'message' => 'Absen pulang hanya dapat dilakukan antara '
                    . $waktu->jam_pulang_mulai
                    . ' sampai '
                    . $waktu->batas_terlambat_pulang
            ], 400);
        }

        // 🔥 updateOrCreate supaya tetap jalan walau belum ada
        // record absensi hari ini sama sekali (belum absen masuk)
        $statusLama = $absensi?->status;

        $absensi = Absensi::updateOrCreate(
            ['user_id' => $user->id, 'tanggal' => $today],
            [
                'siswa_id'   => $siswa->id,
                'waktu_id'   => $waktu->id,
                'jam_pulang' => $now->format('H:i:s'),
                'lat_pulang' => $request->lat,
                'lng_pulang' => $request->lng,
                'status'     => $statusLama ?? 'hadir',
            ]
        );

        AbsensiMediaPulang::create([
            'absensi_id'                => $absensi->id,
            'tipe_pulang'               => 'barcode',
            'media_url_pulang'          => $barcode->qr_image_url,
            'public_id_pulang'          => $barcode->qr_public_id,
            'file_size_pulang'          => null,
            'file_size_readable_pulang' => null,
            'mime_type_pulang'          => 'image/png',
            'metadata_pulang'           => [
                'barcode_value' => $barcode->barcode_value,
                'scan_method'   => 'barcode',
            ],
        ]);

        broadcast(new AbsensiEvent($absensi->fresh()->load(['media', 'mediaPulang']), 'pulang'))->toOthers();

        return response()->json([
            'success'            => true,
            'message'            => 'Absen pulang berhasil ✅',
            'data'               => $absensi->load(['media', 'mediaPulang']),
        ]);
    }
    // public function scanBarcodeMasuk(Request $request)
    // {
    //     $request->validate([
    //         'barcode_value' => 'required|string',
    //         'lat'           => 'required|numeric',
    //         'lng'           => 'required|numeric',
    //     ]);

    //     // Cari barcode
    //     $barcode = \App\Models\SiswaBarcode::where('barcode_value', $request->barcode_value)->first();

    //     if (!$barcode) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Barcode tidak valid'
    //         ], 404);
    //     }

    //     $siswa = $barcode->siswa;
    //     $user = $siswa->user;

    //     $today = now()->toDateString();
    //     $now = now();

    //     $izin = Izin::where('user_id', $user->id)
    //     ->whereDate('tanggal_izin', $today)
    //     ->where('status', 'disetujui')
    //     ->first();

    //     if ($izin) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Anda sedang izin hari ini'
    //         ], 403);
    //     }

    //     if (Libur::isLibur($today)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Hari ini libur'
    //         ], 403);
    //     }

    //     $mapHari = [
    //         'monday'    => 'senin',
    //         'tuesday'   => 'selasa',
    //         'wednesday' => 'rabu',
    //         'thursday'  => 'kamis',
    //         'friday'    => 'jumat',
    //         'saturday'  => 'sabtu',
    //         'sunday'    => 'minggu',
    //     ];

    //     $hari = $mapHari[strtolower(now()->format('l'))] ?? null;
    //     $waktu = $hari ? Waktu::byHari($hari) : null;
    //     $nowTime = now()->format('H:i:s');

    //     // Cek area sekolah
    //     if (!$this->isInsideArea($request->lat, $request->lng)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Anda berada di luar area sekolah ❌'
    //         ], 403);
    //     }

    //     // Cek sudah absen
    //     $absensi = Absensi::where('user_id', $user->id)
    //         ->where('tanggal', $today)
    //         ->first();

    //     if ($absensi && $absensi->jam_masuk) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Anda sudah absen masuk hari ini'
    //         ], 400);
    //     }

    //     // Validasi waktu masuk dari database
    //     if (!$waktu || $nowTime < $waktu->jam_masuk_mulai) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Absen belum dibuka'
    //         ], 400);
    //     }

    //     // ❌ SUDAH LEWAT JAM PULANG → AUTO ALPA + BLOK MASUK
    //     if ($nowTime >= $waktu->jam_pulang_mulai) {

    //         $existing = Absensi::where('user_id', $user->id)
    //             ->where('tanggal', $today)
    //             ->first();

    //         if (!$existing) {
    //             Absensi::create([
    //                 'user_id'  => $user->id,
    //                 'siswa_id' => $siswa->id,
    //                 'waktu_id' => $waktu?->id,
    //                 'tanggal'  => $today,
    //                 'status'   => 'alpa',
    //             ]);
    //         }

    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Sudah melewati batas absensi masuk (anda alpa)'
    //         ], 403);
    //     }

    //     $status = $waktu->getStatus($nowTime);

    //     $absensi = Absensi::updateOrCreate(
    //         ['user_id' => $user->id, 'tanggal' => $today],
    //         [
    //             'waktu_id'   => $waktu->id,
    //             'siswa_id'   => $siswa->id,
    //             'jam_masuk'  => $now->format('H:i:s'),
    //             'status'     => $status,
    //             'lat_masuk'  => $request->lat,
    //             'lng_masuk'  => $request->lng,
    //             'keterangan' => 'Absen via Barcode',
    //         ]
    //     );

    //     // Simpan media tipe barcode
    //     AbsensiMedia::create([
    //         'absensi_id'         => $absensi->id,
    //         'tipe'               => 'barcode',
    //         'media_url'          => $barcode->qr_image_url,
    //         'public_id'          => $barcode->qr_public_id,
    //         'file_size'          => null,
    //         'file_size_readable' => null,
    //         'mime_type'          => 'image/png',
    //         'metadata'           => [
    //             'barcode_value' => $barcode->barcode_value,
    //             'scan_method'   => 'barcode',
    //         ]
    //     ]);

    //     broadcast(new AbsensiEvent($absensi->fresh()->load('media'), 'masuk'))->toOthers();

    //     return response()->json([
    //         'success' => true,
    //         'message' => $status === 'terlambat' ? 'Absen berhasil (Terlambat)' : 'Absen berhasil ✅',
    //         'data'    => $absensi->load('media'),
    //     ]);
    // }

    /**
     * ABSEN PULANG VIA SCAN BARCODE
     */
    // public function scanBarcodePulang(Request $request)
    // {
    //     $request->validate([
    //         'barcode_value' => 'required|string',
    //         'lat'           => 'required|numeric',
    //         'lng'           => 'required|numeric',
    //     ]);

    //     $barcode = \App\Models\SiswaBarcode::where('barcode_value', $request->barcode_value)->first();

    //     if (!$barcode) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Barcode tidak valid'
    //         ], 404);
    //     }

    //     $siswa = $barcode->siswa;
    //     $user = $siswa->user;

    //     $today = now()->toDateString();
    //     $now = now();

    //     $izin = Izin::where('user_id', $user->id)
    //     ->whereDate('tanggal_izin', $today)
    //     ->where('status', 'disetujui')
    //     ->first();

    //     if ($izin) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Anda sedang izin hari ini'
    //         ], 403);
    //     }

    //     if (Libur::isLibur($today)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Hari ini libur'
    //         ], 403);
    //     }

    //     $mapHari = [
    //         'monday'    => 'senin',
    //         'tuesday'   => 'selasa',
    //         'wednesday' => 'rabu',
    //         'thursday'  => 'kamis',
    //         'friday'    => 'jumat',
    //         'saturday'  => 'sabtu',
    //         'sunday'    => 'minggu',
    //     ];

    //     $hari = $mapHari[strtolower(now()->format('l'))] ?? null;
    //     $waktu = $hari ? Waktu::byHari($hari) : null;
    //     $nowTime = now()->format('H:i:s');

    //     // Cek area sekolah untuk pulang juga
    //     if (!$this->isInsideArea($request->lat, $request->lng)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Anda berada di luar area sekolah ❌'
    //         ], 403);
    //     }

    //     $absensi = Absensi::where('user_id', $user->id)
    //         ->where('tanggal', $today)
    //         ->first();

    //     if (!$absensi || !$absensi->jam_masuk) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Anda belum melakukan absen masuk hari ini'
    //         ], 400);
    //     }

    //     if ($absensi->jam_pulang) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Anda sudah absen pulang hari ini'
    //         ], 400);
    //     }

    //     // Validasi waktu pulang dari database
    //     if (!$waktu || !$waktu->isJamPulang($nowTime)) {

    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Absen pulang hanya dapat dilakukan antara '
    //                 . $waktu->jam_pulang_mulai
    //                 . ' sampai '
    //                 . $waktu->batas_terlambat_pulang
    //         ], 400);
    //     }

    //     $absensi->update([
    //         'jam_pulang' => $now->format('H:i:s'),
    //         'lat_pulang' => $request->lat,
    //         'lng_pulang' => $request->lng,
    //     ]);

    //     // Simpan ke absensi_media_pulang
    //     AbsensiMediaPulang::create([
    //         'absensi_id'                => $absensi->id,
    //         'tipe_pulang'               => 'barcode',
    //         'media_url_pulang'          => $barcode->qr_image_url,
    //         'public_id_pulang'          => $barcode->qr_public_id,
    //         'file_size_pulang'          => null,
    //         'file_size_readable_pulang' => null,
    //         'mime_type_pulang'          => 'image/png',
    //         'metadata_pulang'           => [
    //             'barcode_value' => $barcode->barcode_value,
    //             'scan_method'   => 'barcode',
    //         ],
    //     ]);

    //     broadcast(new AbsensiEvent($absensi->fresh()->load(['media', 'mediaPulang']), 'pulang'))->toOthers();

    //     return response()->json([
    //         'success'            => true,
    //         'message'            => 'Absen pulang berhasil ✅',
    //         'data'               => $absensi->load(['media', 'mediaPulang']),
    //     ]);
    // }

    public function riwayat(Request $request)
    {
        $user = Auth::user();

        $bulan = $request->query('bulan');
        $tahun = $request->query('tahun');

        $query = Absensi::with(['media', 'mediaPulang', 'waktu'])
            ->where('user_id', $user->id);

        // 🔥 FILTER BULAN
        if ($bulan && $tahun) {
            $query->whereMonth('tanggal', $bulan)
                  ->whereYear('tanggal', $tahun);
        }

        $absensiList = $query->orderBy('tanggal', 'desc')->get();

        // 🔥 REKAP (TIDAK DIUBAH)
        $rekap = [
            'hadir'     => $absensiList->where('status', 'hadir')->count(),
            'terlambat' => $absensiList->where('status', 'terlambat')->count(),
            'alpa'      => $absensiList->where('status', 'alpa')->count(),
            'izin'      => $absensiList->where('status', 'izin')->count(),
        ];

        $data = $absensiList->map(function ($item) {

            $tanggal = \Carbon\Carbon::parse($item->tanggal);

            // 🔥 HITUNG MINGGU BERDASARKAN SENIN–JUMAT
            $startOfMonth = $tanggal->copy()->startOfMonth();

            // cari Senin pertama dalam bulan
            $firstMonday = $startOfMonth->copy();
            while ($firstMonday->dayOfWeek != \Carbon\Carbon::MONDAY) {
                $firstMonday->addDay();
            }

            // ❌ skip tanggal sebelum Senin pertama
            if ($tanggal->lt($firstMonday)) {
                return null;
            }

            // hitung minggu ke berapa dari Senin pertama
            $diffDays = $firstMonday->diffInDays($tanggal);
            $mingguKe = floor($diffDays / 7) + 1;

            return [
                'id' => $item->id,

                'tanggal' => $tanggal->format('Y-m-d'),

                // fallback hari kalau waktu null
                'hari' => $item->waktu?->nama
                    ?? $tanggal->locale('id')->translatedFormat('l'),

                'minggu_ke' => $mingguKe,

                'jam_masuk' => $item->jam_masuk
                    ? \Carbon\Carbon::parse($item->jam_masuk)->format('H:i')
                    : null,

                'jam_pulang' => $item->jam_pulang
                    ? \Carbon\Carbon::parse($item->jam_pulang)->format('H:i')
                    : null,

                'status' => $item->status,
                'keterangan' => $item->keterangan,

                // 📸 media
                'foto_masuk' => $item->media?->media_url,
                'foto_pulang' => $item->mediaPulang?->media_url_pulang,

                'tipe_masuk' => $item->media?->tipe,
                'tipe_pulang' => $item->mediaPulang?->tipe_pulang,

                // helper
                'sudah_masuk'  => !is_null($item->jam_masuk),
                'sudah_pulang' => !is_null($item->jam_pulang),
            ];
        })
        ->filter()   // 🔥 buang null (tanggal sebelum Senin pertama)
        ->values();  // 🔥 reset index biar rapi

        return response()->json([
            'success' => true,
            'meta' => [
                'filter' => [
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                ],
                'total_data' => $data->count(),
                'rekap' => $rekap,
            ],
            'data' => $data
        ]);
    }

    public function statistikSemester(Request $request)
    {
        $user = Auth::user();

        /**
         * ===============================
         * TANGGAL SEKARANG
         * ===============================
         */
        $today = now()->toDateString();

        /**
         * ===============================
         * DETEKSI SEMESTER OTOMATIS
         * ===============================
         */
        $semesterData = $this->getSemesterAkademik($today);

        $semester = $request->query('semester', $semesterData['semester']);
        $tahunAjaran = $request->query('tahun_ajaran', $semesterData['tahun_ajaran']);

        /**
         * ===============================
         * PARSING TAHUN AJARAN
         * ===============================
         */
        [$tahunAwal, $tahunAkhir] = explode('/', $tahunAjaran);

        /**
         * ===============================
         * QUERY ABSENSI
         * ===============================
         */
        $query = Absensi::where('user_id', $user->id);

        /**
         * ===============================
         * FILTER SEMESTER
         * ===============================
         */
        if ((int) $semester === 1) {

            /**
             * JULI - DESEMBER
             */
            $query->whereYear('tanggal', $tahunAwal)
                ->whereMonth('tanggal', '>=', 7)
                ->whereMonth('tanggal', '<=', 12);

        } else {

            /**
             * JANUARI - JUNI
             */
            $query->whereYear('tanggal', $tahunAkhir)
                ->whereMonth('tanggal', '>=', 1)
                ->whereMonth('tanggal', '<=', 6);
        }

        /**
         * ===============================
         * AMBIL DATA
         * ===============================
         */
        $absensiList = $query->get();

        /**
         * ===============================
         * REKAP
         * ===============================
         */
        $hadir = $absensiList->where('status', 'hadir')->count();

        $terlambat = $absensiList->where('status', 'terlambat')->count();

        $izin = $absensiList->where('status', 'izin')->count();

        $alpa = $absensiList->where('status', 'alpa')->count();

        /**
         * HADIR + TERLAMBAT
         * DIANGGAP MASUK SEKOLAH
         */
        $totalMasuk = $hadir + $terlambat;

        /**
         * TOTAL PERTEMUAN
         */
        $totalPertemuan = $hadir + $terlambat + $izin + $alpa;

        /**
         * PERSENTASE HADIR
         */
        $persentaseHadir = 0;

        if ($totalPertemuan > 0) {

            $persentaseHadir = round(
                ($totalMasuk / $totalPertemuan) * 100
            );
        }

        /**
         * ===============================
         * RESPONSE FINAL
         * ===============================
         */
        return response()->json([

            'success' => true,

            'data' => [

                'semester' => (int) $semester,

                'tahun_ajaran' => $tahunAjaran,

                'persentase_hadir' => $persentaseHadir,

                'hadir' => $hadir,

                'terlambat' => $terlambat,

                'izin' => $izin,

                'alpa' => $alpa,

                'total_masuk' => $totalMasuk,

                'total_pertemuan' => $totalPertemuan,

                'tanggal_mulai' => (int) $semester === 1
                    ? $tahunAwal . '-07-01'
                    : $tahunAkhir . '-01-01',

                'tanggal_selesai' => (int) $semester === 1
                    ? $tahunAwal . '-12-31'
                    : $tahunAkhir . '-06-30',
            ]
        ]);
    }
}
