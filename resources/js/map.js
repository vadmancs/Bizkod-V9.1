import L from 'leaflet';

/**
 * Shows the result pins on an OpenStreetMap map (no API key needed).
 * The pins come from the server in the data-markers attribute.
 */
const el = document.getElementById('map');
const markers = JSON.parse(el.dataset.markers || '[]');

const map = L.map(el, { scrollWheelZoom: false, worldCopyJump: true }).setView([44.0, 20.9], 7)   // all of Serbia;

L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
}).addTo(map);

const points = markers.map((marker) => {
    // Build the popup with DOM nodes and textContent – never innerHTML –
    // so text written by users can not inject HTML or scripts.
    const popup = document.createElement('div');
    const link = document.createElement('a');
    link.href = marker.url;
    link.textContent = marker.title;
    link.className = 'font-bold';
    const subtitle = document.createElement('div');
    subtitle.textContent = marker.subtitle;
    popup.append(link, subtitle);

    L.circleMarker([marker.lat, marker.lng], {
        radius: 8, color: '#0c1a22', weight: 2, fillColor: '#f5b041', fillOpacity: 0.9,
    }).addTo(map).bindPopup(popup);

    return [marker.lat, marker.lng];
});

if (points.length === 1) {
    map.setView(points[0], 14);
} else if (points.length > 1) {
    map.fitBounds(points, { padding: [30, 30], maxZoom: 14 });
}
