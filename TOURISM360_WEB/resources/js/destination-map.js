import { circleMarker, geoJSON, latLngBounds, map, tileLayer } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import offlineBasemap from '../data/southeast-asia.json';

for (const component of document.querySelectorAll('[data-destination-map]')) {
    const toggle = component.querySelector('[data-open-map]');
    const canvas = component.querySelector('[data-map-canvas]');
    const points = [...component.querySelector('[data-map-points]').content.querySelectorAll('a')];
    const locations = points.map((link) => ({
        link,
        coordinates: [Number(link.dataset.lat), Number(link.dataset.lng)],
    })).filter(({ coordinates: [lat, lng] }) => (
        Number.isFinite(lat) && Math.abs(lat) <= 85 && Number.isFinite(lng) && Math.abs(lng) <= 180
    ));

    if (locations.length === 0) {
        continue;
    }

    component.hidden = false;
    toggle.addEventListener('click', () => {
        canvas.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        toggle.hidden = true;

        const view = map(canvas, { scrollWheelZoom: false });
        const boundaryAttribution = document.documentElement.lang === 'id'
            ? 'Batas wilayah: Natural Earth (domain publik)'
            : 'Boundaries: Natural Earth (public domain)';
        const coordinateAttribution = document.documentElement.lang === 'id'
            ? 'Koordinat: kontributor OpenStreetMap'
            : 'Coordinates: OpenStreetMap contributors';
        geoJSON(offlineBasemap, {
            attribution: `<a href="https://www.naturalearthdata.com/about/terms-of-use/" target="_blank" rel="noopener noreferrer">${boundaryAttribution}</a> · <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">${coordinateAttribution}</a>`,
            style: {
                color: '#91aa9c',
                weight: 1,
                opacity: 0.9,
                fillColor: '#dbe8de',
                fillOpacity: 0.95,
            },
        }).addTo(view);

        if (component.dataset.tileUrl !== '') {
            const attribution = document.createElement('a');
            attribution.textContent = component.dataset.attributionText;
            if (component.dataset.attributionUrl.startsWith('https://')) {
                attribution.href = component.dataset.attributionUrl;
            }

            tileLayer(component.dataset.tileUrl, {
                attribution: attribution.outerHTML,
                maxZoom: 19,
                referrerPolicy: 'strict-origin-when-cross-origin',
            }).addTo(view);
        }

        for (const { link, coordinates } of locations) {
            const marker = circleMarker(coordinates, {
                radius: 9,
                color: '#ffffff',
                weight: 2,
                fillColor: '#174737',
                fillOpacity: 1,
            }).bindPopup(link.cloneNode(true));
            marker.addTo(view);
        }

        if (locations.length === 1) {
            view.setView(locations[0].coordinates, 12);
        } else {
            view.fitBounds(latLngBounds(locations.map(({ coordinates }) => coordinates)), { padding: [26, 26], maxZoom: 12 });
        }
        canvas.focus();
    }, { once: true });
}
