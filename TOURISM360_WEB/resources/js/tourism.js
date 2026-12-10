const status = document.querySelector('[data-network-status]');

function showNetworkStatus() {
    if (!status) {
        return;
    }

    const key = navigator.onLine
        ? 'You are back online. Reload to check for current information.'
        : 'Offline mode: this saved page may be out of date. Check current visitor notices and provider information when you reconnect.';
    status.textContent = document.documentElement.lang === 'id'
        ? (navigator.onLine
            ? 'Koneksi kembali tersedia. Muat ulang untuk memeriksa informasi terbaru.'
            : 'Mode offline: halaman tersimpan ini mungkin sudah tidak terbaru. Periksa pengumuman pengunjung dan informasi penyedia setelah tersambung kembali.')
        : key;
    status.hidden = false;
}

window.addEventListener('offline', showNetworkStatus);
window.addEventListener('online', showNetworkStatus);

if (!navigator.onLine) {
    showNetworkStatus();
}

if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' })
            .then(() => navigator.serviceWorker.ready)
            .then((registration) => {
                const assets = performance.getEntriesByType('resource')
                    .map((entry) => entry.name)
                    .filter((asset) => {
                        const url = new URL(asset, location.href);
                        return url.origin === location.origin
                            && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/tourism/'));
                    });

                registration.active?.postMessage({ type: 'prime-public-page', url: location.href, assets });
            })
            .catch(() => {});
    }, { once: true });
}
