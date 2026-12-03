
@extends('Recruiter.layout')

@section('title', 'Pesan Saya')

@push('styles')
<style>
    .messages-page {
        padding: 10px 0;
    }

    .messages-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 28px;
        gap: 16px;
    }

    .messages-title {
        font-size: 26px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 8px;
    }

    .messages-subtitle {
        color: #6b7280;
        font-size: 14px;
        margin: 0;
    }

    .messages-total {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #fff;
        padding: 15px 20px;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
    }

    .messages-total-icon {
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #e8f2fd;
        color: #4A90E4;
        font-size: 18px;
    }

    .messages-total-number {
        display: block;
        font-size: 21px;
        font-weight: 700;
        color: #1f2937;
    }

    .messages-total-label {
        font-size: 12px;
        color: #6b7280;
    }

    .messages-search {
        position: relative;
        margin-bottom: 20px;
    }

    .messages-search i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
    }

    .messages-search input {
        width: 100%;
        padding: 13px 16px 13px 44px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        outline: none;
        font-size: 14px;
    }

    .messages-search input:focus {
        border-color: #4A90E4;
    }

    .message-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 13px;
        padding: 22px;
        margin-bottom: 16px;
    }

    .message-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 18px;
    }

    .message-applicant {
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .message-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: #e8f2fd;
        color: #4A90E4;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .message-applicant h2 {
        font-size: 16px;
        font-weight: 700;
        color: #1f2937;
        margin: 0 0 5px;
    }

    .message-job {
        color: #6b7280;
        font-size: 13px;
        margin: 0;
    }

    .message-count {
        background: #e8f2fd;
        color: #357ABD;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .message-divider {
        border-top: 1px solid #f0f0f0;
        margin: 16px 0;
    }

    .message-item {
        border-left: 3px solid #4A90E4;
        padding: 3px 0 3px 15px;
        margin-bottom: 17px;
    }

    .message-item:last-child {
        margin-bottom: 0;
    }

    .message-item-title {
        font-size: 14px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 6px;
    }

    .message-item-body {
        font-size: 13px;
        line-height: 1.7;
        color: #4b5563;
        margin-bottom: 8px;
        white-space: pre-line;
    }

    .message-item-time {
        font-size: 11px;
        color: #9ca3af;
    }

    .message-detail-action {
        display: flex;
        justify-content: flex-end;
        margin-top: 18px;
    }

    .message-detail-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        background: #4A90E4;
        color: #fff;
        text-decoration: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        transition: 0.2s;
    }

    .message-detail-link:hover {
        background: #357ABD;
        color: #fff;
    }

    .messages-empty {
        background: #fff;
        border: 1px dashed #d1d5db;
        border-radius: 13px;
        padding: 55px 20px;
        text-align: center;
    }

    .messages-empty i {
        font-size: 38px;
        color: #9ca3af;
        margin-bottom: 15px;
    }

    .messages-empty h2 {
        font-size: 17px;
        font-weight: 700;
        color: #374151;
    }

    .messages-empty p {
        color: #6b7280;
        font-size: 13px;
        margin: 0;
    }

    .messages-pagination {
        margin-top: 22px;
    }

    @media (max-width: 600px) {
        .messages-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .message-card {
            padding: 16px;
        }

        .message-card-header {
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')

<div class="messages-page">

    <div class="messages-header">
        <div>
            <h1 class="messages-title">Pesan Saya</h1>
            <p class="messages-subtitle">
                Lihat riwayat pesan dan pembaruan informasi kepada pelamar.
            </p>
        </div>

        <div class="messages-total">
            <div class="messages-total-icon">
                <i class="fa-solid fa-envelope"></i>
            </div>

            <div>
                <span class="messages-total-number">
                    {{ $applications->total() }}
                </span>
                <span class="messages-total-label">Percakapan</span>
            </div>
        </div>
    </div>

    <div class="messages-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input
            type="search"
            id="message-search"
            placeholder="Cari nama pelamar atau posisi lowongan..."
        >
    </div>

    <div id="messages-list">

        @forelse ($applications as $app)
            @php
                $applicant = $app->applicant;
                $job = $app->jobListing;

                $name = $applicant->name
                    ?? $applicant->nama
                    ?? 'Nama belum tersedia';

                $jobTitle = $job->title
                    ?? $job->judul
                    ?? $job->nama_lowongan
                    ?? 'Posisi tidak tersedia';

                $messages = $app->messages->sortBy('created_at');
            @endphp

            <article
                class="message-card"
                data-search="{{ \Illuminate\Support\Str::lower($name . ' ' . $jobTitle) }}"
            >
                <div class="message-card-header">

                    <div class="message-applicant">
                        <div class="message-avatar">
                            <i class="fa-solid fa-user"></i>
                        </div>

                        <div>
                            <h2>{{ $name }}</h2>
                            <p class="message-job">
                                <i class="fa-solid fa-briefcase me-1"></i>
                                {{ $jobTitle }}
                            </p>
                        </div>
                    </div>

                    <span class="message-count">
                        {{ $messages->count() }} pesan
                    </span>

                </div>

                <div class="message-divider"></div>

                @foreach ($messages as $message)
                    <div class="message-item">

                        <div class="message-item-title">
                            {{ $message->title }}
                        </div>

                        <p class="message-item-body">
                            {{ $message->body }}
                        </p>

                        <span class="message-item-time">
                            <i class="fa-regular fa-clock me-1"></i>
                            {{ $message->created_at->format('d M Y, H:i') }}
                        </span>

                    </div>
                @endforeach

                <div class="message-detail-action">
                    <a href="{{ route('recruiter.pesan.show', $app) }}"
                       class="message-detail-link">
                        <i class="fa-solid fa-envelope-open-text"></i>
                        Lihat Pesan
                    </a>
                </div>

            </article>

        @empty
            <div class="messages-empty">
                <i class="fa-regular fa-envelope-open"></i>

                <h2>Belum Ada Pesan</h2>

                <p>
                    Pesan terkait lamaran pelamar akan muncul di halaman ini.
                </p>
            </div>
        @endforelse

        <div id="messages-search-empty" class="messages-empty" style="display: none;">
            <i class="fa-solid fa-magnifying-glass"></i>
            <h2>Pesan Tidak Ditemukan</h2>
            <p>Coba gunakan kata kunci pencarian yang berbeda.</p>
        </div>

    </div>

    @if ($applications->hasPages())
        <div class="messages-pagination">
            {{ $applications->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('message-search');
        const cards = document.querySelectorAll('.message-card');
        const emptyState = document.getElementById('messages-search-empty');

        searchInput.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();
            let visibleCount = 0;

            cards.forEach(function (card) {
                const searchText = card.dataset.search || '';
                const match = searchText.includes(keyword);

                card.style.display = match ? '' : 'none';

                if (match) {
                    visibleCount++;
                }
            });

            emptyState.style.display =
                visibleCount === 0 && cards.length > 0 ? 'block' : 'none';
        });
    });
</script>
@endpush
