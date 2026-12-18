/*
 * Service worker IWKBU.
 * - Halaman (HTML) selalu diambil dari jaringan dan tidak disimpan di cache, karena berisi
 *   data tagihan/perusahaan yang hanya boleh dilihat pengguna yang sedang login.
 *   Bila jaringan putus, ditampilkan halaman offline.
 * - Aset statis (CSS/JS/font/ikon, termasuk dari CDN) disimpan agar aplikasi cepat dibuka
 *   di jaringan lapangan yang lambat.
 * Naikkan VERSION setiap kali file ini atau offline.html diubah.
 */
const VERSION = 'v2';
const PRECACHE = `iwkbu-precache-${VERSION}`;
const RUNTIME = `iwkbu-assets-${VERSION}`;
const OFFLINE_URL = '/offline.html';

const PRECACHE_URLS = [
    OFFLINE_URL,
    '/icons/icon-192.png',
    '/images/logo-jr.png',
];

const ASSET_HOSTS = [
    'cdn.jsdelivr.net',
    'cdnjs.cloudflare.com',
    'cdn.datatables.net',
    'code.jquery.com',
    'fonts.googleapis.com',
    'fonts.gstatic.com',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(PRECACHE)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key.startsWith('iwkbu-') && ![PRECACHE, RUNTIME].includes(key))
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    if (ASSET_HOSTS.includes(url.hostname)) {
        // Hanya https: permintaan http ke CDN dialihkan (redirect) dan gagal bila dilayani service worker
        return url.protocol === 'https:';
    }

    return url.origin === self.location.origin
        && /^\/(build|icons|images)\//.test(url.pathname);
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    const url = new URL(request.url);
    if (!isStaticAsset(url)) {
        return;
    }

    // Stale-while-revalidate: tampilkan dari cache, perbarui di belakang layar
    event.respondWith(
        caches.open(RUNTIME).then(async (cache) => {
            const cached = await cache.match(request);
            const network = fetch(request)
                .then((response) => {
                    if (response.ok || response.type === 'opaque') {
                        cache.put(request, response.clone());
                    }
                    return response;
                })
                .catch(() => cached);

            return cached || network;
        })
    );
});
