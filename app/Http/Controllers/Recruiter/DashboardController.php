<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $recruiter = $request->user();
        $jumlahLowongan = $recruiter->jobListings()->where('status', true)->count();
        $applications = Application::forRecruiter($recruiter->id);
        $jumlahPelamar = (clone $applications)->count();
        $pelamarTerbaru = $applications->with(['applicant', 'jobListing'])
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
