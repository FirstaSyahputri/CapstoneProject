
const form = document.getElementById('formLowongan');
const namaInput = document.getElementById('namaPekerjaan');
const deskripsiInput = document.getElementById('deskripsi');
const alamatInput = document.getElementById('alamat');
const kuotaInput = document.getElementById('kuota');
const gajiInput = document.getElementById('gaji');
const statusInput = document.getElementById('status');
const inputDokumen = document.getElementById('inputDokumen');
const dokumenList = document.getElementById('dokumenList');
const modal = document.getElementById('modalSukses');
const btnTambah = document.getElementById('btnTambah');
const btnOk = document.getElementById('btnOk');

const MAKS_DOKUMEN = 10;

// Ambil dokumen dari Blade agar data tetap terisi setelah validasi gagal.
const dokumenAwal = document.querySelectorAll('#dokumenAwal span');

let dokumen = dokumenAwal.length
    ? Array.from(dokumenAwal, el => el.textContent.trim()).filter(Boolean)
    : ['Ijazah', 'SKCK'];

/* ---------- Fungsi bantu ---------- */
function setError(el, pesan) {
    const field = el.closest('.field');

    if (!field) return;

    const error = field.querySelector('.error');

    if (error) {
        error.textContent = pesan;
    }

    el.classList.toggle('invalid', pesan !== '');
}

/* ---------- Fitur dokumen dinamis ---------- */
function renderDokumen() {
    dokumenList.innerHTML = '';

    dokumen.forEach(function (nama, index) {
        const chip = document.createElement('span');
        chip.className = 'chip';

        const teks = document.createElement('span');
        teks.textContent = nama;

        const hapus = document.createElement('button');
        hapus.type = 'button';
        hapus.textContent = '×';
        hapus.setAttribute('aria-label', 'Hapus ' + nama);

        hapus.addEventListener('click', function () {
            dokumen.splice(index, 1);
            renderDokumen();
            setError(inputDokumen, '');
        });

        chip.append(teks, hapus);
        dokumenList.appendChild(chip);
    });
}

function tambahDokumen() {
    const nama = inputDokumen.value.trim();

    if (nama === '') {
        setError(inputDokumen, 'Nama dokumen tidak boleh kosong.');
        return;
    }

    if (nama.length > 30) {
        setError(inputDokumen, 'Nama dokumen maksimal 30 karakter.');
        return;
    }

    const sudahAda = dokumen.some(function (item) {
        return item.toLowerCase() === nama.toLowerCase();
    });

    if (sudahAda) {
        setError(inputDokumen, 'Dokumen "' + nama + '" sudah ditambahkan.');
        return;
    }

    if (dokumen.length >= MAKS_DOKUMEN) {
        setError(inputDokumen, 'Maksimal ' + MAKS_DOKUMEN + ' dokumen.');
        return;
    }

    dokumen.push(nama);
    inputDokumen.value = '';

    setError(inputDokumen, '');
    renderDokumen();
}

btnTambah.addEventListener('click', tambahDokumen);

inputDokumen.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        tambahDokumen();
    }
});

function validasiLokasi() {
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const locationError = document.getElementById('locationError');

    const lat = Number(latitudeInput.value);
    const lng = Number(longitudeInput.value);

    const valid =
        latitudeInput.value !== '' &&
        longitudeInput.value !== '' &&
        Number.isFinite(lat) &&
        Number.isFinite(lng) &&
        lat >= -90 && lat <= 90 &&
        lng >= -180 && lng <= 180;

    if (!valid) {
        locationError.textContent =
            'Silakan tentukan dan konfirmasi lokasi tempat kerja pada peta.';
        return false;
    }

    locationError.textContent = '';
    return true;
}

/* ---------- US-08: PEMILIHAN TITIK LOKASI RECRUITER ---------- */

