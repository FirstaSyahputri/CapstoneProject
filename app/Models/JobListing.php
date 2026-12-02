<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk tabel milik kelompok: job_listings.
 * Jika temanmu sudah membuat model ini, JANGAN timpa; pakai milik mereka
 * (cukup pastikan ada relasi recruiter() dan kolom title).
 */
class JobListing extends Model
{
    protected $table = 'job_listings';

    protected $fillable = ['recruiter_id', 'title', 'description', 'address', 'quota', 'salary', 'status', 'icon'];

    /** Pemilik usaha / recruiter yang memasang lowongan. */
    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recruiter_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'job_listing_id');
    }
}
