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
}
