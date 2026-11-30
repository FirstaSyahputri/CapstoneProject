import { createJobRecord } from "./jobskuy-store.js";
import { createInteractiveMap, searchAddressCoords } from "./maps-helper.js";

const DEFAULT_LAT = -6.3088;
const DEFAULT_LNG = 106.8256;

let mapController = null;

const dom = {
    form: document.getElementById("jobForm"),
    btnBackHeader: document.getElementById("btnBackHeader"),
    btnModalOk: document.getElementById("btnModalOk"),
    photoPreviewBox: document.getElementById("photoPreviewBox"),
    photoPreview: document.getElementById("photoPreview"),
    photoPlaceholder: document.getElementById("photoPlaceholder"),
    fotoInput: document.getElementById("fotoInput"),
    fotoBase64: document.getElementById("fotoBase64"),
    judul: document.getElementById("judul"),
    deskripsi: document.getElementById("deskripsi"),
    docInput: document.getElementById("docInput"),
    btnAddDoc: document.getElementById("btnAddDoc"),
    documentBadgeList: document.getElementById("documentBadgeList"),
    kuota: document.getElementById("kuota"),
    gajiMin: document.getElementById("gajiMin"),
    gajiMax: document.getElementById("gajiMax"),
    btnGetLocation: document.getElementById("btnGetLocation"),
    addressSearchInput: document.getElementById("addressSearchInput"),
    btnSearchAddress: document.getElementById("btnSearchAddress"),
    mapCanvas: document.getElementById("mapCanvas"),
    latInput: document.getElementById("latInput"),
    lngInput: document.getElementById("lngInput"),
    locationStatus: document.getElementById("locationStatus"),
    errorAlert: document.getElementById("errorAlert"),
    btnSubmit: document.getElementById("btnSubmit"),
    successModal: document.getElementById("successModal"),
};

function syncMarkerFromInputs() {
    const lat = parseFloat(dom.latInput.value.trim());
    const lng = parseFloat(dom.lngInput.value.trim());

    if (!Number.isNaN(lat) && !Number.isNaN(lng) && mapController) {
        mapController.setPosition(lat, lng, true);
    }
}

async function initMap() {
    const initialLat = parseFloat(dom.latInput.value) || DEFAULT_LAT;
    const initialLng = parseFloat(dom.lngInput.value) || DEFAULT_LNG;

    mapController = await createInteractiveMap({
        container: dom.mapCanvas,
        lat: initialLat,
        lng: initialLng,
        zoom: 15,
        draggable: true,
        onEngineReady: (engine) => {
            const label = engine === "google" ? "Google Maps API aktif" : "Peta interaktif (OpenStreetMap) aktif";
            dom.locationStatus.textContent = `${label} — klik peta atau geser pin.`;
        },
        onLocationChange: (lat, lng) => {
            dom.latInput.value = Number(lat).toFixed(6);
            dom.lngInput.value = Number(lng).toFixed(6);
            dom.locationStatus.textContent = `Koordinat dipilih: ${Number(lat).toFixed(4)}, ${Number(lng).toFixed(4)}`;
        },
    });
}

async function handleSearchAddress() {
    const queryText = dom.addressSearchInput.value.trim();
    if (!queryText) return;

    dom.locationStatus.textContent = `Mencari "${queryText}"...`;
    dom.btnSearchAddress.disabled = true;

    try {
        const found = await searchAddressCoords(queryText);
        if (!found) {
            dom.locationStatus.textContent = "Lokasi tidak ditemukan. Coba kata kunci lain atau geser pin.";
            return;
        }

        dom.latInput.value = found.lat.toFixed(6);
        dom.lngInput.value = found.lng.toFixed(6);
        mapController?.setPosition(found.lat, found.lng, true);
        dom.locationStatus.textContent = `Lokasi ditemukan: ${found.label}`;
    } catch {
        dom.locationStatus.textContent = "Gagal mencari alamat. Silakan klik peta secara manual.";
    } finally {
        dom.btnSearchAddress.disabled = false;
    }
}

function getLocation() {
    dom.locationStatus.textContent = "Mendeteksi posisi GPS...";

    if (!navigator.geolocation) {
        dom.locationStatus.textContent = "Geolocation tidak didukung browser ini.";
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            dom.latInput.value = lat.toFixed(6);
            dom.lngInput.value = lng.toFixed(6);
            mapController?.setPosition(lat, lng, true);
            dom.locationStatus.textContent = `GPS Berhasil Didapat: ${lat.toFixed(4)}, ${lng.toFixed(4)}`;
        },
        () => {
            dom.locationStatus.textContent = "Gagal membaca GPS. Menggunakan koordinat aktif.";
        }
    );
}

