<?php
namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewApplicationNotification extends Notification
{
    use Queueable;

    protected Application $application;

    public function __construct(Application $application)
    {
        $this->application = $application;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->application->loadMissing([
            'applicant',
            'jobListing'
        ]);

        return [
            'title' => 'Lamaran Baru',
            'message' => ($this->application->applicant?->name
                ?? 'Kandidat') . ' melamar posisi ' .
                ($this->application->jobListing?->title
                ?? 'Lowongan'),

            'applicant_name' =>
                $this->application->applicant?->name,

            'job_title' =>
                $this->application->jobListing?->title,

            'application_id' =>
                $this->application->id,

            'job_listing_id' =>
                $this->application->job_listing_id,

            'url' => route('recruiter.pelamar.index'),
        ];
    }
}
