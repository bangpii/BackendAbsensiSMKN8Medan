<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;
use App\Models\User;
use App\Models\Siswa;
use App\Events\UserSiswaSyncedEvent;

class UserSiswaController extends Controller
{
    /**
     * Sinkronisasi siswa dari LMS
     */
    public function sync()
    {
        try {

            /** @var Response $response */
            $response = Http::timeout(30)
                ->acceptJson()
                ->get(
                    'https://backendlms.smkn8medan.sch.id/index.php/api/service/users'
                );

            if (!$response->successful()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gagal mengambil data LMS'
                ], 500);
            }

            $users = collect(
                $response->json('data', [])
            )
            ->where('role', 'siswa')
            ->values();

            foreach ($users as $item) {

                $user = User::updateOrCreate(
                    [
                        'identifier' => $item['identifier']
                    ],
                    [
                        'name'  => $item['name'],
                        'email' => $item['email'],
                        'role'  => 'siswa',
                    ]
                );

                Siswa::updateOrCreate(
                    [
                        'user_id' => $user->id
                    ],
                    [
                        'nisn'    => $item['student']['nisn'] ?? null,
                        'name'    => $item['name'],
                        'kelas'   => $item['student']['class'] ?? null,
                        'tingkat' => $item['student']['tingkat'] ?? null,
                        'jurusan' => $item['student']['department'] ?? null,
                    ]
                );
            }

            broadcast(
                new UserSiswaSyncedEvent(
                    'sync',
                    [
                        'total' => $users->count(),
                    ]
                )
            )->toOthers();

            return response()->json([
                'status'  => true,
                'message' => 'Sinkronisasi berhasil',
                'total'   => $users->count(),
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ambil semua siswa lokal
     */
    public function index()
    {
        $data = User::with('siswa')
            ->where('role', 'siswa')
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'total'  => $data->count(),
            'data'   => $data,
        ]);
    }

    /**
     * Detail siswa
     */
    public function show($id)
    {
        $user = User::with('siswa')
            ->where('role', 'siswa')
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => $user,
        ]);
    }
}
