@extends('Recruiter.layout')

@section('title', 'Lowongan Kerja Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/lowongan-saya.css') }}">
@endpush

@section('content')
    <div class="lowongan-saya-page">

        <main class="dashboard-container">
            <header class="header-section">
                <h1 class="page-title">Lowongan Kerja Saya</h1>
            </header>

            <div class="divider"></div>


            <section class="content-section" aria-labelledby="activeJobsTitle">

                {{-- Pesan sukses --}}
                @if (session('success'))
                    <div class="success-message" role="status">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                {{-- Pesan validasi --}}
                @if ($errors->any())
                    <div class="validation-summary" role="alert">
                        <strong>Terjadi kesalahan:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Ringkasan jumlah lowongan --}}
                <div class="job-summary">
                    <div class="summary-card">
                        <span>Total Lowongan</span>
                        <strong>{{ $lowongansAktif->total() + $lowongansNonaktif->total() }}</strong>
                    </div>

                    <div class="summary-card active-summary">
                        <span>Lowongan Aktif</span>
                        <strong>{{ $lowongansAktif->total() }}</strong>
                    </div>

                    <div class="summary-card inactive-summary">
                        <span>Lowongan Nonaktif</span>
                        <strong>{{ $lowongansNonaktif->total() }}</strong>
                    </div>
                </div>

                {{-- Pencarian --}}
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass search-icon" aria-hidden="true"></i>

                    <input type="search" id="searchJob" placeholder="Cari pekerjaan..." class="search-input"
                        aria-label="Cari pekerjaan" autocomplete="off">
                </div>

                <div class="job-list" id="jobList">

                    {{-- BAGIAN LOWONGAN AKTIF --}}
                    <div class="job-group">
                        <div class="job-group-header">
                            <h2 class="section-title" id="activeJobsTitle">
                                Lowongan Kerja Aktif
                            </h2>
                            <span class="job-count active-count">
                                {{ $lowongansAktif->total() }} Lowongan
                            </span>
                        </div>

                        @forelse ($lowongansAktif as $job)
                            <article class="job-card">
                                <div class="job-card-left">
                                    <div class="job-icon-box" aria-hidden="true">
                                        <i class="{{ $job->icon ?: 'fa-solid fa-briefcase' }}"></i>
                                    </div>

                                    <div class="job-details">
                                        <h3 class="job-name">{{ $job->title }}</h3>

                                        <p class="job-requirements">
                                            <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                                            Syarat dokumen:
                                            {{ $job->syaratDokumen->pluck('nama_dokumen')->implode(', ') ?: 'Belum ditentukan' }}
                                        </p>

                                        <p class="job-deadline">
                                            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                            Batas akhir:
                                            {{ $job->deadline ? \Carbon\Carbon::parse($job->deadline)->translatedFormat('d F Y') : 'Belum ditentukan' }}
                                        </p>

                                        <p class="job-applicants">
                                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                                            Jumlah pelamar:
                                            <strong>{{ $job->applications_count }} / {{ $job->quota }}</strong>
                                            orang
                                        </p>

                                        <span class="job-status status-active">
                                            <i class="fa-solid fa-circle"></i>
                                            Aktif
                                        </span>
                                    </div>
                                </div>

                                <div class="job-card-right">
                                    <a href="{{ route('recruiter.lowongan.show', ['jobListing' => $job->id]) }}"
                                        class="btn-detail">
                                        <i class="fa-solid fa-eye"></i>
                                        Detail
                                    </a>

                                    <button type="button" class="btn-delete" data-job-id="{{ $job->id }}"
                                        data-job-name="{{ $job->title }}">
                                        <i class="fa-regular fa-trash-can"></i>
                                        Hapus
                                    </button>

                                    <form id="delete-form-{{ $job->id }}"
                                        action="{{ route('recruiter.job.delete', ['jobListing' => $job->id]) }}"
                                        method="POST" hidden>
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </div>
                            </article>
                        @empty
                            <p class="empty-state">
                                Belum ada lowongan aktif.
                            </p>
                        @endforelse

                        @if ($lowongansAktif->hasPages())
                            <div class="pagination-container">
                                {{ $lowongansAktif->links() }}
                            </div>
                        @endif

                    </div>

                    {{-- BAGIAN LOWONGAN NONAKTIF --}}
                    <div class="job-group">
                        <div class="job-group-header">
                            <h2 class="section-title">
                                Lowongan Kerja Nonaktif
                            </h2>
                            <span class="job-count inactive-count">
                                {{ $lowongansNonaktif->total() }} Lowongan
                            </span>
                        </div>

                        @forelse ($lowongansNonaktif as $job)
                            <article class="job-card">
                                <div class="job-card-left">
                                    <div class="job-icon-box" aria-hidden="true">
                                        <i class="{{ $job->icon ?: 'fa-solid fa-briefcase' }}"></i>
                                    </div>

                                    <div class="job-details">
                                        <h3 class="job-name">{{ $job->title }}</h3>

                                        <p class="job-requirements">
                                            <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                                            Syarat dokumen:
                                            {{ $job->syaratDokumen->pluck('nama_dokumen')->implode(', ') ?: 'Belum ditentukan' }}
                                        </p>

                                        <p class="job-deadline">
                                            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                            Batas akhir:
                                            {{ $job->deadline ? \Carbon\Carbon::parse($job->deadline)->translatedFormat('d F Y') : 'Belum ditentukan' }}
                                        </p>

                                        <p class="job-applicants">
                                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                                            Jumlah pelamar:
                                            <strong>{{ $job->applications_count }} / {{ $job->quota }}</strong>
                                            orang
                                        </p>

                                        <span class="job-status status-inactive">
                                            <i class="fa-solid fa-circle"></i>
                                            Nonaktif
                                        </span>
                                    </div>
                                </div>

                                <div class="job-card-right">
                                    <a href="{{ route('recruiter.lowongan.show', ['jobListing' => $job->id]) }}"
                                        class="btn-detail">
                                        <i class="fa-solid fa-eye"></i>
                                        Detail
                                    </a>

                                    <button type="button" class="btn-delete" data-job-id="{{ $job->id }}"
                                        data-job-name="{{ $job->title }}">
                                        <i class="fa-regular fa-trash-can"></i>
                                        Hapus
                                    </button>

                                    <form id="delete-form-{{ $job->id }}"
                                        action="{{ route('recruiter.job.delete', ['jobListing' => $job->id]) }}"
                                        method="POST" hidden>
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </div>
                            </article>
                        @empty
                            <p class="empty-state">
                                Belum ada lowongan nonaktif.
                            </p>
                        @endforelse

                        @if ($lowongansNonaktif->hasPages())
                            <div class="pagination-container">
                                {{ $lowongansNonaktif->links() }}
                            </div>
                        @endif

                    </div>

                    <p class="empty-state" id="searchEmptyState" hidden>
                        Lowongan yang dicari tidak ditemukan.
                    </p>

                </div>
            </section>

        </main>
        {{-- Modal konfirmasi hapus lowongan --}}
        <div id="deleteModal" class="modal-overlay" hidden>
            <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle"
                aria-describedby="deleteModalDescription" tabindex="-1">
                <div class="modal-icon-container" aria-hidden="true">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>

                <h2 class="modal-title" id="deleteModalTitle">
                    Hapus Lowongan?
                </h2>

                <p class="modal-subtitle" id="deleteModalDescription">
                    Apakah Anda yakin ingin menghapus lowongan
                    <strong id="jobNameText"></strong>?
                    Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="modal-btn-container">
                    <button type="button" class="btn-modal-cancel" id="cancelDeleteBtn">
                        Batal
                    </button>

                    <button type="button" class="modal-btn-ok" id="confirmDeleteBtn">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/lowongan-saya.js') }}" defer></script>
@endpush
