<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\JobListing;
use Illuminate\View\View;

class SeekerController extends Controller
{
    /**
     * Beranda pencari kerja.
     */
    public function index(): View
    {
        $jobs = JobListing::query()
            ->with('recruiter')
            ->where('status', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest()
            ->get();

        return view('Seeker.beranda', compact('jobs'));
    }

    /**
     * Peta seluruh lowongan.
     */
    public function map(): View
    {
        $jobs = JobListing::query()
            ->with('recruiter')
            ->where('status', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest()
            ->get();

        return view('Seeker.peta-lowongan', compact('jobs'));
    }

    /**
     * Detail lowongan untuk pencari kerja.
     */
    public function show(int $jobListing): View
    {
        $job = JobListing::query()
            ->with(['recruiter', 'syaratDokumen'])
            ->where('status', true)
            ->findOrFail($jobListing);

        return view('Seeker.detail-lowongan', compact('job'));
    }
}
