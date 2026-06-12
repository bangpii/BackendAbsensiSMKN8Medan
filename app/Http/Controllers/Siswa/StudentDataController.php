<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Events\StudentDataEvent;

class StudentDataController extends Controller
{
    /**
     * 🔥 AMBIL DATA SISWA DARI LMS
     */
    public function getData(Request $request)
    {
        $request->validate([
            'login' => 'required|string'
        ]);

        // 🔥 HIT LMS
        $response = Http::post(
            'https://backendlms.smkn8medan.sch.id/api/service/student-full-data',
            [
                'login' => $request->login
            ]
        );

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Gagal ambil data dari LMS'
            ], 500);
        }

        $data = $response->json();

        // 🔥 REALTIME (REVERB)
        broadcast(new StudentDataEvent($data))->toOthers();

        return response()->json($data);
    }
}
