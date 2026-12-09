<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\Application;

class LamaranController extends Controller
{
    public function index()
    {
        // Sementara gunakan ID pelamar pertama karena belum ada login.
        $applicantId = 1;

        $lamaran = Application::with(['jobListing', 'applicant'])
            ->where('applicant_id', $applicantId)
            ->latest()
            ->paginate(10);

        return view('Seeker.lamaran-saya', compact('lamaran'));
    }

    public function show(Application $application)
    {
        $application->load([
            'jobListing',
            'applicant',
            'documents'
        ]);

        return view('Seeker.update-lamaran', compact('application'));
    }
}