document.addEventListener('DOMContentLoaded', function () {

    const mapElement = document.getElementById(
        'recruiterLocationMap'
    );

    if (!mapElement || typeof L === 'undefined') return;

    const modal = document.getElementById('locationPickerModal');

    const openButton = document.getElementById('openLocationPicker');
    const closeButton = document.getElementById('closeLocationPicker');

    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');

    const previewLatitude = document.getElementById('previewLatitude');
    const previewLongitude = document.getElementById('previewLongitude');

    const selectedText = document.getElementById('selectedLocationText');

    const confirmButton = document.getElementById('confirmLocation');
    const locationError = document.getElementById('locationError');

    const defaultPosition = [-6.200000, 106.816666];

    const savedLat = Number(latitudeInput.value);
    const savedLng = Number(longitudeInput.value);

    let selectedPosition = (
        latitudeInput.value !== '' &&
        longitudeInput.value !== '' &&
        Number.isFinite(savedLat) &&
        Number.isFinite(savedLng) &&
        Math.abs(savedLat) <= 90 &&
        Math.abs(savedLng) <= 180
    ) ? [savedLat, savedLng] : null;

    let map = null;
    let marker = null;

    function updateCoordinates(lat, lng) {

        selectedPosition = [lat, lng];

        previewLatitude.textContent = lat.toFixed(7);
        previewLongitude.textContent = lng.toFixed(7);

        confirmButton.disabled = false;
    }

    function setMarker(lat, lng) {

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], {
                draggable: true
            }).addTo(map);

            marker.on('dragend', function (event) {
                const position = event.target.getLatLng();

                updateCoordinates(
                    position.lat,
                    position.lng
                );
            });
        }

        updateCoordinates(lat, lng);
    }

    function initializeMap() {

        if (map) {
            map.invalidateSize();
            return;
        }

        const initial = selectedPosition || defaultPosition;

        map = L.map('recruiterLocationMap').setView(
            initial,
            selectedPosition ? 16 : 12
        );

        L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19
            }
        ).addTo(map);

        map.on('click', function (event) {
            setMarker(
                event.latlng.lat,
                event.latlng.lng
            );
        });

        if (selectedPosition) {
            setMarker(
                selectedPosition[0],
                selectedPosition[1]
            );
        }
    }

    openButton.addEventListener('click', function () {

        modal.hidden = false;

        setTimeout(initializeMap, 100);

    });

    closeButton.addEventListener('click', function () {
        modal.hidden = true;
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.hidden = true;
        }
    });

    confirmButton.addEventListener('click', function () {

        if (!selectedPosition) return;

        const [lat, lng] = selectedPosition;

        latitudeInput.value = lat.toFixed(7);
        longitudeInput.value = lng.toFixed(7);

        selectedText.textContent =
            'Latitude ' + lat.toFixed(7) +
            ' | Longitude ' + lng.toFixed(7);

        locationError.textContent = '';

        modal.hidden = true;

    });

    // Lokasi GPS
    document.getElementById('useMyLocation')
        .addEventListener('click', function () {

            if (!navigator.geolocation) {
                alert('Browser tidak mendukung GPS.');
                return;
            }

            const button = this;

            button.disabled = true;

            navigator.geolocation.getCurrentPosition(

                function (position) {

                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    map.setView([lat, lng], 17);

                    setMarker(lat, lng);

                    button.disabled = false;

                },

                function (error) {

                    let message = 'Lokasi tidak tersedia.';

                    if (error.code === 1) {
                        message =
                            'Izin lokasi ditolak. Pilih titik secara manual.';
                    } else if (error.code === 2) {
                        message =
                            'Informasi lokasi tidak tersedia.';
                    } else if (error.code === 3) {
                        message =
                            'Waktu pengambilan lokasi habis.';
                    }

                    alert(message);

                    button.disabled = false;

                },

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );

        });

    // Pencarian tempat melalui Nominatim
    document.getElementById('searchLocationButton')
        .addEventListener('click', async function () {

            const query = document.getElementById(
                'locationSearch'
            ).value.trim();

            if (!query) return;

            const button = this;
            button.disabled = true;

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
                    throw new Error('Pencarian gagal.');
                }

                const results = await response.json();

                if (!results.length) {
                    alert('Lokasi tidak ditemukan.');
                    return;
                }

                const result = results[0];

                const lat = Number(result.lat);
                const lng = Number(result.lon);

                map.setView([lat, lng], 17);
                setMarker(lat, lng);

            } catch (error) {

                alert('Tidak dapat mencari lokasi saat ini.');

            } finally {

                button.disabled = false;

            }

        });

    if (selectedPosition) {

        selectedText.textContent =
            'Latitude ' + selectedPosition[0].toFixed(7) +
            ' | Longitude ' + selectedPosition[1].toFixed(7);

    }

});


