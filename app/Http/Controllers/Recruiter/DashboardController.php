<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;

/*
 * Perbaikan: dashboard membaca tabel yang benar-benar ada di migration kelompok,
 * yaitu job_listings (lowongan) dan applications (lamaran), sama seperti
 * LowonganController, RecruiterJobController, dan PelamarController.
 * Sebelumnya membaca tabel `lowongans` dan `applicants` yang tidak pernah dibuat.
 */
class DashboardController extends Controller
{
    public function index()
    {
        // Lowongan yang statusnya aktif (kolom status bertipe boolean).
        $jumlahLowongan = JobListing::where('status', true)->count();

        // Jumlah lamaran masuk; sama dengan total di halaman Daftar Pelamar.
        $jumlahPelamar = Application::count();

        // 5 lamaran terbaru untuk bagian "Pelamar Terbaru".
        $pelamarTerbaru = Application::with(['applicant', 'jobListing'])
            ->latest()
            ->take(5)
            ->get();

        return view('Recruiter.dashboard-penyedia', compact(
            'jumlahLowongan',
            'jumlahPelamar',
            'pelamarTerbaru'
        ));
    }
}