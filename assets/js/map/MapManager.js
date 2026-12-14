import maplibregl from '../../vendor/maplibre-gl/maplibre-gl.index.js';
// import Point from './point.js'

/**
 * Échappe le contenu saisi par les utilisateurs avant de l'injecter en HTML.
 */
export function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}

export class MapManager {
    constructor(containerId, api) {
        this.map = new maplibregl.Map({
            container: containerId,
            style: '/map/style.json',
            center: [-0.61, 44.85],
            zoom: 12,
        });
        this.api = api;
        this.newMarker = null;
        this.issuesData = [];
        this.displayMarkersOfOther = true;

        this.map.addControl(new maplibregl.NavigationControl());
        this.map.on("load", () => {
            const splash = document.getElementById("splash");
            splash?.classList.add("opacity-0");
            splash?.remove();
            this.initIssuesLayer()
        });
    }

    // 1. Initialisation du layer à vide
    initIssuesLayer() {
        this.map.addSource('issues', {
            type: 'geojson',
            data: {
                type: 'FeatureCollection',
                features: []
            }
        });

        this.map.addLayer({
            id: 'issues-layer',
            type: 'circle',
            source: 'issues',
            paint: {
                'circle-radius': 6,
                'circle-color': '#ff0000'
            }
        });

        // Popup au clic sur un point : l'essentiel, le détail est sur la page de la fiche
        this.map.on('click', 'issues-layer', (e) => {
            const issue = JSON.parse(e.features[0].properties.issue);
            const photo = issue.photos?.[0];
            const title = issue.title || issue.category?.libelle || 'Cyclofiche';

            const popupContent = `
            <div class="text-gray-800" style="max-width: 240px;">
                <p class="text-xs text-gray-500">${escapeHtml(issue.reference ?? '')}</p>
                <h3 class="font-semibold">${escapeHtml(title)}</h3>
                <p class="text-sm">${escapeHtml(issue.stateLabel ?? issue.state)}</p>
                ${photo ? `<img src="${escapeHtml(photo.url)}" alt="" class="w-full h-24 object-cover rounded mt-1">` : ''}
                ${issue.url ? `<a href="${escapeHtml(issue.url)}" class="inline-block mt-2 text-sky-700 font-semibold underline">Voir la fiche</a>` : ''}
            </div>
        `;

            new maplibregl.Popup({ offset: 25 })
                .setLngLat(e.lngLat)
                .setHTML(popupContent)
                .addTo(this.map);
        });

        // Changement du curseur
        this.map.on('mouseenter', 'issues-layer', () => this.map.getCanvas().style.cursor = 'pointer');
        this.map.on('mouseleave', 'issues-layer', () => this.map.getCanvas().style.cursor = '');
    }

    // 3. Fonction pour ajouter une issue dans le layer
    addIssue(issue) {
        const coords = issue.location?.split(',').map(Number);
        if (!coords || coords.length !== 2 || coords.some(isNaN)) return;

        // Ajouter l'issue au tableau interne
        this.issuesData.push({
            type: 'Feature',
            geometry: {
                type: 'Point',
                coordinates: [coords[1], coords[0]] // [lng, lat]
            },
            properties: {
                issue: JSON.stringify(issue),
                emailCrypted: issue.emailCrypted,
                creatorKey: issue.creator
                    ? `${issue.creator.firstname ?? ''} ${issue.creator.lastname ?? ''}`.trim()
                    : null
            }
        });

        // Mettre à jour la source
        this.map.getSource('issues').setData({
            type: 'FeatureCollection',
            features: this.issuesData
        });
    }

    dropMarker(lat, lng, form) {
        let that = this;
        if (this.newMarker)  {
            this.newMarker.remove();
        }
        this.newMarker = new maplibregl.Marker({draggable: true, color: "#d40740",}).setLngLat([lng, lat]).addTo(this.map);
        this.map.flyTo({ center: [lng, lat], zoom: 16 });

        function onDragEnd() {
            const lngLat = that.newMarker.getLngLat();
            form.latitude.value = lngLat.lat;
            form.longitude.value = lngLat.lng;
        }
        this.newMarker.on('dragend', onDragEnd);
    }

    acceptNewIssue(issue) {
        this.addIssue(issue);
        // Pas de marqueur quand l'adresse a été saisie manuellement
        this.newMarker?.remove();
        this.newMarker = null;
    }

    /**
     * Carte de chaleur des catégories à traitement différencié (stationnement gênant),
     * absentes de la carte de base. Chargée à la première demande.
     */
    async toggleHeatmap(visible) {
        if (!this.map.getSource('heatmap')) {
            const { points } = await this.api.fetchHeatmap();
            this.map.addSource('heatmap', {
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
            this.map.addLayer({
                id: 'heatmap-layer',
                type: 'heatmap',
                source: 'heatmap',
                paint: {
                    'heatmap-radius': ['interpolate', ['linear'], ['zoom'], 10, 15, 16, 40],
                    'heatmap-opacity': 0.75,
                },
            }, this.map.getLayer('issues-layer') ? 'issues-layer' : undefined);
        }
        this.map.setLayoutProperty('heatmap-layer', 'visibility', visible ? 'visible' : 'none');
    }

    toggleMarkerOfOther() {
        this.displayMarkersOfOther = !this.displayMarkersOfOther;
        if (this.displayMarkersOfOther) {
            this.map.setFilter('issues-layer', null);
        } else {
            this.map.setFilter('issues-layer', ['==', ['get', 'emailCrypted'], this.api.emailUserCrypted]);
        }
    }
}
