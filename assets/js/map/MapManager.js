import maplibregl from '../../vendor/maplibre-gl/maplibre-gl.index.js';
import singletonFlashBag from '../form/flashbag.js';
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
        this.myVotes = new Set();
        this.myVotesLoaded = false;
        this.voteCounts = new Map();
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

        // Popup au clic sur un point
        this.map.on('click', 'issues-layer', async (e) => {
            const feature = e.features[0];
            if (this.api.isLogged() && !this.myVotesLoaded) {
                await this.loadMyVotes();
            }
            const issue = JSON.parse(feature.properties.issue);
            const voteCount = this.voteCounts.get(issue.id) ?? issue.voteCount ?? 0;
            const voted = this.myVotes.has(issue.id);

            const popupContent = `
            <div style="max-width: 300px;">
                <h3>${escapeHtml(issue.category?.libelle ?? 'Sans catégorie')}</h3>
                <p><strong>État:</strong> ${escapeHtml(issue.stateLabel ?? issue.state)}</p>
                <p><strong>Description:</strong> ${escapeHtml(issue.description ?? 'Non précisé')}</p>
                <p><strong>Adresse:</strong> ${escapeHtml(issue.address ?? '')}, ${escapeHtml(issue.city ?? '')}</p>
                <p><strong>Créateur:</strong> ${escapeHtml(issue.creator?.firstname ?? '')} ${escapeHtml(issue.creator?.lastname ?? '')}</p>
                ${issue.photos?.length ? `<div><strong>Photos:</strong><br>
                    ${issue.photos.map(p => `<img src="${escapeHtml(p.url)}" alt="photo issue" style="max-width:100%;margin-top:5px;">`).join('')}
                </div>` : ''}
                <p><strong>Soutiens :</strong> <span data-vote-count>${voteCount}</span></p>
                ${this.api.isLogged()
                    ? `<button type="button" data-vote="${issue.id}" class="btn mt-2 bg-blue-600 text-white">${voted ? 'Retirer mon soutien' : 'Je soutiens'}</button>`
                    : ''}
                ${this.api.isLogged() && !['refused', 'intervention_refused', 'resolved'].includes(issue.state)
                    ? `<button type="button" data-field-report="${issue.id}" class="mt-2 px-4 py-2 rounded bg-green-600 hover:bg-green-700 text-white transition">Le traitement a été fait</button>`
                    : ''}
            </div>
        `;

            const popup = new maplibregl.Popup({ offset: 25 })
                .setLngLat(e.lngLat)
                .setHTML(popupContent)
                .addTo(this.map);

            popup.getElement().querySelector('[data-vote]')?.addEventListener('click', (event) => {
                this.toggleVote(issue.id, event.target, popup.getElement().querySelector('[data-vote-count]'));
            });

            popup.getElement().querySelector('[data-field-report]')?.addEventListener('click', (event) => {
                this.reportFieldTreatment(issue.id, event.target);
            });
        });

        // Changement du curseur
        this.map.on('mouseenter', 'issues-layer', () => this.map.getCanvas().style.cursor = 'pointer');
        this.map.on('mouseleave', 'issues-layer', () => this.map.getCanvas().style.cursor = '');
    }

    /**
     * Charge les cyclofiches soutenues par le cycliste connecté.
     */
    async loadMyVotes() {
        this.myVotes = new Set();
        if (!this.api.isLogged()) {
            return;
        }
        try {
            this.myVotes = new Set(await this.api.fetchMyVotes());
            this.myVotesLoaded = true;
        } catch (e) {
            // sans conséquence : les boutons afficheront « Je soutiens »
        }
    }

    async toggleVote(issueId, button, counter) {
        const flashbag = singletonFlashBag.getInstance();
        const voted = this.myVotes.has(issueId);
        try {
            const { voteCount } = voted ? await this.api.unvoteIssue(issueId) : await this.api.voteIssue(issueId);
            voted ? this.myVotes.delete(issueId) : this.myVotes.add(issueId);
            this.voteCounts.set(issueId, voteCount);
            counter.textContent = voteCount;
            button.textContent = voted ? 'Je soutiens' : 'Retirer mon soutien';
        } catch (err) {
            flashbag.error(err.message);
        }
    }

    /**
     * Un cycliste connecté signale que le traitement a été effectué (observation de terrain).
     */
    async reportFieldTreatment(issueId, button) {
        const comment = window.prompt('Qu\'avez-vous constaté sur place ? (facultatif)', '');
        if (comment === null) {
            return;
        }
        const flashbag = singletonFlashBag.getInstance();
        try {
            await this.api.reportFieldTreatment(issueId, comment);
            flashbag.success('Merci ! Vélo-Cité va vérifier et mettre à jour la cyclofiche.');
            button.remove();
        } catch (err) {
            flashbag.error(err.message);
        }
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
