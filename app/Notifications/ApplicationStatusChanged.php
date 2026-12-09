<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public Application $application)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $app = $this->application->loadMissing([
            'jobListing.recruiter',
        ]);

        $label = match ($app->status) {
            'pending', 'Diproses' => 'Sedang Diproses',
            'viewed' => 'Lamaran Dilihat',
            'review' => 'Berkas Direview',
            'interview' => 'Wawancara',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
            default => ucfirst($app->status),
        };

        $jobTitle = $app->jobListing->title ?? 'Lowongan';
        $company = $app->jobListing->recruiter->name ?? 'Penyedia Lowongan';

        $message = "Lamaran {$jobTitle} di {$company} berubah menjadi: {$label}.";

        if ($app->status === 'interview' && $app->interview_date) {
            $message .= ' Jadwal: ' . $app->interview_date->format('d-m-Y');

            if ($app->interview_start_time) {
                $message .= ' pukul ' . $app->interview_start_time;
            }
        }

        return [
            'application_id' => $app->id,
            'job_title' => $jobTitle,
            'company' => $company,
            'status' => $app->status,
            'status_label' => $label,
            'message' => $message,
            'url' => route('seeker.home'),
        ];
    }
}