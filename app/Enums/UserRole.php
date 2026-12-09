<?php

namespace App\Enums;

enum UserRole: string
{
    case Candidate = 'candidate';
    case Recruiter = 'recruiter';

    public function label(): string
    {
        return match ($this) {
            self::Candidate => 'Pelamar Kerja',
            self::Recruiter => 'Penyedia Kerja',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Candidate => 'seeker.home',
            self::Recruiter => 'recruiter.dashboard',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Candidate => 'Cari lowongan dan pantau status lamaranmu.',
            self::Recruiter => 'Kelola lowongan dan tinjau pelamar yang masuk.',
        };
    }
}
