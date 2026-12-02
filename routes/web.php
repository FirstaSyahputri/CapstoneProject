<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApplicationStatusController;
use App\Http\Controllers\JobListingController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\NotificationController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

Route::get('/buat-lowongan', function () {
    return view('Recruiter.buat-lowongan');
});
Route::get('/profil-pelamar', function () {
    return view('Recruiter.profil-pelamar');
});
Route::get('/', function () {
    return view('welcome');
});
Route::get('/updatewawancara', function () {
    return view('Seeker.updatewawancara');
});

// US-13: notifikasi + detail lamaran + titik sambung US-12
Route::middleware('auth')->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifikasi.open');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifikasi.readAll');

    Route::post('/lowongan', [JobListingController::class, 'store'])->name('lowongan.store');

    Route::get('/lamaran/{application}', [LamaranController::class, 'show'])->name('lamaran.show');

    Route::patch('/pemilik/lamaran/{application}/status', [ApplicationStatusController::class, 'update'])
        ->name('pemilik.lamaran.status');
});

// SEMENTARA: login test untuk pengujian. HAPUS setelah login asli (US-02) tersedia.
// Hanya aktif jika APP_ENV=local.
if (app()->environment('local')) {
    Route::get('/dev-login/{user}', function (User $user) {
        Auth::login($user);
        return redirect()->route('notifikasi.index');
    });

    Route::get('/dev-logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    });
}

