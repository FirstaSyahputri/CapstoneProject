<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;

/**
 * Halaman detail lamaran untuk pencari kerja (tujuan klik notifikasi).
 * Versi minimal; pemilik US-07 boleh mengganti isi view-nya,
 * asalkan route bernama 'lamaran.show' tetap ada.
 */
class LamaranController extends Controller
{
    public function show(Request $request, Application $application)
    {
        // Hanya pelamar yang bersangkutan yang boleh melihat lamarannya.
        abort_unless((int) $application->applicant_id === (int) $request->user()->id, 404);

        $application->load('jobListing.recruiter');

        // Jika dibuka dari sebuah notifikasi, tampilkan rincian yang tersimpan di notifikasi itu.
        $snapshot = null;
        $notifStatus = null;
        $notifLabel = null;
        if ($request->filled('n')) {
            $notif = $request->user()->notifications()->find($request->query('n'));
            if ($notif && (int) ($notif->data['application_id'] ?? 0) === (int) $application->id) {
                $notifStatus = $notif->data['status'] ?? null;
                $notifLabel = $notif->data['status_label'] ?? null;
                $snapshot = ! empty($notif->data['details']) ? $notif->data['details'] : null;
            }
        }

        return view('Seeker.detail-lamaran', compact('application', 'snapshot', 'notifStatus', 'notifLabel'));
    }
}
