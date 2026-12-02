<?php

namespace App\Observers;

use App\Models\Application;
use App\Notifications\ApplicationStatusChanged;

class ApplicationObserver
{
    /**
     * Dipanggil setiap kali lamaran diperbarui lewat model (->update(), ->save()).
     * Notifikasi hanya dikirim bila kolom status benar-benar berubah,
     * dan hanya ke pelamar pemilik lamaran itu.
     *
     * Catatan: Application::where(...)->update([...]) (query massal) TIDAK memicu observer.
     */
    public function updated(Application $application): void
    {
        if (! $application->wasChanged('status')) {
            return;
        }

        $application->applicant?->notify(new ApplicationStatusChanged($application));
    }
}
