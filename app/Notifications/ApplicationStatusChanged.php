<?php

namespace App\Notifications;

use App\Models\Application;
use App\Support\ApplicationStatus;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification
{
    public function __construct(public Application $application, public bool $jadwalSaja = false)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $app = $this->application->loadMissing('jobListing.recruiter');

        $jobTitle = $app->jobListing->title ?? 'Lowongan';
        $company  = $app->jobListing->recruiter->name ?? 'Perusahaan';
        $label    = ApplicationStatus::label($app);

        if ($this->jadwalSaja) {
            // Status tetap Wawancara, hanya jadwalnya yang diisi/diubah.
            $message = "Jadwal wawancara lamaran {$jobTitle} di {$company}: "
                .$app->interview_date->copy()->locale('id')->translatedFormat('d F Y')
                .(ApplicationStatus::timeRange($app) ? ', '.ApplicationStatus::timeRange($app) : '');
        } else {
            $message = "Lamaran {$jobTitle} di {$company} kini berstatus: {$label}";

            if (ApplicationStatus::key($app) === 'interview' && $app->interview_date) {
                $message .= ' ('.$app->interview_date->copy()->locale('id')->translatedFormat('d F Y');
                $message .= ApplicationStatus::timeRange($app) ? ', '.ApplicationStatus::timeRange($app).')' : ')';
            }
        }

        // Salinan isi saat notifikasi dibuat, supaya tiap notifikasi menampilkan datanya sendiri
        // (halaman detail lamaran selalu menampilkan data terbaru).
        $details = [];
        $key = ApplicationStatus::key($app);

        if ($key === 'interview' && $app->interview_date) {
            $details = array_filter([
                'Tanggal & Waktu' => $app->interview_date->copy()->locale('id')->translatedFormat('d F Y')
                    .(ApplicationStatus::timeRange($app) ? ' ('.ApplicationStatus::timeRange($app).')' : ''),
                'Tempat / Link'   => trim(($app->interview_location ?? '')
                    .($app->meeting_type ? ' ('.ucfirst($app->meeting_type).')' : '')),
                'Catatan'         => $app->interview_notes,
            ], fn ($v) => filled($v));
        } elseif ($key === 'rejected' && filled($app->rejection_note)) {
            $details = ['Pesan' => $app->rejection_note];
        }

        return [
            'application_id' => $app->id,
            'details'        => $details,
            'job_title'      => $jobTitle,
            'company'        => $company,
            'status'         => ApplicationStatus::key($app),
            'status_label'   => $label,
            'message'        => $message,
            // Tujuan saat notifikasi ditekan: halaman detail lamaran (US-07).
            'url'            => route('lamaran.show', $app->id, false),
        ];
    }
}
