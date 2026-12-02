<?php

use App\Http\Controllers\Recruiter\LowonganController;
use App\Http\Controllers\Recruiter\PelamarController;
use App\Http\Controllers\Recruiter\StatusLamaranController;
use App\Http\Controllers\Recruiter\DashboardController;
use App\Http\Controllers\Recruiter\RecruiterJobController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Candidate\NotificationController;

// ==================================================
// ROUTE LOWONGAN DAN PELAMAR
// ==================================================

Route::get('/buat-lowongan', [LowonganController::class, 'create'])
    ->name('buat-lowongan');

Route::get('/daftar-pelamar', [PelamarController::class, 'index'])
    ->name('recruiter.pelamar');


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
    ->middleware('auth')
    ->group(function () {

        // Dashboard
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

            // Mengambil notifikasi milik recruiter yang sedang login
            $notifikasi = auth()->user()
                ->notifications()
                ->where('id', $notification)
                ->firstOrFail();

            // Menandai notifikasi sebagai sudah dibaca
            $notifikasi->markAsRead();

            // Mengarahkan recruiter ke halaman tujuan
            return redirect(
                $notifikasi->data['url']
                ?? route('recruiter.pelamar.index')
            );

        })->name('notifikasi.baca');


        // ==========================================
        // PESAN SAYA
        // ==========================================

        Route::view('/pesan', 'Recruiter.placeholder', [
            'title' => 'Pesan Saya',
            'description' => 'Fitur pesan akan dikembangkan pada tahap berikutnya.',
        ])->name('pesan.index');

    });


// ==================================================
// ROUTE TAMBAHAN
// ==================================================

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
// ROUTE NOTIFIKASI KANDIDAT (PENGUJIAN)
// ==================================================

Route::prefix('candidate')
    ->name('candidate.')
    ->group(function () {

        // Daftar notifikasi kandidat
        Route::get('/notifikasi', [NotificationController::class, 'index'])
            ->name('notifikasi.index');

        // Tandai notifikasi sebagai sudah dibaca
        Route::get('/notifikasi/{notification}', [NotificationController::class, 'read'])
            ->name('notifikasi.baca');
        
        // Detail lamaran kandidat
        Route::get('/lamaran/{application}', [NotificationController::class, 'showApplication'])
            ->name('lamaran.detail');
    });