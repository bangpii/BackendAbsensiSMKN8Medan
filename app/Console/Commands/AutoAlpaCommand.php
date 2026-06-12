<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Absensi;
use App\Models\Waktu;
use App\Models\User;
use App\Models\Libur;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AutoAlpaCommand extends Command
{
    protected $signature = 'absensi:auto-alpa';
    protected $description = 'Otomatis set status ALPA untuk siswa yang belum absen masuk setelah jam pulang dimulai';

    public function handle()
    {
        $today = now()->toDateString();
        $now = now();
        $nowTime = $now->format('H:i:s');

        if (\App\Models\Libur::isLibur($today)) {
            Log::info('AutoAlpa: Hari libur, skip auto alpa', [
                'tanggal' => $today
            ]);
            return;
        }

        // Mapping hari ke bahasa Indonesia
        $mapHari = [
            'monday'    => 'senin',
            'tuesday'   => 'selasa',
            'wednesday' => 'rabu',
            'thursday'  => 'kamis',
            'friday'    => 'jumat',
            'saturday'  => 'sabtu',
            'sunday'    => 'minggu',
        ];

        $hariIni = $mapHari[strtolower($now->format('l'))] ?? null;

        if (!$hariIni) {
            Log::warning('AutoAlpa: Hari tidak valid', ['hari' => $now->format('l')]);
            return;
        }

        // Ambil waktu dari database berdasarkan hari ini
        $waktu = Waktu::byHari($hariIni);

        if (!$waktu || !$waktu->is_active) {
            Log::info('AutoAlpa: Tidak ada jadwal aktif untuk hari ini', ['hari' => $hariIni]);
            return;
        }

        // Cek apakah sudah melewati jam_pulang_mulai
        if ($nowTime < $waktu->jam_pulang_mulai) {
            Log::info('AutoAlpa: Belum waktunya', [
                'now' => $nowTime,
                'jam_pulang_mulai' => $waktu->jam_pulang_mulai
            ]);
            return;
        }

        // Cari semua siswa yang BELUM absen masuk hari ini
        $siswaSudahAbsen = Absensi::where('tanggal', $today)
            ->whereNotNull('jam_masuk')
            ->pluck('user_id')
            ->toArray();

        // 🔥 ambil user yang sudah izin hari ini
        $siswaIzin = \App\Models\Izin::whereDate('tanggal_izin', $today)
            ->where('status', 'disetujui')
            ->pluck('user_id')
            ->toArray();

        // 🔥 ambil siswa yang belum absen DAN bukan izin
        $siswaBelumAbsen = User::where('role', 'siswa')
            ->whereNotIn('id', $siswaSudahAbsen)
            ->whereNotIn('id', $siswaIzin) // 🔥 INI KUNCI NYA
            ->with('siswa')
            ->get();

        $count = 0;

        foreach ($siswaBelumAbsen as $user) {
            // Cek apakah sudah pernah dibuatkan record ALPA (hindari duplikat)
            $existingAlpa = Absensi::where('user_id', $user->id)
                ->where('tanggal', $today)
                ->first();

            if ($existingAlpa) {
                // Kalau sudah ada record tapi belum ada jam_masuk & status bukan alpa, update jadi alpa
                if (is_null($existingAlpa->jam_masuk) && $existingAlpa->status !== 'alpa') {
                    $existingAlpa->update([
                        'status' => 'alpa',
                        'waktu_id' => $waktu->id,
                        'siswa_id' => $user->siswa?->id,
                        'keterangan' => 'Tidak absen masuk melewati batas waktu',
                    ]);
                    $count++;
                }
                continue;
            }

            // Buat record ALPA baru
            Absensi::create([
                'user_id'  => $user->id,
                'siswa_id' => $user->siswa?->id,
                'waktu_id' => $waktu->id,
                'tanggal'  => $today,
                'status'   => 'alpa',
                'keterangan' => 'Auto ALPA - Tidak absen masuk melewati batas waktu',
            ]);

            $count++;
        }

        Log::info('AutoAlpa: Berhasil diproses', [
            'hari' => $hariIni,
            'jam_pulang_mulai' => $waktu->jam_pulang_mulai,
            'total_alpa' => $count,
            'timestamp' => $now->toDateTimeString()
        ]);

        $this->info("Auto ALPA berhasil: {$count} siswa di-set ALPA untuk {$hariIni} ({$today})");
    }
}
