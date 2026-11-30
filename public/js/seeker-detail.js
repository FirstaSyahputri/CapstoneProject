
document.addEventListener('DOMContentLoaded', function () {

    const element = document.getElementById('seekerDetailMap');

    if (!element || typeof L === 'undefined') return;

    const lat = Number(element.dataset.lat);
    const lng = Number(element.dataset.lng);

    if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        lat < -90 || lat > 90 ||
        lng < -180 || lng > 180
    ) return;

    const map = L.map(element).setView([lat, lng], 16);

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }
    ).addTo(map);

    L.marker([lat, lng])
        .addTo(map)
        .bindPopup('Tempat Kerja')
        .openPopup();

    const saved = JSON.parse(
    localStorage.getItem('jobskuy_active_location') ||
    localStorage.getItem('jobskuy_home_location') ||
    'null'
);

    if (
        saved &&
        Number.isFinite(Number(saved.lat)) &&
        Number.isFinite(Number(saved.lng))
    ) {

        const distance = calculateDistance(
            Number(saved.lat),
            Number(saved.lng),
            lat,
            lng
        );

        document.getElementById('detailDistance').textContent =
            distance.toFixed(2) + ' km dari lokasi rumah';

        L.circleMarker(
            [Number(saved.lat), Number(saved.lng)],
            {
                radius: 7,
                color: '#4A90E2',
                fillOpacity: 1
            }
        ).addTo(map).bindPopup('Lokasi Rumah');

    }

    setTimeout(() => map.invalidateSize(), 200);

});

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
