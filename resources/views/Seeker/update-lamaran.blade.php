
@extends('Seeker.layout')

@section('title', 'Status Lamaran Saya | JobsKuy')

@section('content')
<div class="application-page">

    <div class="application-page-heading">
        <div>
            <h1>Status Lamaran Saya</h1>
            <p>Pantau perkembangan proses lamaran pekerjaan Anda.</p>
        </div>

        <a href="{{ route('seeker.home') }}" class="application-back">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke Beranda
        </a>
    </div>

    <div class="application-layout">

        {{-- KOLOM KIRI --}}
        <section class="application-main">

            {{-- INFORMASI KANDIDAT --}}
            <div class="application-card candidate-card">

                <div class="candidate-avatar">
                    @if(!empty($applicant->photo_path))
                        <img src="{{ asset('storage/' . $applicant->photo_path) }}" alt="Foto profil">
                    @else
                        <i class="fa-solid fa-user"></i>
                    @endif
                </div>

                <div class="candidate-content">

                    <div class="candidate-heading">
                        <h2>{{ $applicant->name ?? auth()->user()->name }}</h2>

                        <span class="candidate-badge">
                            <i class="fa-solid fa-circle-check"></i>
                            Profil Pelamar
                        </span>
                    </div>

                    <p class="candidate-position">
                        <i class="fa-solid fa-briefcase"></i>
                        Posisi Dilamar:
                        <strong>{{ $application->jobListing->title ?? '-' }}</strong>
                    </p>

                    <div class="candidate-information">

                        <div class="candidate-info-item">
                            <span>Domisili</span>
                            <strong>
                                <i class="fa-solid fa-location-dot"></i>
                                {{ $applicant->domisili ?? '-' }}
                            </strong>
                        </div>

                        <div class="candidate-info-item">
                            <span>Pendidikan</span>
                            <strong>
                                <i class="fa-solid fa-graduation-cap"></i>
                                {{ $applicant->pendidikan ?? '-' }}
                            </strong>
                        </div>

                        <div class="candidate-info-item">
                            <span>Keahlian</span>
                            <strong>
                                <i class="fa-solid fa-star"></i>
                                {{ $applicant->skills ?? '-' }}
                            </strong>
                        </div>

                        <div class="candidate-info-item">
                            <span>Tanggal Melamar</span>
                            <strong>
                                <i class="fa-regular fa-calendar"></i>
                                {{ $application->created_at?->format('d M Y') ?? '-' }}
                            </strong>
                        </div>

                    </div>
                </div>
            </div>

            {{-- VIDEO PERKENALAN --}}
            @if(!empty($applicant->intro_video_path))
                <div class="application-card">

                    <div class="application-card-heading">
                        <h3>
                            <i class="fa-solid fa-video"></i>
                            Video Perkenalan Diri
                        </h3>
                    </div>

                    <div class="introduction-video">
                        <video controls preload="metadata">
                            <source src="{{ asset('storage/' . $applicant->intro_video_path) }}">
                            Browser Anda tidak mendukung pemutaran video.
                        </video>
                    </div>

                </div>
            @endif

            {{-- BIO --}}
            <div class="application-card">

                <div class="application-card-heading">
                    <h3>
                        <i class="fa-solid fa-address-card"></i>
                        Tentang Saya
                    </h3>
                </div>

                <p class="candidate-bio">
                    {{ $applicant->bio ?? 'Belum ada deskripsi profil.' }}
                </p>

                @if(!empty($applicant->skills))
                    <div class="candidate-skills">
                        @foreach(is_array($applicant->skills) ? $applicant->skills : explode(',', $applicant->skills) as $skill)
                            @if(trim($skill) !== '')
                                <span>{{ trim($skill) }}</span>
                            @endif
                        @endforeach
                    </div>
                @endif

            </div>

            {{-- DOKUMEN --}}
            <div class="application-card">

                <div class="application-card-heading">
                    <h3>
                        <i class="fa-solid fa-folder-open"></i>
                        Dokumen Lampiran
                    </h3>
                </div>

                <div class="application-documents">

                    @forelse($application->documents ?? [] as $document)

                        <div class="document-item">

                            <div class="document-information">
                                <i class="fa-solid fa-file-pdf"></i>

                                <div>
                                    <strong>{{ $document->document_name }}</strong>
                                    <span>Dokumen terlampir</span>
                                </div>
                            </div>

                            <a
                                href="{{ asset('storage/' . $document->file_path) }}"
                                target="_blank"
                                rel="noopener"
                                class="document-view-button"
                            >
                                <i class="fa-solid fa-eye"></i>
                                Lihat
                            </a>

                        </div>

                    @empty

                        <div class="application-empty">
                            <i class="fa-regular fa-folder-open"></i>
                            <p>Belum ada dokumen lampiran.</p>
                        </div>

                    @endforelse

                </div>
            </div>

        </section>

        {{-- KOLOM KANAN --}}
        <aside class="application-sidebar">

            <div class="application-card status-card">

                <div class="application-card-heading">
                    <h3>
                        <i class="fa-solid fa-list-check"></i>
                        Pelacakan Status
                    </h3>
                </div>

                <div class="application-timeline">

                    @php
                        $statusSteps = [
                            [
                                'key' => 'submitted',
                                'title' => 'Lamaran Terkirim',
                                'date' => $application->created_at,
                            ],
                            [
                                'key' => 'viewed',
                                'title' => 'Dilihat oleh Penyedia Kerja',
                                'date' => $application->viewed_at,
                            ],
                            [
                                'key' => 'review',
                                'title' => 'Berkas Direview',
                                'date' => $application->reviewed_at,
                            ],
                        ];

                        $currentStatus = $application->status;
                    @endphp

                    @foreach($statusSteps as $step)
                        <div class="timeline-item {{ $step['date'] ? 'completed' : '' }}">

                            <div class="timeline-indicator">
                                <i class="fa-solid fa-check"></i>
                            </div>

                            <div class="timeline-content">
                                <strong>{{ $step['title'] }}</strong>

                                <span>
                                    {{ $step['date'] ? $step['date']->format('d M Y, H:i') : 'Menunggu proses' }}
                                </span>
                            </div>

                        </div>
                    @endforeach

                    @if($currentStatus === 'interview')
                        <div class="timeline-item completed active">
                            <div class="timeline-indicator">
                                <i class="fa-solid fa-calendar-check"></i>
                            </div>

                            <div class="timeline-content">
                                <strong>Wawancara</strong>

                                <span>
                                    {{ $application->interview_date?->format('d M Y') ?? 'Jadwal wawancara tersedia' }}
                                </span>

                                <button type="button" class="schedule-detail-button" id="openScheduleModal">
                                    <i class="fa-regular fa-calendar-days"></i>
                                    Lihat Detail Jadwal
                                </button>
                            </div>
                        </div>
                    @elseif($currentStatus === 'accepted')
                        <div class="timeline-item completed active">
                            <div class="timeline-indicator">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <div class="timeline-content">
                                <strong>Lamaran Diterima</strong>
                                <span>{{ $application->accepted_at?->format('d M Y, H:i') ?? 'Selamat! Lamaran Anda diterima.' }}</span>
                            </div>
                        </div>
                    @elseif($currentStatus === 'rejected')
                        <div class="timeline-item rejected active">
                            <div class="timeline-indicator">
                                <i class="fa-solid fa-xmark"></i>
                            </div>
                            <div class="timeline-content">
                                <strong>Lamaran Ditolak</strong>
                                <span>{{ $application->rejected_at?->format('d M Y, H:i') ?? 'Lamaran Anda belum berhasil.' }}</span>
                            </div>
                        </div>
                    @else
                        <div class="timeline-item {{ $currentStatus === 'pending' ? 'active' : '' }}">
                            <div class="timeline-indicator"></div>
                            <div class="timeline-content">
                                <strong>Menunggu Tahap Selanjutnya</strong>
                                <span>Proses lamaran sedang berlangsung.</span>
                            </div>
                        </div>
                    @endif

                </div>

                @if($currentStatus === 'rejected' && $application->rejection_note)
                    <div class="rejection-note">
                        <strong>Catatan dari Penyedia Kerja</strong>
                        <p>{{ $application->rejection_note }}</p>
                    </div>
                @endif

                <div class="application-contact">
                    <span>Bantuan dan Informasi</span>

                    <p>
                        Jika memiliki pertanyaan mengenai proses lamaran,
                        silakan hubungi penyedia kerja melalui informasi kontak yang tersedia.
                    </p>
                </div>

            </div>

        </aside>

    </div>
