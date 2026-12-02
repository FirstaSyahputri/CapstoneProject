<?php

namespace App\Models;

use App\Observers\ApplicationObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Atribut ObservedBy mendaftarkan observer otomatis, tanpa mengubah AppServiceProvider.
// Jika model Application sudah dibuat temanmu, JANGAN timpa: cukup tambahkan atribut ini
// dan method statusKey()/statusLabel() ke model mereka.
#[ObservedBy([ApplicationObserver::class])]
class Application extends Model
{
    /** Nilai kolom `status` (default tabel: 'Diproses'). */
    public const STATUSES = ['Diproses', 'Wawancara', 'Diterima', 'Ditolak'];

    protected $table = 'applications';

    protected $fillable = [
        'job_listing_id',
        'applicant_id',
        'status',
        'interview_date',
        'interview_start_time',
        'interview_end_time',
        'interview_location',
        'meeting_type',
        'interview_notes',
        'rejection_note',
    ];

    protected function casts(): array
    {
        return [
            'interview_date' => 'date',
        ];
    }

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    /** Pelamar (pencari kerja) pemilik lamaran ini. */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    /** Kunci status ternormalisasi: pending | interview | accepted | rejected. */
    public function statusKey(): string
    {
        $s = strtolower((string) $this->status);

        return match (true) {
            str_contains($s, 'wawancara'), str_contains($s, 'interview') => 'interview',
            str_contains($s, 'terima'), str_contains($s, 'accept')       => 'accepted',
            str_contains($s, 'tolak'), str_contains($s, 'reject')        => 'rejected',
            default                                                      => 'pending',
        };
    }

    public function statusLabel(): string
    {
        return (string) $this->status;
    }

    /** "09:00 - 10:00" dari kolom interview_start_time / interview_end_time. */
    public function interviewTimeRange(): ?string
    {
        if (! $this->interview_start_time) {
            return null;
        }
        $start = substr($this->interview_start_time, 0, 5);
        $end   = $this->interview_end_time ? substr($this->interview_end_time, 0, 5) : null;

        return $end ? "{$start} - {$end}" : $start;
    }
}
