import { GOOGLE_MAPS_API_KEY, hasGoogleMapsApiKey } from "./firebase-config.js";

const LEAFLET_CSS_URL = "https://unpkg.com/leaflet@1.9.4/dist/leaflet.css";
const LEAFLET_JS_URL = "https://unpkg.com/leaflet@1.9.4/dist/leaflet.js";

let scriptLoadPromise = null;

function loadCssOnce(href) {
    if (document.querySelector(`link[href="${href}"]`)) return;
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = href;
    document.head.appendChild(link);
}

function loadScriptOnce(src, id) {
    if (scriptLoadPromise) return scriptLoadPromise;

    scriptLoadPromise = new Promise((resolve, reject) => {
        const existing = id ? document.getElementById(id) : null;
        if (existing) {
            if (existing.dataset.loaded === "true") {
                resolve();
                return;
            }
            existing.addEventListener("load", () => resolve(), { once: true });
            existing.addEventListener("error", () => reject(new Error(`Gagal memuat ${src}`)), { once: true });
            return;
        }

        const script = document.createElement("script");
        if (id) script.id = id;
        script.src = src;
        script.async = true;
        script.defer = true;

        script.addEventListener("load", () => {
            script.dataset.loaded = "true";
            resolve();
        }, { once: true });

        script.addEventListener("error", () => {
            reject(new Error(`Gagal memuat script peta: ${src}`));
        }, { once: true });

        document.head.appendChild(script);
    });

    return scriptLoadPromise;
}

async function ensureMapEngine() {
    if (hasGoogleMapsApiKey) {
        try {
            const gmapsUrl = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(GOOGLE_MAPS_API_KEY)}&v=weekly`;
            await loadScriptOnce(gmapsUrl, "google-maps-js-api");
            if (window.google?.maps) {
                return "google";
            }
        } catch {
            // Lanjut ke Leaflet jika Google Maps API gagal dimuat
        }
    }

    loadCssOnce(LEAFLET_CSS_URL);
    await loadScriptOnce(LEAFLET_JS_URL, "leaflet-js");
    return "leaflet";
}

/**
 * Inisialisasi peta interaktif (bisa klik/geser pin jika draggable = true)
 */
export async function createInteractiveMap({
    container,
    lat,
    lng,
    zoom = 15,
    draggable = false,
    onLocationChange = null,
    onEngineReady = null,
}) {
    const engine = await ensureMapEngine();
    if (onEngineReady) onEngineReady(engine);

    const startLat = Number(lat) || -6.3088;
    const startLng = Number(lng) || 106.8256;

    if (engine === "google") {
        const center = { lat: startLat, lng: startLng };
        const map = new window.google.maps.Map(container, {
            center,
            zoom,
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: false,
        });

        const marker = new window.google.maps.Marker({
            position: center,
            map,
            draggable,
        });

        const notify = (posLat, posLng) => {
            if (typeof onLocationChange === "function") {
                onLocationChange(posLat, posLng);
            }
        };

        if (draggable) {
            map.addListener("click", (e) => {
                if (!e.latLng) return;
                marker.setPosition(e.latLng);
                notify(e.latLng.lat(), e.latLng.lng());
            });

            marker.addListener("dragend", (e) => {
                if (!e.latLng) return;
                notify(e.latLng.lat(), e.latLng.lng());
            });
        }

        return {
            engine: "google",
            setPosition(nextLat, nextLng, shouldPan = true) {
                const nextPos = { lat: Number(nextLat), lng: Number(nextLng) };
                marker.setPosition(nextPos);
                if (shouldPan) map.panTo(nextPos);
            },
        };
    }

    // Fallback: Leaflet + OpenStreetMap
    container.innerHTML = "";
    const map = window.L.map(container).setView([startLat, startLng], zoom);

    window.L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap",
    }).addTo(map);

    const marker = window.L.marker([startLat, startLng], { draggable }).addTo(map);

    const notify = (posLat, posLng) => {
        if (typeof onLocationChange === "function") {
            onLocationChange(posLat, posLng);
        }
    };

    if (draggable) {
        map.on("click", (e) => {
            marker.setLatLng(e.latlng);
            notify(e.latlng.lat, e.latlng.lng);
        });

        marker.on("dragend", () => {
            const pos = marker.getLatLng();
            notify(pos.lat, pos.lng);
        });
    }

    setTimeout(() => map.invalidateSize(), 150);

    return {
        engine: "leaflet",
        setPosition(nextLat, nextLng, shouldPan = true) {
            const nextPos = [Number(nextLat), Number(nextLng)];
            marker.setLatLng(nextPos);
            if (shouldPan) map.setView(nextPos, map.getZoom());
        },
    };
}

/**
 * Cari koordinat dari nama tempat/alamat (Google Geocoder jika tersedia, fallback Nominatim)
 */
export async function searchAddressCoords(queryText) {
    const cleanQuery = String(queryText || "").trim();
    if (!cleanQuery) return null;

    if (hasGoogleMapsApiKey && window.google?.maps?.Geocoder) {
        const geocoder = new window.google.maps.Geocoder();
        const result = await new Promise((resolve, reject) => {
            geocoder.geocode({ address: cleanQuery }, (results, status) => {
                if (status === "OK" && results?.[0]?.geometry?.location) {
                    const loc = results[0].geometry.location;
                    resolve({
                        lat: loc.lat(),
                        lng: loc.lng(),
                        label: results[0].formatted_address || cleanQuery,
                    });
                } else {
                    reject(new Error(status));
                }
            });
        }).catch(() => null);

        if (result) return result;
    }

    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(cleanQuery)}`;
    const res = await fetch(url, {
        headers: { Accept: "application/json" },
    });
    if (!res.ok) return null;

    const data = await res.json();
    if (!Array.isArray(data) || data.length === 0) return null;

    return {
        lat: parseFloat(data[0].lat),
        lng: parseFloat(data[0].lon),
        label: data[0].display_name || cleanQuery,
    };
}