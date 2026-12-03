
<?php

use App\Http\Controllers\JobController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Recruiter\DashboardController;
use App\Http\Controllers\Recruiter\RecruiterJobController;

// Halaman utama
Route::get('/', function () {
    return view('welcome');
});

// Halaman Recruiter
Route::get('/buat-lowongan', function () {
    return view('Recruiter.buat-lowongan');
})->name('buat-lowongan');

Route::get('/profil-pelamar', function () {
    return view('Recruiter.profil-pelamar');
});

// Dashboard penyedia lowongan
Route::get('/dashboard-penyedia', [DashboardController::class, 'index'])
    ->name('dashboard-penyedia');

// Kelola lowongan
Route::get('/lowongan-saya', [RecruiterJobController::class, 'index'])
    ->name('lowongan-saya');

Route::get('/lowongan-saya/detail-kasir', [RecruiterJobController::class, 'showDetail'])
    ->name('recruiter.job.detail');

Route::put('/lowongan-saya/update-kasir', [RecruiterJobController::class, 'update'])
    ->name('recruiter.job.update');

Route::delete('/lowongan-saya/delete-kasir', [RecruiterJobController::class, 'destroy'])
    ->name('recruiter.job.delete');

// Halaman Seeker
Route::get('/updatewawancara', function () {
    return view('Seeker.updatewawancara');
});
<<<<<<< HEAD
=======
Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');

Route::get('/jobs/{id}', function ($id) {
    return response("Placeholder halaman detail lowongan ID: " . e($id), 200);
})->name('jobs.show');
>>>>>>> origin/feature/mencari-lowongan
