<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\SiswaBarcode;
use App\Events\BarcodeGeneratedEvent;
use Cloudinary\Cloudinary;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Color\Color;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SiswaBarcodeController extends Controller
{
    /**
     * GENERATE BARCODE QR (1x seumur hidup per siswa)
     *
     * 🔥 LOGIKA BARU — Dual-purpose QR:
     *   - Isi QR = URL redirect: https://domain.com/redirect?code=SMKN8-{nisn}-{random}
     *   - Scan dari DALAM aplikasi → Flutter extract ?code= → proses absensi
     *   - Scan dari LUAR aplikasi  → browser buka URL → redirect ke Google Maps sekolah
     *
     * Database menyimpan DUA field terpisah:
     *   - barcode_value = raw code saja  ("SMKN8-{nisn}-{random}")  → untuk absensi
     *   - qr_content    = URL lengkap    ("https://domain/redirect?code=SMKN8-...")  → isi QR gambar
     */
    public function generate(Request $request)
    {
        $user = Auth::user();
        $siswa = $user->siswa;

        if (!$siswa) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan'
            ], 404);
        }

        $existing = SiswaBarcode::where('siswa_id', $siswa->id)->first();
        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode sudah pernah digenerate',
                'data' => [
                    'qr_image_url'  => $existing->qr_image_url,
                    'barcode_value' => $existing->barcode_value,
                    'generated_at'  => $existing->generated_at,
                ]
            ], 400);
        }

        try {
            // ── 1. Raw code untuk keperluan absensi ───────────────────
            // Format: SMKN8-{nisn}-{random8}
            $rawCode = 'SMKN8-' . $siswa->nisn . '-' . Str::random(8);

            // ── 2. URL yang masuk ke dalam gambar QR ──────────────────
            // Kalau di-scan browser → /redirect → Google Maps
            // Kalau di-scan app Flutter → extract ?code= → absensi
            $appUrl = rtrim(env('APP_URL', 'http://localhost:8000'), '/');
            $qrContent = $appUrl . '/redirect?code=' . urlencode($rawCode);

            // ── 3. Generate gambar QR dari URL (bukan raw code) ───────
            $builder = new Builder(
                writer: new PngWriter(),
                data: $qrContent,          // <-- URL, bukan raw code
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: 400,
                margin: 10,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                foregroundColor: new Color(0, 0, 0),
                backgroundColor: new Color(255, 255, 255),
            );
            $result = $builder->build();

            // ── 4. Simpan gambar QR ke file temp ──────────────────────
            $tempPath = storage_path('app/temp/barcode_' . $siswa->id . '.png');
            if (!file_exists(storage_path('app/temp'))) {
                mkdir(storage_path('app/temp'), 0755, true);
            }
            file_put_contents($tempPath, $result->getString());

            // ── 5. Upload gambar QR ke Cloudinary ────────────────────
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                    'api_key'    => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET'),
                ],
            ]);

            $uploadResult = $cloudinary->uploadApi()->upload($tempPath, [
                'folder'    => 'absensi/siswa/barcodes',
                'public_id' => 'barcode_siswa_' . $siswa->id,
            ]);

            @unlink($tempPath);

            // ── 6. Simpan ke database ─────────────────────────────────
            // barcode_value = raw code  (dipakai backend untuk lookup absensi)
            // qr_content    = URL full  (opsional, untuk referensi)
            $barcode = SiswaBarcode::create([
                'siswa_id'      => $siswa->id,
                'barcode_value' => $rawCode,       // raw "SMKN8-..." untuk absensi
                'qr_image_url'  => $uploadResult['secure_url'],
                'qr_public_id'  => $uploadResult['public_id'],
                'generated_at'  => now(),
            ]);

            broadcast(new BarcodeGeneratedEvent($barcode))->toOthers();

            return response()->json([
                'success' => true,
                'message' => 'Barcode berhasil digenerate ✅',
                'data' => [
                    'qr_image_url'  => $barcode->qr_image_url,
                    'barcode_value' => $barcode->barcode_value,
                    'generated_at'  => $barcode->generated_at,
                ]
            ]);

        } catch (\Exception $e) {
            @unlink($tempPath ?? '');
            Log::error('Generate Barcode Error', [
                'error'    => $e->getMessage(),
                'siswa_id' => $siswa->id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal generate barcode',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * DOWNLOAD BARCODE — ambil barcode yang sudah pernah digenerate
     */
    public function download(Request $request)
    {
        $user = Auth::user();
        $siswa = $user->siswa;

        if (!$siswa) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan'
            ], 404);
        }

        $barcode = SiswaBarcode::where('siswa_id', $siswa->id)->first();

        if (!$barcode) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode belum digenerate. Silakan generate dulu.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Barcode ditemukan',
            'data' => [
                'qr_image_url'  => $barcode->qr_image_url,
                'barcode_value' => $barcode->barcode_value,
                'generated_at'  => $barcode->generated_at,
            ]
        ]);
    }

    /**
     * CEK STATUS BARCODE — untuk FE memutuskan tombol generate atau download
     */
    public function status(Request $request)
    {
        $user = Auth::user();
        $siswa = $user->siswa;

        if (!$siswa) {
            return response()->json([
                'success'     => false,
                'has_barcode' => false,
            ]);
        }

        $barcode = SiswaBarcode::where('siswa_id', $siswa->id)->first();

        return response()->json([
            'success'     => true,
            'has_barcode' => !is_null($barcode),
            'data'        => $barcode ? [
                'qr_image_url'  => $barcode->qr_image_url,
                'barcode_value' => $barcode->barcode_value,
            ] : null
        ]);
    }
}
