<?php

namespace App\Models;

use App\Observers\ApplicationObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Atribut ObservedBy mendaftarkan observer otomatis, tanpa mengubah AppServiceProvider.
#[ObservedBy([ApplicationObserver::class])]
class Application extends Model
{
    public const STATUS_LABELS = [
        'pending'   => 'Perlu Dievaluasi',
        'interview' => 'Wawancara',
        'accepted'  => 'Diterima',
        'rejected'  => 'Ditolak',
    ];

    protected $fillable = [
        'job_listing_id', 'applicant_id', 'status',
        'interview_date', 'interview_time',
        'interview_start_time', 'interview_end_time',
        'interview_location', 'meeting_type',
        'interview_notes', 'rejection_note',
    ];

    protected function casts(): array
    {
        return [
            'interview_date' => 'date',
        ];
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_listing_id');
    }

    /** Pelamar (pencari kerja) pemilik lamaran ini. */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
