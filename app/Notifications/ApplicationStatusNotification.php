<?php
namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ApplicationStatusNotification extends Notification
{
    use Queueable;

    protected Application $application;

    protected string $previousStatus;

    public function __construct(
        Application $application,
        string $previousStatus
    ) {
        $this->application = $application;
        $this->previousStatus = $previousStatus;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->application->loadMissing('jobListing');

        $statusLabels = [
            'pending' => 'Menunggu',
            'viewed' => 'Telah Dilihat',
            'review' => 'Sedang Ditinjau',
            'interview' => 'Wawancara',
        ];

        $status = $this->application->status;

        $jobTitle = $this->application->jobListing?->title
            ?? 'Lowongan Pekerjaan';

        $statusLabel = $statusLabels[$status] ?? $status;

        $message = "Status lamaran kamu untuk posisi {$jobTitle} "
            . "telah diperbarui menjadi {$statusLabel}.";

        return [
            'application_id' => $this->application->id,
            'job_listing_id' => $this->application->job_listing_id,
            'job_title' => $jobTitle,
            'previous_status' => $this->previousStatus,
            'status' => $status,
            'status_label' => $statusLabel,
            'title' => 'Status Lamaran Diperbarui',
            'message' => $message,
            'interview_date' => $this->application->interview_date?->format('Y-m-d'),
            'interview_start_time' => $this->application->interview_start_time,
            'interview_end_time' => $this->application->interview_end_time,
            'interview_location' => $this->application->interview_location,
            'meeting_type' => $this->application->meeting_type,
        ];
    }
}
