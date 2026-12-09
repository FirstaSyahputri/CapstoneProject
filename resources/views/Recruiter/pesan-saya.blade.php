
@extends('Recruiter.layout')

@section('title', 'Pesan Saya')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pesan-saya.css') }}?v={{ time() }}">
@endpush

@section('content')

<div class="messages-page">

    <div class="messages-header">
        <div>
            <h1 class="messages-title">Pesan Saya</h1>
            <p class="messages-subtitle">
                Pilih pelamar untuk melihat riwayat pesan dan informasi terkait lamarannya.
            </p>
        </div>
    </div>

    <div class="inbox-container">

        <div class="inbox-toolbar">

            <div class="inbox-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="search"
                    id="message-search"
                    placeholder="Cari nama kandidat atau posisi..."
                >
            </div>

            <span class="inbox-count">
                {{ $applications->total() }} pelamar
            </span>

        </div>

        <div class="inbox-list" id="messages-list">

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
                        ?? $job->namaPekerjaan
                        ?? 'Posisi tidak tersedia';

                    $applicationDate = $app->created_at
                        ? $app->created_at->format('d M Y')
                        : '-';
                @endphp

                <div
                    class="message-row"
                    data-search="{{ \Illuminate\Support\Str::lower($name . ' ' . $jobTitle) }}"
                >

                    <div class="message-avatar">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div class="message-information">

                        <div class="message-top">
                            <h2 class="message-sender">
                                {{ $name }}
                            </h2>

                            <span class="message-date">
                                {{ $applicationDate }}
                            </span>
                        </div>

                        <div class="message-job">
                            <i class="fa-solid fa-briefcase me-1"></i>
                            {{ $jobTitle }}
                        </div>

                    </div>

                    <a
                        href="{{ route('recruiter.pesan.show', $app->id) }}"
                        class="message-action"
                    >
                        Lihat Pesan
                    </a>

                </div>

            @empty

                <div class="messages-empty">
                    <i class="fa-regular fa-envelope-open"></i>

                    <h3>Belum Ada Pelamar</h3>

                    <p>
                        Data pelamar yang masuk akan muncul di halaman ini.
                    </p>
                </div>

            @endforelse

            <div
                id="messages-search-empty"
                class="messages-empty"
                style="display: none;"
            >
                <i class="fa-solid fa-magnifying-glass"></i>

                <h3>Pelamar Tidak Ditemukan</h3>

                <p>
                    Coba gunakan kata kunci pencarian yang berbeda.
                </p>
            </div>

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
        const rows = document.querySelectorAll('.message-row');
        const emptyState = document.getElementById('messages-search-empty');

        if (!searchInput) {
            return;
        }

        searchInput.addEventListener('input', function () {

            const keyword = this.value.toLowerCase().trim();
            let visibleCount = 0;

            rows.forEach(function (row) {

                const searchText = row.dataset.search || '';
                const match = searchText.includes(keyword);

                row.style.display = match ? 'flex' : 'none';

                if (match) {
                    visibleCount++;
                }

            });

            emptyState.style.display =
                visibleCount === 0 && rows.length > 0 ? 'block' : 'none';

        });

    });
</script>
@endpush
