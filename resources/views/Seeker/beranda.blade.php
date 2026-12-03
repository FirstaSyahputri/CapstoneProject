
@extends('Seeker.layout')

@section('title', 'Beranda Pencari Kerja | JobsKuy')


@php
    // DATA DUMMY
    $demoJobs = collect([
        [
            'id' => 'D001',
            'title' => 'Staff Administrasi',
            'company' => 'PT Maju Bersama',
            'address' => 'Sudirman, Jakarta Pusat',
            'salary' => 'Rp4.500.000 - Rp5.500.000',
            'latitude' => -6.2088,
            'longitude' => 106.8225,
            'created_at' => now()->subHours(5),
            'is_dummy' => true,
        ],
        [
            'id' => 'D002',
            'title' => 'Digital Marketing',
            'company' => 'Creative Digital Indonesia',
            'address' => 'Kuningan, Jakarta Selatan',
            'salary' => 'Rp5.000.000 - Rp6.500.000',
            'latitude' => -6.2297,
            'longitude' => 106.8295,
            'created_at' => now()->subDay(),
            'is_dummy' => true,
        ],
        [
            'id' => 'D003',
            'title' => 'Customer Service',
            'company' => 'PT Solusi Pelayanan',
            'address' => 'Menteng, Jakarta Pusat',
            'salary' => 'Rp4.000.000 - Rp4.800.000',
            'latitude' => -6.1951,
            'longitude' => 106.8322,
            'created_at' => now()->subDays(2),
            'is_dummy' => true,
        ],
        [
            'id' => 'D004',
            'title' => 'Graphic Designer',
            'company' => 'Visual Creative Studio',
            'address' => 'Tebet, Jakarta Selatan',
            'salary' => 'Rp5.000.000 - Rp7.000.000',
            'latitude' => -6.2375,
            'longitude' => 106.8490,
            'created_at' => now()->subDays(3),
            'is_dummy' => true,
        ],
        [
            'id' => 'D005',
            'title' => 'Staff Human Resources',
            'company' => 'PT Karya Nusantara',
            'address' => 'Gatot Subroto, Jakarta Selatan',
            'salary' => 'Rp5.500.000 - Rp6.500.000',
            'latitude' => -6.2280,
            'longitude' => 106.8150,
            'created_at' => now()->subDays(4),
            'is_dummy' => true,
        ],
    ]);

    // data dari mysql
    $displayJobs = $jobs->map(function ($job) {
        return [
            'id' => $job->id,
            'title' => $job->title,
            'company' => $job->recruiter->name ?? 'Perusahaan',
            'address' => $job->address,
            'salary' => $job->salary,
            'latitude' => $job->latitude,
            'longitude' => $job->longitude,
            'created_at' => $job->created_at,
            'is_dummy' => false,
        ];
    });

   //data dummy
    $usingDummy = $displayJobs->isEmpty();

    if ($usingDummy) {
        $displayJobs = $demoJobs;
    }
@endphp


@section('content')

