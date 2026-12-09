
document.addEventListener('DOMContentLoaded', function () {

    const page = document.querySelector('.detail-lowongan-page');
    const form = document.getElementById('jobDetailForm');
    const toggleButton = document.getElementById('btnToggleEdit');
    const modal = document.getElementById('successModal');
    const confirmButton = document.getElementById('btnKonfirmasiSimpan');
    const cancelButton = document.getElementById('btnBatalSimpan');

    const documentInput = document.getElementById('inputNamaDokumen');
    const addDocumentButton = document.getElementById('btnTambahDokumen');
    const editContainer = document.getElementById('editBadgeContainer');
    const viewContainer = document.getElementById('viewDocContainer');
    const errorMessage = document.getElementById('errorMsgDokumen');

    const viewMapElement = document.getElementById('jobLocationViewMap');
    const editMapElement = document.getElementById('jobLocationEditMap');

    const latitudeInput = form?.querySelector('[name="latitude"]');
    const longitudeInput = form?.querySelector('[name="longitude"]');
    const addressInput = form?.querySelector('[name="alamat"]');

    const searchInput = document.getElementById('locationSearch');
    const searchButton = document.getElementById('searchLocationButton');
    const gpsButton = document.getElementById('useMyLocation');

    const selectedLocationText = document.getElementById('selectedLocationText');
    const locationMessage = document.getElementById('locationMessage');

    if (!page || !form || !toggleButton || !modal ||
        !confirmButton || !cancelButton) {
        console.error('Elemen detail lowongan tidak ditemukan.');
        return;
    }

    let isEditMode = false;
    let isSubmitting = false;

    let viewMap = null;
    let editMap = null;

    let viewMarker = null;
    let editMarker = null;

    const DEFAULT_POSITION = [-6.200000, 106.816666];

    /*
    |--------------------------------------------------------------------------
    | KOORDINAT DAN LOKASI
    |--------------------------------------------------------------------------
    */

    function validCoordinates(latitude, longitude) {
        if (
            latitude === null ||
            latitude === undefined ||
            longitude === null ||
            longitude === undefined ||
            latitude === '' ||
            longitude === ''
        ) {
            return null;
        }

        const lat = Number(latitude);
        const lng = Number(longitude);

        if (
            !Number.isFinite(lat) ||
            !Number.isFinite(lng) ||
            lat < -90 || lat > 90 ||
            lng < -180 || lng > 180
        ) {
            return null;
        }

        return [lat, lng];
    }

    function getCurrentCoordinates() {
        if (!latitudeInput || !longitudeInput) return null;

        return validCoordinates(
            latitudeInput.value,
            longitudeInput.value
        );
    }

    function setLocationMessage(message) {
        if (locationMessage) {
            locationMessage.textContent = message;
        }
    }

    function updateCoordinateInputs(latitude, longitude) {
        if (latitudeInput) {
            latitudeInput.value = Number(latitude).toFixed(7);
        }

        if (longitudeInput) {
            longitudeInput.value = Number(longitude).toFixed(7);
        }

        if (selectedLocationText) {
            selectedLocationText.textContent =
                'Latitude: ' + Number(latitude).toFixed(7) +
                ' | Longitude: ' + Number(longitude).toFixed(7);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI
    |--------------------------------------------------------------------------
    */

    function removeResponseMessage() {
        document.getElementById('responseMessageCard')?.remove();
    }

    function showResponseCard(message, type = 'error') {
        removeResponseMessage();

        const card = document.createElement('div');
        card.id = 'responseMessageCard';
        card.className = `response-message-card ${type}`;

        const icon = document.createElement('i');
        icon.className = type === 'success'
            ? 'fa-solid fa-circle-check'
            : 'fa-solid fa-circle-exclamation';

        const content = document.createElement('div');
        content.className = 'response-message-content';

        const heading = document.createElement('strong');
        heading.textContent = type === 'success'
            ? 'Berhasil!'
            : 'Gagal menyimpan perubahan';

        const description = document.createElement('p');
        description.textContent = Array.isArray(message)
            ? message.join(' ')
            : String(message);

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'response-message-close';
        closeButton.textContent = '×';
        closeButton.setAttribute('aria-label', 'Tutup notifikasi');

        closeButton.addEventListener('click', function () {
            card.remove();
        });

        content.append(heading, description);
        card.append(icon, content, closeButton);

        const dashboard = page.querySelector('.dashboard-container');
        const header = dashboard?.querySelector('.header-section');

        if (dashboard && header) {
            dashboard.insertBefore(card, header.nextSibling);
        } else if (dashboard) {
            dashboard.prepend(card);
        } else {
            page.prepend(card);
        }

        card.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN
    |--------------------------------------------------------------------------
    */

    function getDocumentInputs() {
        if (!editContainer) return [];

        return Array.from(
            editContainer.querySelectorAll('input[name="dokumen[]"]')
        );
    }

    function createDocumentBadge(name) {
        const badge = document.createElement('span');
        badge.className = 'doc-badge';

        const label = document.createElement('span');
        const icon = document.createElement('i');

        icon.className = 'fa-solid fa-file-lines';
        icon.setAttribute('aria-hidden', 'true');

        label.append(
            icon,
            document.createTextNode(' ' + name)
        );

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'remove-document';
        removeButton.textContent = '×';
        removeButton.setAttribute('aria-label', 'Hapus ' + name);

        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'dokumen[]';
        hiddenInput.value = name;

        badge.append(label, removeButton, hiddenInput);

        return badge;
    }

    function refreshViewDocuments() {
        if (!viewContainer || !editContainer) return;

        viewContainer.replaceChildren();

        const inputs = getDocumentInputs();

        if (inputs.length === 0) {
            const empty = document.createElement('span');
            empty.textContent = 'Belum ada syarat dokumen.';
            viewContainer.appendChild(empty);
            return;
        }

        inputs.forEach(function (input) {
            const badge = document.createElement('span');
            badge.className = 'doc-badge';

            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-file-lines';
            icon.setAttribute('aria-hidden', 'true');

            badge.append(
                icon,
                document.createTextNode(' ' + input.value)
            );

            viewContainer.appendChild(badge);
        });
    }

    // Mengganti seluruh dokumen berdasarkan data server.
    function replaceDocumentsFromServer(documents) {
        if (!editContainer) return false;

        if (!Array.isArray(documents)) {
            console.error('Data syarat_dokumen dari server tidak valid.');
            return false;
        }

        editContainer.replaceChildren();

        documents.forEach(function (documentData) {
            const name = typeof documentData === 'string'
                ? documentData
                : documentData?.nama_dokumen;

            if (!name || typeof name !== 'string') return;

            editContainer.appendChild(
                createDocumentBadge(name)
            );
        });

        refreshViewDocuments();

        return true;
    }

    function showDocumentError(message) {
        if (!errorMessage) return;

        errorMessage.textContent = message;
        errorMessage.hidden = false;
    }

    function hideDocumentError() {
        if (errorMessage) {
            errorMessage.hidden = true;
        }
    }

    function validateDocuments() {
        const inputs = getDocumentInputs();

        if (inputs.length < 1) {
            showDocumentError(
                'Tambahkan minimal satu syarat dokumen sebelum menyimpan.'
            );
            return false;
        }

        if (inputs.length > 10) {
            showDocumentError('Maksimal 10 syarat dokumen.');
            return false;
        }

        const names = inputs.map(function (input) {
            return input.value.trim().toLowerCase();
        });

        if (names.some(name => name === '')) {
            showDocumentError('Nama dokumen tidak boleh kosong.');
            return false;
        }

        if (names.some(name => name.length > 30)) {
            showDocumentError('Nama dokumen maksimal 30 karakter.');
            return false;
        }

        if (new Set(names).size !== names.length) {
            showDocumentError('Nama dokumen tidak boleh duplikat.');
            return false;
        }

        hideDocumentError();
        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH DOKUMEN
    |--------------------------------------------------------------------------
    */

    if (addDocumentButton && documentInput && editContainer) {
        addDocumentButton.addEventListener('click', function (event) {
            event.preventDefault();

            const name = documentInput.value.trim();

            if (!name) {
                showDocumentError('Nama dokumen wajib diisi.');
                documentInput.focus();
                return;
            }

            if (name.length > 30) {
                showDocumentError('Nama dokumen maksimal 30 karakter.');
                documentInput.focus();
                return;
            }

            if (getDocumentInputs().length >= 10) {
                showDocumentError('Maksimal 10 syarat dokumen.');
                return;
            }

            const duplicate = getDocumentInputs().some(function (input) {
                return input.value.trim().toLowerCase() === name.toLowerCase();
            });

            if (duplicate) {
                showDocumentError('Dokumen tersebut sudah ditambahkan.');
                documentInput.focus();
                return;
            }

            editContainer.appendChild(createDocumentBadge(name));

            documentInput.value = '';

            hideDocumentError();
            refreshViewDocuments();
            documentInput.focus();
        });

        documentInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                addDocumentButton.click();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS DOKUMEN
    |--------------------------------------------------------------------------
    */

    if (editContainer) {
        editContainer.addEventListener('click', function (event) {
            const button = event.target.closest('.remove-document');

            if (!button) return;

            event.preventDefault();

            button.closest('.doc-badge')?.remove();

            refreshViewDocuments();
            hideDocumentError();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | PETA LEAFLET
    |--------------------------------------------------------------------------
    */

    function createBaseMap(element) {
        if (!element || typeof L === 'undefined') {
            return null;
        }

        const map = L.map(element).setView(DEFAULT_POSITION, 12);

        L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19
            }
        ).addTo(map);

        return map;
    }

    function initializeViewMap() {
        if (!viewMapElement) return;

        if (typeof L === 'undefined') {
            console.error('Leaflet belum dimuat.');
            return;
        }

        if (viewMap) {
            viewMap.invalidateSize();
            return;
        }

        viewMap = createBaseMap(viewMapElement);

        if (!viewMap) return;

        const position = validCoordinates(
            viewMapElement.dataset.latitude,
            viewMapElement.dataset.longitude
        );

        if (position) {
            viewMarker = L.marker(position).addTo(viewMap);
            viewMap.setView(position, 16);
        }
    }

    function initializeEditMap() {
        if (!editMapElement) return;

        if (typeof L === 'undefined') {
            console.error('Leaflet belum dimuat.');
            setLocationMessage('Peta gagal dimuat. Periksa koneksi internet.');
            return;
        }

        if (!editMap) {
            editMap = createBaseMap(editMapElement);

            if (!editMap) return;

            editMap.on('click', function (event) {
                updateEditMarker(
                    event.latlng.lat,
                    event.latlng.lng
                );

                setLocationMessage('Lokasi berhasil dipilih.');
            });

            const position = getCurrentCoordinates();

            if (position) {
                editMap.setView(position, 16);

                updateEditMarker(
                    position[0],
                    position[1],
                    false
                );
            }
        }

        requestAnimationFrame(function () {
            if (!editMap) return;

            editMap.invalidateSize();

            const position = getCurrentCoordinates();

            if (position) {
                editMap.setView(position, 16);
            }
        });
    }

    function updateEditMarker(
        latitude,
        longitude,
        shouldReverseGeocode = true
    ) {
        if (!editMap) return;

        const position = [
            Number(latitude),
            Number(longitude)
        ];

        if (!editMarker) {
            editMarker = L.marker(position, {
                draggable: true
            }).addTo(editMap);

            editMarker.on('dragend', function (event) {
                const point = event.target.getLatLng();

                updateCoordinateInputs(
                    point.lat,
                    point.lng
                );

                setLocationMessage('Lokasi berhasil diperbarui.');

                reverseGeocode(point.lat, point.lng);
            });
        } else {
            editMarker.setLatLng(position);
        }

        updateCoordinateInputs(latitude, longitude);

        if (shouldReverseGeocode) {
            reverseGeocode(latitude, longitude);
        }
    }

    async function reverseGeocode(latitude, longitude) {
        try {
            const url = new URL(
                'https://nominatim.openstreetmap.org/reverse'
            );

            url.search = new URLSearchParams({
                lat: latitude,
                lon: longitude,
                format: 'json'
            });

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error('Gagal mengambil alamat.');
            }

            const result = await response.json();

            if (result.display_name && addressInput) {
                addressInput.value = result.display_name;
            }
        } catch (error) {
            console.error('Reverse geocoding gagal:', error);
        }
    }

    async function searchJobLocation() {
        if (!searchInput || !searchButton) return;

        const query = searchInput.value.trim();

        if (!query) {
            setLocationMessage('Masukkan alamat yang ingin dicari.');
            searchInput.focus();
            return;
        }

        initializeEditMap();

        if (!editMap) {
            setLocationMessage('Peta belum berhasil dimuat.');
            return;
        }

        searchButton.disabled = true;
        setLocationMessage('Sedang mencari lokasi...');

        try {
            const url = new URL(
                'https://nominatim.openstreetmap.org/search'
            );

            url.search = new URLSearchParams({
                q: query,
                format: 'json',
                limit: '1',
                countrycodes: 'id'
            });

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error('Pencarian lokasi gagal.');
            }

            const results = await response.json();

            if (!results.length) {
                setLocationMessage('Lokasi tidak ditemukan.');
                return;
            }

            const result = results[0];
            const latitude = Number(result.lat);
            const longitude = Number(result.lon);

            editMap.setView([latitude, longitude], 17);

            updateEditMarker(
                latitude,
                longitude,
                false
            );

            if (result.display_name && addressInput) {
                addressInput.value = result.display_name;
            }

            setLocationMessage('Lokasi berhasil ditemukan.');

        } catch (error) {
            console.error('Pencarian lokasi gagal:', error);

            setLocationMessage(
                'Gagal mencari lokasi. Periksa koneksi internet.'
            );
        } finally {
            searchButton.disabled = false;
        }
    }

    if (searchButton) {
        searchButton.addEventListener('click', function (event) {
            event.preventDefault();
            searchJobLocation();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchJobLocation();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | GPS
    |--------------------------------------------------------------------------
    */

    if (gpsButton) {
        gpsButton.addEventListener('click', function (event) {
            event.preventDefault();

            if (!navigator.geolocation) {
                setLocationMessage(
                    'Browser tidak mendukung fitur lokasi.'
                );
                return;
            }

            gpsButton.disabled = true;

            setLocationMessage(
                'Sedang mengambil lokasi perangkat...'
            );

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;

                    initializeEditMap();

                    if (!editMap) {
                        setLocationMessage('Peta belum berhasil dimuat.');
                        gpsButton.disabled = false;
                        return;
                    }

                    editMap.setView([latitude, longitude], 17);

                    updateEditMarker(latitude, longitude);

                    setLocationMessage(
                        'Lokasi perangkat berhasil ditemukan.'
                    );

                    gpsButton.disabled = false;
                },

                function (error) {
                    let message =
                        'Tidak dapat memperoleh lokasi perangkat.';

                    if (error.code === 1) {
                        message =
                            'Izin lokasi ditolak. Aktifkan izin lokasi browser.';
                    } else if (error.code === 2) {
                        message =
                            'Informasi lokasi perangkat tidak tersedia.';
                    } else if (error.code === 3) {
                        message =
                            'Waktu pengambilan lokasi habis. Coba lagi.';
                    }

                    setLocationMessage(message);
                    gpsButton.disabled = false;
                },

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | SINKRONISASI PETA
    |--------------------------------------------------------------------------
    */

    function refreshViewLocation(job) {
        if (!viewMapElement) return;

        const latitude = job.latitude ?? '';
        const longitude = job.longitude ?? '';

        viewMapElement.dataset.latitude = latitude;
        viewMapElement.dataset.longitude = longitude;

        const position = validCoordinates(latitude, longitude);

        if (!viewMap) return;

        if (position) {
            if (viewMarker) {
                viewMarker.setLatLng(position);
            } else {
                viewMarker = L.marker(position).addTo(viewMap);
            }

            viewMap.setView(position, 16);
        } else {
            if (viewMarker) {
                viewMap.removeLayer(viewMarker);
                viewMarker = null;
            }

            viewMap.setView(DEFAULT_POSITION, 12);
        }

        requestAnimationFrame(function () {
            viewMap?.invalidateSize();
        });
    }

    function refreshEditLocation(job) {
        if (!latitudeInput || !longitudeInput) return;

        latitudeInput.value = job.latitude ?? '';
        longitudeInput.value = job.longitude ?? '';

        const position = validCoordinates(
            job.latitude,
            job.longitude
        );

        if (selectedLocationText) {
            selectedLocationText.textContent = position
                ? 'Latitude: ' + Number(job.latitude).toFixed(7) +
                  ' | Longitude: ' + Number(job.longitude).toFixed(7)
                : 'Belum ada lokasi yang dipilih.';
        }

        if (!editMap) return;

        if (position) {
            editMap.setView(position, 16);

            updateEditMarker(
                position[0],
                position[1],
                false
            );
        } else {
            if (editMarker) {
                editMap.removeLayer(editMarker);
                editMarker = null;
            }

            editMap.setView(DEFAULT_POSITION, 12);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT TANGGAL
    |--------------------------------------------------------------------------
    */

    function formatDeadline(value) {
        if (!value) {
            return 'Belum ditentukan';
        }

        let date;

        if (typeof value !== 'string') {
            value = String(value);
        }

        if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            const [year, month, day] = value.split('-').map(Number);
            date = new Date(year, month - 1, day);
        } else {
            date = new Date(value);
        }

        if (Number.isNaN(date.getTime())) {
            console.error('Format deadline tidak valid:', value);
            return 'Belum ditentukan';
        }

        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        }).format(date);
    }

    /*
    |--------------------------------------------------------------------------
    | MODE UBAH DAN LIHAT
    |--------------------------------------------------------------------------
    */

    function enterEditMode() {
        removeResponseMessage();

        page.querySelectorAll('.view-mode').forEach(function (element) {
            element.hidden = true;
        });

        page.querySelectorAll('.edit-mode').forEach(function (element) {
            element.hidden = false;
        });

        isEditMode = true;

        toggleButton.textContent = 'Simpan';
        toggleButton.classList.remove('btn-ubah');
        toggleButton.classList.add('btn-simpan');

        initializeEditMap();

        requestAnimationFrame(function () {
            editMap?.invalidateSize();
        });
    }

    function exitEditMode() {
        page.querySelectorAll('.edit-mode').forEach(function (element) {
            element.hidden = true;
        });

        page.querySelectorAll('.view-mode').forEach(function (element) {
            element.hidden = false;
        });

        isEditMode = false;

        toggleButton.textContent = 'Ubah';
        toggleButton.classList.remove('btn-simpan');
        toggleButton.classList.add('btn-ubah');

        requestAnimationFrame(function () {
            viewMap?.invalidateSize();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | MODAL KONFIRMASI
    |--------------------------------------------------------------------------
    */

    function openSaveModal() {
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');

        page.classList.add('modal-open');

        confirmButton.disabled = false;
        confirmButton.textContent = 'Ya, Simpan';

        modal.querySelector('.modal-card')?.focus();
    }

    function closeSaveModal() {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');

        page.classList.remove('modal-open');
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI FORM
    |--------------------------------------------------------------------------
    */

    function validateBeforeConfirmation() {
        if (!form.reportValidity()) {
            return false;
        }

        if (!validateDocuments()) {
            const documentSection =
                editContainer?.closest('.form-group');

            documentInput?.focus();

            documentSection?.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            return false;
        }

        const latitude = latitudeInput?.value.trim() || '';
        const longitude = longitudeInput?.value.trim() || '';

        if ((latitude && !longitude) || (!latitude && longitude)) {
            showResponseCard(
                'Latitude dan longitude harus diisi bersamaan.',
                'error'
            );
            return false;
        }

        if (
            latitude &&
            longitude &&
            !validCoordinates(latitude, longitude)
        ) {
            showResponseCard(
                'Koordinat lokasi tidak valid. Pilih kembali lokasi pada peta.',
                'error'
            );
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE TAMPILAN DARI SERVER
    |--------------------------------------------------------------------------
    */

    function updateViewFromServer(job) {
        if (!job || typeof job !== 'object') {
            throw new Error('Data lowongan dari server tidak valid.');
        }

        const title = document.getElementById('view-nama');
        const description = document.getElementById('view-deskripsi');
        const quota = document.getElementById('view-batas');
        const deadline = document.getElementById('view-deadline');
        const salary = document.getElementById('view-gaji');
        const address = document.getElementById('view-alamat');
        const status = document.getElementById('view-status');

        if (title) {
            title.textContent = job.title ?? '';
        }

        if (description) {
            description.textContent =
                job.description || 'Belum ada deskripsi.';
        }

        if (quota) {
            quota.textContent = job.quota ?? '';
        }

        if (deadline) {
            deadline.textContent = formatDeadline(job.deadline);
        }

        if (salary) {
            salary.textContent = job.salary || 'Belum ditentukan';
        }

        if (address) {
            address.textContent = job.address || 'Belum ditentukan';
        }

        if (status) {
            const isActive =
                job.status === true ||
                job.status === 1 ||
                job.status === '1';

            status.textContent = isActive ? 'Aktif' : 'Nonaktif';

            status.classList.toggle('status-aktif', isActive);
            status.classList.toggle('status-nonaktif', !isActive);
        }

        // Wajib menggunakan daftar dokumen terbaru dari server.
        const documentsUpdated = replaceDocumentsFromServer(
            job.syarat_dokumen
        );

        if (!documentsUpdated) {
            throw new Error(
                'Daftar syarat dokumen terbaru tidak diterima dari server.'
            );
        }

        refreshEditLocation(job);
        refreshViewLocation(job);
    }

    /*
    |--------------------------------------------------------------------------
    | EVENT TOMBOL UBAH / SIMPAN
    |--------------------------------------------------------------------------
    */

    toggleButton.addEventListener('click', function (event) {
        event.preventDefault();

        if (isSubmitting) return;

        if (!isEditMode) {
            enterEditMode();
            return;
        }

        if (!validateBeforeConfirmation()) {
            return;
        }

        openSaveModal();
    });

    cancelButton.addEventListener('click', function (event) {
        event.preventDefault();

        if (isSubmitting) return;

        closeSaveModal();
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal && !isSubmitting) {
            closeSaveModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape' &&
            !modal.hidden &&
            !isSubmitting
        ) {
            closeSaveModal();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | SIMPAN KE DATABASE
    |--------------------------------------------------------------------------
    */

    confirmButton.addEventListener('click', async function (event) {
        event.preventDefault();

        if (isSubmitting) return;

        if (!validateBeforeConfirmation()) {
            return;
        }

        isSubmitting = true;

        confirmButton.disabled = true;
        cancelButton.disabled = true;
        confirmButton.textContent = 'Menyimpan...';

        try {
            const formData = new FormData(form);

            formData.set('_method', 'PUT');

            // Pastikan data dokumen yang dikirim berasal dari badge terbaru.
            formData.delete('dokumen[]');

            getDocumentInputs().forEach(function (input) {
                formData.append(
                    'dokumen[]',
                    input.value.trim()
                );
            });

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const contentType =
                response.headers.get('content-type') || '';

            let data = {};

            if (contentType.includes('application/json')) {
                data = await response.json();
            }

            if (!response.ok) {
                if (response.status === 422) {
                    const errors = Object.values(
                        data.errors || {}
                    ).flat();

                    showResponseCard(
                        errors.length
                            ? errors
                            : [
                                data.message ||
                                'Periksa kembali data yang dimasukkan.'
                            ],
                        'error'
                    );

                } else if (response.status === 419) {
                    showResponseCard(
                        'Sesi atau token keamanan kedaluwarsa. Muat ulang halaman.',
                        'error'
                    );

                } else if (response.status === 403) {
                    showResponseCard(
                        'Anda tidak memiliki izin untuk mengubah lowongan ini.',
                        'error'
                    );

                } else {
                    showResponseCard(
                        data.message ||
                        `Gagal menyimpan perubahan (HTTP ${response.status}).`,
                        'error'
                    );
                }

                return;
            }

            if (!contentType.includes('application/json')) {
                throw new Error(
                    'Server tidak mengembalikan JSON. Periksa controller update.'
                );
            }

            if (!data.job) {
                throw new Error(
                    'Data lowongan terbaru tidak ditemukan dalam respons server.'
                );
            }

            // Perbarui seluruh tampilan menggunakan data terbaru dari server.
            updateViewFromServer(data.job);

            closeSaveModal();
            exitEditMode();

            showResponseCard(
                data.message || 'Perubahan lowongan berhasil disimpan!',
                'success'
            );

        } catch (error) {
            console.error('Gagal menyimpan lowongan:', error);

            showResponseCard(
                error.message ||
                'Terjadi gangguan saat menyimpan perubahan.',
                'error'
            );

        } finally {
            isSubmitting = false;

            confirmButton.disabled = false;
            cancelButton.disabled = false;

            confirmButton.textContent = 'Ya, Simpan';
        }
    });

    /*
    |--------------------------------------------------------------------------
    | RESIZE PETA
    |--------------------------------------------------------------------------
    */

    window.addEventListener('resize', function () {
        viewMap?.invalidateSize();

        if (editMap && isEditMode) {
            editMap.invalidateSize();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | INISIALISASI
    |--------------------------------------------------------------------------
    */

    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');

    page.classList.remove('modal-open');

    toggleButton.type = 'button';
    confirmButton.type = 'button';
    cancelButton.type = 'button';

    refreshViewDocuments();
    initializeViewMap();

});