/* ---------- Validasi ---------- */
function validasiNama() {
    const v = namaInput.value.trim();

    if (v === '') {
        setError(namaInput, 'Nama pekerjaan wajib diisi.');
        return false;
    }

    if (v.length < 3) {
        setError(namaInput, 'Minimal 3 karakter.');
        return false;
    }

    setError(namaInput, '');
    return true;
}

function validasiDeskripsi() {
    const v = deskripsiInput.value.trim();

    if (v === '') {
        setError(deskripsiInput, 'Deskripsi wajib diisi.');
        return false;
    }

    if (v.length < 10) {
        setError(deskripsiInput, 'Deskripsi minimal 10 karakter.');
        return false;
    }

    setError(deskripsiInput, '');
    return true;
}

function validasiAlamat() {
    if (alamatInput.value.trim() === '') {
        setError(alamatInput, 'Alamat wajib diisi.');
        return false;
    }

    setError(alamatInput, '');
    return true;
}

function validasiDokumen() {
    if (dokumen.length === 0) {
        setError(inputDokumen, 'Tambahkan minimal 1 syarat dokumen.');
        return false;
    }

    setError(inputDokumen, '');
    return true;
}

function validasiKuota() {
    const v = kuotaInput.value.trim();

    if (v === '') {
        setError(kuotaInput, 'Batas pelamar wajib diisi.');
        return false;
    }

    const angka = Number(v);

    if (!Number.isInteger(angka)) {
        setError(kuotaInput, 'Harus berupa bilangan bulat.');
        return false;
    }

    if (angka < 1) {
        setError(kuotaInput, 'Minimal 1 pelamar.');
        return false;
    }

    if (angka > 1000) {
        setError(kuotaInput, 'Maksimal 1000 pelamar.');
        return false;
    }

    setError(kuotaInput, '');
    return true;
}

function validasiGaji() {
    const v = gajiInput.value.trim();

    if (v === '') {
        setError(gajiInput, 'Rentang gaji wajib diisi.');
        return false;
    }

    if (!/\d/.test(v)) {
        setError(gajiInput, 'Gaji harus mengandung angka.');
        return false;
    }

    setError(gajiInput, '');
    return true;
}

/* ---------- Kirim form ke Laravel ---------- */
form.addEventListener('submit', function (e) {
    e.preventDefault();

    const hasil = [
        validasiNama(),
        validasiDeskripsi(),
        validasiAlamat(),
        validasiLokasi(),
        validasiDokumen(),
        validasiKuota(),
        validasiGaji()
    ];

    if (hasil.includes(false)) {
        const pertama = form.querySelector('.invalid');

        if (pertama) {
            pertama.focus();
        }

        return;
    }

    // Hapus input dokumen tersembunyi dari submit sebelumnya.
    form.querySelectorAll('input[name="dokumen[]"]').forEach(function (el) {
        el.remove();
    });

    // Kirim setiap dokumen sebagai array ke Laravel.
    dokumen.forEach(function (nama) {
        const hiddenInput = document.createElement('input');

        hiddenInput.type = 'hidden';
        hiddenInput.name = 'dokumen[]';
        hiddenInput.value = nama;

        form.appendChild(hiddenInput);
    });

    // Checkbox tidak dicentang akan dikirim sebagai status yang tidak ada.
    // Controller menangani kondisi tersebut dengan request->boolean('status').
    form.submit();
});

/* ---------- Modal sukses ---------- */
if (btnOk && modal) {
    btnOk.addEventListener('click', function () {
        window.location.href = '/recruiter/lowongan';
    });
}

/* ---------- Hilangkan pesan error saat mengetik ---------- */
[namaInput, deskripsiInput, alamatInput, kuotaInput, gajiInput].forEach(function (el) {
    el.addEventListener('input', function () {
        setError(el, '');
    });
});

inputDokumen.addEventListener('input', function () {
    setError(inputDokumen, '');
});


/* ---------- Inisialisasi ---------- */
renderDokumen();
