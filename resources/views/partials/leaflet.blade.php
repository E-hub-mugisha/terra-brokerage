{{-- Leaflet + OpenStreetMap. Renders #listingMap (data-markers) and #propertyMap (data-marker). --}}
@once
@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    if (!window.L) return;
    const tiles = () => L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    });
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const pin = (m) => L.divIcon({
        className: '',
        html: `<span class="map-pin ${m.purpose === 'rent' ? 'rent' : ''} ${m.exact ? '' : 'approx'}">${esc(m.short)}</span>`,
        iconSize: null, iconAnchor: [0, 0],
    });

    const listEl = document.getElementById('listingMap');
    if (listEl) {
        const markers = JSON.parse(listEl.dataset.markers || '[]');
        const map = L.map(listEl, { scrollWheelZoom: false }).setView([-1.95, 30.06], 9);
        tiles().addTo(map);
        const group = L.featureGroup();
        markers.forEach((m) => {
            L.marker([m.lat, m.lng], { icon: pin(m), riseOnHover: true })
                .bindPopup(`<a href="${esc(m.url)}" class="map-pop"><img src="${esc(m.img)}" alt=""><span><b>${esc(m.price)}</b><span>${esc(m.title)}</span><small>${esc(m.meta)}${m.exact ? '' : ' · approx. area'}</small></span></a>`, { maxWidth: 280, minWidth: 240 })
                .addTo(group);
        });
        group.addTo(map);
        if (markers.length) map.fitBounds(group.getBounds().pad(0.15), { maxZoom: 14 });
        map.on('focus click', () => map.scrollWheelZoom.enable());
    }

    const propEl = document.getElementById('propertyMap');
    if (propEl) {
        const m = JSON.parse(propEl.dataset.marker || 'null');
        if (!m) return;
        const map = L.map(propEl, { scrollWheelZoom: false }).setView([m.lat, m.lng], m.exact ? 15 : 13);
        tiles().addTo(map);
        if (m.exact) {
            L.marker([m.lat, m.lng], { icon: pin(m) }).addTo(map);
        } else {
            L.circle([m.lat, m.lng], { radius: 1200, color: '#D05208', weight: 2, dashArray: '6 6', fillColor: '#D05208', fillOpacity: 0.12 }).addTo(map);
        }
    }
})();
</script>
@endpush
@endonce
