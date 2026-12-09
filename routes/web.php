<?php

use App\Http\Controllers\DevMasukController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushController;
use App\Models\User;
use App\Http\Controllers\JobController;
use App\Http\Controllers\Recruiter\DashboardController;
use App\Http\Controllers\Recruiter\RecruiterJobController;
use App\Http\Controllers\Recruiter\LowonganController;
use App\Http\Controllers\Recruiter\PelamarController;
use App\Http\Controllers\Recruiter\StatusLamaranController;
use App\Http\Controllers\Seeker\SeekerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ========================================
// HALAMAN UTAMA
// ========================================

Route::get('/', function () {
    return view('welcome');
});

// ========================================
// RECRUITER - BUAT LOWONGAN
// ========================================

Route::get('/buat-lowongan', [LowonganController::class, 'create'])
    ->name('buat-lowongan');

Route::prefix('recruiter')
    ->name('recruiter.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Kelola lowongan
        Route::get('/lowongan', [RecruiterJobController::class, 'index'])
            ->name('lowongan.index');

        Route::get('/lowongan/buat', [LowonganController::class, 'create'])
            ->name('lowongan.create');

        Route::post('/lowongan', [LowonganController::class, 'store'])
            ->name('lowongan.store');

        // Daftar dan profil pelamar
        Route::get('/pelamar', [PelamarController::class, 'index'])
            ->name('pelamar.index');

        Route::get('/pelamar/{application}', [PelamarController::class, 'show'])
            ->whereNumber('application')
            ->name('pelamar.show');

        // Pembaruan status dan jadwal wawancara
        Route::patch('/lamaran/{application}/status', [StatusLamaranController::class, 'update'])
            ->whereNumber('application')
            ->name('lamaran.status.update');

        // Placeholder pesan
        Route::view('/pesan', 'Recruiter.placeholder', [
            'title' => 'Pesan Saya',
            'description' => 'Fitur pesan akan dikembangkan pada tahap berikutnya.',
        ])->name('pesan.index');
    });

// ========================================
// ROUTE RECRUITER LOKAL YANG DIPERTAHANKAN
// ========================================

Route::get('/dashboard-penyedia', [DashboardController::class, 'index'])
    ->name('dashboard-penyedia');

Route::get('/lowongan-saya', [RecruiterJobController::class, 'index'])
    ->name('lowongan-saya');

Route::get('/lowongan-saya/detail-kasir', [RecruiterJobController::class, 'showDetail'])
    ->name('recruiter.job.detail');

Route::put('/lowongan-saya/update-kasir', [RecruiterJobController::class, 'update'])
    ->name('recruiter.job.update');

Route::delete('/lowongan-saya/delete-kasir', [RecruiterJobController::class, 'destroy'])
    ->name('recruiter.job.delete');

// Alias halaman daftar pelamar
Route::get('/daftar-pelamar', [PelamarController::class, 'index'])
    ->name('recruiter.pelamar');

// Profil pelamar sekarang diakses melalui daftar pelamar.
// Hindari membuka profil tanpa ID application.
Route::get('/profil-pelamar', function () {
    return redirect()->route('recruiter.pelamar.index');
});

// ========================================
// FITUR PENCARIAN LOWONGAN
// ========================================

Route::get('/jobs', [JobController::class, 'index'])
    ->name('jobs.index');

Route::get('/jobs/{id}', function ($id) {
    return response('Placeholder halaman detail lowongan ID: ' . e($id), 200);
})->name('jobs.show');

// ========================================
// FITUR SEEKER DAN PETA LOWONGAN
// ========================================

Route::prefix('seeker')
    ->name('seeker.')
    ->group(function () {

        Route::get('/beranda', [SeekerController::class, 'index'])
            ->name('home');

        Route::get('/peta-lowongan', [SeekerController::class, 'map'])
            ->name('map');

        Route::get('/lowongan/{jobListing}', [SeekerController::class, 'show'])
            ->whereNumber('jobListing')
            ->name('detail');
    });

// ========================================
// HALAMAN UPDATE WAWANCARA (ROUTE LOKAL)
// ========================================

Route::get('/updatewawancara', function () {
    return view('Seeker.updatewawancara');
});

// US-13: notifikasi + detail lamaran pencari kerja
Route::middleware('auth')->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/jumlah', [NotificationController::class, 'jumlah'])->name('notifikasi.jumlah');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifikasi.open');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifikasi.readAll');
    Route::post('/push/subscribe', [PushController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::get('/push/terbaru', [PushController::class, 'terbaru'])->name('push.terbaru');
    Route::get('/lamaran/{application}', [LamaranController::class, 'show'])->name('lamaran.show');

});

// SEMENTARA: login pura-pura untuk pengujian. HAPUS setelah login asli (US-02) tersedia.
// Hanya aktif jika APP_ENV=local.
if (app()->environment('local')) {
    Route::get('/dev', [DevMasukController::class, 'index'])->name('dev.masuk');

    Route::get('/dev-login/{user}', function (User $user) {
        Auth::login($user);
        // Pemilik -> dashboard recruiter; pelamar -> Beranda Seeker (milik teman).
        return $user->role === 'recruiter'
            ? redirect()->route('recruiter.dashboard')
            : redirect()->route('seeker.home');
    });

    // Aktifkan tombol "Keluar" di sidebar. HAPUS saat US-02 punya route logout sendiri.
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('dev.masuk');
    })->name('logout');

    Route::get('/dev-logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('dev.masuk');
    });
}
