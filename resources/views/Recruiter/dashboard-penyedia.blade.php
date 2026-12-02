@extends('Recruiter.layout')

@push('styles')
    <link href="{{ asset('css/dashboard-penyedia.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="dashboard-container">

        <div class="top-section-grid">

            <div class="stats-group">

                <a href="{{ route('recruiter.pelamar') }}" class="stat-card job-stat-card">
                    <div class="stat-info">
                        <span class="stat-label">Daftar Pelamar</span>
                        <span class="stat-number">{{ $jumlahPelamar }}</span>
                    </div>

                    <div class="stat-icon">
                        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                </a>

                <a href="{{ route('recruiter.lowongan.index') }}" class="stat-card job-stat-card">
                    <div class="stat-info">
                        <span class="stat-label">Lowongan Kerja Saya</span>

                        <div class="job-stat-details">
                            <div class="job-stat-item">
                                <span class="job-stat-label active">Aktif</span>
                                <span class="job-stat-number">{{ $jumlahLowongan }}</span>
                            </div>

                            <div class="job-stat-divider"></div>

                            <div class="job-stat-item">
                                <span class="job-stat-label inactive">Nonaktif</span>
                                <span class="job-stat-number">{{ $jumlahLowonganNonaktif }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-icon">
                        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                        </svg>
                    </div>
                </a>

            </div>

            <a href="{{ route('recruiter.lowongan.create') }}" class="btn-primary">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M12 8v8"></path>
                    <path d="M8 12h8"></path>
                </svg>

                <span>Buat Lowongan Baru</span>
            </a>

        </div>

        <section class="review-section">
            <h3>Review Pelamar</h3>

            <div class="applicant-grid">
                @forelse ($daftarPelamar as $app)
                    @php
                        $job = $app->jobListing;
                        $applicant = $app->applicant;

                        $jobIcon = !empty($job?->icon) ? $job->icon : 'fa-solid fa-briefcase';

                        $name = $applicant->name ?? ($applicant->nama ?? 'Nama pelamar belum tersedia');

                        $photo = $applicant->photo ?? ($applicant->foto ?? ($applicant->foto_profil ?? null));
                    @endphp
                    <a href="{{ route('recruiter.pelamar.show', $app) }}" class="applicant-card">
                        <div class="applicant-left">
                            <div class="applicant-img applicant-placeholder">
                                @if ($photo)
                                    <img src="{{ asset('storage/' . $photo) }}" alt="Foto {{ $name }}">
                                @else
                                    <i class="fa-solid fa-user"></i>
                                @endif
                            </div>

                            <div class="applicant-info">
                                <h4>{{ $name }}</h4>

                                <p class="role">
                                    <i class="{{ $jobIcon }}"></i>
                                    {{ $job->title ?? ($job->nama_lowongan ?? 'Lowongan tidak tersedia') }}
                                </p>

                                <p class="requirements">
                                    Status: {{ ucfirst($app->status ?? 'Menunggu') }}
                                </p>
                            </div>
                        </div>

                        <span class="arrow">&rsaquo;</span>
                    </a>
                @empty
                    <p>Belum ada pelamar yang masuk.</p>
                @endforelse
            </div>
        </section>

    </div>
@endsection
