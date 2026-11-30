
@extends('Seeker.layout')

@section('title', 'Beranda Pelamar | JobsKuy')

@section('content')

<div class="seeker-container">

    <div class="seeker-search">

        <div>
            <h1>Temukan Pekerjaan Impian Anda</h1>
            <p>
                Temukan peluang kerja yang sesuai dengan
                kemampuan dan lokasi Anda.
            </p>
        </div>

        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="search"
                id="jobSearch"
                placeholder="Cari posisi atau perusahaan..."
            >
        </div>

    </div>

    <div class="seeker-grid">

        <section class="job-column">

            <div class="job-heading">
                <div>
                    <h2>Direkomendasikan</h2>
                    <p>Lowongan kerja yang tersedia untuk Anda.</p>
                </div>

                <a href="{{ route('seeker.map') }}" class="map-link">
                    <i class="fa-solid fa-map-location-dot"></i>
                    Lihat Peta
                </a>
            </div>

            <div class="job-tabs">
                <button class="active" data-tab="recommended">
                    Direkomendasikan
                </button>

                <button data-tab="latest">
                    Terbaru
                </button>

                <button data-tab="nearest">
                    Terdekat
                </button>
            </div>

            <div id="jobList">

                @forelse ($jobs as $job)

                    <article
                        class="seeker-job-card"
                        data-job-id="{{ $job->id }}"
                        data-title="{{ strtolower($job->title) }}"
                        data-company="{{ strtolower($job->recruiter->name ?? '') }}"
                        data-lat="{{ $job->latitude }}"
                        data-lng="{{ $job->longitude }}"
                        data-date="{{ $job->created_at->timestamp }}"
                    >

                        <div class="job-card-top">

                            <div class="company-logo">
                                <i class="fa-solid fa-building"></i>
                            </div>

                            <div class="job-card-main">

                                <a
                                    href="{{ route('seeker.detail', $job->id) }}"
                                    class="job-title"
                                >
                                    {{ $job->title }}
                                </a>

                                <p class="company-name">
                                    {{ $job->recruiter->name ?? 'Perusahaan' }}
                                </p>

                                <span class="job-new">
                                    Lowongan tersedia
                                </span>

                            </div>

                            <button
                                type="button"
                                class="save-job"
                                aria-label="Simpan lowongan"
                            >
                                <i class="fa-regular fa-bookmark"></i>
                            </button>

                        </div>

                        <div class="job-meta">
                            <span>Full Time</span>
                            <span>{{ $job->address }}</span>
                        </div>

                        <div class="job-location">

                            <i class="fa-solid fa-location-dot"></i>

                            <strong
                                class="job-distance"
                                data-distance
                            >
                                Menghitung jarak...
                            </strong>

                            <button
                                type="button"
                                class="view-job-location"
                                data-job-id="{{ $job->id }}"
                            >
                                Detail lokasi
                            </button>

                        </div>

                        <div class="job-salary">
                            <i class="fa-solid fa-wallet"></i>
                            {{ $job->salary ?: 'Gaji belum dicantumkan' }}
                        </div>

                        <div class="job-card-footer">
                            <small>
                                {{ $job->created_at->diffForHumans() }}
                            </small>

                            <a href="{{ route('seeker.detail', $job->id) }}">
                                Lihat detail &rsaquo;
                            </a>
                        </div>

                    </article>

                @empty

                    <div class="empty-jobs">
                        Belum ada lowongan yang tersedia.
                    </div>

                @endforelse

            </div>

        </section>

        <aside class="seeker-side-column">

            <section class="side-panel">

                <h3>Lokasi Pencarian Anda</h3>

                <div class="location-source">

                    <i class="fa-solid fa-location-dot"></i>

                    <div>
                        <strong id="currentLocationLabel">
                            Lokasi belum dipilih
                        </strong>

                        <small id="locationSourceLabel">
                            Pilih lokasi rumah atau lokasi saat ini.
                        </small>
                    </div>

                </div>

                <button
                    type="button"
                    id="selectHomeLocation"
                    class="side-action"
                >
                    Atur Lokasi Rumah
                </button>

                <button
                    type="button"
                    id="selectGpsLocation"
                    class="side-action"
                >
                    Gunakan Lokasi Saat Ini
                </button>

                <p id="locationMessage" class="location-message">
                    Jarak lowongan akan dihitung setelah lokasi dipilih.
                </p>

            </section>

            <section class="side-panel">

                <h3>Filter Jarak</h3>

                <div class="distance-filters">

                    <button data-filter="0" class="active">Semua</button>
                    <button data-filter="1">1 km</button>
                    <button data-filter="3">3 km</button>
                    <button data-filter="5">5 km</button>
                    <button data-filter="10">10 km</button>

                </div>

            </section>

            <section class="side-panel">

                <h3>Jelajahi Peta Lowongan</h3>

                <p>
                    Lihat persebaran lowongan kerja dan
                    temukan pekerjaan di sekitar Anda.
                </p>

                <a
                    href="{{ route('seeker.map') }}"
                    class="side-map-link"
                >
                    Buka Peta Lowongan
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </section>

        </aside>

    </div>

</div>

<!-- MODAL DETAIL LOKASI -->
<div class="seeker-location-modal" id="jobLocationModal" hidden>

    <div class="seeker-location-content">

        <div class="location-modal-heading">

            <div>
                <h3>Informasi Lokasi Pekerjaan</h3>
                <p id="locationJobAddress"></p>
            </div>

            <button type="button" id="closeJobLocation">
                &times;
            </button>

        </div>

        <div id="jobPreviewMap"></div>

        <div class="location-distance-info">

            <div>
                <small>Jarak dari lokasi Anda</small>
                <strong id="modalJobDistance">-</strong>
            </div>

            <div>
                <small>Sumber lokasi</small>
                <strong id="modalLocationSource">-</strong>
            </div>

        </div>

        <a id="openFullMap" class="button-primary">
            Lihat Peta Lebih Besar
        </a>

        <a id="openJobDetail" class="button-secondary">
            Lihat Detail Lowongan
        </a>

    </div>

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
    src="{{ asset('js/seeker-location.js') }}"
    defer
></script>
@endpush
