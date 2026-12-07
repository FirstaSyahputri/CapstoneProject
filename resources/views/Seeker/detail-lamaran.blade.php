@extends('Seeker.layout')

@section('title', 'Detail Lamaran | JobsKuy')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/notifikasi-seeker.css') }}">
@endpush

@section('content')
@php
    use App\Support\ApplicationStatus as S;
    $key = $notifStatus ?? S::key($application);
    $jam = S::timeRange($application);
@endphp

<div class="nt-page">

    <div class="nt-head">
        <div class="nt-head-left">
            <a href="{{ route('notifikasi.index') }}" class="nt-back" aria-label="Kembali ke notifikasi">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <h1>Detail Lamaran</h1>
        </div>
    </div>

    <div class="nt-card">
        <p class="nt-eyebrow">Lamaran Saya</p>
        <h2 class="nt-title" style="display:block;">{{ $application->jobListing->title }}</h2>
        <p class="nt-sub">{{ $application->jobListing->recruiter->name }}</p>

        <div style="margin-top:14px;">
            <span class="nt-badge nt-badge--{{ $key }}">{{ $notifStatus ? ($notifLabel ?? ucfirst($notifStatus)) : S::label($application) }}</span>
        </div>
    </div>

    @if ($key === 'interview')
        @php
            $d = $snapshot ?? [
                'Tanggal & Waktu' => ($application->interview_date?->copy()->locale('id')->translatedFormat('d F Y') ?? '-').($jam ? ' ('.$jam.')' : ''),
                'Tempat / Link'   => ($application->interview_location ?? '-').($application->meeting_type ? ' ('.ucfirst($application->meeting_type).')' : ''),
                'Catatan'         => $application->interview_notes ?: '-',
            ];
        @endphp
        <div class="nt-card">
            <h2><i class="fa-regular fa-calendar-check"></i> {{ $snapshot ? 'Jadwal Wawancara (sesuai notifikasi)' : 'Jadwal Wawancara Terbaru' }}</h2>

            <div class="nt-field">
                <small>Tanggal &amp; Waktu</small>
                <strong>{{ $d['Tanggal & Waktu'] ?? '-' }}</strong>
            </div>

            <div class="nt-field">
                <small>Tempat / Link</small>
                <strong>{{ $d['Tempat / Link'] ?? '-' }}</strong>
            </div>

            <div class="nt-field">
                <small>Catatan dari Recruiter</small>
                <em>{{ $d['Catatan'] ?? '-' }}</em>
            </div>
        </div>
    @elseif ($key === 'rejected')
        <div class="nt-card nt-card--red">
            <h2><i class="fa-regular fa-envelope" style="color:#dc2626;"></i> Pesan dari Pemilik Usaha</h2>
            <p class="nt-text" style="white-space:pre-line;">{{ ($snapshot['Pesan'] ?? null) ?: $application->rejection_note ?: 'Terima kasih atas antusiasme dan partisipasi Anda. Tetap semangat!' }}</p>
        </div>
    @elseif ($key === 'accepted')
        <div class="nt-card nt-card--green">
            <p class="nt-text">Selamat, lamaran Anda diterima. Pemilik usaha akan menghubungi Anda.</p>
        </div>
    @endif

</div>
@endsection
