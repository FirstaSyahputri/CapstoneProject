@extends('Recruiter.layout')

@section('title', 'Dashboard Recruiter')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard-recruiter.css') }}">
@endpush

@section('content')
@php
    // Label dan warna lencana status lamaran (sama dengan halaman Daftar Pelamar).
    $statusMap = [
        'pending'   => ['label' => 'Lamaran Terkirim',     'class' => 'dr-badge--pending'],
        'viewed'    => ['label' => 'Dilihat oleh Pemilik', 'class' => 'dr-badge--viewed'],
        'review'    => ['label' => 'Berkas Direview',      'class' => 'dr-badge--review'],
        'interview' => ['label' => 'Wawancara',            'class' => 'dr-badge--interview'],
        'accepted'  => ['label' => 'Diterima',             'class' => 'dr-badge--accepted'],
        'rejected'  => ['label' => 'Ditolak',              'class' => 'dr-badge--rejected'],
    ];

    $pelamarTerbaru = $pelamarTerbaru ?? collect();
@endphp

<div class="dr-page">
    <main class="dr-card">

        <header class="dr-header">
            <h1 class="dr-title">Dashboard</h1>
        </header>

        <div class="dr-divider"></div>

        {{-- Ringkasan --}}
        <section class="dr-summary" aria-label="Ringkasan">
            <a href="{{ route('recruiter.pelamar.index') }}" class="dr-stat">
                <span class="dr-stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-users"></i>
                </span>
                <span class="dr-stat-text">
                    <span class="dr-stat-label">Daftar Pelamar</span>
                    <span class="dr-stat-number">{{ $jumlahPelamar }}</span>
                </span>
            </a>

            <a href="{{ route('recruiter.lowongan.index') }}" class="dr-stat">
                <span class="dr-stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-briefcase"></i>
                </span>
                <span class="dr-stat-text">
                    <span class="dr-stat-label">Lowongan Kerja Aktif</span>
                    <span class="dr-stat-number">{{ $jumlahLowongan }}</span>
                </span>
            </a>

            <a href="{{ route('recruiter.lowongan.create') }}" class="dr-cta">
                <i class="fa-solid fa-circle-plus" aria-hidden="true"></i>
                Buat Lowongan Baru
            </a>
        </section>

        {{-- Pelamar terbaru --}}
        <section class="dr-section" aria-labelledby="drRecentTitle">
            <div class="dr-section-head">
                <h2 class="dr-section-title" id="drRecentTitle">Pelamar Terbaru</h2>

                @if ($pelamarTerbaru->isNotEmpty())
                    <a href="{{ route('recruiter.pelamar.index') }}" class="dr-link">
                        Lihat semua
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                @endif
            </div>

            <div class="dr-list">
                @forelse ($pelamarTerbaru as $app)
                    @php
                        $applicant = $app->applicant;
                        $name      = $applicant->name ?? 'Nama belum tersedia';
                        $photo     = $applicant->photo_path ?? null;
                        $jobTitle  = $app->jobListing->title ?? 'Posisi tidak tersedia';
                        $status    = $statusMap[$app->status] ?? [
                            'label' => ucfirst((string) $app->status),
                            'class' => 'dr-badge--pending',
                        ];
                    @endphp

                    <a href="{{ route('recruiter.pelamar.show', $app) }}" class="dr-item">
                        <span class="dr-avatar" aria-hidden="true">
                            @if ($photo)
                                <img src="{{ asset('storage/'.$photo) }}" alt="">
                            @else
                                {{ strtoupper(mb_substr($name, 0, 1)) }}
                            @endif
                        </span>

                        <span class="dr-item-info">
                            <span class="dr-item-name">{{ $name }}</span>
                            <span class="dr-item-job">Pelamar {{ $jobTitle }}</span>
                        </span>

                        <span class="dr-badge {{ $status['class'] }}">{{ $status['label'] }}</span>

                        <i class="fa-solid fa-chevron-right dr-item-arrow" aria-hidden="true"></i>
                    </a>
                @empty
                    <p class="dr-empty">
                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                        <span>Belum ada pelamar. Lamaran yang masuk akan tampil di sini.</span>
                    </p>
                @endforelse
            </div>
        </section>

    </main>
</div>
@endsection