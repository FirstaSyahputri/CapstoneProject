<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;

class PelamarController extends Controller
{
    public function index(Request $request)
    {
        $applications = Application::forRecruiter($request->user()->id)
            ->with(['applicant', 'jobListing'])
            ->latest()
            ->paginate(10);

        return view('Recruiter.daftar-pelamar', compact('applications'));
    }

    public function show(Request $request, string $application)
    {
        $applicationId = filter_var(ltrim($application, '0') ?: '0', FILTER_VALIDATE_INT);
        abort_if($applicationId === false, 404);

        $application = Application::forRecruiter($request->user()->id)
            ->with(['applicant.experiences', 'documents', 'jobListing'])
            ->findOrFail($applicationId);

        return view(
            'Recruiter.profil-pelamar',
            compact('application')
        );
    }
}
