<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Lowongan</title>
</head>
<body>
    <input type="text" id="searchInput" value="{{ $search }}" placeholder="Cari posisi, perusahaan, atau lokasi...">
    <p id="locationStatus">Mendeteksi lokasi...</p>

    <div id="jobList">
        @foreach ($jobs as $job)
            <div class="job-card" style="border:1px solid #ccc; padding:12px; margin-bottom:8px;">
                <h3>{{ $job->title }}</h3>
                <p>{{ $job->company }} — {{ $job->location_name ?? 'Lokasi' }}</p>
                <small>
                    @if (!is_null($job->distance_km))
                        Jarak: {{ number_format((float) $job->distance_km, 1) }} Km
                    @else
                        Jarak: -
                    @endif
                </small>
            </div>
        @endforeach
    </div>

    <script>
        let userCoords = {
            lat: {{ $userLat ? (float) $userLat : 'null' }},
            lng: {{ $userLng ? (float) $userLng : 'null' }}
        };

        const searchInput = document.getElementById('searchInput');
        const jobList = document.getElementById('jobList');
        const locationStatus = document.getElementById('locationStatus');

        function renderJobs(jobs) {
            if (!jobs.length) {
                jobList.innerHTML = '<p>Tidak ada lowongan yang cocok.</p>';
                return;
            }

            jobList.innerHTML = jobs.map(job => `
                <div class="job-card" style="border:1px solid #ccc; padding:12px; margin-bottom:8px;">
                    <h3>${escapeHtml(job.title)}</h3>
                    <p>${escapeHtml(job.company)} — ${escapeHtml(job.location_name ?? 'Lokasi')}</p>
                    <small>${job.distance_km !== null ? `Jarak: ${Number(job.distance_km).toFixed(1)} Km` : 'Jarak: -'}</small>
                </div>
            `).join('');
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