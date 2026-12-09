<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeekerController extends Controller
{
    public function index(Request $request): View
    {
        $jobs = $this->getJobs($request);

        return view('Seeker.beranda', compact('jobs'));
    }

    public function map(Request $request): View
    {
        $jobs = $this->getJobs($request);

        return view('Seeker.peta-lowongan', compact('jobs'));
    }

    private function getJobs(Request $request)
    {
        $userLat = $request->query('lat');
        $userLng = $request->query('lng');

        $query = JobListing::query()
            ->with('recruiter')
            ->where('status', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude');

        if (
            is_numeric($userLat) && is_numeric($userLng)
            && $userLat >= -90 && $userLat <= 90
            && $userLng >= -180 && $userLng <= 180
        ) {
            $lat = (float) $userLat;
            $lng = (float) $userLng;

            $haversine = '(6371 * ACOS(
                COS(RADIANS(?)) * COS(RADIANS(latitude))
                * COS(RADIANS(longitude) - RADIANS(?))
                + SIN(RADIANS(?)) * SIN(RADIANS(latitude))
            ))';

            $query->select('job_listings.*')
                ->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat])
                ->orderBy('distance_km');
        } else {
            $query->latest();
        }

        return $query->get();
    }

    public function show(int $jobListing): View
    {
        $job = JobListing::query()
            ->with(['recruiter', 'syaratDokumen'])
            ->where('status', true)
            ->findOrFail($jobListing);

        return view('Seeker.detail-lowongan', compact('job'));
    }
}