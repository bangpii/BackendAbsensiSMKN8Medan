<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ResetPasswordController;

use App\Http\Controllers\Siswa\StudentDataController;
use App\Http\Controllers\Siswa\AbsensiController;
use App\Http\Controllers\Siswa\AbsensiCompressController;
use App\Http\Controllers\Siswa\SiswaBarcodeController;
use App\Http\Controllers\Siswa\IzinController;
use App\Http\Controllers\Admin\CmsEventController;
use App\Http\Controllers\Admin\CmsPengumumanController;
use App\Http\Controllers\Siswa\CmsHomeController;
use App\Http\Controllers\Siswa\LokasiController as SiswaLokasiController;

use App\Http\Controllers\Admin\UserSiswaController;
use App\Http\Controllers\Admin\LiburController;
use App\Http\Controllers\Admin\IzinController as AdminIzinController;
use App\Http\Controllers\Admin\WaktuController;
use App\Http\Controllers\Admin\LokasiController;
use App\Http\Controllers\Admin\AbsensiAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginBackgroundController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// 🔥 TEST API
Route::get('/test', function () {
    return response()->json([
        'message' => 'API jalan 🚀'
    ]);
});

// 🔥 AUTH (PUBLIC)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

// 🔥 AUTH (PROTECTED - SANCTUM)
Route::middleware('auth:sanctum')->group(function () {

    Route::post(
        '/admin/upload-login-background',
        [LoginBackgroundController::class, 'upload']
    );

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/ping', [AuthController::class, 'ping']);
    Route::get('/status', [AuthController::class, 'status']);

    Route::post('/siswa/data', [StudentDataController::class, 'getData']);

    Route::post('/absensi/masuk', [AbsensiController::class, 'masuk']);
    Route::post('/absensi/pulang', [AbsensiController::class, 'pulang']);
    Route::get('/absensi/hari-ini', [AbsensiController::class, 'hariIni']);
    Route::get('/lokasi/aktif', [SiswaLokasiController::class, 'aktif']);

    Route::post('/absensi/scan-barcode-masuk', [AbsensiController::class, 'scanBarcodeMasuk']);
    Route::post('/absensi/scan-barcode-pulang', [AbsensiController::class, 'scanBarcodePulang']);

    Route::get('/absensi/riwayat', [AbsensiController::class, 'riwayat']);
    Route::get('/absensi/statistik-semester', [AbsensiController::class, 'statistikSemester']);

    Route::post('/absensi/compress-photo', [AbsensiCompressController::class, 'compressPhoto']);

    Route::get('/barcode/status', [SiswaBarcodeController::class, 'status']);
    Route::post('/barcode/generate', [SiswaBarcodeController::class, 'generate']);
    Route::get('/barcode/download', [SiswaBarcodeController::class, 'download']);

    Route::post('/izin', [IzinController::class, 'store']);
    Route::get('/izin', [IzinController::class, 'index']);
    Route::post('/izin/{id}/approve', [IzinController::class, 'approve']);
    Route::post('/izin/{id}/pesan', [IzinController::class, 'kirimPesan']);
    Route::post('/izin/{id}/read', [IzinController::class, 'markAsRead']);

    Route::prefix('admin')->group(function () {

        Route::get('/user-siswa', [UserSiswaController::class, 'index']);
        Route::get('/user-siswa/{id}', [UserSiswaController::class, 'show']);
        Route::post('/user-siswa/sync', [UserSiswaController::class, 'sync']);

        Route::get('/liburs', [LiburController::class, 'index']);
        Route::post('/liburs', [LiburController::class, 'store']);
        Route::get('/liburs/{id}', [LiburController::class, 'show']);
        Route::put('/liburs/{id}', [LiburController::class, 'update']);
        Route::delete('/liburs/{id}', [LiburController::class, 'destroy']);
        Route::post('/liburs/{id}/toggle', [LiburController::class, 'toggle']);

            // ==========================
            // IZIN SISWA
            // ==========================

            Route::get('/izin', [AdminIzinController::class, 'index']);
            Route::get('/izin/{id}', [AdminIzinController::class, 'show']);

            Route::post('/izin/{id}/approve', [AdminIzinController::class, 'approve']);
            Route::post('/izin/{id}/pesan', [AdminIzinController::class, 'kirimPesan']);
            Route::post('/izin/{id}/read', [AdminIzinController::class, 'markAsRead']);

            /*
            |--------------------------------------------------------------------------
            | WAKTU ABSENSI
            |--------------------------------------------------------------------------
            */

            Route::get('/waktus', [WaktuController::class, 'index']);
            Route::post('/waktus', [WaktuController::class, 'store']);
            Route::get('/waktus/{id}', [WaktuController::class, 'show']);
            Route::put('/waktus/{id}', [WaktuController::class, 'update']);
            Route::delete('/waktus/{id}', [WaktuController::class, 'destroy']);
            Route::post('/waktus/{id}/toggle', [WaktuController::class, 'toggle']);

            /*
|--------------------------------------------------------------------------
            | LOKASI ABSENSI
            |--------------------------------------------------------------------------
            */

            Route::get('/lokasi', [LokasiController::class, 'index']);
            Route::get('/lokasi/detail', [LokasiController::class, 'show']);
            Route::post('/lokasi/search', [LokasiController::class, 'search']);
            Route::put('/lokasi', [LokasiController::class, 'update']);

            /*
            |--------------------------------------------------------------------------
            | ABSENSI ADMIN
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/absensi',
                [AbsensiAdminController::class, 'index']
            );
            Route::get(
                '/absensi/statistik',
                [AbsensiAdminController::class, 'statistik']
            );
            Route::get(
                '/absensi/{id}',
                [AbsensiAdminController::class, 'show']
            );
            Route::put(
                '/absensi/{id}',
                [AbsensiAdminController::class, 'update']
            );
            Route::delete(
                '/absensi/{id}',
                [AbsensiAdminController::class, 'destroy']
            );

            /*
            |--------------------------------------------------------------------------
            | DASHBOARD ADMIN
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/dashboard',
                [DashboardController::class, 'index']
            );

    });

    Route::prefix('admin/cms')->group(function () {
        Route::apiResource('events', CmsEventController::class);
        Route::post('events/{id}/toggle', [CmsEventController::class, 'toggle']);

        Route::apiResource('pengumumans', CmsPengumumanController::class);
        Route::post('pengumumans/{id}/toggle', [CmsPengumumanController::class, 'toggle']);
    });

    Route::get('/cms/home', [CmsHomeController::class, 'index']);
});



    // Reset Password
    Route::post('/reset/send-otp', [ResetPasswordController::class, 'sendOtp']);
    Route::post('/reset/verify-otp', [ResetPasswordController::class, 'verifyOtp']);
    Route::post('/reset/password', [ResetPasswordController::class, 'resetPassword']);
