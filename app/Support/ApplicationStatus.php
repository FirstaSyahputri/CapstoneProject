<?php

namespace App\Support;

use App\Models\Application;

/**
 * Pembantu tampilan status lamaran untuk fitur notifikasi (US-13).
 * Sengaja dipisah dari model Application milik teman agar model itu tidak perlu diubah.
 *
 * Kunci status baku: pending | viewed | review | interview | accepted | rejected
 * Nilai di kolom `status` boleh bahasa Inggris (pending, interview, ...) maupun
 * Indonesia (Diproses, Wawancara, Diterima, Ditolak).
 */
class ApplicationStatus
{
    private const LABELS = [
        'pending'   => 'Lamaran Terkirim',
        'viewed'    => 'Dilihat oleh Pemilik',
        'review'    => 'Berkas Direview',
        'interview' => 'Wawancara',
        'accepted'  => 'Diterima',
        'rejected'  => 'Ditolak',
    ];

    public static function key(Application $application): string
    {
        $s = strtolower(trim((string) $application->status));

        return match (true) {
            str_contains($s, 'wawancara'), str_contains($s, 'interview') => 'interview',
            str_contains($s, 'terima'), str_contains($s, 'accept')       => 'accepted',
            str_contains($s, 'tolak'), str_contains($s, 'reject')        => 'rejected',
            str_contains($s, 'lihat'), str_contains($s, 'view')          => 'viewed',
            str_contains($s, 'tinjau'), str_contains($s, 'review')       => 'review',
            default                                                      => 'pending',
        };
    }

    public static function label(Application $application): string
    {
        return self::LABELS[self::key($application)];
    }

    /**
     * Jam wawancara: "09:00 - 10:00 WIB" bila ada jam mulai & selesai,
     * jika tidak, jatuh ke interview_time ("09:00 WIB").
     */
    public static function timeRange(Application $application): ?string
    {
        $start = $application->interview_start_time ?? null;
        $end   = $application->interview_end_time ?? null;

        if ($start) {
            return substr((string) $start, 0, 5)
                .($end ? ' - '.substr((string) $end, 0, 5) : '').' WIB';
        }

        if ($application->interview_time) {
            return substr((string) $application->interview_time, 0, 5).' WIB';
        }

        return null;
    }
}
