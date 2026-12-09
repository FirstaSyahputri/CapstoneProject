
<?php

use Illuminate\Support\Facades\Route;

// Recruiter Controllers
use App\Http\Controllers\Recruiter\LowonganController;
use App\Http\Controllers\Recruiter\PelamarController;
use App\Http\Controllers\Recruiter\StatusLamaranController;
use App\Http\Controllers\Recruiter\DashboardController;
use App\Http\Controllers\Recruiter\RecruiterJobController;

// Seeker Controllers
use App\Http\Controllers\Seeker\SeekerController;
use App\Http\Controllers\Seeker\NotificationController;
use App\Http\Controllers\Seeker\LamaranController;
use App\Http\Controllers\Seeker\ProfileController;

Route::get('/', function () {
    return redirect()->route('recruiter.dashboard');
})->name('home');


/* Recruiter */

Route::get('/buat-lowongan', [LowonganController::class, 'create'])
    ->name('buat-lowongan');

Route::get('/daftar-pelamar', [PelamarController::class, 'index'])
    ->name('recruiter.pelamar');

Route::prefix('recruiter')
    ->name('recruiter.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Lowongan
        Route::get('/lowongan', [RecruiterJobController::class, 'index'])
            ->name('lowongan.index');

        Route::get('/lowongan/buat', [LowonganController::class, 'create'])
            ->name('lowongan.create');

        Route::post('/lowongan', [LowonganController::class, 'store'])
            ->name('lowongan.store');

        Route::get('/lowongan/{jobListing}', [RecruiterJobController::class, 'showDetail'])
            ->whereNumber('jobListing')
            ->name('lowongan.show');

        Route::put('/lowongan-saya/{jobListing}', [RecruiterJobController::class, 'update'])
            ->whereNumber('jobListing')
            ->name('job.update');

        Route::delete('/lowongan-saya/{jobListing}', [RecruiterJobController::class, 'destroy'])
            ->whereNumber('jobListing')
            ->name('job.delete');

        // Pelamar
        Route::get('/pelamar', [PelamarController::class, 'index'])
            ->name('pelamar.index');

        Route::get('/pelamar/{application}', [PelamarController::class, 'show'])
            ->name('pelamar.show');

        // Status Lamaran
        Route::patch('/lamaran/{application}/status', [StatusLamaranController::class, 'update'])
            ->name('lamaran.status.update');

        // Pesan
        Route::view('/pesan', 'Recruiter.placeholder', [
            'title' => 'Pesan Saya',
            'description' => 'Fitur pesan akan dikembangkan pada tahap berikutnya.',
        ])->name('pesan.index');
    });

Route::get('/dashboard-penyedia', [DashboardController::class, 'index'])
    ->name('dashboard-penyedia');

Route::get('/lowongan-saya', [RecruiterJobController::class, 'index'])
    ->name('lowongan-saya');


/* Seeker */

Route::prefix('seeker')
    ->name('seeker.')
    ->group(function () {

        // Beranda
        Route::get('/beranda', [SeekerController::class, 'index'])
            ->name('home');

        // Peta Lowongan
        Route::get('/peta-lowongan', [SeekerController::class, 'map'])
            ->name('map');

        // Detail Lowongan
        Route::get('/lowongan/{jobListing}', [SeekerController::class, 'show'])
            ->whereNumber('jobListing')
            ->name('detail');

        // Lamaran Saya
        Route::get('/lamaran-saya', [LamaranController::class, 'index'])
            ->name('lamaran.index');

        Route::get('/lamaran-saya/{application}', [LamaranController::class, 'show'])
            ->whereNumber('application')
            ->name('lamaran.show');

        // Profil Saya
        Route::get('/profil-saya', [ProfileController::class, 'index'])
            ->name('profile.index');

        Route::post('/profil-saya', [ProfileController::class, 'store'])
            ->name('profile.store');

        // Notifikasi
        Route::get('/notifikasi', [NotificationController::class, 'index'])
            ->name('notifications.index');

        Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])
            ->name('notifications.readAll');

        Route::patch('/notifikasi/{id}/baca', [NotificationController::class, 'read'])
            ->name('notifications.read');
    });
