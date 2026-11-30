
@extends('Seeker.layout')

@section('title', 'Peta Lowongan | JobsKuy')

@push('styles')
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>
@endpush

@section('content')

<div class="seeker-map-page">

    <div class="map-page-header">
        <div>
            <h1>Peta Lowongan Kerja</h1>
            <p>
                Temukan lokasi pekerjaan dan lihat jaraknya
                dari lokasi Anda.
            </p>
        </div>

        <a href="{{ route('seeker.home') }}" class="map-back">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke Beranda
        </a>
    </div>

    <div class="map-filter-bar">

        <button class="active" data-map-filter="0">Semua</button>
        <button data-map-filter="1">1 km</button>
        <button data-map-filter="3">3 km</button>
        <button data-map-filter="5">5 km</button>
        <button data-map-filter="10">10 km</button>

    </div>

    <div class="full-map-layout">

        <div class="full-map-container">

            <div id="allJobsMap"></div>

            <button
                type="button"
                id="mapMyLocation"
                class="map-my-location"
            >
                <i class="fa-solid fa-location-crosshairs"></i>
                Lokasi Saya
            </button>

        </div>

        <aside class="map-job-panel">

            <h3>Lowongan di Peta</h3>

            <p id="mapJobCount">
                {{ $jobs->count() }} lowongan tersedia
            </p>

            <div id="mapJobList">

                @foreach ($jobs as $job)

                    <article
                        class="map-job-card"
                        data-id="{{ $job->id }}"
                        data-title="{{ $job->title }}"
                        data-company="{{ $job->recruiter->name ?? 'Perusahaan' }}"
                        data-address="{{ $job->address }}"
                        data-lat="{{ $job->latitude }}"
                        data-lng="{{ $job->longitude }}"
                        data-salary="{{ $job->salary }}"
                    >

                        <strong>{{ $job->title }}</strong>

                        <span>
                            {{ $job->recruiter->name ?? 'Perusahaan' }}
                        </span>

                        <small>
                            <i class="fa-solid fa-location-dot"></i>
                            {{ $job->address }}
                        </small>

                        <strong class="map-distance">
                            Menghitung jarak...
                        </strong>

                        <button
                            type="button"
                            class="focus-job-marker"
                        >
                            Lihat di Peta
                        </button>

                        <a href="{{ route('seeker.detail', $job->id) }}">
                            Lihat Detail Lowongan
                        </a>

                    </article>

                @endforeach

            </div>

        </aside>

    </div>

</div>

@endsection

@push('scripts')

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    defer
></script>

<script
    src="{{ asset('js/seeker-map.js') }}"
    defer
></script>

@endpush
