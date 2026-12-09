
document.addEventListener('DOMContentLoaded', function () {

    const mapElement = document.getElementById('allJobsMap');

    if (!mapElement || typeof L === 'undefined') return;

    const cards = Array.from(
        document.querySelectorAll('.map-job-card')
    );

    const savedLocation = JSON.parse(
        localStorage.getItem('jobskuy_home_location') || 'null'
    );

    let userLocation = savedLocation
        ? {
            lat: Number(savedLocation.lat),
            lng: Number(savedLocation.lng)
        }
        : null;

    let maxDistance = 0;

    const map = L.map('allJobsMap').setView(
        [-6.200000, 106.816666],
        11
    );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }
    ).addTo(map);

    const markers = new Map();

    function distance(lat1, lng1, lat2, lng2) {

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

        const marker = L.marker([lat, lng]).addTo(map);

        marker.bindPopup(`
            <strong>${escapeHtml(card.dataset.title)}</strong>
            <br>
            ${escapeHtml(card.dataset.company)}
        `);

        markers.set(id, marker);

        card.querySelector('.focus-job-marker')
            .addEventListener('click', function () {

                map.setView([lat, lng], 17);

                marker.openPopup();

            });

    });

    function escapeHtml(value) {

        return String(value).replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);

    }

    function applyMapFilter() {

        let count = 0;

        cards.forEach(card => {

            const lat = Number(card.dataset.lat);
            const lng = Number(card.dataset.lng);

            const km = userLocation
                ? distance(
                    userLocation.lat,
                    userLocation.lng,
                    lat,
                    lng
                )
                : null;

            const visible =
                maxDistance === 0 ||
                (
                    km !== null &&
                    km <= maxDistance
                );

            card.hidden = !visible;

            const marker = markers.get(card.dataset.id);

            if (visible) {

                marker.addTo(map);
                count++;

            } else {

                map.removeLayer(marker);

            }

            card.querySelector('.map-distance').textContent =
                km === null
                    ? 'Lokasi pelamar belum dipilih'
                    : km.toFixed(2) + ' km dari lokasi Anda';

        });

        document.getElementById('mapJobCount').textContent =
            count + ' lowongan ditampilkan';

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

    document.getElementById('mapMyLocation')
        .addEventListener('click', function () {

            if (!navigator.geolocation) {
                alert('Browser tidak mendukung GPS.');
                return;
            }

            navigator.geolocation.getCurrentPosition(

                function (position) {

                    userLocation = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };

                    localStorage.setItem(
                        'jobskuy_home_location',
                        JSON.stringify(userLocation)
                    );

                    const url = new URL(window.location.href);
                    url.searchParams.set('lat', userLocation.lat);
                    url.searchParams.set('lng', userLocation.lng);

                    window.location.href = url.toString();
                    return;

                    L.circleMarker(
                        [userLocation.lat, userLocation.lng],
                        {
                            radius: 9,
                            color: '#4A90E2',
                            fillOpacity: 1
                        }
                    )
                    .addTo(map)
                    .bindPopup('Lokasi Anda');

                    map.setView(
                        [userLocation.lat, userLocation.lng],
                        14
                    );

                    applyMapFilter();

                },

                function () {
                    alert('Tidak dapat memperoleh lokasi Anda.');
                },

                {
                    enableHighAccuracy: true,
                    timeout: 15000
                }

            );

        });

    applyMapFilter();

    // Jika peta dibuka dari kartu lowongan tertentu.
    const params = new URLSearchParams(window.location.search);
    const selectedJob = params.get('job');

    if (selectedJob && markers.has(selectedJob)) {

        const marker = markers.get(selectedJob);

        map.setView(marker.getLatLng(), 17);
        marker.openPopup();

    }

});
