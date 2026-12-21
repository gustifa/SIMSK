<div
    wire:ignore
    x-data="{
        map: null,
        marker: null,
        circle: null,
        statePathLat: '{{ $getStatePath() }}'.replace('map_picker', 'latitude'),
        statePathLng: '{{ $getStatePath() }}'.replace('map_picker', 'longitude'),
        statePathRadius: '{{ $getStatePath() }}'.replace('map_picker', 'radius_meters'),

        initMap() {
            if (!window.L) {
                const css = document.createElement('link');
                css.rel = 'stylesheet';
                css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                document.head.appendChild(css);

                const script = document.createElement('script');
                script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                script.onload = () => this.renderLeaflet();
                document.head.appendChild(script);
            } else {
                this.renderLeaflet();
            }
        },

        renderLeaflet() {
            const startLat = parseFloat($wire.get(this.statePathLat)) || -0.947112;
            const startLng = parseFloat($wire.get(this.statePathLng)) || 100.417181;
            const startRadius = parseInt($wire.get(this.statePathRadius)) || 150;

            this.map = L.map(this.$refs.mapContainer).setView([startLat, startLng], 17);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(this.map);

            this.marker = L.marker([startLat, startLng], { draggable: true }).addTo(this.map);
            this.circle = L.circle([startLat, startLng], {
                color: '#4f46e5',
                fillColor: '#6366f1',
                fillOpacity: 0.2,
                radius: startRadius
            }).addTo(this.map);

            this.marker.on('dragend', (e) => {
                const pos = e.target.getLatLng();
                this.updateCoords(pos.lat, pos.lng);
            });

            this.map.on('click', (e) => {
                this.updateCoords(e.latlng.lat, e.latlng.lng);
            });

            setInterval(() => {
                const r = parseInt($wire.get(this.statePathRadius));
                if (this.circle && !isNaN(r) && this.circle.getRadius() !== r) {
                    this.circle.setRadius(r);
                }
            }, 500);

            setTimeout(() => this.map.invalidateSize(), 300);
        },

        updateCoords(newLat, newLng) {
            const fixedLat = parseFloat(newLat.toFixed(6));
            const fixedLng = parseFloat(newLng.toFixed(6));
            $wire.set(this.statePathLat, fixedLat);
            $wire.set(this.statePathLng, fixedLng);
            this.marker.setLatLng([fixedLat, fixedLng]);
            this.circle.setLatLng([fixedLat, fixedLng]);
        },

        locateMe() {
            if (!navigator.geolocation) return alert('Browser tidak mendukung GPS.');
            navigator.geolocation.getCurrentPosition((pos) => {
                this.updateCoords(pos.coords.latitude, pos.coords.longitude);
                this.map.setView([pos.coords.latitude, pos.coords.longitude], 18);
            }, () => alert('Gagal mengambil lokasi GPS. Pastikan izin lokasi aktif di browser.'));
        }
    }"
    x-init="initMap()"
    style="display: flex; flex-direction: column; gap: 0.5rem;"
>
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
        <span style="font-size: 0.75rem; color: #4b5563;">
            Klik pada peta atau geser pin biru untuk menentukan titik koordinat:
        </span>
        <button
            type="button"
            @click="locateMe()"
            style="padding: 0.375rem 0.75rem; border-radius: 0.5rem; background-color: #eef2ff; color: #4338ca; font-size: 0.75rem; font-weight: 600; border: 1px solid #c7d2fe; cursor: pointer;"
        >
            📍 Gunakan Lokasi Saya Saat Ini
        </button>
    </div>

    <div
        x-ref="mapContainer"
        style="width: 100%; height: 280px; border-radius: 0.75rem; border: 1px solid #d1d5db; z-index: 1; overflow: hidden;"
    ></div>
</div>