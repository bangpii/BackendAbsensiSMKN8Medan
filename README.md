<!-- # Jalankan Server 
# php artisan serve --host=0.0.0.0 --port=8000

# Kumpulan API
# https://backendlms.smkn8medan.sch.id/api/service/users = Data Akun User
# https://backendlms.smkn8medan.sch.id/index.php/api/service/login = Untuk Login
# https://backendlms.smkn8medan.sch.id/api/service/reset-password = unutk ganti password
# https://backendlms.smkn8medan.sch.id/api/service/student-full-data = unutk full data siswa

# Konsep
# ServiceToService
# One-Time Email Binding
# endroid/qr-code = utnuk barcode
# ls -l storage/app/temp/ = lokasi compress -->

<!-- LAT MAX (ATAS)
   (3.567300, 98.645900) ─────── (3.567300, 98.647300)
            |                        |
            |      AREA SEKOLAH     |
            |                        |
   (3.565500, 98.645900) ─────── (3.565500, 98.647300)
                                        LAT MIN (BAWAH) -->

<!-- | Waktu Sekarang               | Kondisi               | Aksi yang Diizinkan      | Status    | Keterangan                    |
| ---------------------------- | --------------------- | ------------------------ | --------- | ----------------------------- |
| `< 06:00`                    | Belum jam masuk       | ❌ Tidak bisa absen       | -         | Absen belum dibuka            |
| `06:00 – 07:00`              | Jam masuk normal      | ✅ Bisa absen masuk       | hadir     | Tepat waktu                   |
| `07:00 – sebelum jam_pulang` | Lewat batas terlambat | ✅ Bisa absen masuk       | terlambat | Masih boleh masuk             |
| `>= jam_pulang`              | Sudah jam pulang      | ❌ Tidak bisa absen masuk | alpa      | Otomatis dianggap tidak hadir |
| `>= jam_pulang`              | Sudah jam pulang      | ✅ Bisa absen pulang      | -         | Langsung pulang saja          |
 -->

<!-- 👉 npm run dev
        Untuk tampilan (frontend), biar UI bisa berubah langsung tanpa reload

     👉 php artisan serve
        Untuk menjalankan backend Laravel (API absensi)

     👉 php artisan schedule:work
        Untuk menjalankan sistem otomatis (contoh: AUTO ALPA)

     👉 php artisan reverb:start
        Untuk realtime (misalnya data absensi langsung muncul tanpa refresh)
-->

# Rumus Perhitungan Presentase Hadir Siswa
<!-- Persentase Hadir = (Total Masuk / Total Pertemuan) × 100
Total Masuk = hadir + terlambat
Total Pertemuan = hadir + terlambat + izin + alpa -->

<!-- # scrcpy -->

<!-- private $lat_min = 3.525863;
private $lat_max = 3.527663;

private $lng_min = 98.610689;
private $lng_max = 98.612089; -->

<!-- VPS NUSAHOST
username : root
password : )644lCs+^4OWhPb- -->

Reset ssh = ssh-keygen -f "/home/baihaqie/.ssh/known_hosts" -R "103.190.28.56"

