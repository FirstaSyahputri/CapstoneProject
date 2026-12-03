<?php

namespace App\Http\Controllers;

use App\Models\Lowongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $userLat = $request->query('lat');
        $userLng = $request->query('lng');
        $search  = trim((string) $request->query('q', ''));

        $query = Lowongan::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pekerjaan', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%")
                  ->orWhere('deskripsi_pekerjaan', 'like', "%{$search}%");
            });
        }

        $hasCoordinates = Schema::hasColumns('lowongans', ['latitude', 'longitude']);

        if ($hasCoordinates && is_numeric($userLat) && is_numeric($userLng)) {
            $lat = (float) $userLat;
            $lng = (float) $userLng;

            $cosPart = '(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))';
            $haversine = "(6371 * acos(GREATEST(-1.0, LEAST(1.0, {$cosPart}))))";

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
                    $detailUrl = Route::has('jobs.show')
                        ? route('jobs.show', $job->id)
                        : url('/jobs/' . $job->id);

                    $gaji = $job->rentang_gaji ?? $job->gaji ?? null;

                    return [
                        'id' => $job->id,
                        'nama_pekerjaan' => $job->nama_pekerjaan,
                        'title' => $job->nama_pekerjaan,
                        'alamat' => $job->alamat ?? 'Lokasi belum diisi',
                        'company' => $job->alamat ?? 'Lokasi belum diisi',
                        'location_name' => $job->alamat,
                        'rentang_gaji' => $gaji,
                        'gaji' => $gaji,
                        'salary' => $gaji,
                        'detail_url' => $detailUrl,
                        'distance_km' => isset($job->distance_km) && !is_null($job->distance_km)
                            ? round((float) $job->distance_km, 1)
                            : null,
                    ];
                })->values(),
            ]);
        }

        return view('jobs.index', compact('jobs', 'userLat', 'userLng', 'search'));
    }

    public function show($id)
    {
        $job = Lowongan::findOrFail($id);

        if (view()->exists('jobs.show')) {
            return view('jobs.show', compact('job'));
        }

        if (view()->exists('detail-lowongan')) {
            return view('detail-lowongan', compact('job'));
        }

        abort(404, 'View detail lowongan belum ditemukan.');
    }
}