<?php

namespace App\Http\Controllers;

use App\Models\Job;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $userLat = $request->query('lat');
        $userLng = $request->query('lng');
        $search  = trim((string) $request->query('q', ''));

        $query = Job::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('location_name', 'like', "%{$search}%");
            });
        }

        if (is_numeric($userLat) && is_numeric($userLng)) {
            $lat = (float) $userLat;
            $lng = (float) $userLng;

            $haversine = '(6371 * acos(
                cos(radians(?)) * cos(radians(latitude))
                * cos(radians(longitude) - radians(?))
                + sin(radians(?)) * sin(radians(latitude))
            ))';

            $query->select('*')
                  ->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat])
                  ->orderBy('distance_km');
        } else {
            $query->latest();
        }

        $jobs = $query->get();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'jobs' => $jobs->map(function ($job) {
                    return [
                        'id' => $job->id,
                        'title' => $job->title,
                        'company' => $job->company,
                        'location_name' => $job->location_name,
                        'distance_km' => isset($job->distance_km)
                            ? round((float) $job->distance_km, 1)
                            : null,
                    ];
                }),
            ]);
        }

        return view('jobs.index', compact('jobs', 'userLat', 'userLng', 'search'));
    }
}