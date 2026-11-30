
@extends('Seeker.layout')

@section('title', 'Detail Pekerjaan | JobsKuy')

@section('content')

<div class="seeker-detail-container">

    <a href="{{ route('seeker.home') }}" class="detail-back">
        <i class="fa-solid fa-arrow-left"></i>
        Kembali ke Lowongan
    </a>

    <section class="seeker-detail-card">

        <div class="detail-company">

            <div class="company-logo">
                <i class="fa-solid fa-building"></i>
            </div>

            <div>
                <h1>{{ $job->title }}</h1>

                <p>
                    {{ $job->recruiter->name ?? 'Perusahaan' }}
                </p>
            </div>

        </div>

        <div class="detail-information">

            <div>
                <i class="fa-solid fa-location-dot"></i>
                {{ $job->address }}
            </div>

            <div>
                <i class="fa-solid fa-wallet"></i>
                {{ $job->salary }}
            </div>

            <div>
                <i class="fa-solid fa-users"></i>
                Kuota {{ $job->quota }} pelamar
            </div>

            <div>
                <i class="fa-regular fa-clock"></i>
                {{ $job->created_at->diffForHumans() }}
            </div>

        </div>

        <hr>

        <h3>Deskripsi Pekerjaan</h3>

        <p class="job-description">
            {{ $job->description }}
        </p>

        <h3>Persyaratan Dokumen</h3>

        <div class="detail-document-list">

            @forelse ($job->syaratDokumen as $document)

                <span>
                    <i class="fa-solid fa-file-lines"></i>
                    {{ $document->nama_dokumen }}
                </span>

            @empty

                <p>Belum ada persyaratan dokumen tambahan.</p>

            @endforelse

        </div>

        <hr>

        <div class="detail-location-section">

            <h3>Lokasi Tempat Kerja</h3>

            <p>{{ $job->address }}</p>

            @if ($job->has_valid_location)

                <div
                    id="seekerDetailMap"
                    data-lat="{{ $job->latitude }}"
                    data-lng="{{ $job->longitude }}"
                ></div>

                <div class="detail-distance">
                    <i class="fa-solid fa-location-dot"></i>
                    <span id="detailDistance">
                        Pilih lokasi Anda untuk melihat jarak.
                    </span>
                </div>

                <a
                    href="{{ route('seeker.map') }}?job={{ $job->id }}"
                    class="button-primary"
                >
                    Lihat pada Peta Lowongan
                </a>

            @else

                <p>Lokasi peta belum tersedia.</p>

            @endif

        </div>

    </section>

</div>

@endsection

@push('styles')
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>
@endpush

@push('scripts')
<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    defer
></script>

<script
    src="{{ asset('js/seeker-detail.js') }}"
    defer
></script>
@endpush
