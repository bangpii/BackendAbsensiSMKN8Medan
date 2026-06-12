<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\User;
use App\Events\AuthUserEvent;

class AuthController extends Controller
{
    /**
     * 🔥 LOGIN (VIA LMS)
     */
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required',
            'password' => 'required',
        ]);

        // 🔥 REQUEST KE LMS
        try {
            $response = Http::timeout(10)->post(
                'https://backendlms.smkn8medan.sch.id/index.php/api/service/login',
                [
                    'login' => $request->login,
                    'password' => $request->password,
                ]
            );
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Server LMS tidak dapat diakses'
            ], 500);
        }

        // ❌ JIKA GAGAL LOGIN DI LMS
        if (!$response->successful()) {
            return response()->json([
                'message' => $response['message'] ?? 'Login gagal'
            ], 401);
        }

        $lmsUser = $response->json('user');

        if (!$lmsUser) {
            return response()->json([
                'message' => 'Data user LMS tidak valid'
            ], 500);
        }

        // 🔥 CEK ATAU BUAT USER DI DATABASE ABSENSI
        $user = null;

        // 🔥 PRIORITAS IDENTIFIER (SISWA / GURU)
        if (!empty($lmsUser['identifier'])) {
            $user = User::where('identifier', $lmsUser['identifier'])->first();
        }

        // 🔥 FALLBACK EMAIL (ADMIN)
        if (!$user && !empty($lmsUser['email'])) {
            $user = User::where('email', $lmsUser['email'])->first();
        }

        if (!$user) {
            $user = User::create([
                'name'       => $lmsUser['name'],
                'email'      => $lmsUser['email'] ?? null,
                'identifier' => $lmsUser['identifier'] ?? $lmsUser['email'],
                'password'   => bcrypt(Str::random(10)), // dummy password
                'role'       => $lmsUser['role'] ?? 'user',
                'is_online'  => true,
                'last_seen'  => now(),
            ]);
        } else {
            // 🔥 UPDATE DATA
            $user->update([
                'name'       => $lmsUser['name'],
                'email'      => $lmsUser['email'] ?? $user->email,
                'role'       => $lmsUser['role'] ?? $user->role,
                'is_online'  => true,
                'last_seen'  => now(),
            ]);
        }

        if ($user->role === 'siswa') {

            \App\Models\Siswa::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nisn'    => $lmsUser['identifier'],
                    'name'    => $lmsUser['name'],
                    'kelas'   => $lmsUser['student']['class'] ?? null,
                    'tingkat' => $lmsUser['student']['tingkat'] ?? null,
                    'jurusan' => $lmsUser['student']['department'] ?? null,
                ]
            );
        }

        // 🔥 HANDLE ADMIN (INI YANG SELAMA INI HILANG)
        if ($user->role === 'admin') {

            \App\Models\Admin::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $user->name,
                ]
            );
        }

        // 🔥 HAPUS TOKEN LAMA
        // $user->tokens()->delete();

        // 🔥 BUAT TOKEN BARU
        $token = $user->createToken('auth_token')->plainTextToken;

        // 🔥 REALTIME LOGIN
        broadcast(new AuthUserEvent($user->fresh(), 'login'))->toOthers();

        return response()->json([
            'message' => 'Login berhasil (via LMS)',
            'token'   => $token,
            'user' => $user->fresh()->load([
                'siswa',
                'admin'
            ]),
        ]);
    }

    /**
     * 🔥 LOGOUT
     */
    public function logout(Request $request)
{
    $user = $request->user();

    if ($user) {
        $user->update([
            'is_online' => false,
            'last_seen' => now(),
        ]);

        // 🔥 HAPUS TOKEN DEVICE INI SAJA
        $request->user()->currentAccessToken()->delete();

        // 🔥 REALTIME LOGOUT
        broadcast(new AuthUserEvent($user->fresh(), 'logout'))->toOthers();
    }

    return response()->json([
        'message' => 'Logout berhasil'
    ]);
}

    /**
     * 🔥 ME (AUTO OFFLINE CHECK)
     */
    public function me(Request $request)
    {
        $user = $request->user();

        if ($user) {
            $isOnline = $user->last_seen && $user->last_seen >= now()->subSeconds(30);

            if (!$isOnline && $user->is_online) {
                $user->update([
                    'is_online' => false,
                ]);

                broadcast(new AuthUserEvent($user->fresh(), 'offline'))->toOthers();
            }
        }

        return response()->json([
            'user' => $user?->fresh()->load([
                'siswa',
                'admin'
            ])
        ]);
    }

    /**
     * 🔥 PING (REALTIME HEARTBEAT)
     */
    public function ping(Request $request)
    {
        $user = $request->user();

        if ($user) {
            $wasOnline = (bool) $user->is_online;

            $user->update([
                'last_seen' => now(),
                'is_online' => true,
            ]);

            if (!$wasOnline) {
                broadcast(new AuthUserEvent($user->fresh(), 'online'))->toOthers();
            }
        }

        return response()->json([
            'status' => 'online'
        ]);
    }

    /**
     * 🔥 STATUS USER
     */
    public function status(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);
        }

        $isOnline = $user->last_seen && $user->last_seen >= now()->subSeconds(30);

        if (!$isOnline && $user->is_online) {
            $user->update([
                'is_online' => false,
            ]);

            broadcast(new AuthUserEvent($user->fresh(), 'offline'))->toOthers();
        }

        return response()->json([
            'online' => $isOnline,
            'last_seen' => $user->fresh()->last_seen,
        ]);
    }

    /**
     * 🔥 FORGOT PASSWORD
     */
    public function forgotPassword(Request $request)
    {
        return response()->json([
            'message' => 'Fitur belum diaktifkan'
        ]);
    }
}
