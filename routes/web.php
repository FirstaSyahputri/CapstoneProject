
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Recruiter\LowonganController;
use App\Http\Controllers\Recruiter\PelamarController;
use App\Http\Controllers\Recruiter\StatusLamaranController;
use App\Http\Controllers\Recruiter\DashboardController;
use App\Http\Controllers\Recruiter\RecruiterJobController;
use App\Http\Controllers\Recruiter\PesanController;

use App\Http\Controllers\Candidate\NotificationController;


// ==================================================
// HALAMAN UTAMA
// ==================================================

Route::get('/', function () {
    return redirect()->route('recruiter.dashboard');
})->name('home');


// ==================================================
// ROUTE RECRUITER
// ==================================================

Route::prefix('recruiter')
    ->name('recruiter.')
    ->group(function () {

        // ==========================================
        // DASHBOARD
        // ==========================================

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');


        // ==========================================
        // LOWONGAN KERJA
        // ==========================================

        Route::get('/lowongan', [RecruiterJobController::class, 'index'])
            ->name('lowongan.index');

        Route::get('/lowongan/buat', [LowonganController::class, 'create'])
            ->name('lowongan.create');

        Route::post('/lowongan', [LowonganController::class, 'store'])
            ->name('lowongan.store');

        Route::get('/lowongan/{jobListing}', [RecruiterJobController::class, 'showDetail'])
            ->whereNumber('jobListing')
            ->name('lowongan.show');


        // ==========================================
        // DAFTAR PELAMAR
        // ==========================================

        Route::get('/pelamar', [PelamarController::class, 'index'])
            ->name('pelamar.index');

        Route::get('/pelamar/{application}', [PelamarController::class, 'show'])
            ->name('pelamar.show');


        // ==========================================
        // UPDATE STATUS LAMARAN
        // ==========================================

        Route::patch('/lamaran/{application}/status', [StatusLamaranController::class, 'update'])
            ->name('lamaran.status.update');


        // ==========================================
        // NOTIFIKASI RECRUITER
        // ==========================================

        Route::get('/notifikasi/{notification}', function ($notification) {

            $notifikasi = \Illuminate\Notifications\DatabaseNotification::findOrFail($notification);

            $notifikasi->markAsRead();

            return redirect(
                $notifikasi->data['url']
                ?? route('recruiter.pelamar.index')
            );

        })->name('notifikasi.baca');


        // ==========================================
        // PESAN SAYA RECRUITER
        // ==========================================

        Route::get('/pesan', [PesanController::class, 'index'])
            ->name('pesan.index');

        // Mengirim undangan wawancara
        Route::post('/pesan/{application}/undangan-wawancara', [PesanController::class, 'sendInterviewInvitation'])
            ->whereNumber('application')
            ->name('pesan.undangan.store');

        // Detail riwayat pesan
        Route::get('/pesan/{application}', [PesanController::class, 'show'])
            ->whereNumber('application')
            ->name('pesan.show');

        // Hapus satu pesan
        Route::delete('/pesan/{application}/hapus/{message}', [PesanController::class, 'destroyMessage'])
            ->whereNumber('application')
            ->whereNumber('message')
            ->name('pesan.message.destroy');

    });


// ==================================================
// ROUTE TAMBAHAN
// ==================================================

Route::get('/buat-lowongan', [LowonganController::class, 'create'])
    ->name('buat-lowongan');

Route::get('/daftar-pelamar', [PelamarController::class, 'index'])
    ->name('recruiter.pelamar');

Route::get('/dashboard-penyedia', [DashboardController::class, 'index'])
    ->name('dashboard-penyedia');

Route::get('/lowongan-saya', [RecruiterJobController::class, 'index'])
    ->name('lowongan-saya');

Route::put('/lowongan-saya/{jobListing}', [RecruiterJobController::class, 'update'])
    ->whereNumber('jobListing')
    ->name('recruiter.job.update');

Route::delete('/lowongan-saya/{jobListing}', [RecruiterJobController::class, 'destroy'])
    ->whereNumber('jobListing')
    ->name('recruiter.job.delete');


// ==================================================
// ROUTE KANDIDAT
// ==================================================

Route::prefix('candidate')
    ->name('candidate.')
    ->group(function () {

        // ==========================================
        // NOTIFIKASI KANDIDAT
        // ==========================================

        Route::get('/notifikasi', [NotificationController::class, 'index'])
            ->name('notifikasi.index');

        Route::get('/notifikasi/{notification}', [NotificationController::class, 'read'])
            ->name('notifikasi.baca');


        // ==========================================
        // PESAN KANDIDAT
        // ==========================================

        Route::get('/pesan', [NotificationController::class, 'messages'])
            ->name('pesan.index');

        Route::get('/pesan/{application}', [NotificationController::class, 'showMessage'])
            ->whereNumber('application')
            ->name('pesan.show');


        // ==========================================
        // DETAIL LAMARAN KANDIDAT
        // ==========================================

        Route::get('/lamaran/{application}', [NotificationController::class, 'showApplication'])
            ->name('lamaran.detail');

    });
