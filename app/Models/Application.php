<?php
namespace App\Models;

use App\Notifications\NewApplicationNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    protected $fillable = [
        'job_listing_id',
        'applicant_id',
        'status',
        'interview_date',
        'interview_time',
        'interview_start_time',
        'interview_end_time',
        'interview_location',
        'meeting_type',
        'interview_notes',
        'rejection_note',
        'viewed_at',
        'reviewed_at',
        'accepted_at',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'interview_date' => 'date',
            'viewed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Application $application) {

            $application->loadMissing('jobListing.recruiter');

            $recruiter = $application->jobListing?->recruiter;

            if ($recruiter) {
                $recruiter->notify(
                    new NewApplicationNotification($application)
                );
            }
        });
    }

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ApplicationMessage::class);
    }
}
