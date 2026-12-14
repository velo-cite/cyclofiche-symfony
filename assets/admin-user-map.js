/*
 * Back-office, fiche d'un utilisateur : carte réduite (fond du front) de toutes ses cyclofiches.
 */
import './vendor/maplibre-gl/dist/maplibre-gl.min.css';
import maplibregl from './vendor/maplibre-gl/maplibre-gl.index.js';
import { parseLocation } from './js/map/location.js';
import { escapeHtml } from './js/map/MapManager.js';

const FINAL_OK = ['resolved'];
const FINAL_KO = ['refused', 'intervention_refused'];

document.addEventListener('DOMContentLoaded', () => {
    const container = document.querySelector('[data-user-issues-map]');
    if (!container) {
        return;
    }

    const features = JSON.parse(container.dataset.issues || '[]')
        .map(issue => ({ issue, lngLat: parseLocation(issue.location) }))
        .filter(({ lngLat }) => lngLat)
        .map(({ issue, lngLat }) => ({
            type: 'Feature',
            geometry: { type: 'Point', coordinates: lngLat },
            properties: {
                title: issue.title ?? '',
                stateLabel: issue.stateLabel ?? '',
                url: issue.url,
                tone: FINAL_OK.includes(issue.state) ? 'resolved' : (FINAL_KO.includes(issue.state) ? 'refused' : 'open'),
            },
        }));

    const map = new maplibregl.Map({
        container,
        style: '/map/style.json',
        center: [-0.58, 44.84],
        zoom: 11,
        cooperativeGestures: true, // la page défile sans zoomer la carte par erreur
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }));

    if (features.length) {
        const bounds = new maplibregl.LngLatBounds();
        features.forEach(f => bounds.extend(f.geometry.coordinates));
        map.fitBounds(bounds, { padding: 40, maxZoom: 15, duration: 0 });
    }

    map.on('load', () => {
        map.addSource('user-issues', { type: 'geojson', data: { type: 'FeatureCollection', features } });
        map.addLayer({
            id: 'user-issues-layer',
            type: 'circle',
            source: 'user-issues',
            paint: {
                'circle-radius': 7,
                'circle-color': ['match', ['get', 'tone'], 'resolved', '#16a34a', 'refused', '#6b7280', '#ff0000'],
                'circle-stroke-width': 2,
                'circle-stroke-color': '#ffffff',
            },
        });

        map.on('click', 'user-issues-layer', (e) => {
            const { title, stateLabel, url } = e.features[0].properties;
            new maplibregl.Popup({ offset: 10 })
                .setLngLat(e.features[0].geometry.coordinates)
                .setHTML(`<strong>${escapeHtml(title)}</strong><br><small>${escapeHtml(stateLabel)}</small><br><a href="${escapeHtml(url)}">Voir la fiche</a>`)
                .addTo(map);
        });
        map.on('mouseenter', 'user-issues-layer', () => map.getCanvas().style.cursor = 'pointer');
        map.on('mouseleave', 'user-issues-layer', () => map.getCanvas().style.cursor = '');
    });
});
