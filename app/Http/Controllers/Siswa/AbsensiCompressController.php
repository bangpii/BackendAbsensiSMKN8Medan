<?php

namespace App\Http\Controllers\Siswa;

use App\Events\AbsensiImageCompressing;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Spatie\ImageOptimizer\OptimizerChainFactory;
use Illuminate\Support\Facades\Auth;

class AbsensiCompressController extends Controller
{
    /**
     * Compress Foto Absensi ke maksimal 500KB
     * Hanya mengembalikan file yang sudah dikompres + URL sementara
     */
    public function compressPhoto(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:10240', // max 10MB
        ]);

        $file = $request->file('foto');
        $userId = $user->id;

        try {
            // Progress 10%
            broadcast(new AbsensiImageCompressing($userId, 10, 'Memulai kompresi foto...'));

            // Gunakan Intervention Image
            $manager = new ImageManager(new Driver());
            $image = $manager->read($file->getRealPath());

            // Resize jika terlalu besar (max width 1280px)
            if ($image->width() > 1280) {
                $image->scale(width: 1280);
            }

            // Simpan sementara
            $tempFilename = 'compressed_absensi_' . time() . '.jpg';
            $tempPath = storage_path('app/temp/' . $tempFilename);

            // Buat folder temp jika belum ada
            if (!file_exists(storage_path('app/temp'))) {
                mkdir(storage_path('app/temp'), 0755, true);
            }

            // Kompresi bertahap sampai < 500KB
            $quality = 85;
            $image->save($tempPath, quality: $quality);

            while (filesize($tempPath) > 500 * 1024 && $quality > 45) {
                $quality -= 7;
                $image->save($tempPath, quality: $quality);
                broadcast(new AbsensiImageCompressing(
                    $userId,
                    40,
                    "Mengompresi... Quality: {$quality}%"
                ));
            }

            // Optimasi tambahan dengan Spatie
            broadcast(new AbsensiImageCompressing($userId, 65, 'Mengoptimasi gambar...'));
            $optimizer = OptimizerChainFactory::create();
            $optimizer->optimize($tempPath);

            $finalSize = filesize($tempPath);
            $finalSizeReadable = $this->formatBytes($finalSize);

            broadcast(new AbsensiImageCompressing($userId, 90, 'Kompresi selesai!'));

            // Return file compressed
            return response()->json([
                'success' => true,
                'message' => 'Foto berhasil dikompresi',
                'data' => [
                    'original_size'      => $this->formatBytes($file->getSize()),
                    'compressed_size'    => $finalSizeReadable,
                    'compressed_size_kb' => round($finalSize / 1024, 2),
                    'quality'            => $quality,
                    'width'              => $image->width(),
                    'height'             => $image->height(),
                    'temp_path'          => $tempPath,           // untuk dipakai di controller absensi nanti
                    'temp_filename'      => $tempFilename,
                ]
            ]);

        } catch (\Exception $e) {
            broadcast(new AbsensiImageCompressing($userId, 0, 'Gagal mengompres foto: ' . $e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengompres foto',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    private function formatBytes($bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        return round($bytes / 1024, 2) . ' KB';
    }
}
