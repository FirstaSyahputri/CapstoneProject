import { collection, query, where, onSnapshot } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-firestore.js";
import { db } from "./firebase-config.js";

// Fallback koordinat default (Jakarta Selatan) jika izin GPS ditolak
const FALLBACK_COORDS = { lat: -6.3088, lng: 106.8256 };

let userCoords = { ...FALLBACK_COORDS };
let allJobs = [];

const dom = {
    userLocationText: document.getElementById("userLocationText"),
    btnRefreshGps: document.getElementById("btnRefreshGps"),
    searchInput: document.getElementById("searchInput"),
    btnClearSearch: document.getElementById("btnClearSearch"),
    jobCountText: document.getElementById("jobCountText"),
    sortByNearest: document.getElementById("sortByNearest"),
    jobListContainer: document.getElementById("jobListContainer"),
    emptyState: document.getElementById("emptyState"),
    emptyTitle: document.getElementById("emptyTitle"),
    emptySubtitle: document.getElementById("emptySubtitle"),
};

/**
 * Hitung jarak antara 2 koordinat (lat, lng) dalam satuan Kilometer (Rumus Haversine)
 */
function calculateDistanceKm(lat1, lng1, lat2, lng2) {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371; // Radius bumi dalam Km

    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);

    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
        Math.sin(dLng / 2) * Math.sin(dLng / 2);

    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

function formatRupiah(nominal) {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0,
    }).format(nominal || 0);
}

function formatDistanceLabel(distanceKm) {
    if (distanceKm === null || Number.isNaN(distanceKm)) return "Jarak tidak diketahui";
    if (distanceKm < 1) {
        return `${Math.round(distanceKm * 1000)} m (${distanceKm.toFixed(2)} Km)`;
    }
    return `${distanceKm.toFixed(1)} Km`;
}

/**
 * Ambil lokasi GPS pencari kerja
 */
function detectUserLocation() {
    dom.userLocationText.textContent = "Mendeteksi lokasi GPS Anda...";

    if (!navigator.geolocation) {
        dom.userLocationText.textContent = `GPS tidak didukung (Default: ${FALLBACK_COORDS.lat}, ${FALLBACK_COORDS.lng})`;
        renderFilteredJobs();
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            userCoords = {
                lat: pos.coords.latitude,
                lng: pos.coords.longitude,
            };
            dom.userLocationText.textContent = `Lokasi Anda: ${userCoords.lat.toFixed(4)}, ${userCoords.lng.toFixed(4)}`;
            renderFilteredJobs();
        },
        () => {
            userCoords = { ...FALLBACK_COORDS };
            dom.userLocationText.textContent = `GPS nonaktif (Default: ${FALLBACK_COORDS.lat}, ${FALLBACK_COORDS.lng})`;
            renderFilteredJobs();
        },
        { enableHighAccuracy: true, timeout: 8000 }
    );
}

/**
 * Buat elemen kartu lowongan (Padanan ViewHolder di RecyclerView)
 */
function createJobCard(job) {
    const card = document.createElement("article");
    card.className = "job-card bg-white rounded-2xl border border-n-300 shadow-sm overflow-hidden cursor-pointer";

    const gajiMin = job.gaji?.min ?? 0;
    const gajiMax = job.gaji?.max ?? 0;
    const syaratList = Array.isArray(job.syaratDokumen) ? job.syaratDokumen : [];

    card.innerHTML = `
        <div class="relative h-36 bg-n-100 overflow-hidden">
            <img src="${job.foto || "https://placehold.co/600x300?text=Lokasi+Kerja"}"
                 alt="Foto ${escapeHtml(job.judul)}"
                 class="w-full h-full object-cover">
            <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 bg-white/95 backdrop-blur-sm text-primary text-xs font-bold px-2.5 py-1 rounded-full shadow-sm border border-blue-100">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                </svg>
                ${escapeHtml(formatDistanceLabel(job.distanceKm))}
            </span>
        </div>

        <div class="p-4 space-y-2.5">
            <div class="flex items-start justify-between gap-2">
                <h2 class="text-base font-bold text-n-900 leading-snug">${escapeHtml(job.judul)}</h2>
                <span class="shrink-0 bg-emerald-50 text-success border border-emerald-200 text-[11px] font-bold px-2 py-0.5 rounded-full">
                    Kuota: ${Number(job.kuota) || 0}
                </span>
            </div>

            <p class="text-xs text-n-500 line-clamp-2">${escapeHtml(job.deskripsi)}</p>

            <div class="pt-1 flex items-center justify-between border-t border-n-100">
                <div>
                    <p class="text-[11px] text-n-500">Estimasi Gaji</p>
                    <p class="text-xs font-bold text-n-900">${formatRupiah(gajiMin)} - ${formatRupiah(gajiMax)}</p>
                </div>
                <div class="flex flex-wrap justify-end gap-1 max-w-[45%]">
                    ${syaratList.slice(0, 2).map((docName) => `
                        <span class="bg-primary-pale text-primary text-[10px] font-semibold px-2 py-0.5 rounded-full">
                            ${escapeHtml(docName)}
                        </span>
                    `).join("")}
                    ${syaratList.length > 2 ? `<span class="text-[10px] text-n-500 font-semibold">+${syaratList.length - 2}</span>` : ""}
                </div>
            </div>
        </div>
    `;

    card.addEventListener("click", () => {
        // Nanti arahkan ke halaman detail lowongan dengan query param jobId
        window.location.href = `job-detail.html?id=${encodeURIComponent(job.jobId)}`;
    });

    return card;
}

