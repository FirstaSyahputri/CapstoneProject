<?php

namespace App\Notifications;

use App\Models\Application;
use App\Notifications\Channels\WebPushChannel;
use App\Support\ApplicationStatus;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification
{
    public function __construct(public Application $application, public bool $jadwalSaja = false)
    {
    }

    public function via(object $notifiable): array
    {
       // database = riwayat di halaman Notifikasi; WebPushChannel = popup di perangkat pelamar.
       return ['database', WebPushChannel::class];
    }

    public function toDatabase(object $notifiable): array
    {
        $app = $this->application->loadMissing('jobListing.recruiter');

        $jobTitle = $app->jobListing->title ?? 'Lowongan';
        $company  = $app->jobListing->recruiter->name ?? 'Perusahaan';
        $label    = ApplicationStatus::label($app);

        $key = ApplicationStatus::key($app);

        // Kalimat jadwal: "Jumat, 25 Desember 2026, pukul 08:00 - 09:00 WIB"
        $jadwal = '';
        if ($app->interview_date) {
            $jadwal = $app->interview_date->copy()->locale('id')->translatedFormat('l, d F Y')
                .(ApplicationStatus::timeRange($app) ? ', pukul '.ApplicationStatus::timeRange($app) : '');
        }

        if ($key === 'interview' && $jadwal !== '') {
            // Berlaku untuk perubahan status ke Wawancara maupun perubahan jadwal saja.
            $message = "Kamu diundang wawancara untuk {$jobTitle} di {$company} pada {$jadwal}";
        } elseif ($key === 'accepted') {
            $message = "Selamat! Lamaran {$jobTitle} di {$company} diterima";
        } elseif ($key === 'rejected') {
            $message = "Mohon maaf, lamaran {$jobTitle} di {$company} belum dapat dilanjutkan";
        } else {
            $message = "Status lamaran {$jobTitle} di {$company} kini: {$label}";
        }

        // Salinan isi saat notifikasi dibuat, supaya tiap notifikasi menampilkan datanya sendiri
        // (halaman detail lamaran selalu menampilkan data terbaru).
        $details = [];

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