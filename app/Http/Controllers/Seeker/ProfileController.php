<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    private function getApplicant()
    {
        $application = Application::with('applicant')
            ->whereHas('applicant', function ($query) {
                $query->where('role', 'candidate');
            })
            ->latest()
            ->first();

        return $application?->applicant;
    }

    public function index()
    {
        $applicant = $this->getApplicant();

        return view('Seeker.profil-saya', compact('applicant'));
    }

    public function store(Request $request)
    {
        $applicant = $this->getApplicant();

        if (!$applicant) {
            return back()->withErrors([
                'profile' => 'Data pelamar belum ditemukan.'
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:255',
            'domisili' => 'nullable|string|max:255',
            'pendidikan' => 'nullable|string|max:255',
            'skills' => 'nullable|string',
            'bio' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
        ]);

        unset($validated['photo']);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')
                ->store('applicants', 'public');
        }

        $applicant->update($validated);

        return redirect()
            ->route('seeker.profile.index')
            ->with('success', 'Profil berhasil diperbarui!');
    }
}