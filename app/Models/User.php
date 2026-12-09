<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\VerifyEmailCode;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

#[Fillable(['name', 'email', 'password', 'phone', 'address', 'company_name'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, MustVerifyEmailTrait, Notifiable;

    private const VERIFICATION_CODE_MINUTES = 10;

    private const VERIFICATION_MAX_ATTEMPTS = 5;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verification_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Terbitkan kode OTP baru dan kembalikan kode mentahnya.
     * Hanya hash yang disimpan di database.
     */
    public function issueEmailVerificationCode(): string
    {
        $code = (string) random_int(100000, 999999);

        $this->forceFill([
            'email_verification_code' => Hash::make($code),
            'email_verification_expires_at' => now()->addMinutes(self::VERIFICATION_CODE_MINUTES),
            'email_verification_attempts' => 0,
        ])->save();

        // Hanya untuk demo lokal: kode mentah disimpan sementara agar bisa
        // ditampilkan di halaman verifikasi. Tidak pernah aktif di produksi.
        if (app()->environment('local')) {
            Cache::put(
                'email-verification-preview:'.$this->getKey(),
                $code,
                now()->addMinutes(self::VERIFICATION_CODE_MINUTES),
            );
        }

        return $code;
    }

    public function verifyEmailCode(string $code): bool
    {
        if ($this->hasVerifiedEmail()) {
            return true;
        }

        if (
            ! $this->email_verification_code
            || ! $this->email_verification_expires_at
            || $this->email_verification_expires_at->isPast()
            || $this->email_verification_attempts >= self::VERIFICATION_MAX_ATTEMPTS
        ) {
            return false;
        }

        if (! Hash::check($code, $this->email_verification_code)) {
            $this->increment('email_verification_attempts');

            return false;
        }

        $this->forceFill([
            'email_verified_at' => now(),
            'email_verification_code' => null,
            'email_verification_expires_at' => null,
            'email_verification_attempts' => 0,
        ])->save();

        return true;
    }

    public function hasActiveVerificationCode(): bool
    {
        return $this->email_verification_code !== null
            && $this->email_verification_expires_at !== null
            && $this->email_verification_expires_at->isFuture();
    }

    /**
     * Laravel memanggil ini lewat event Registered.
     */
    public function sendEmailVerificationNotification(): void
    {
        $code = $this->issueEmailVerificationCode();

        $this->notify(new VerifyEmailCode($code, self::VERIFICATION_CODE_MINUTES));
    }

    /**
     * Lowongan yang dibuat oleh recruiter.
     */
    public function jobListings()
    {
        return $this->hasMany(JobListing::class, 'recruiter_id');
    }

    /**
     * Lamaran yang dikirim oleh kandidat.
     */
    public function applications()
    {
        return $this->hasMany(Application::class, 'applicant_id');
    }

    /**
     * Riwayat pengalaman kerja kandidat.
     */
    public function experiences()
    {
        return $this->hasMany(CandidateExperience::class, 'user_id');
    }
}
