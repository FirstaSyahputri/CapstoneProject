<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Titik sambung US-12: pemilik usaha mengubah status lamaran.
 * Form/tombol di halaman recruiter cukup mengirim PATCH ke route
 * 'pemilik.lamaran.status'. Karena memakai $application->update(),
 * observer otomatis mengirim notifikasi ke pelamar.
 */
class ApplicationStatusController extends Controller
{
    public function update(Request $request, Application $application)
    {
        // Hanya pemilik lowongan terkait yang boleh mengubah status.
        abort_unless(
            (int) $application->jobPosting->recruiter_id === (int) $request->user()->id,
            404
        );

        $data = $request->validate([
            'status'             => ['required', Rule::in(array_keys(Application::STATUS_LABELS))],
            'interview_date'     => ['nullable', 'date'],
            'interview_time'     => ['nullable', 'string', 'max:20'],
            'interview_location' => ['nullable', 'string', 'max:255'],
            'interview_notes'    => ['nullable', 'string', 'max:1000'],
        ]);

        $application->update($data);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $application->status]);
        }

        return back()->with('success', 'Status lamaran diperbarui.');
    }
}
