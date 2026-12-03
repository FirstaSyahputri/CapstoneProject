
@extends('Candidate.layout')

@section('title', 'Detail Pesan')

@section('content')
<style>
    .message-page {
        padding: 24px;
    }

    .message-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        gap: 15px;
    }

    .message-header h2 {
        font-size: 24px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 6px;
    }

    .message-header p {
        color: #6b7280;
        margin: 0;
    }

    .back-button {
        display: inline-block;
        padding: 10px 18px;
        background: #4A90E4;
        color: white;
        border-radius: 8px;
        text-decoration: none;
    }

    .back-button:hover {
        background: #357ABD;
        color: white;
    }

    .job-card {
        background: #e8f2fd;
        border: 1px solid #d5e6fa;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
    }

    .job-card h3 {
        font-size: 19px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 8px;
    }

    .job-card p {
        color: #64748b;
        margin: 0;
    }

    .message-card {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 16px;
    }

    .message-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }

    .sender {
        color: #357ABD;
        background: #e8f2fd;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .message-date {
        color: #9ca3af;
        font-size: 13px;
    }

    .message-card h4 {
        color: #1f2937;
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .message-body {
        color: #4b5563;
        line-height: 1.7;
        white-space: pre-line;
    }

    .empty-message {
        text-align: center;
        color: #6b7280;
        padding: 35px;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
    }

    @media (max-width: 600px) {
        .message-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .message-top {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>

<div class="message-page">

    <div class="message-header">
        <div>
            <h2>Detail Pesan</h2>
            <p>Riwayat komunikasi terkait lamaran pekerjaan kamu.</p>
        </div>

        <a href="{{ route('candidate.pesan.index') }}"
           class="back-button">
            Kembali
        </a>
    </div>

    @php
        $job = $application->jobListing;
        $jobTitle = $job->title
            ?? $job->judul
            ?? $job->nama_lowongan
            ?? 'Lowongan Pekerjaan';
    @endphp

    <div class="job-card">
        <h3>{{ $jobTitle }}</h3>
        <p>Riwayat pesan untuk lamaran #{{ $application->id }}</p>
    </div>

    <h3 style="font-size: 19px; font-weight: 700; margin-bottom: 16px;">
        Riwayat Pesan
    </h3>

    @forelse ($application->messages as $message)
        <div class="message-card">

            <div class="message-top">
                <span class="sender">
                    {{ ucfirst($message->sender_type ?? 'Sistem') }}
                </span>

                <span class="message-date">
                    {{ $message->created_at?->format('d M Y, H:i') }}
                </span>
            </div>

            <h4>{{ $message->title }}</h4>

            <div class="message-body">
                {{ $message->body }}
            </div>

        </div>
    @empty
        <div class="empty-message">
            Belum ada pesan untuk lamaran ini.
        </div>
    @endforelse

</div>
@endsection
