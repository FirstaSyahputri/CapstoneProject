<?php

namespace App\Observers;

use App\Models\Application;
use App\Notifications\ApplicationStatusChanged;

class ApplicationObserver
{
    /** Kolom jadwal wawancara; perubahan pada kolom ini (saat status Wawancara) juga memberi notifikasi. */
    private const KOLOM_JADWAL = [
        'interview_date',
        'interview_time',
        'interview_start_time',
        'interview_end_time',
        'interview_location',
        'meeting_type',
        'interview_notes',
    ];

    /**
     * Dipanggil setiap kali lamaran diperbarui lewat model (->update(), ->save()).
     * Notifikasi dikirim bila:
     *  1. kolom status berubah, atau
     *  2. status sudah "interview" dan jadwal wawancaranya diisi/diubah.
     * Hanya ke pelamar pemilik lamaran itu.
     *
     * Catatan: Application::where(...)->update([...]) (query massal) TIDAK memicu observer.
     */
    public function updated(Application $application): void
    {
        $statusBerubah = $application->wasChanged('status');

        $jadwalBerubah = ! $statusBerubah
            && strtolower((string) $application->status) === 'interview'
            && $application->wasChanged(self::KOLOM_JADWAL)
            && $application->interview_date !== null;

        if (! $statusBerubah && ! $jadwalBerubah) {
            return;
        }

        $application->applicant?->notify(
            new ApplicationStatusChanged($application, jadwalSaja: $jadwalBerubah)
        );
    }
}
