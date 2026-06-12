<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\OtpCode;
use App\Events\ResetPasswordEvent;

class ResetPasswordController extends Controller
{
    /**
     * 🔥 STEP 1: CEK USER + EMAIL BINDING + KIRIM OTP
     */
    public function sendOtp(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'email' => 'required|email',
        ]);

        // 🔥 CEK KE LMS
        $response = Http::post(
            'https://backendlms.smkn8medan.sch.id/index.php/api/service/check-user',
            [
                'login' => $request->login
            ]
        );

        if (!$response->successful()) {
            return response()->json([
                'message' => 'User tidak ditemukan di LMS'
            ], 404);
        }

        $lmsUser = $response['user'];

        // 🔥 EMAIL BINDING (1x)
        if ($lmsUser['email']) {
            if ($lmsUser['email'] !== $request->email) {
                return response()->json([
                    'message' => 'Email tidak sesuai dengan yang terdaftar'
                ], 403);
            }
        } else {
            // 🔥 TAMBAHAN: SIMPAN EMAIL KE LMS (BIND EMAIL)
            $bindResponse = Http::post(
                'https://backendlms.smkn8medan.sch.id/index.php/api/service/bind-email',
                [
                    'login' => $request->login,
                    'email' => $request->email,
                ]
            );

            if (!$bindResponse->successful()) {
                return response()->json([
                    'message' => 'Gagal menyimpan email ke LMS'
                ], 500);
            }
        }

        // 🔥 CEK / BUAT USER LOKAL
        $user = User::firstOrCreate(
            ['identifier' => $lmsUser['identifier']],
            [
                'name' => $lmsUser['name'],
                'email' => $request->email,
                'password' => bcrypt(Str::random(10)),
                'role' => 'siswa'
            ]
        );

        // 🔥 GENERATE OTP
        $otp = rand(100000, 999999);

        OtpCode::create([
            'user_id' => $user->id,
            'login' => $request->login,
            'otp' => $otp,
            'expired_at' => now()->addMinutes(5),
        ]);

        // 🔥 KIRIM EMAIL
        Mail::raw("Kode OTP kamu: $otp", function ($message) use ($request) {
            $message->to($request->email)
                ->subject('Kode OTP Reset Password');
        });

        // 🔥 REALTIME
        broadcast(new ResetPasswordEvent($user, 'otp_sent'))->toOthers();

        return response()->json([
            'message' => 'OTP berhasil dikirim'
        ]);
    }

    /**
     * 🔥 STEP 2: VERIFIKASI OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'login' => 'required',
            'otp' => 'required',
        ]);

        $otpData = OtpCode::where('login', $request->login)
            ->where('otp', $request->otp)
            ->latest()
            ->first();

        if (!$otpData || !$otpData->isValid()) {
            return response()->json([
                'message' => 'OTP tidak valid / expired'
            ], 400);
        }

        $otpData->update(['is_used' => true]);

        broadcast(new ResetPasswordEvent($otpData->user, 'verified'))->toOthers();

        return response()->json([
            'message' => 'OTP valid'
        ]);
    }

    /**
     * 🔥 STEP 3: RESET PASSWORD KE LMS
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'login' => 'required',
            'password' => 'required|min:6',
        ]);

        // 🔥 CEK OTP SUDAH VERIFIED (is_used = true)
        $otpData = OtpCode::where('login', $request->login)
            ->where('is_used', true)
            ->latest()
            ->first();

        if (!$otpData || $otpData->expired_at < now()) {
            return response()->json([
                'message' => 'OTP belum diverifikasi / sudah expired'
            ], 400);
        }

        // 🔥 KIRIM KE LMS
        $response = Http::post(
            'https://backendlms.smkn8medan.sch.id/index.php/api/service/reset-password',
            [
                'login' => $request->login,
                'password' => $request->password,
            ]
        );

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Gagal reset password di LMS'
            ], 500);
        }

        $user = User::where('identifier', $request->login)->first();

        if ($user) {
            broadcast(new ResetPasswordEvent($user, 'success'))->toOthers();
        }

        return response()->json([
            'message' => 'Password berhasil diubah'
        ]);
    }
}