function previewImage(e) {
    const file = e.target.files?.[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = (evt) => {
        const result = evt.target?.result;
        if (typeof result !== "string") return;

        dom.photoPreview.src = result;
        dom.photoPreview.classList.remove("hidden");
        dom.photoPlaceholder.classList.add("hidden");
        dom.fotoBase64.value = result;
    };
    reader.readAsDataURL(file);
}

function createDocBadgeElement(labelText) {
    const badge = document.createElement("span");
    badge.className = "doc-badge inline-flex items-center gap-1.5 bg-primary-pale text-primary text-xs px-3 py-1 rounded-full font-medium border border-blue-200";

    const labelSpan = document.createElement("span");
    labelSpan.className = "doc-label";
    labelSpan.textContent = labelText;

    const removeBtn = document.createElement("button");
    removeBtn.type = "button";
    removeBtn.className = "btn-remove-doc hover:text-danger font-bold";
    removeBtn.setAttribute("aria-label", `Hapus ${labelText}`);
    removeBtn.innerHTML = "&times;";

    badge.append(labelSpan, removeBtn);
    return badge;
}

function addDocumentRequirement() {
    const value = dom.docInput.value.trim();
    if (!value) return;

    dom.documentBadgeList.appendChild(createDocBadgeElement(value));
    dom.docInput.value = "";
    dom.docInput.focus();
}

function getSelectedDocuments() {
    const labels = dom.documentBadgeList.querySelectorAll(".doc-badge .doc-label");
    return Array.from(labels)
        .map((el) => el.textContent.trim())
        .filter(Boolean);
}

function showError(message) {
    dom.errorAlert.textContent = message;
    dom.errorAlert.classList.remove("hidden");
}

function clearError() {
    dom.errorAlert.textContent = "";
    dom.errorAlert.classList.add("hidden");
}

function validateFormData(data) {
    if (!data.foto) return "Foto lokasi kerja wajib diunggah.";
    if (!data.judul || !data.deskripsi) return "Nama pekerjaan dan deskripsi tidak boleh kosong.";
    if (data.syaratDokumen.length === 0) return "Syarat dokumen tidak boleh kosong (minimal 1 jenis).";
    if (Number.isNaN(data.kuota) || data.kuota <= 0) return "Batas maksimal pelamar (kuota) harus lebih dari 0.";
    if (data.gajiMin <= 0 || data.gajiMax <= 0) return "Rentang gaji harus diisi dengan benar.";
    if (data.gajiMax < data.gajiMin) return "Gaji maksimum tidak boleh lebih kecil dari gaji minimum.";
    return null;
}

async function handleFormSubmit(event) {
    event.preventDefault();
    clearError();

    const parsedLat = parseFloat(dom.latInput.value);
    const parsedLng = parseFloat(dom.lngInput.value);

    const formPayload = {
        judul: dom.judul.value.trim(),
        deskripsi: dom.deskripsi.value.trim(),
        kuota: parseInt(dom.kuota.value, 10),
        gajiMin: parseInt(dom.gajiMin.value, 10) || 0,
        gajiMax: parseInt(dom.gajiMax.value, 10) || 0,
        foto: dom.fotoBase64.value,
        lat: Number.isNaN(parsedLat) ? DEFAULT_LAT : parsedLat,
        lng: Number.isNaN(parsedLng) ? DEFAULT_LNG : parsedLng,
        syaratDokumen: getSelectedDocuments(),
    };

    const validationError = validateFormData(formPayload);
    if (validationError) {
        showError(validationError);
        return;
    }

    dom.btnSubmit.disabled = true;
    dom.btnSubmit.textContent = "Menyimpan...";

    try {
        await createJobRecord(formPayload);
        dom.successModal.classList.remove("hidden");
    } catch (err) {
        showError(`Gagal menyimpan lowongan: ${err.message}`);
    } finally {
        dom.btnSubmit.disabled = false;
        dom.btnSubmit.textContent = "Pasang Lowongan";
    }
}

function goBack() {
    window.location.href = "home.html";
}

dom.btnBackHeader.addEventListener("click", goBack);
dom.btnModalOk.addEventListener("click", goBack);
dom.photoPreviewBox.addEventListener("click", () => dom.fotoInput.click());
dom.fotoInput.addEventListener("change", previewImage);
dom.btnAddDoc.addEventListener("click", addDocumentRequirement);

dom.docInput.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
        e.preventDefault();
        addDocumentRequirement();
    }
});

dom.documentBadgeList.addEventListener("click", (e) => {
    const removeBtn = e.target.closest(".btn-remove-doc");
    if (removeBtn) {
        removeBtn.closest(".doc-badge")?.remove();
    }
});

dom.btnGetLocation.addEventListener("click", getLocation);
dom.btnSearchAddress.addEventListener("click", handleSearchAddress);
dom.addressSearchInput.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
        e.preventDefault();
        handleSearchAddress();
    }
});
dom.latInput.addEventListener("input", syncMarkerFromInputs);
dom.lngInput.addEventListener("input", syncMarkerFromInputs);
dom.form.addEventListener("submit", handleFormSubmit);

initMap();