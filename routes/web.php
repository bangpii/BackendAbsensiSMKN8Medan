<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// 🔥 REDIRECT QR BARCODE → Google Maps SMKN 8 Medan
// Dipanggil ketika QR di-scan dari kamera luar (Google, dll)
// Format URL di dalam QR: https://domain.com/redirect?code=SMKN8-xxx-xxx
Route::get('/redirect', function () {
    // Apapun code-nya, redirect ke Maps SMKN 8 Medan
    $mapsUrl = 'https://maps.app.goo.gl/pw9y3zJGtNeo1FG27';
    return redirect()->away($mapsUrl);
});
