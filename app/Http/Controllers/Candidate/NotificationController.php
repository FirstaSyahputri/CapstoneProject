<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Application;

class NotificationController extends Controller
{
    // Menampilkan notifikasi kandidat
    public function index()
    {
        $candidate = User::findOrFail(2);

        $notifications = $candidate->notifications()
            ->latest()
            ->paginate(10);

        $unreadCount = $candidate->unreadNotifications()->count();

        return view('Candidate.notifications.index', compact(
            'notifications',
            'unreadCount'
        ));
    }

    // Menandai notifikasi sudah dibaca dan membuka detail lamaran
    public function read(string $notification)
    {
        $candidate = User::findOrFail(2);

        $item = $candidate->notifications()
            ->where('id', $notification)
            ->firstOrFail();

        $item->markAsRead();

        $applicationId = $item->data['application_id'] ?? null;

        if (!$applicationId) {
            return redirect()->route('candidate.notifikasi.index')
                ->with('error', 'Data lamaran tidak ditemukan.');
        }

        return redirect()->route('candidate.lamaran.detail', [
            'application' => $applicationId
        ]);
    }

    // Menampilkan detail lamaran kandidat
    public function showApplication(string $application)
    {
        $candidate = User::findOrFail(2);

        $applicationData = Application::with('jobListing')
            ->where('id', $application)
            ->where('applicant_id', $candidate->id)
            ->firstOrFail();

        return view('Candidate.applications.show', [
            'application' => $applicationData
        ]);
    }

    // Menampilkan daftar pesan kandidat
    public function messages()
    {
        $candidate = User::findOrFail(2);

        $applications = Application::with([
            'jobListing',
            'messages' => function ($query) {
                $query->latest();
            },
        ])
            ->where('applicant_id', $candidate->id)
            ->whereHas('messages')
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->paginate(10);

        return view(
            'Candidate.messages.index',
            compact('applications')
        );
    }


    // Menampilkan detail riwayat pesan kandidat
    public function showMessage(string $application)
    {
        $candidate = User::findOrFail(2);

        $applicationData = Application::with([
            'jobListing',
            'messages' => function ($query) {
                $query->orderBy('created_at', 'asc');
            },
        ])
            ->where('id', $application)
            ->where('applicant_id', $candidate->id)
            ->whereHas('messages')
            ->firstOrFail();

        return view(
            'Candidate.messages.show',
            ['application' => $applicationData]
        );
    }

}
