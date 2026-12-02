<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification
{
    public function __construct(public Application $application)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $app = $this->application->loadMissing('jobPosting.owner');

        $jobTitle = $app->jobPosting->title ?? 'Lowongan';
        $company  = $app->jobPosting->owner->name ?? 'Perusahaan';
        $label    = $app->statusLabel();

        $message = "Lamaran {$jobTitle} di {$company} kini berstatus: {$label}";

        if ($app->status === 'interview' && $app->interview_date) {
            $message .= ' ('.$app->interview_date->format('d M Y');
            $message .= $app->interview_time ? ', '.$app->interview_time.')' : ')';
        }

        return [
            'application_id' => $app->id,
            'job_title'      => $jobTitle,
            'company'        => $company,
            'status'         => $app->status,
            'status_label'   => $label,
            'message'        => $message,
            // Tujuan saat notifikasi ditekan: halaman detail lamaran (US-07).
            'url'            => route('lamaran.show', $app->id, false),
        ];
    }
}
