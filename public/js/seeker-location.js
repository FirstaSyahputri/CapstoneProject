
document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    // =====================================================
    // 1. ELEMENT HALAMAN
    // =====================================================

    const jobList = document.getElementById('jobList');

    if (!jobList) return;

    const jobCards = Array.from(
        jobList.querySelectorAll('.seeker-job-card')
    );

    const locationLabel = document.getElementById(
        'currentLocationLabel'
    );

    const sourceLabel = document.getElementById(
        'locationSourceLabel'
    );

    const locationMessage = document.getElementById(
        'locationMessage'
    );

    const gpsButton = document.getElementById(
        'selectGpsLocation'
    );

    const homeButton = document.getElementById(
        'selectHomeLocation'
    );

    const searchInput = document.getElementById(
        'jobSearch'
    );

    const modal = document.getElementById(
        'jobLocationModal'
    );

    const closeModalButton = document.getElementById(
        'closeJobLocation'
    );

    const previewMapElement = document.getElementById(
        'jobPreviewMap'
    );

    const locationJobAddress = document.getElementById(
        'locationJobAddress'
    );

    const modalJobDistance = document.getElementById(
        'modalJobDistance'
    );

    const modalLocationSource = document.getElementById(
        'modalLocationSource'
    );

    const openFullMap = document.getElementById(
        'openFullMap'
    );

    const openJobDetail = document.getElementById(
        'openJobDetail'
    );


    // =====================================================
    // 2. STATE DAN KONFIGURASI
    // =====================================================

    const STORAGE = {
        home: 'jobskuy_home_location',
        active: 'jobskuy_active_location',
        savedJobs: 'jobskuy_saved_jobs'
    };

    let userLocation = null;

    let locationSource = null;

    let maxDistance = 0;

    let activeTab = 'recommended';

    let searchQuery = '';

    let previewMap = null;

    let jobMarker = null;

    let userMarker = null;


    // =====================================================
    // 3. LOCAL STORAGE
    // =====================================================

    function readStorage(key, fallback = null) {

        try {

            const value = localStorage.getItem(key);

            return value ? JSON.parse(value) : fallback;

        } catch (error) {

            console.warn(
                'Gagal membaca penyimpanan:',
                error
            );

            return fallback;
        }
    }


    function writeStorage(key, value) {

        try {

            localStorage.setItem(
                key,
                JSON.stringify(value)
            );

            return true;

        } catch (error) {

            console.warn(
                'Gagal menyimpan data:',
                error
            );

            return false;
        }
    }


    // =====================================================
    // 4. VALIDASI KOORDINAT
    // =====================================================

    function isValidCoordinate(lat, lng) {

        return (
            Number.isFinite(Number(lat)) &&
            Number.isFinite(Number(lng)) &&
            Number(lat) >= -90 &&
            Number(lat) <= 90 &&
            Number(lng) >= -180 &&
            Number(lng) <= 180
        );

    }


    function normalizeLocation(location) {

        if (
            !location ||
            !isValidCoordinate(
                location.lat,
                location.lng
            )
        ) {
            return null;
        }

        return {

            lat: Number(location.lat),

            lng: Number(location.lng),

            label: location.label || '',

            source: location.source || ''

        };

    }


    // =====================================================
    // 5. PERHITUNGAN JARAK HAVERSINE
    // =====================================================

    function calculateDistance(
        lat1,
        lng1,
        lat2,
        lng2
    ) {

        if (
            !isValidCoordinate(lat1, lng1) ||
            !isValidCoordinate(lat2, lng2)
        ) {
            return null;
        }

        const R = 6371;

        const rad = value =>
            value * Math.PI / 180;

        const dLat = rad(lat2 - lat1);

        const dLng = rad(lng2 - lng1);

        const a =

            Math.sin(dLat / 2) ** 2 +

            Math.cos(rad(lat1)) *

            Math.cos(rad(lat2)) *

            Math.sin(dLng / 2) ** 2;

        const boundedA = Math.min(
            1,
            Math.max(0, a)
        );

        return 2 * R * Math.atan2(

            Math.sqrt(boundedA),

            Math.sqrt(1 - boundedA)

        );

    }


    function formatDistance(distance) {

        if (!Number.isFinite(distance)) {
            return 'Jarak belum tersedia';
        }

        if (distance < 1) {

            return (
                Math.round(distance * 1000) +
                ' m dari lokasi Anda'
            );

        }

        return (
            distance.toFixed(1) +
            ' km dari lokasi Anda'
        );

    }


    // =====================================================
    // 6. MENDAPATKAN KOORDINAT LOWONGAN
    // =====================================================

    function getJobCoordinates(card) {

        const lat = Number(card.dataset.lat);

        const lng = Number(card.dataset.lng);

        if (!isValidCoordinate(lat, lng)) {
            return null;
        }

        return {
            lat: lat,
            lng: lng
        };

    }


    function getJobDistance(card) {

        const distance = Number(card.dataset.distance);

        return Number.isFinite(distance)
            ? distance
            : null;

    }


    // =====================================================
    // 7. MENAMPILKAN INFORMASI LOKASI
    // =====================================================

    function updateLocationLabels() {

        if (!userLocation) {

            if (locationLabel) {

                locationLabel.textContent =
                    'Lokasi belum dipilih';

            }

            if (sourceLabel) {

                sourceLabel.textContent =
                    'Pilih lokasi rumah atau lokasi saat ini.';

            }

            if (locationMessage) {

                locationMessage.textContent =
                    'Pilih lokasi untuk menghitung jarak lowongan.';

            }

            return;
        }


        if (locationLabel) {

            locationLabel.textContent =
                userLocation.label ||
                locationSource;

        }


        if (sourceLabel) {

            sourceLabel.textContent =
                locationSource;

        }


        if (locationMessage) {

            locationMessage.textContent =
                'Jarak dihitung dari ' +
                locationSource + '.';

        }

    }


    // =====================================================
    // 8. MENYIMPAN LOKASI AKTIF
    // =====================================================

    function setActiveLocation(
        location,
        source,
        save = true
    ) {

        const normalized = normalizeLocation(location);

        if (!normalized) return false;

        userLocation = {

            lat: normalized.lat,

            lng: normalized.lng,

            label: normalized.label,

            source: source || normalized.source

        };

        locationSource = source || 'Lokasi pilihan';


        if (save) {

            writeStorage(STORAGE.active, {

                lat: userLocation.lat,

                lng: userLocation.lng,

                label: userLocation.label,

                source: locationSource

            });

        }

        updateLocationLabels();

        calculateAllDistances();

        return true;

    }


    // =====================================================
    // 9. MEMUAT LOKASI YANG TERSIMPAN
    // =====================================================

    function loadSavedLocation() {

        const activeLocation = normalizeLocation(
            readStorage(STORAGE.active)
        );


        if (activeLocation) {

            setActiveLocation(

                activeLocation,

                activeLocation.source || 'Lokasi tersimpan',

                false

            );

            return;
        }


        const homeLocation = normalizeLocation(
            readStorage(STORAGE.home)
        );


        if (homeLocation) {

            setActiveLocation(

                homeLocation,

                'Lokasi rumah',

                true

            );

            return;
        }


        updateLocationLabels();

        calculateAllDistances();

    }


    // =====================================================
    // 10. MENGHITUNG JARAK SELURUH LOWONGAN
    // =====================================================

    function calculateAllDistances() {

        jobCards.forEach(card => {

            const distanceElement =
                card.querySelector('[data-distance]');

            const coordinates =
                getJobCoordinates(card);


            if (!userLocation) {

                card.dataset.distance = '';

                if (distanceElement) {

                    distanceElement.textContent =
                        'Pilih lokasi untuk melihat jarak';

                }

                return;
            }


            if (!coordinates) {

                card.dataset.distance = '';

                if (distanceElement) {

                    distanceElement.textContent =
                        'Lokasi lowongan belum tersedia';

                }

                return;
            }


            const distance = calculateDistance(

                userLocation.lat,

                userLocation.lng,

                coordinates.lat,

                coordinates.lng

            );


            card.dataset.distance =
                distance === null
                    ? ''
                    : String(distance);


            if (distanceElement) {

                distanceElement.textContent =
                    formatDistance(distance);

            }

        });


        applyFiltersAndSort();

        updateLocationLabels();

    }


    // =====================================================
    // 11. MENGGUNAKAN GPS
    // =====================================================

    function getCurrentPosition() {

        return new Promise((resolve, reject) => {

            if (!navigator.geolocation) {

                reject({
                    code: 0,
                    message: 'Browser tidak mendukung GPS.'
                });

                return;
            }


            navigator.geolocation.getCurrentPosition(

                resolve,

                reject,

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }

            );

        });

    }


    if (gpsButton) {

        gpsButton.addEventListener(
            'click',
            async function () {

                const originalText = this.textContent;

                this.disabled = true;

                this.textContent =
                    'Mengambil lokasi...';


                try {

                    const position =
                        await getCurrentPosition();


                    setActiveLocation(

                        {

                            lat: position.coords.latitude,

                            lng: position.coords.longitude,

                            label: 'Lokasi saat ini'

                        },

                        'Lokasi saat ini',

                        true

                    );

                } catch (error) {

                    let message =
                        'Lokasi tidak dapat diperoleh.';


                    if (error.code === 1) {

                        message =
                            'Izin lokasi ditolak. Silakan gunakan lokasi rumah.';

                    } else if (error.code === 2) {

                        message =
                            'Informasi lokasi tidak tersedia.';

                    } else if (error.code === 3) {

                        message =
                            'Pengambilan lokasi melewati batas waktu.';

                    } else if (error.message) {

                        message = error.message;

                    }


                    alert(message);

                } finally {

                    this.disabled = false;

                    this.textContent = originalText;

                }

            }

        );

    }


    // =====================================================
    // 12. MENCARI ALAMAT LOKASI RUMAH
    // =====================================================

    async function searchAddress(address) {

        const url = new URL(

            'https://nominatim.openstreetmap.org/search'

        );


        url.search = new URLSearchParams({

            q: address,

            format: 'json',

            limit: '1',

            countrycodes: 'id'

        });


        const response = await fetch(url, {

            headers: {
                'Accept': 'application/json'
            }

        });


        if (!response.ok) {

            throw new Error(
                'Layanan pencarian alamat tidak dapat diakses.'
            );

        }


        const results = await response.json();


        if (
            !Array.isArray(results) ||
            results.length === 0
        ) {

            throw new Error(
                'Alamat tidak ditemukan. Periksa kembali alamat Anda.'
            );

        }


        const result = results[0];


        if (!isValidCoordinate(result.lat, result.lon)) {

            throw new Error(
                'Koordinat alamat tidak valid.'
            );

        }


        return {

            lat: Number(result.lat),

            lng: Number(result.lon),

            label: result.display_name || address

        };

    }


    if (homeButton) {

        homeButton.addEventListener(
            'click',
            async function () {

                const address = prompt(

                    'Masukkan alamat rumah atau lokasi yang ingin dijadikan acuan jarak:'

                );


                if (!address || !address.trim()) {
                    return;
                }


                const originalText = this.textContent;

                this.disabled = true;

                this.textContent =
                    'Mencari alamat...';


                try {

                    const result =
                        await searchAddress(address.trim());


                    const homeLocation = {

                        lat: result.lat,

                        lng: result.lng,

                        label: address.trim(),

                        source: 'Lokasi rumah'

                    };


                    // Simpan lokasi rumah.
                    writeStorage(

                        STORAGE.home,

                        homeLocation

                    );


                    // Jadikan lokasi rumah sebagai lokasi aktif.
                    setActiveLocation(

                        homeLocation,

                        'Lokasi rumah',

                        true

                    );


                } catch (error) {

                    alert(
                        error.message ||
                        'Tidak dapat mencari alamat saat ini.'
                    );

                } finally {

                    this.disabled = false;

                    this.textContent = originalText;

                }

            }

        );

    }


    // =====================================================
    // 13. FILTER JARAK
    // =====================================================

    function matchesDistance(card) {

        if (maxDistance === 0) {
            return true;
        }


        if (!userLocation) {
            return true;
        }


        const distance = getJobDistance(card);


        return (
            distance !== null &&
            distance <= maxDistance
        );

    }


    document.querySelectorAll('[data-filter]')
        .forEach(button => {

            button.addEventListener(
                'click',
                function () {

                    const value =
                        Number(this.dataset.filter);


                    if (
                        !Number.isFinite(value) ||
                        value < 0
                    ) {
                        return;
                    }


                    maxDistance = value;


                    document.querySelectorAll('[data-filter]')
                        .forEach(item => {

                            item.classList.remove('active');

                        });


                    this.classList.add('active');

                    applyFiltersAndSort();

                }

            );

        });


    // =====================================================
    // 14. PENCARIAN LOWONGAN
    // =====================================================

    function matchesSearch(card) {

        if (!searchQuery) {
            return true;
        }


        const title =
            (card.dataset.title || '').toLowerCase();

        const company =
            (card.dataset.company || '').toLowerCase();


        return (

            title.includes(searchQuery) ||

            company.includes(searchQuery)

        );

    }


    if (searchInput) {

        searchInput.addEventListener(
            'input',
            function () {

                searchQuery =
                    this.value.toLowerCase().trim();

                applyFiltersAndSort();

            }

        );

    }


    // =====================================================
    // 15. PENGURUTAN LOWONGAN
    // =====================================================

    function sortCards(cards) {

        const sorted = [...cards];


        // Lowongan terdekat.
        if (activeTab === 'nearest') {

            if (!userLocation) {
                return sorted;
            }


            sorted.sort((a, b) => {

                const distanceA =
                    getJobDistance(a);

                const distanceB =
                    getJobDistance(b);


                if (distanceA === null) return 1;

                if (distanceB === null) return -1;


                return distanceA - distanceB;

            });


            return sorted;

        }


        // Lowongan terbaru.
        if (activeTab === 'latest') {

            sorted.sort((a, b) => {

                const dateA =
                    Number(a.dataset.date) || 0;

                const dateB =
                    Number(b.dataset.date) || 0;


                return dateB - dateA;

            });


            return sorted;

        }


        // Rekomendasi mengikuti urutan server/database.
        return sorted;

    }


    // =====================================================
    // 16. MENERAPKAN SELURUH FILTER
    // =====================================================

    function applyFiltersAndSort() {

        const visibleCards = [];

        const hiddenCards = [];


        jobCards.forEach(card => {

            const visible =

                matchesSearch(card) &&

                matchesDistance(card);


            card.hidden = !visible;


            if (visible) {

                visibleCards.push(card);

            } else {

                hiddenCards.push(card);

            }

        });


        const sortedCards =
            sortCards(visibleCards);


        // Susun kartu berdasarkan hasil pengurutan.
        // Kartu tersembunyi tetap berada di DOM.
        [...sortedCards, ...hiddenCards]
            .forEach(card => {

                jobList.appendChild(card);

            });


        // Pesan apabila tidak ada lowongan.
        let emptyMessage =
            document.getElementById('jobListEmpty');


        if (sortedCards.length === 0) {

            if (!emptyMessage) {

                emptyMessage =
                    document.createElement('div');

                emptyMessage.id =
                    'jobListEmpty';

                emptyMessage.className =
                    'empty-jobs';

                jobList.appendChild(emptyMessage);

            }


            emptyMessage.textContent =
                'Tidak ada lowongan yang sesuai dengan pencarian atau filter Anda.';

        } else if (emptyMessage) {

            emptyMessage.remove();

        }

    }


    // =====================================================
    // 17. TAB REKOMENDASI / TERBARU / TERDEKAT
    // =====================================================

    document.querySelectorAll('[data-tab]')
        .forEach(button => {

            button.addEventListener(
                'click',
                function () {

                    const tab = this.dataset.tab;


                    if (
                        ![
                            'recommended',
                            'latest',
                            'nearest'
                        ].includes(tab)
                    ) {
                        return;
                    }


                    activeTab = tab;


                    document.querySelectorAll('[data-tab]')
                        .forEach(item => {

                            item.classList.remove('active');

                        });


                    this.classList.add('active');


                    if (
                        activeTab === 'nearest' &&
                        !userLocation &&
                        locationMessage
                    ) {

                        locationMessage.textContent =
                            'Pilih lokasi rumah atau lokasi saat ini untuk mengurutkan lowongan berdasarkan jarak.';

                    }


                    applyFiltersAndSort();

                }

            );

        });


    // =====================================================
    // 18. INISIALISASI PETA MODAL
    // =====================================================

    function initializePreviewMap(lat, lng) {

        if (
            !previewMapElement ||
            typeof L === 'undefined'
        ) {
            return;
        }


        if (!previewMap) {

            previewMap = L.map(
                previewMapElement
            ).setView([lat, lng], 16);


            L.tileLayer(

                'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',

                {

                    attribution:
                        '&copy; OpenStreetMap contributors',

                    maxZoom: 19

                }

            ).addTo(previewMap);

        }


        previewMap.setView([lat, lng], 16);


        // Marker lokasi tempat kerja.
        if (jobMarker) {

            jobMarker.setLatLng([lat, lng]);

        } else {

            jobMarker = L.marker([lat, lng])

                .addTo(previewMap)

                .bindPopup('Lokasi Tempat Kerja');

        }


        // Hapus marker pelamar sebelumnya.
        if (userMarker) {

            previewMap.removeLayer(userMarker);

            userMarker = null;

        }


        // Marker lokasi pelamar.
        if (userLocation) {

            userMarker = L.circleMarker(

                [
                    userLocation.lat,
                    userLocation.lng
                ],

                {

                    radius: 8,

                    color: '#4A90E2',

                    fillColor: '#4A90E2',

                    fillOpacity: 0.9,

                    weight: 2

                }

            )

            .addTo(previewMap)

            .bindPopup('Lokasi Anda');

        }


        // Tampilkan kedua lokasi dalam satu tampilan.
        if (userLocation) {

            const bounds = L.latLngBounds([

                [lat, lng],

                [
                    userLocation.lat,
                    userLocation.lng
                ]

            ]);


            previewMap.fitBounds(

                bounds,

                {

                    padding: [35, 35],

                    maxZoom: 16

                }

            );

        }


        setTimeout(() => {

            previewMap.invalidateSize();

        }, 150);

    }


    // =====================================================
    // 19. MEMBUKA MODAL DETAIL LOKASI
    // =====================================================

    function openJobLocationModal(card) {

        if (!modal) return;


        const coordinates =
            getJobCoordinates(card);


        if (!coordinates) {

            alert(
                'Koordinat lokasi lowongan belum tersedia.'
            );

            return;

        }


        const titleElement =
            card.querySelector('.job-title');


        const addressElement =
            card.querySelector(
                '.job-meta span:nth-child(2)'
            );


        const title = titleElement

            ? titleElement.textContent.trim()

            : 'Lowongan pekerjaan';


        const address = addressElement

            ? addressElement.textContent.trim()

            : 'Alamat belum tersedia';


        let distance = null;


        if (userLocation) {

            distance = calculateDistance(

                userLocation.lat,

                userLocation.lng,

                coordinates.lat,

                coordinates.lng

            );

        }


        if (locationJobAddress) {

            locationJobAddress.textContent =
                `${title} · ${address}`;

        }


        if (modalJobDistance) {

            modalJobDistance.textContent =
                userLocation

                    ? formatDistance(distance)

                    : 'Pilih lokasi pelamar untuk menghitung jarak';

        }


        if (modalLocationSource) {

            modalLocationSource.textContent =
                locationSource || 'Belum dipilih';

        }


        const jobId = card.dataset.jobId;


        // Menuju detail lowongan.
        if (openJobDetail) {

            openJobDetail.href =
                `/pelamar/lowongan/${encodeURIComponent(jobId)}`;

        }


        // Menuju peta seluruh lowongan.
        if (openFullMap) {

            openFullMap.href =
                `/pelamar/peta-lowongan?job=${encodeURIComponent(jobId)}`;

        }


        modal.hidden = false;


        setTimeout(() => {

            initializePreviewMap(

                coordinates.lat,

                coordinates.lng

            );

        }, 150);

    }


    // Event tombol detail lokasi.
    document.querySelectorAll('.view-job-location')
        .forEach(button => {

            button.addEventListener(
                'click',
                function () {

                    const card =
                        this.closest('.seeker-job-card');


                    if (card) {

                        openJobLocationModal(card);

                    }

                }

            );

        });


    // =====================================================
    // 20. MENUTUP MODAL
    // =====================================================

    function closeJobLocationModal() {

        if (modal) {

            modal.hidden = true;

        }

    }


    if (closeModalButton) {

        closeModalButton.addEventListener(

            'click',

            closeJobLocationModal

        );

    }


    if (modal) {

        modal.addEventListener(
            'click',
            function (event) {

                if (event.target === modal) {

                    closeJobLocationModal();

                }

            }
        );

    }


    document.addEventListener(
        'keydown',
        function (event) {

            if (
                event.key === 'Escape' &&
                modal &&
                !modal.hidden
            ) {

                closeJobLocationModal();

            }

        }
    );


    // =====================================================
    // 21. SIMPAN LOWONGAN
    // =====================================================

    function getSavedJobs() {

        const saved = readStorage(
            STORAGE.savedJobs,
            []
        );


        return Array.isArray(saved)

            ? saved.map(String)

            : [];

    }


    function updateSaveButton(button, isSaved) {

        button.classList.toggle(
            'saved',
            isSaved
        );


        button.innerHTML = isSaved

            ? '<i class="fa-solid fa-bookmark"></i>'

            : '<i class="fa-regular fa-bookmark"></i>';


        button.setAttribute(

            'aria-label',

            isSaved
                ? 'Hapus dari lowongan tersimpan'
                : 'Simpan lowongan'

        );


        button.setAttribute(

            'aria-pressed',

            isSaved ? 'true' : 'false'

        );

    }


    document.querySelectorAll('.save-job')
        .forEach(button => {

            const card =
                button.closest('.seeker-job-card');


            if (!card) return;


            const jobId =
                String(card.dataset.jobId);


            const savedJobs =
                getSavedJobs();


            updateSaveButton(

                button,

                savedJobs.includes(jobId)

            );


            button.addEventListener(
                'click',
                function () {

                    let currentSavedJobs =
                        getSavedJobs();


                    if (
                        currentSavedJobs.includes(jobId)
                    ) {

                        currentSavedJobs =
                            currentSavedJobs.filter(

                                id => id !== jobId

                            );

                    } else {

                        currentSavedJobs.push(jobId);

                    }


                    writeStorage(

                        STORAGE.savedJobs,

                        currentSavedJobs

                    );


                    updateSaveButton(

                        button,

                        currentSavedJobs.includes(jobId)

                    );

                }
            );

        });


    // =====================================================
    // 22. INISIALISASI AWAL
    // =====================================================

    jobCards.forEach(card => {

        card.dataset.distance = '';

    });


    // Memuat lokasi yang pernah dipilih.
    loadSavedLocation();


    // Menampilkan daftar lowongan awal.
    applyFiltersAndSort();


});
