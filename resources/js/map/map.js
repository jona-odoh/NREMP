import L from 'leaflet';
import 'leaflet.markercluster';
import { createClusterIcon, createMarker } from './markers';
import { loadBoundaries } from './boundaries';

function debounce(fn, delay) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

window.rempMap = function rempMap(config) {
    return {
        map: null,
        clusterGroup: null,
        stateCentroidLayer: null,
        boundaryLayer: null,
        loading: false,
        zoomNotice: false,
        inViewCount: 0,
        totalInBounds: 0,
        selectedCommunity: null,
        selectedId: null,
        filtersOpen: false,
        legendOpen: true,
        currentLevel: config.initialStateId ? 'state' : 'national',
        filters: {
            state_id: config.initialStateId || '',
            lga_id: '',
            ward_id: '',
            status: 'all',
            frd: 'all',
            source: 'all',
            search: '',
            date_from: '',
            date_to: '',
        },

        init() {
            const startLat = config.initialLat || 9.08;
            const startLng = config.initialLng || 8.68;
            const startZoom = config.initialStateId ? 8 : 6;

            this.map = L.map(this.$refs.mapContainer, {
                center: [startLat, startLng],
                zoom: startZoom,
                minZoom: 5,
                maxZoom: 18,
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 18,
            }).addTo(this.map);

            this.clusterGroup = L.markerClusterGroup({
                iconCreateFunction: createClusterIcon,
                maxClusterRadius: 45,
            });
            this.map.addLayer(this.clusterGroup);

            this.stateCentroidLayer = L.layerGroup().addTo(this.map);

            const debouncedLoad = debounce(() => this.refreshViewport(), 300);
            this.map.on('moveend', debouncedLoad);
            this.map.on('zoomend', debouncedLoad);

            window.addEventListener('remp-map-filters-updated', (event) => {
                if (event.detail) {
                    this.filters = { ...this.filters, ...event.detail };
                    this.currentLevel = this.filters.state_id ? 'state' : 'national';
                    this.loadCurrentBoundaries();
                    this.refreshViewport();
                }
            });

            this.loadCurrentBoundaries();
            this.refreshViewport();
        },

        async loadCurrentBoundaries() {
            const params = new URLSearchParams();
            if (this.filters.state_id) {
                params.set('level', 'lga');
                params.set('state_id', this.filters.state_id);
            } else {
                params.set('level', 'state');
            }

            this.boundaryLayer = await loadBoundaries(
                this.map,
                this.boundaryLayer,
                `/api/v1/map/boundaries?${params.toString()}`,
                (props, bounds) => {
                    if (bounds && bounds.isValid()) {
                        this.map.fitBounds(bounds, { padding: [24, 24] });
                    }
                    if (props.level === 'state' && props.id) {
                        this.filters.state_id = String(props.id);
                        this.currentLevel = 'state';
                        this.loadCurrentBoundaries();
                        this.refreshViewport();
                    }
                },
            );
        },

        async refreshViewport() {
            if (!this.map) return;

            const zoom = this.map.getZoom();
            if (zoom < 7 && this.currentLevel === 'national' && !this.filters.state_id) {
                this.zoomNotice = true;
                this.clusterGroup.clearLayers();
                this.inViewCount = 0;
                await this.loadNationalCentroids();
                return;
            }

            this.zoomNotice = false;
            this.stateCentroidLayer.clearLayers();
            await this.loadCommunitiesInBounds();
        },

        async loadNationalCentroids() {
            this.loading = true;
            try {
                const res = await fetch('/api/v1/map/national', {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const data = await res.json();
                this.stateCentroidLayer.clearLayers();

                for (const st of data.states || []) {
                    const icon = L.divIcon({
                        className: 'remp-state-centroid',
                        html: `<div style="padding:3px 7px;border-radius:9999px;background:#0B1F2A;color:#FFFFFF;font-family:'Sora',sans-serif;font-size:11px;font-weight:700;border:2px solid #F5A623;white-space:nowrap;">${st.code} (${st.total_communities})</div>`,
                        iconSize: [54, 24],
                        iconAnchor: [27, 12],
                    });
                    const m = L.marker([st.centroid_lat, st.centroid_lng], { icon });
                    m.on('click', () => {
                        this.map.setView([st.centroid_lat, st.centroid_lng], 8);
                    });
                    this.stateCentroidLayer.addLayer(m);
                }
            } finally {
                this.loading = false;
            }
        },

        async loadCommunitiesInBounds() {
            this.loading = true;
            try {
                const bounds = this.map.getBounds();
                const params = new URLSearchParams({
                    north: bounds.getNorth().toFixed(6),
                    south: bounds.getSouth().toFixed(6),
                    east: bounds.getEast().toFixed(6),
                    west: bounds.getWest().toFixed(6),
                    limit: '500',
                });

                for (const [k, v] of Object.entries(this.filters)) {
                    if (v !== '' && v !== null && v !== 'all') {
                        params.set(k, String(v));
                    }
                }

                const res = await fetch(`/api/v1/map/communities?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;

                const data = await res.json();
                const communities = data.communities || [];
                this.inViewCount = communities.length;
                this.totalInBounds = data.total_in_bounds ?? communities.length;

                this.clusterGroup.clearLayers();
                for (const c of communities) {
                    const marker = createMarker(c, c.id === this.selectedId, (clicked) => {
                        this.selectCommunity(clicked.id);
                    });
                    this.clusterGroup.addLayer(marker);
                }
            } finally {
                this.loading = false;
            }
        },

        async selectCommunity(communityId) {
            this.selectedId = communityId;
            this.loading = true;
            try {
                const res = await fetch(`/api/v1/map/community/${communityId}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                this.selectedCommunity = await res.json();
            } finally {
                this.loading = false;
            }
        },

        clearSelection() {
            this.selectedId = null;
            this.selectedCommunity = null;
        },
    };
};