</div>

{{-- MODAL JADWAL WAWANCARA --}}
@if($application->status === 'interview')
    <div class="application-modal" id="scheduleModal" aria-hidden="true">

        <div class="application-modal-content">

            <div class="modal-heading">
                <h3>
                    <i class="fa-regular fa-calendar-check"></i>
                    Detail Jadwal Wawancara
                </h3>

                <button type="button" class="modal-close" data-close-modal>
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="schedule-information">

                <div>
                    <span>Tanggal Wawancara</span>
                    <strong>
                        {{ $application->interview_date?->format('d M Y') ?? '-' }}
                    </strong>
                </div>

                <div>
                    <span>Waktu Wawancara</span>
                    <strong>
                        {{ $application->interview_start_time ?? $application->interview_time ?? '-' }}
                        @if($application->interview_end_time)
                            - {{ $application->interview_end_time }}
                        @endif
                    </strong>
                </div>

                <div>
                    <span>Metode Wawancara</span>
                    <strong>
                        {{ $application->meeting_type === 'online' ? 'Online' : 'Offline' }}
                    </strong>
                </div>

                <div>
                    <span>Tempat / Link Pertemuan</span>
                    <strong>{{ $application->interview_location ?? '-' }}</strong>
                </div>

                <div>
                    <span>Catatan Tambahan</span>
                    <p>{{ $application->interview_notes ?? 'Tidak ada catatan tambahan.' }}</p>
                </div>

            </div>

            <button type="button" class="modal-done-button" data-close-modal>
                Tutup
            </button>

        </div>
    </div>
@endif

@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/update-lamaran.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('js/update-lamaran.js') }}" defer></script>
@endpush