<div class="seeker-container">

    <!-- HEADER PENCARIAN -->
    <section class="seeker-hero">

        <div class="hero-content">
            <span class="hero-label">
                <i class="fa-solid fa-briefcase"></i>
                JOBSKUY CAREER PLATFORM
            </span>

            <h1>Temukan Pekerjaan<br>
                <span>Impian Anda.</span>
            </h1>

            <p>
                Jelajahi berbagai peluang kerja dan temukan
                pekerjaan yang paling dekat dengan lokasi Anda.
            </p>
        </div>

        <div class="hero-search">

            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="search"
                id="jobSearch"
                placeholder="Cari posisi atau nama perusahaan..."
            >

            <button type="button" id="searchButton">
                Cari Pekerjaan
            </button>

        </div>

        <div class="hero-info">
            <span><i class="fa-solid fa-check-circle"></i> Mudah digunakan</span>
            <span><i class="fa-solid fa-location-dot"></i> Cari kerja berdasarkan jarak</span>
            <span><i class="fa-solid fa-briefcase"></i> Beragam peluang kerja</span>
        </div>

    </section>


    <!-- KONTEN UTAMA -->
    <div class="seeker-grid">

        <main class="job-column">

            <div class="job-heading">

                <div>
                    <span class="section-eyebrow">CAREER OPPORTUNITIES</span>
                    <h2>Temukan Lowongan Kerja</h2>
                    <p>Jelajahi pekerjaan yang sesuai dengan kebutuhan Anda.</p>
                </div>

                <a href="{{ route('seeker.map') }}" class="map-link">
                    <i class="fa-solid fa-map-location-dot"></i>
                    Lihat Peta
                </a>

            </div>


            <!-- TAB -->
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


            
            <!-- JUMLAH LOWONGAN -->
            <div class="job-result-info">

                <span>
                    Menampilkan
                    <strong id="jobCount">{{ $jobs->count() }}</strong>
                    lowongan pekerjaan
                </span>


            </div>



            <!-- DAFTAR LOWONGAN -->
            <div id="jobList">

                @forelse ($displayJobs as $job)

                    <article
                        class="seeker-job-card"
                        data-job-id="{{ $job['id'] }}"
                        data-title="{{ strtolower($job['title']) }}"
                        data-company="{{ strtolower($job['company']) }}"
                        data-lat="{{ $job['latitude'] }}"
                        data-lng="{{ $job['longitude'] }}"
                        data-date="{{ $job['created_at']->timestamp }}"
                        data-dummy="{{ $job['is_dummy'] ? 'true' : 'false' }}"
                    >

                        <div class="job-card-top">

                            <div class="company-logo">
                                <i class="fa-solid fa-building"></i>
                            </div>

                            <div class="job-card-main">

                                <a
                                    href="{{ $job['is_dummy'] ? '#' : route('seeker.detail', $job['id']) }}"
                                    class="job-title {{ $job['is_dummy'] ? 'demo-detail' : '' }}"
                                >
                                    {{ $job['title'] }}
                                </a>

                                <p class="company-name">
                                    {{ $job['company'] }}
                                </p>

                                <span class="job-category">
                                    {{ $job['is_dummy'] ? 'Contoh Lowongan' : 'Lowongan Tersedia' }}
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

                            <span>
                                <i class="fa-solid fa-location-dot"></i>
                                {{ $job['address'] }}
                            </span>

                        </div>


                        <div class="job-location">

                            <div class="distance-display">

                                <i class="fa-solid fa-route"></i>

                                <div>
                                    <small>Jarak dari lokasi Anda</small>

                                    <strong class="job-distance" data-distance>
                                        Menghitung jarak...
                                    </strong>
                                </div>

                            </div>

                            <button
                                type="button"
                                class="view-job-location"
                            >
                                <i class="fa-solid fa-map"></i>
                                Detail lokasi
                            </button>

                        </div>


                        <div class="job-salary">
                            <i class="fa-solid fa-wallet"></i>
                            {{ $job['salary'] ?: 'Gaji belum dicantumkan' }}
                        </div>


                        <div class="job-card-footer">

                            <small>
                                <i class="fa-regular fa-calendar"></i>
                                {{ $job['created_at']->diffForHumans() }}
                            </small>

                            <a
                                href="{{ $job['is_dummy'] ? '#' : route('seeker.detail', $job['id']) }}"
                                class="{{ $job['is_dummy'] ? 'demo-detail' : '' }}"
                            >
                                Lihat detail
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>

                        </div>

                    </article>

                @empty

                    <div class="empty-jobs">
                        <i class="fa-solid fa-briefcase"></i>
                        <h3>Belum Ada Lowongan Tersedia</h3>
                        <p>Silakan kembali lagi nanti untuk melihat peluang kerja terbaru.</p>
                    </div>

                @endforelse

                <div id="noJobResult" class="empty-jobs" hidden>
                <i class="fa-solid fa-magnifying-glass"></i>
                <h3>Lowongan tidak ditemukan</h3>
                <p>Coba gunakan kata kunci atau filter jarak lainnya.</p>
            </div>

            </div>



        </main>


        <!-- SIDEBAR -->
        <aside class="seeker-side-column">


            <!-- LOKASI -->
            <section class="side-panel">

                <div class="side-panel-heading">
                    <div class="side-icon">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>

                    <div>
                        <h3>Lokasi Pencarian</h3>
                        <p>Atur lokasi untuk menghitung jarak.</p>
                    </div>
                </div>


                <div class="location-source">

                    <strong id="currentLocationLabel">
                        Lokasi belum dipilih
                    </strong>

                    <small id="locationSourceLabel">
                        Gunakan GPS atau atur lokasi rumah.
                    </small>

                </div>


                <button
                    type="button"
                    id="selectGpsLocation"
                    class="side-action primary-action"
                >
                    <i class="fa-solid fa-crosshairs"></i>
                    Gunakan Lokasi Saat Ini
                </button>


                <button
                    type="button"
                    id="selectHomeLocation"
                    class="side-action"
                >
                    <i class="fa-solid fa-house"></i>
                    Atur Lokasi Rumah
                </button>


                <p id="locationMessage" class="location-message">
                    Pilih lokasi untuk menghitung jarak lowongan.
                </p>

            </section>


            <!-- FILTER JARAK -->
            <section class="side-panel">

                <div class="side-panel-heading">
                    <div class="side-icon">
                        <i class="fa-solid fa-route"></i>
                    </div>

                    <div>
                        <h3>Filter Jarak</h3>
                        <p>Temukan pekerjaan di sekitar Anda.</p>
                    </div>
                </div>


                <div class="distance-filters">

                    <button class="active" data-filter="0">Semua</button>
                    <button data-filter="1">1 km</button>
                    <button data-filter="3">3 km</button>
                    <button data-filter="5">5 km</button>
                    <button data-filter="10">10 km</button>

                </div>

            </section>


            <!-- PETA -->
            <section class="side-panel map-panel">

                <div class="map-illustration">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>

                <h3>Jelajahi Peta Lowongan</h3>

                <p>
                    Lihat persebaran pekerjaan dan temukan
                    lokasi perusahaan secara lebih mudah.
                </p>

                <a href="{{ route('seeker.map') }}" class="side-map-link">
                    Buka Peta Lowongan
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </section>

        </aside>

    </div>

