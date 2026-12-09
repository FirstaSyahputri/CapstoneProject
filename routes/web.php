<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Recruiter\DashboardController;
use App\Http\Controllers\Recruiter\LowonganController;
use App\Http\Controllers\Recruiter\PelamarController;
use App\Http\Controllers\Recruiter\RecruiterJobController;
use App\Http\Controllers\Recruiter\StatusLamaranController;
use App\Http\Controllers\Seeker\SeekerController;
use Illuminate\Support\Facades\Route;

// ========================================
// HALAMAN UTAMA
// ========================================

Route::view('/', 'auth.welcome')->name('welcome');

Route::middleware('guest')->group(function () {
    Route::view('/pilih-peran', 'auth.choose-role')->name('roles.choose');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');

    Route::middleware('throttle:10,1,us02-auth:')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);
    });
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// US-01: verifikasi email dengan kode OTP.
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:6,1')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:2,1')
        ->name('verification.send');
});

// ========================================
// RECRUITER - BUAT LOWONGAN
// ========================================

Route::middleware(['auth', 'verified', 'role:recruiter'])->group(function () {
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
});

// ========================================
// FITUR PENCARIAN LOWONGAN
// ========================================

Route::get('/jobs', [JobController::class, 'index'])
    ->name('jobs.index');

Route::get('/jobs/{id}', function ($id) {
    return response('Placeholder halaman detail lowongan ID: '.e($id), 200);
})->name('jobs.show');

// ========================================
// FITUR SEEKER DAN PETA LOWONGAN
// ========================================

Route::middleware(['auth', 'verified', 'role:candidate'])
    ->prefix('seeker')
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
})->middleware(['auth', 'verified', 'role:candidate']);

// US-13: notifikasi + detail lamaran pencari kerja
Route::middleware(['auth', 'verified', 'role:candidate'])->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifikasi.open');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifikasi.readAll');
    Route::get('/lamaran/{application}', [LamaranController::class, 'show'])->name('lamaran.show');
});
