
@extends('Seeker.layout')

@section('title', 'Peta Lowongan | JobsKuy')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
.seeker-map-page {
    max-width: 1250px;
    margin: auto;
    padding: 28px 22px 45px;
    color: #27364a;
    font-family: 'Inter', sans-serif;
}

.map-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.map-page-header h1 {
    font-size: 23px;
    margin: 0 0 7px;
}

.map-page-header p {
    color: #8491a1;
    font-size: 12px;
    margin: 0;
}

.map-back {
    color: #2469a6;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
}

.map-filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 15px;
}

.map-filter-bar button {
    border: 1px solid #dce5ee;
    background: white;
    color: #68788b;
    border-radius: 6px;
    padding: 9px 15px;
    font-size: 11px;
    cursor: pointer;
}

.map-filter-bar button.active {
    background: #2469a6;
    color: white;
    border-color: #2469a6;
}

.full-map-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 330px;
    gap: 17px;
    align-items: start;
}

.full-map-container {
    height: 610px;
    position: relative;
    background: #edf2f7;
    border: 1px solid #e3e9ef;
    border-radius: 12px;
    overflow: hidden;
}

#allJobsMap {
    width: 100%;
    height: 100%;
    min-height: 500px;
    z-index: 1;
}

.map-my-location {
    position: absolute;
    z-index: 500;
    top: 14px;
    right: 14px;
    border: none;
    border-radius: 7px;
    padding: 10px 13px;
    background: white;
    color: #2469a6;
    box-shadow: 0 2px 10px rgba(0,0,0,.15);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}

.map-job-panel {
    background: white;
    border: 1px solid #e5eaf0;
    border-radius: 11px;
    padding: 16px;
    max-height: 610px;
    overflow-y: auto;
}

.map-job-panel h3 {
    margin: 0 0 6px;
    font-size: 14px;
}

#mapJobCount {
    color: #8794a5;
    font-size: 10px;
    margin: 0 0 14px;
}

.map-job-card {
    border: 1px solid #e8edf2;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 10px;
}

.map-job-card[hidden] {
    display: none !important;
}

.map-job-card strong {
    display: block;
    color: #27364a;
    font-size: 11px;
    margin-bottom: 5px;
}

.map-job-card span,
.map-job-card small {
    display: block;
    color: #8491a1;
    font-size: 10px;
    line-height: 1.6;
    margin-bottom: 5px;
}

.map-job-card .map-distance {
    color: #2469a6;
    margin: 9px 0;
}

.map-job-card button,
.map-job-card a {
    display: inline-block;
    border: none;
    background: #edf5fc;
    color: #2469a6;
    border-radius: 5px;
    padding: 8px 9px;
    margin: 3px 3px 0 0;
    font-size: 9px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.map-empty {
    text-align: center;
    padding: 25px 10px;
    color: #8794a5;
    font-size: 11px;
    line-height: 1.6;
}

@media (max-width: 850px) {
    .full-map-layout {
        grid-template-columns: 1fr;
    }

    .full-map-container {
        height: 480px;
    }

    .map-job-panel {
        max-height: none;
    }
}

@media (max-width: 550px) {
    .seeker-map-page {
        padding: 18px 12px 30px;
    }

    .map-page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .map-page-header h1 {
        font-size: 19px;
    }

    .full-map-container {
        height: 400px;
    }
}
</style>
@endpush

@section('content')
<div class="seeker-map-page">

    <div class="map-page-header">
        <div>
            <span class="section-eyebrow">JOB LOCATION EXPLORER</span>
            <h1>Peta Lowongan Kerja</h1>
            <p>Temukan lokasi perusahaan dan jarak dari lokasi Anda.</p>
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

            <button type="button" id="mapMyLocation" class="map-my-location">
                <i class="fa-solid fa-location-crosshairs"></i>
                Lokasi Saya
            </button>
        </div>

        <aside class="map-job-panel">
            <h3>Lowongan di Peta</h3>
            <p id="mapJobCount">Memuat lowongan...</p>

            <div id="mapJobList">
                @forelse ($jobs as $job)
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
                        <span>{{ $job->recruiter->name ?? 'Perusahaan' }}</span>

                        <small>
                            <i class="fa-solid fa-location-dot"></i>
                            {{ $job->address }}
                        </small>

                        <strong class="map-distance">Menunggu lokasi...</strong>

                        <button type="button" class="focus-job-marker">
                            <i class="fa-solid fa-map-pin"></i>
                            Lihat di Peta
                        </button>

                        <a href="{{ route('seeker.detail', $job->id) }}">
                            Lihat Detail
                        </a>
                    </article>
                @empty
                    <div class="map-empty">
                        <i class="fa-solid fa-map-location-dot"></i>
                        <p>Belum ada lowongan tersedia untuk ditampilkan di peta.</p>
                    </div>
                @endforelse
            </div>
        </aside>

    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<script src="{{ asset('js/seeker-map.js') }}" defer></script>
@endpush
