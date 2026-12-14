/*
 * Back-office (fiche d'un utilisateur, fiche d'une cyclofiche) : carte réduite (fond du front)
 * de toutes les cyclofiches d'un cycliste, la fiche consultée mise en avant.
 */
import './vendor/maplibre-gl/dist/maplibre-gl.min.css';
import maplibregl from './vendor/maplibre-gl/maplibre-gl.index.js';
import { parseLocation } from './js/map/location.js';
import { escapeHtml } from './js/map/MapManager.js';

const FINAL_OK = ['resolved'];
const FINAL_KO = ['refused', 'intervention_refused'];

// Chargé à la demande par admin.js, souvent après DOMContentLoaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUserIssuesMap);
} else {
    initUserIssuesMap();
}

function initUserIssuesMap() {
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
                current: issue.current === true,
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
    // la carte peut être créée avant que la grille Bootstrap ait donné sa largeur au conteneur
    new ResizeObserver(() => map.resize()).observe(container);

    const fitToIssues = () => {
        if (!features.length) {
            return;
        }
        const bounds = new maplibregl.LngLatBounds();
        features.forEach(f => bounds.extend(f.geometry.coordinates));
        map.fitBounds(bounds, { padding: 40, maxZoom: 15, duration: 0 });
    };
    fitToIssues();

    map.on('load', () => {
        map.resize();
        fitToIssues(); // recadre une fois la taille définitive connue
        map.addSource('user-issues', { type: 'geojson', data: { type: 'FeatureCollection', features } });
        map.addLayer({
            id: 'user-issues-layer',
            type: 'circle',
            source: 'user-issues',
            // la fiche consultée est dessinée au-dessus des autres, plus grosse et cerclée de noir
            layout: { 'circle-sort-key': ['case', ['get', 'current'], 1, 0] },
            paint: {
                'circle-radius': ['case', ['get', 'current'], 11, 7],
                'circle-color': ['match', ['get', 'tone'], 'resolved', '#16a34a', 'refused', '#6b7280', '#ff0000'],
                'circle-stroke-width': ['case', ['get', 'current'], 4, 2],
                'circle-stroke-color': ['case', ['get', 'current'], '#111827', '#ffffff'],
            },
        });

        map.on('click', 'user-issues-layer', (e) => {
            const { title, stateLabel, url, current } = e.features[0].properties;
            new maplibregl.Popup({ offset: 10 })
                .setLngLat(e.features[0].geometry.coordinates)
                .setHTML(`<strong>${escapeHtml(title)}</strong><br><small>${escapeHtml(stateLabel)}</small><br>${current ? '<em>Fiche affichée</em>' : `<a href="${escapeHtml(url)}">Voir la fiche</a>`}`)
                .addTo(map);
        });
        map.on('mouseenter', 'user-issues-layer', () => map.getCanvas().style.cursor = 'pointer');
        map.on('mouseleave', 'user-issues-layer', () => map.getCanvas().style.cursor = '');
    });
}
