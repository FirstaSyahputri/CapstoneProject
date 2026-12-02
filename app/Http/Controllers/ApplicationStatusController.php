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
            (int) $application->jobListing->recruiter_id === (int) $request->user()->id,
            404
        );

        $data = $request->validate([
            'status'             => ['required', Rule::in(Application::STATUSES)],
            'interview_date'     => ['nullable', 'date'],
            'interview_start_time' => ['nullable', 'date_format:H:i'],
            'interview_end_time'   => ['nullable', 'date_format:H:i'],
            'interview_location' => ['nullable', 'string', 'max:255'],
            'meeting_type'       => ['nullable', 'string', 'max:255'],
            'interview_notes'    => ['nullable', 'string', 'max:1000'],
            'rejection_note'     => ['nullable', 'string', 'max:1000'],
        ]);

        $application->update($data);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $application->status]);
        }

        return back()->with('success', 'Status lamaran diperbarui.');
    }
}
