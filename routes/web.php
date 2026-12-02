<?php

use App\Http\Controllers\JobController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');

Route::get('/jobs/{id}', function ($id) {
    return response("Placeholder halaman detail lowongan ID: " . e($id), 200);
})->name('jobs.show');