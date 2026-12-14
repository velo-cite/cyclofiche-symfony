/*
 * Page « Stationnement gênant » : carte de chaleur des signalements à traitement différencié.
 */
import './styles/app.css';
import './vendor/maplibre-gl/dist/maplibre-gl.min.css';
import maplibregl from './vendor/maplibre-gl/maplibre-gl.index.js';
import { ApiClient } from './js/api/ApiClient.js';

const api = new ApiClient();

document.addEventListener('DOMContentLoaded', () => {
    const map = new maplibregl.Map({
        container: 'heatmap-map',
        style: '/map/style.json',
        center: [-0.58, 44.84],
        zoom: 12,
    });
    map.addControl(new maplibregl.NavigationControl());

    map.on('load', async () => {
        const { points } = await api.fetchHeatmap();
        map.addSource('heatmap', {
            type: 'geojson',
            data: {
                type: 'FeatureCollection',
                features: points.map(([lat, lng]) => ({
                    type: 'Feature',
                    geometry: { type: 'Point', coordinates: [lng, lat] },
                    properties: {},
                })),
            },
        });
        map.addLayer({
            id: 'heatmap-layer',
            type: 'heatmap',
            source: 'heatmap',
            paint: {
                'heatmap-radius': ['interpolate', ['linear'], ['zoom'], 10, 15, 16, 40],
                'heatmap-opacity': 0.8,
            },
        });
    });
});