</div>

<!-- MODAL PENCARIAN ALAMAT RUMAH -->
<div class="home-location-modal" id="homeLocationModal" hidden>

    <div class="home-location-box">

        <div class="home-location-header">
            <div>
                <span class="section-eyebrow">HOME LOCATION</span>
                <h3>Atur Lokasi Rumah</h3>
                <p>Cari alamat rumah Anda untuk menghitung jarak lowongan.</p>
            </div>

            <button type="button" id="closeHomeModal">&times;</button>
        </div>

        <div class="home-address-input">
            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="search"
                id="homeAddressSearch"
                placeholder="Contoh: Jalan Sudirman, Jakarta..."
                autocomplete="off"
            >
        </div>

        <div id="homeAddressResults" class="home-address-results">
            <p class="address-hint">
                Ketik alamat yang ingin Anda cari.
            </p>
        </div>

        <p class="address-attribution">
            Pencarian alamat menggunakan OpenStreetMap.
        </p>

    </div>

</div>

<!-- MODAL DETAIL LOKASI -->
<div class="seeker-location-modal" id="jobLocationModal" hidden>

    <div class="seeker-location-content">

        <div class="location-modal-heading">

            <div>
                <span class="section-eyebrow">JOB LOCATION</span>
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

        <a id="openFullMap" href="#" target="_blank" class="button-primary">
            Buka di Google Maps
        </a>

    </div>

</div>

@endsection


@push('styles')

<link
    rel="stylesheet"
    href="{{ asset('css/seeker.css') }}"
>

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>

@endpush


@push('scripts')

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script src="{{ asset('js/seeker-location.js') }}"></script>

@endpush
