<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Lowongan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/color-pallete.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cari-lowongan.css') }}">
</head>
<body class="bg-n-100">
    <main class="cari-lowongan-page">
        <div class="lowongan-container">
            <div class="header-section">
                <h1 class="page-title">Daftar Lowongan</h1>
                <p class="page-subtitle">Cari posisi yang sesuai dan lihat perkiraan jarak dari lokasimu.</p>
            </div>

            <div class="divider"></div>

            <div class="filter-toolbar">
                <input
                    type="text"
                    id="searchInput"
                    class="search-input"
                    value="{{ $search ?? '' }}"
                    placeholder="Cari posisi, alamat, atau deskripsi..."
                >
                <p id="locationStatus" class="location-status">Mendeteksi lokasi...</p>
            </div>

            <div id="jobList" class="job-list">
                @forelse ($jobs as $job)
                    @php
                        $detailUrl = \Illuminate\Support\Facades\Route::has('jobs.show')
                            ? route('jobs.show', $job->id)
                            : url('/jobs/' . $job->id);

                        $jobTitle = $job->nama_pekerjaan ?? $job->title ?? 'Lowongan';
                        $jobLocation = $job->alamat ?? $job->location_name ?? $job->company ?? 'Lokasi belum diisi';
                        $salaryRaw = $job->gaji ?? $job->salary ?? null;
                        $salaryText = ($salaryRaw !== null && $salaryRaw !== '')
                            ? (is_numeric($salaryRaw) ? 'Rp ' . number_format((float) $salaryRaw, 0, ',', '.') : $salaryRaw)
                            : 'Gaji belum dicantumkan';
                    @endphp

                    <a href="{{ $detailUrl }}" class="job-card">
                        <div class="job-card-header">
                            <h3 class="job-title">{{ $jobTitle }}</h3>
                            <span class="job-distance-badge">
                                @if (!is_null($job->distance_km ?? null))
                                    Jarak: {{ number_format((float) $job->distance_km, 1) }} Km
                                @else
                                    Jarak: -
                                @endif
                            </span>
                        </div>

                        <p class="job-company">{{ $jobLocation }}</p>

                        <div class="job-meta">
                            <span class="job-salary">Gaji: {{ $salaryText }}</span>
                            <span class="job-cta">Lihat Detail &rarr;</span>
                        </div>
                    </a>
                @empty
                    <p class="empty-state">Tidak ada lowongan yang cocok.</p>
                @endforelse
            </div>
        </div>
    </main>

    <script>
        let userCoords = {
            lat: {{ isset($userLat) && $userLat !== null && $userLat !== '' ? (float) $userLat : 'null' }},
            lng: {{ isset($userLng) && $userLng !== null && $userLng !== '' ? (float) $userLng : 'null' }}
        };

        const searchInput = document.getElementById('searchInput');
        const jobList = document.getElementById('jobList');
        const locationStatus = document.getElementById('locationStatus');
        const detailUrlTemplate = "{{ \Illuminate\Support\Facades\Route::has('jobs.show') ? route('jobs.show', ['id' => '__ID__']) : url('/jobs/__ID__') }}";

        function formatSalary(job) {
            const raw = job.gaji ?? job.salary ?? '';
            if (raw === null || raw === '') {
                return 'Gaji: Gaji belum dicantumkan';
            }
            if (!isNaN(raw) && String(raw).trim() !== '') {
                return `Gaji: Rp ${Number(raw).toLocaleString('id-ID')}`;
            }
            return `Gaji: ${escapeHtml(String(raw))}`;
        }

        function renderJobs(jobs) {
            if (!jobs || !jobs.length) {
                jobList.innerHTML = '<p class="empty-state">Tidak ada lowongan yang cocok.</p>';
                return;
            }

            jobList.innerHTML = jobs.map(job => {
                const detailHref = job.detail_url ?? detailUrlTemplate.replace('__ID__', encodeURIComponent(job.id ?? ''));
                const titleText = job.nama_pekerjaan ?? job.title ?? 'Lowongan';
                const locationText = job.alamat ?? job.location_name ?? job.company ?? 'Lokasi belum diisi';
                const distanceText = (job.distance_km !== null && job.distance_km !== undefined)
                    ? `Jarak: ${Number(job.distance_km).toFixed(1)} Km`
                    : 'Jarak: -';

                return `
                    <a href="${escapeHtml(detailHref)}" class="job-card">
                        <div class="job-card-header">
                            <h3 class="job-title">${escapeHtml(titleText)}</h3>
                            <span class="job-distance-badge">${distanceText}</span>
                        </div>
                        <p class="job-company">${escapeHtml(locationText)}</p>
                        <div class="job-meta">
                            <span class="job-salary">${formatSalary(job)}</span>
                            <span class="job-cta">Lihat Detail &rarr;</span>
                        </div>
                    </a>
                `;
            }).join('');
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        async function fetchJobs() {
            const params = new URLSearchParams({ q: searchInput.value.trim() });
            if (userCoords.lat !== null && userCoords.lng !== null) {
                params.set('lat', userCoords.lat);
                params.set('lng', userCoords.lng);
            }

            const res = await fetch(`{{ route('jobs.index') }}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (res.ok) {
                const data = await res.json();
                renderJobs(data.jobs);
            }
        }

        let debounceTimer;
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(fetchJobs, 250);
        });

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    userCoords.lat = pos.coords.latitude;
                    userCoords.lng = pos.coords.longitude;
                    locationStatus.textContent = `Lokasi aktif (${userCoords.lat.toFixed(4)}, ${userCoords.lng.toFixed(4)})`;
                    fetchJobs();
                },
                () => {
                    locationStatus.textContent = 'Lokasi tidak diizinkan; menampilkan tanpa jarak.';
                }
            );
        }

        setInterval(fetchJobs, 10000);
    </script>
</body>
</html>