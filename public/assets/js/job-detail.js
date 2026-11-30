import { getJobById } from "./jobskuy-store.js";
import { createInteractiveMap } from "./maps-helper.js";

const FALLBACK_COORDS = { lat: -6.3088, lng: 106.8256 };

const dom = {
    btnBack: document.getElementById("btnBack"),
    statusBadge: document.getElementById("statusBadge"),
    loadingBox: document.getElementById("loadingBox"),
    errorBox: document.getElementById("errorBox"),
    errorMessage: document.getElementById("errorMessage"),
    detailContent: document.getElementById("detailContent"),
    jobPhoto: document.getElementById("jobPhoto"),
    distanceBadge: document.getElementById("distanceBadge"),
    jobTitle: document.getElementById("jobTitle"),
    jobQuota: document.getElementById("jobQuota"),
    jobSalary: document.getElementById("jobSalary"),
    jobDescription: document.getElementById("jobDescription"),
    jobDocs: document.getElementById("jobDocs"),
    jobCoordsText: document.getElementById("jobCoordsText"),
    detailMapCanvas: document.getElementById("detailMapCanvas"),
    btnApplyJob: document.getElementById("btnApplyJob"),
    applyFeedback: document.getElementById("applyFeedback"),
};

function getJobIdFromUrl() {
    const params = new URLSearchParams(window.location.search);
    return params.get("id")?.trim() || "";
}

function calculateDistanceKm(lat1, lng1, lat2, lng2) {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371;

    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);

    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
        Math.sin(dLng / 2) * Math.sin(dLng / 2);

    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

function formatDistanceLabel(distanceKm) {
    if (distanceKm === null || Number.isNaN(distanceKm)) return "Jarak tidak tersedia";
    if (distanceKm < 1) {
        return `${Math.round(distanceKm * 1000)} m (${distanceKm.toFixed(2)} Km)`;
    }
    return `${distanceKm.toFixed(1)} Km dari lokasi Anda`;
}

function formatRupiah(nominal) {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0,
    }).format(nominal || 0);
}

function showErrorState(message) {
    dom.loadingBox.classList.add("hidden");
    dom.detailContent.classList.add("hidden");
    dom.errorBox.classList.remove("hidden");
    dom.errorMessage.textContent = message;
    dom.statusBadge.textContent = "Tidak Aktif";
    dom.statusBadge.className = "bg-red-50 text-danger border border-red-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full";
}

function updateDistanceWithUserGps(jobLat, jobLng) {
    if (typeof jobLat !== "number" || typeof jobLng !== "number") {
        dom.distanceBadge.textContent = "Lokasi belum diatur";
        return;
    }

    const applyDistance = (userLat, userLng) => {
        const km = calculateDistanceKm(userLat, userLng, jobLat, jobLng);
        dom.distanceBadge.textContent = formatDistanceLabel(km);
    };

    if (!navigator.geolocation) {
        applyDistance(FALLBACK_COORDS.lat, FALLBACK_COORDS.lng);
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => applyDistance(pos.coords.latitude, pos.coords.longitude),
        () => applyDistance(FALLBACK_COORDS.lat, FALLBACK_COORDS.lng),
        { enableHighAccuracy: true, timeout: 8000 }
    );
}

async function renderJobDetail(job) {
    dom.loadingBox.classList.add("hidden");
    dom.errorBox.classList.add("hidden");
    dom.detailContent.classList.remove("hidden");

    const isClosed = Boolean(job.isClosed);
    dom.statusBadge.textContent = isClosed ? "Ditutup" : "Dibuka";
    dom.statusBadge.className = isClosed
        ? "bg-red-50 text-danger border border-red-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full"
        : "bg-emerald-50 text-success border border-emerald-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full";

    dom.jobPhoto.src = job.foto;
    dom.jobPhoto.alt = `Foto ${job.judul}`;
    dom.jobTitle.textContent = job.judul;
    dom.jobQuota.textContent = `Kuota: ${Number(job.kuota) || 0}`;
    dom.jobSalary.textContent = `${formatRupiah(job.gaji?.min)} - ${formatRupiah(job.gaji?.max)}`;
    dom.jobDescription.textContent = job.deskripsi || "-";

    dom.jobDocs.innerHTML = "";
    const docs = Array.isArray(job.syaratDokumen) ? job.syaratDokumen : [];
    if (docs.length === 0) {
        const emptyDoc = document.createElement("span");
        emptyDoc.className = "text-xs text-n-500";
        emptyDoc.textContent = "Tidak ada syarat dokumen tambahan.";
        dom.jobDocs.appendChild(emptyDoc);
    } else {
        docs.forEach((docName) => {
            const chip = document.createElement("span");
            chip.className = "bg-primary-pale text-primary text-xs font-semibold px-3 py-1 rounded-full border border-blue-200";
            chip.textContent = docName;
            dom.jobDocs.appendChild(chip);
        });
    }

    const lat = job.lokasi?.latitude;
    const lng = job.lokasi?.longitude;
    if (typeof lat === "number" && typeof lng === "number") {
        dom.jobCoordsText.textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
        await createInteractiveMap({
            container: dom.detailMapCanvas,
            lat,
            lng,
            zoom: 15,
            draggable: false,
        });
        updateDistanceWithUserGps(lat, lng);
    } else {
        dom.jobCoordsText.textContent = "Koordinat tidak tersedia";
        dom.distanceBadge.textContent = "Lokasi tidak tersedia";
    }

    if (isClosed) {
        dom.btnApplyJob.disabled = true;
        dom.btnApplyJob.textContent = "Lowongan Sudah Ditutup";
    }
}

async function loadJobDetail() {
    const jobId = getJobIdFromUrl();
    if (!jobId) {
        showErrorState("Parameter ID lowongan tidak ditemukan di URL.");
        return;
    }

    try {
        const job = await getJobById(jobId);
        if (!job) {
            showErrorState(`Lowongan dengan ID "${jobId}" tidak ditemukan.`);
            return;
        }
        await renderJobDetail(job);
    } catch (err) {
        showErrorState(`Gagal memuat detail lowongan: ${err.message}`);
    }
}

dom.btnBack.addEventListener("click", () => {
    window.location.href = "home.html";
});

dom.btnApplyJob.addEventListener("click", () => {
    dom.applyFeedback.classList.remove("hidden");
    dom.btnApplyJob.disabled = true;
    dom.btnApplyJob.textContent = "Sudah Dilamar";
});

loadJobDetail();