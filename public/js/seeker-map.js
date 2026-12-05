
document.addEventListener('DOMContentLoaded', function () {

    const mapElement = document.getElementById('allJobsMap');

    if (!mapElement) return;

    if (typeof L === 'undefined') {
        mapElement.innerHTML =
            '<p style="padding:20px">Library peta gagal dimuat. Periksa koneksi internet.</p>';
        return;
    }

    const cards = Array.from(
        document.querySelectorAll('.map-job-card')
    );

    const countElement = document.getElementById('mapJobCount');
    const gpsButton = document.getElementById('mapMyLocation');

    const activeKey = 'jobskuy_active_location';
    const homeKey = 'jobskuy_home_location';

    let userLocation = null;
    let maxDistance = 0;
    let userMarker = null;

    try {
        const active = JSON.parse(localStorage.getItem(activeKey));
        const home = JSON.parse(localStorage.getItem(homeKey));

        const saved = active || home;

        if (
            saved &&
            Number.isFinite(Number(saved.lat)) &&
            Number.isFinite(Number(saved.lng))
        ) {
            userLocation = {
                lat: Number(saved.lat),
                lng: Number(saved.lng)
            };
        }
    } catch (error) {
        userLocation = null;
    }

    const map = L.map('allJobsMap', {
        scrollWheelZoom: true
    }).setView([-6.2000, 106.8167], 12);

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }
    ).addTo(map);

    const markers = new Map();

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function validCoordinates(lat, lng) {
        return Number.isFinite(lat) &&
            Number.isFinite(lng) &&
            lat >= -90 && lat <= 90 &&
            lng >= -180 && lng <= 180 &&
            !(lat === 0 && lng === 0);
    }

    function calculateDistance(lat1, lng1, lat2, lng2) {
        const rad = value => value * Math.PI / 180;

        const dLat = rad(lat2 - lat1);
        const dLng = rad(lng2 - lng1);

        const a =
            Math.sin(dLat / 2) ** 2 +
            Math.cos(rad(lat1)) *
            Math.cos(rad(lat2)) *
            Math.sin(dLng / 2) ** 2;

        return 6371 * 2 * Math.atan2(
            Math.sqrt(a),
            Math.sqrt(1 - a)
        );
    }

    cards.forEach(card => {

        const id = card.dataset.id;
        const lat = Number(card.dataset.lat);
        const lng = Number(card.dataset.lng);

        if (!validCoordinates(lat, lng)) {
            card.dataset.valid = 'false';
            card.querySelector('.map-distance').textContent =
                'Koordinat lowongan belum tersedia';
            card.querySelector('.focus-job-marker').disabled = true;
            return;
        }

        card.dataset.valid = 'true';

        const marker = L.marker([lat, lng]);

        marker.bindPopup(`
            <div style="min-width:160px">
                <strong>${escapeHtml(card.dataset.title)}</strong>
                <br>
                ${escapeHtml(card.dataset.company)}
                <br>
                <small>${escapeHtml(card.dataset.address)}</small>
            </div>
        `);

        markers.set(id, marker);

        card.querySelector('.focus-job-marker')
            .addEventListener('click', function () {
                map.setView([lat, lng], 17);
                marker.addTo(map).openPopup();
            });
    });

    function setUserMarker() {
        if (!userLocation) return;

        if (userMarker) {
            map.removeLayer(userMarker);
        }

        userMarker = L.circleMarker(
            [userLocation.lat, userLocation.lng],
            {
                radius: 9,
                color: '#ffffff',
                weight: 3,
                fillColor: '#2469a6',
                fillOpacity: 1
            }
        )
        .addTo(map)
        .bindPopup('Lokasi Anda');
    }

    function applyMapFilter() {

        let count = 0;
        const visibleCoordinates = [];

        cards.forEach(card => {

            const marker = markers.get(card.dataset.id);

            if (!marker) {
                card.hidden = true;
                return;
            }

            const lat = Number(card.dataset.lat);
            const lng = Number(card.dataset.lng);

            const km = userLocation
                ? calculateDistance(
                    userLocation.lat,
                    userLocation.lng,
                    lat,
                    lng
                )
                : null;

            const visible =
                maxDistance === 0 ||
                (km !== null && km <= maxDistance);

            card.hidden = !visible;

            if (visible) {
                marker.addTo(map);
                count++;
                visibleCoordinates.push([lat, lng]);
            } else {
                map.removeLayer(marker);
            }

            card.querySelector('.map-distance').textContent =
                km === null
                    ? 'Pilih lokasi untuk melihat jarak'
                    : km.toFixed(2) + ' km dari lokasi Anda';
        });

        countElement.textContent =
            count + ' lowongan ditampilkan';

        if (userLocation && userMarker) {
            visibleCoordinates.push([
                userLocation.lat,
                userLocation.lng
            ]);
        }

        if (visibleCoordinates.length > 0) {
            map.fitBounds(visibleCoordinates, {
                padding: [35, 35],
                maxZoom: 14
            });
        } else if (markers.size === 0) {
            map.setView([-6.2000, 106.8167], 12);
        }
    }

    document.querySelectorAll('[data-map-filter]')
        .forEach(button => {

            button.addEventListener('click', function () {

                maxDistance = Number(this.dataset.mapFilter);

                document.querySelectorAll('[data-map-filter]')
                    .forEach(item => item.classList.remove('active'));

                this.classList.add('active');

                applyMapFilter();
            });
        });

    gpsButton.addEventListener('click', function () {

        if (!navigator.geolocation) {
            alert('Browser tidak mendukung GPS.');
            return;
        }

        gpsButton.disabled = true;
        gpsButton.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Mengambil lokasi...';

        navigator.geolocation.getCurrentPosition(

            function (position) {

                userLocation = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };

                localStorage.setItem(activeKey, JSON.stringify({
                    ...userLocation,
                    source: 'GPS',
                    label: 'Lokasi Saat Ini'
                }));

                setUserMarker();

                map.setView([
                    userLocation.lat,
                    userLocation.lng
                ], 15);

                applyMapFilter();

                gpsButton.disabled = false;
                gpsButton.innerHTML =
                    '<i class="fa-solid fa-location-crosshairs"></i> Lokasi Saya';
            },

            function (error) {

                const messages = {
                    1: 'Izin lokasi ditolak. Aktifkan izin lokasi browser.',
                    2: 'Lokasi tidak tersedia. Periksa GPS perangkat.',
                    3: 'GPS terlalu lama merespons. Coba kembali.'
                };

                alert(messages[error.code] || 'Gagal mengambil lokasi.');

                gpsButton.disabled = false;
                gpsButton.innerHTML =
                    '<i class="fa-solid fa-location-crosshairs"></i> Lokasi Saya';
            },

            {
                enableHighAccuracy: false,
                timeout: 15000,
                maximumAge: 60000
            }
        );
    });

    if (userLocation) {
        setUserMarker();
    }

    applyMapFilter();

    const params = new URLSearchParams(window.location.search);
    const selectedJob = params.get('job');

    if (selectedJob && markers.has(selectedJob)) {
        const marker = markers.get(selectedJob);
        map.setView(marker.getLatLng(), 17);
        marker.openPopup();
    }

    setTimeout(() => map.invalidateSize(), 300);
});
