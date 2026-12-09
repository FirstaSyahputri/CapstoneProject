<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationMessage;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PesanController extends Controller
{
    public function index()
    {
        $applications = Application::with([
            'applicant',
            'jobListing',
            'messages' => function ($query) {
                $query->latest();
            },
        ])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('created_at')
            ->paginate(12);

        return view(
            'Recruiter.pesan-saya',
            compact('applications')
        );
    }

    public function show(Application $application)
    {
        $application->load([
            'applicant',
            'jobListing',
            'messages' => function ($query) {
                $query->orderBy('created_at', 'asc');
            },
        ]);

        return view(
            'Recruiter.detail-pesan',
            compact('application')
        );
    }

    public function sendInterviewInvitation(
        Request $request,
        Application $application
    ) {
        $validated = $request->validate([
            'interview_date' => [
                'required',
                'date',
                'after_or_equal:today'
            ],
            'interview_time' => [
                'required',
                'date_format:H:i'
            ],
            'interview_location' => [
                'required',
                'string',
                'max:255'
            ],
            'interview_note' => [
                'nullable',
                'string',
                'max:2000'
            ],
        ], [
            'interview_date.required' => 'Tanggal wawancara wajib diisi.',
            'interview_date.after_or_equal' => 'Tanggal wawancara tidak boleh sebelum hari ini.',
            'interview_time.required' => 'Waktu wawancara wajib diisi.',
            'interview_location.required' => 'Lokasi atau media wawancara wajib diisi.',
        ]);

        $date = Carbon::parse($validated['interview_date'])
            ->locale('id')
            ->translatedFormat('d F Y');

        $time = Carbon::createFromFormat(
            'H:i',
            $validated['interview_time']
        )->format('H:i');

        $body = "Selamat! Kamu diundang untuk mengikuti wawancara.\n\n";
        $body .= "Tanggal: {$date}\n";
        $body .= "Waktu: {$time} WIB\n";
        $body .= "Lokasi/Media: {$validated['interview_location']}\n";

        if (!empty($validated['interview_note'])) {
            $body .= "\nCatatan: {$validated['interview_note']}";
        }

        $application->messages()->create([
            'sender_type' => 'recruiter',
            'message_type' => 'interview_invitation',
            'title' => 'Undangan Wawancara',
            'body' => $body,
            'metadata' => [
                'interview_date' => $validated['interview_date'],
                'interview_time' => $validated['interview_time'],
                'interview_location' => $validated['interview_location'],
                'interview_note' => $validated['interview_note'] ?? null,
            ],
        ]);

        return redirect()
            ->route('recruiter.pesan.show', $application->id)
            ->with(
                'success',
                'Undangan wawancara berhasil dikirim kepada kandidat.'
            );
    }

    public function destroyMessage(
        Application $application,
        ApplicationMessage $message
    ) {
        if ((int) $message->application_id !== (int) $application->id) {
            abort(404);
        }

        $message->delete();

        return redirect()
            ->route('recruiter.pesan.show', $application->id)
            ->with('success', 'Pesan berhasil dihapus.');
    }
}
