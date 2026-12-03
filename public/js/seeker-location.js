
document.addEventListener('DOMContentLoaded', function () {

    const jobCards = Array.from(
        document.querySelectorAll('.seeker-job-card')
    );

    const jobList = document.getElementById('jobList');
    const jobSearch = document.getElementById('jobSearch');
    const jobCount = document.getElementById('jobCount');
    const noJobResult = document.getElementById('noJobResult');

    const locationLabel = document.getElementById('currentLocationLabel');
    const sourceLabel = document.getElementById('locationSourceLabel');
    const locationMessage = document.getElementById('locationMessage');

    const modal = document.getElementById('jobLocationModal');
    const closeModal = document.getElementById('closeJobLocation');

    let userLocation = null;
    let locationSource = null;
    let selectedFilter = 0;
    let selectedTab = 'recommended';
    let activeMap = null;

    const homeKey = 'jobskuy_home_location';
    const activeKey = 'jobskuy_active_location';

    let homeLocation = null;

    try {
        homeLocation = JSON.parse(localStorage.getItem(homeKey));
    } catch (error) {
        homeLocation = null;
    }


    // ==================================
    // HITUNG JARAK HAVERSINE
    // ==================================

    function calculateDistance(lat1, lon1, lat2, lon2) {

        const R = 6371;

        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;

        const a =
            Math.sin(dLat / 2) ** 2 +
            Math.cos(lat1 * Math.PI / 180) *
            Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLon / 2) ** 2;

        const c = 2 * Math.atan2(
            Math.sqrt(a),
            Math.sqrt(1 - a)
        );

        return R * c;
    }


    // ==================================
    // HITUNG JARAK SEMUA LOWONGAN
    // ==================================

    function updateDistances() {

        jobCards.forEach(card => {

            const jobLat = Number(card.dataset.lat);
            const jobLng = Number(card.dataset.lng);

            let distance = null;

            if (
                userLocation &&
                Number.isFinite(jobLat) &&
                Number.isFinite(jobLng)
            ) {
                distance = calculateDistance(
                    userLocation.lat,
                    userLocation.lng,
                    jobLat,
                    jobLng
                );
            }

            card.dataset.distance = distance !== null
                ? distance
                : '';

            const distanceElement = card.querySelector('[data-distance]');

            if (distanceElement) {

                distanceElement.textContent = distance !== null
                    ? distance.toFixed(1) + ' km dari lokasi Anda'
                    : 'Aktifkan lokasi untuk melihat jarak';

            }

        });

        renderJobs();
    }


    // ==================================
    // SET LOKASI PENCARI KERJA
    // ==================================

    function setLocation(lat, lng, source, label) {

        userLocation = {
            lat: Number(lat),
            lng: Number(lng)
        };

        locationSource = source;

        localStorage.setItem(activeKey, JSON.stringify({
            lat: userLocation.lat,
            lng: userLocation.lng,
            source: source,
            label: label
        }));

        locationLabel.textContent = label;
        sourceLabel.textContent = 'Sumber: ' + source;

        locationMessage.textContent =
            'Jarak lowongan berhasil dihitung berdasarkan lokasi Anda.';

        updateDistances();
    }


    // ==================================
    // GPS
    // ==================================

    const gpsButton = document.getElementById('selectGpsLocation');

    gpsButton.addEventListener('click', function () {

        if (!navigator.geolocation) {
            locationMessage.textContent =
                'Browser Anda tidak mendukung GPS.';
            return;
        }

        gpsButton.disabled = true;
        gpsButton.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Mengambil lokasi...';

        navigator.geolocation.getCurrentPosition(

            function (position) {

                setLocation(
                    position.coords.latitude,
                    position.coords.longitude,
                    'GPS',
                    'Lokasi Saat Ini'
                );

                gpsButton.disabled = false;
                gpsButton.innerHTML =
                    '<i class="fa-solid fa-crosshairs"></i> Gunakan Lokasi Saat Ini';

            },

            function (error) {

                locationMessage.textContent =
                    'Lokasi gagal diakses. Pastikan izin GPS diberikan dan halaman menggunakan HTTPS atau localhost.';

                gpsButton.disabled = false;
                gpsButton.innerHTML =
                    '<i class="fa-solid fa-crosshairs"></i> Gunakan Lokasi Saat Ini';

            },

            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }

        );

    });


    // ==================================
    // LOKASI RUMAH MANUAL
    // ==================================

    const homeButton = document.getElementById('selectHomeLocation');

    homeButton.addEventListener('click', function () {

        const latInput = prompt('Masukkan latitude lokasi rumah:');

        if (latInput === null) return;

        const lngInput = prompt('Masukkan longitude lokasi rumah:');

        if (lngInput === null) return;

        const lat = Number(latInput);
        const lng = Number(lngInput);

        if (
            !Number.isFinite(lat) ||
            !Number.isFinite(lng) ||
            lat < -90 || lat > 90 ||
            lng < -180 || lng > 180
        ) {
            alert('Koordinat tidak valid.');
            return;
        }

        homeLocation = {
            lat: lat,
            lng: lng
        };

        localStorage.setItem(homeKey, JSON.stringify(homeLocation));

        setLocation(
            lat,
            lng,
            'Lokasi Rumah',
            'Lokasi Rumah Anda'
        );

    });


    // ==================================
    // PULIHKAN LOKASI SEBELUMNYA
    // ==================================

    try {

        const savedLocation = JSON.parse(
            localStorage.getItem(activeKey)
        );

        if (
            savedLocation &&
            Number.isFinite(Number(savedLocation.lat)) &&
            Number.isFinite(Number(savedLocation.lng))
        ) {

            setLocation(
                savedLocation.lat,
                savedLocation.lng,
                savedLocation.source || 'Lokasi tersimpan',
                savedLocation.label || 'Lokasi Tersimpan'
            );

        }

        if (!userLocation) {
            setLocation(
                -6.2000,
                106.8167,
                'Simulasi',
                'Lokasi Simulasi Jakarta'
            );
        }

    } catch (error) {
        console.log('Belum ada lokasi tersimpan.');
    }


    // ==================================
    // PENCARIAN LOWONGAN
    // ==================================

    function renderJobs() {

        let visibleCards = [];

        jobCards.forEach(card => {

            const title = card.dataset.title || '';
            const company = card.dataset.company || '';

            const keyword = (jobSearch.value || '')
                .trim()
                .toLowerCase();

            const matchSearch =
                title.includes(keyword) ||
                company.includes(keyword);

            const distance = card.dataset.distance === ''
                ? null
                : Number(card.dataset.distance);

            const matchDistance =
                selectedFilter === 0 ||
                (
                    distance !== null &&
                    distance <= selectedFilter
                );

            const visible =
                matchSearch && matchDistance;

            card.style.display = visible ? '' : 'none';

            if (visible) {
                visibleCards.push(card);
            }

        });


        // TAB TERBARU
        if (selectedTab === 'latest') {

            visibleCards.sort((a, b) =>
                Number(b.dataset.date) -
                Number(a.dataset.date)
            );

        }


        // TAB TERDEKAT
        if (selectedTab === 'nearest') {

            visibleCards.sort((a, b) => {

                const distanceA = a.dataset.distance === ''
                    ? Infinity
                    : Number(a.dataset.distance);

                const distanceB = b.dataset.distance === ''
                    ? Infinity
                    : Number(b.dataset.distance);

                return distanceA - distanceB;

            });

        }


        // TAB REKOMENDASI
        if (selectedTab === 'recommended') {

            visibleCards.sort((a, b) =>
                Number(b.dataset.date) -
                Number(a.dataset.date)
            );

        }


        visibleCards.forEach(card => jobList.appendChild(card));

        jobCount.textContent = visibleCards.length;

        noJobResult.hidden = visibleCards.length !== 0;

    }


    jobSearch.addEventListener('input', renderJobs);

    document.getElementById('searchButton')
        .addEventListener('click', renderJobs);


    // ==================================
    // TAB
    // ==================================

    document.querySelectorAll('.job-tabs button')
        .forEach(button => {

            button.addEventListener('click', function () {

                document.querySelectorAll('.job-tabs button')
                    .forEach(tab => tab.classList.remove('active'));

                this.classList.add('active');

                selectedTab = this.dataset.tab;

                renderJobs();

            });

        });


    // ==================================
    // FILTER JARAK
    // ==================================

    document.querySelectorAll('.distance-filters button')
        .forEach(button => {

            button.addEventListener('click', function () {

                document.querySelectorAll('.distance-filters button')
                    .forEach(filter => filter.classList.remove('active'));

                this.classList.add('active');

                selectedFilter = Number(this.dataset.filter);

                renderJobs();

            });

        });


    // ==================================
    // SIMPAN LOWONGAN
    // ==================================

    document.querySelectorAll('.save-job')
        .forEach(button => {

            button.addEventListener('click', function () {

                const card = this.closest('.seeker-job-card');
                const id = card.dataset.jobId;

                let saved = [];

                try {
                    saved = JSON.parse(
                        localStorage.getItem('jobskuy_saved_jobs')
                    ) || [];
                } catch (error) {
                    saved = [];
                }

                const index = saved.indexOf(id);

                if (index === -1) {

                    saved.push(id);
                    this.classList.add('saved');

                    this.innerHTML =
                        '<i class="fa-solid fa-bookmark"></i>';

                } else {

                    saved.splice(index, 1);
                    this.classList.remove('saved');

                    this.innerHTML =
                        '<i class="fa-regular fa-bookmark"></i>';

                }

                localStorage.setItem(
                    'jobskuy_saved_jobs',
                    JSON.stringify(saved)
                );

            });

        });


    // Pulihkan bookmark
    try {

        const saved = JSON.parse(
            localStorage.getItem('jobskuy_saved_jobs')
        ) || [];

        jobCards.forEach(card => {

            if (saved.includes(card.dataset.jobId)) {

                const button = card.querySelector('.save-job');

                button.classList.add('saved');
                button.innerHTML =
                    '<i class="fa-solid fa-bookmark"></i>';

            }

        });

    } catch (error) {
        console.log('Belum ada lowongan tersimpan.');
    }


    // ==================================
    // MODAL PETA LOWONGAN
    // ==================================

    let activeJob = null;

    function closeLocationModal() {

        modal.hidden = true;

        if (activeMap) {
            activeMap.remove();
            activeMap = null;
        }

    }

    closeModal.addEventListener('click', closeLocationModal);

    modal.addEventListener('click', function (event) {

        if (event.target === modal) {
            closeLocationModal();
        }

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeLocationModal();
        }

    });


    document.querySelectorAll('.view-job-location')
        .forEach(button => {

            button.addEventListener('click', function () {

                const card = this.closest('.seeker-job-card');

                const lat = Number(card.dataset.lat);
                const lng = Number(card.dataset.lng);

                const distance = card.dataset.distance;

                activeJob = {
                    lat,
                    lng,
                    title: card.querySelector('.job-title').textContent.trim(),
                    company: card.querySelector('.company-name').textContent.trim(),
                    address: card.querySelector('.job-meta span:nth-child(2)').textContent.trim()
                };

                document.getElementById('locationJobAddress')
                    .textContent = activeJob.address;

                document.getElementById('modalJobDistance')
                    .textContent = distance !== ''
                        ? Number(distance).toFixed(1) + ' km'
                        : 'Lokasi belum dipilih';

                document.getElementById('modalLocationSource')
                    .textContent = locationSource || 'Belum dipilih';

                document.getElementById('openFullMap').href =
                    `https://www.google.com/maps?q=${lat},${lng}`;

                modal.hidden = false;

                if (typeof L === 'undefined') {
                    document.getElementById('jobPreviewMap').textContent =
                        'Peta tidak dapat dimuat.';
                    return;
                }

                activeMap = L.map('jobPreviewMap')
                    .setView([lat, lng], 14);

                L.tileLayer(
                    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                    {
                        attribution: '&copy; OpenStreetMap'
                    }
                ).addTo(activeMap);

                L.marker([lat, lng])
                    .addTo(activeMap)
                    .bindPopup(activeJob.title)
                    .openPopup();

                if (userLocation) {

                    L.marker([
                        userLocation.lat,
                        userLocation.lng
                    ])
                    .addTo(activeMap)
                    .bindPopup('Lokasi Anda');

                    const bounds = L.latLngBounds([
                        [lat, lng],
                        [userLocation.lat, userLocation.lng]
                    ]);

                    activeMap.fitBounds(bounds, {
                        padding: [30, 30]
                    });

                }

                setTimeout(() => {
                    activeMap.invalidateSize();
                }, 200);

            });

        });


    // ==================================
    // DETAIL DEMO
    // ==================================

    document.querySelectorAll('.demo-detail')
        .forEach(link => {

            link.addEventListener('click', function (event) {

                event.preventDefault();

                alert(
                    'Halaman detail lowongan akan dihubungkan pada tahap integrasi berikutnya.'
                );

            });

        });


    // ==================================
    // INISIALISASI
    // ==================================

    updateDistances();

});
