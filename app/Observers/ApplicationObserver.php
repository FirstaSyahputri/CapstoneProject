<?php

namespace App\Observers;

use App\Models\Application;
use App\Notifications\ApplicationStatusChanged;

class ApplicationObserver
{
    public function updated(Application $application): void
    {
        if (!$application->wasChanged('status')) {
            return;
        }

        $application->loadMissing('applicant');

        $application->applicant?->notify(
            new ApplicationStatusChanged($application)
        );
    }
}