function escapeHtml(str) {
    return String(str ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

/**
 * Filter & Render daftar lowongan (Padanan TextWatcher + Adapter notifyDataSetChanged)
 */
function renderFilteredJobs() {
    const keyword = dom.searchInput.value.trim().toLowerCase();
    dom.btnClearSearch.classList.toggle("hidden", keyword.length === 0);

    // 1. Hitung jarak tiap lowongan terhadap posisi pengguna saat ini
    const enrichedJobs = allJobs.map((job) => {
        const jobLat = job.lokasi?.latitude;
        const jobLng = job.lokasi?.longitude;
        const distanceKm =
            typeof jobLat === "number" && typeof jobLng === "number"
                ? calculateDistanceKm(userCoords.lat, userCoords.lng, jobLat, jobLng)
                : null;

        return { ...job, distanceKm };
    });

    // 2. Filter berdasarkan kata kunci pencarian (judul atau deskripsi)
    const filtered = enrichedJobs.filter((job) => {
        if (!keyword) return true;
        const judulMatch = (job.judul || "").toLowerCase().includes(keyword);
        const deskripsiMatch = (job.deskripsi || "").toLowerCase().includes(keyword);
        return judulMatch || deskripsiMatch;
    });

    // 3. Urutkan dari jarak terdekat jika dicentang
    if (dom.sortByNearest.checked) {
        filtered.sort((a, b) => (a.distanceKm ?? Infinity) - (b.distanceKm ?? Infinity));
    }

    // 4. Render ke container
    dom.jobListContainer.innerHTML = "";
    dom.jobCountText.textContent = `Menampilkan ${filtered.length} lowongan`;

    if (filtered.length === 0) {
        dom.emptyState.classList.remove("hidden");
        dom.emptyTitle.textContent = keyword
            ? `Lowongan "${dom.searchInput.value.trim()}" tidak ditemukan`
            : "Belum ada lowongan aktif";
        dom.emptySubtitle.textContent = keyword
            ? "Coba gunakan kata kunci lain yang lebih umum."
            : "Lowongan baru yang dipasang akan langsung muncul di sini.";
        return;
    }

    dom.emptyState.classList.add("hidden");
    const fragment = document.createDocumentFragment();
    filtered.forEach((job) => fragment.appendChild(createJobCard(job)));
    dom.jobListContainer.appendChild(fragment);
}

/**
 * Listener Real-time Firestore pada koleksi "jobs"
 */
function subscribeToJobsRealtime() {
    const jobsQuery = query(
        collection(db, "jobs"),
        where("isClosed", "==", false)
    );

    onSnapshot(
        jobsQuery,
        (snapshot) => {
            allJobs = snapshot.docs.map((docSnap) => ({
                jobId: docSnap.id,
                ...docSnap.data(),
            }));
            renderFilteredJobs();
        },
        (error) => {
            dom.jobCountText.textContent = "Gagal memuat lowongan";
            dom.emptyState.classList.remove("hidden");
            dom.emptyTitle.textContent = "Terjadi kesalahan koneksi";
            dom.emptySubtitle.textContent = error.message;
        }
    );
}

// Event Listeners
dom.btnRefreshGps.addEventListener("click", detectUserLocation);
dom.searchInput.addEventListener("input", renderFilteredJobs);
dom.sortByNearest.addEventListener("change", renderFilteredJobs);
dom.btnClearSearch.addEventListener("click", () => {
    dom.searchInput.value = "";
    renderFilteredJobs();
    dom.searchInput.focus();
});

// Inisialisasi
detectUserLocation();
subscribeToJobsRealtime();