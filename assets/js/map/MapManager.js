import maplibregl from '../../vendor/maplibre-gl/maplibre-gl.index.js';
import { carouselHtml, initCarousels } from '../ui/carousel.js';
import { parseLocation } from './location.js';
import { issueLabel } from '../issueLabel.js';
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
            this.openIssuePopup(issue, e.lngLat);
        });

        // Changement du curseur
        this.map.on('mouseenter', 'issues-layer', () => this.map.getCanvas().style.cursor = 'pointer');
        this.map.on('mouseleave', 'issues-layer', () => this.map.getCanvas().style.cursor = '');
    }

    openIssuePopup(issue, lngLat) {
        const category = issue.category?.libelle;
        const title = issueLabel(issue);
        const address = [issue.address, issue.city].map(v => (v ?? '').trim()).filter(Boolean).join(', ');
        const votes = issue.voteCount ?? 0;
        const tone = ['resolved'].includes(issue.state) ? 'resolved'
            : (['refused', 'intervention_refused'].includes(issue.state) ? 'refused' : 'open');

        const popupContent = `
            <article class="issue-popup-card">
                ${issue.photos?.length ? carouselHtml(issue.photos, { alt: `Photo de la cyclofiche « ${title} »`, height: 'h-32', link: false }) : ''}
                <div class="issue-popup-body">
                    <div class="issue-popup-meta">
                        <span class="issue-popup-state issue-popup-state--${tone}">${escapeHtml(issue.stateLabel ?? issue.state)}</span>
                    </div>
                    <h3 class="issue-popup-title">${escapeHtml(title)}</h3>
                    ${category && category !== title ? `<p class="issue-popup-line">🏷️ ${escapeHtml(category)}</p>` : ''}
                    ${address ? `<p class="issue-popup-line">📍 ${escapeHtml(address)}</p>` : ''}
                    <p class="issue-popup-line">👍 ${votes} soutien${votes > 1 ? 's' : ''}</p>
                    ${issue.url ? `<a href="${escapeHtml(issue.url)}" class="issue-popup-link">Voir la fiche →</a>` : ''}
                </div>
            </article>
        `;

        this.popup?.remove();
        this.popup = new maplibregl.Popup({ offset: 14, maxWidth: '280px', className: 'issue-popup', focusAfterOpen: false })
            .setLngLat(lngLat)
            .setHTML(popupContent)
            .addTo(this.map);
        initCarousels(this.popup.getElement());
    }

    /**
     * Centre la carte sur une cyclofiche (ex. depuis « Mes cyclofiches ») et ouvre sa popup.
     * @param {object} issue
     * @param {number} bottomPadding hauteur (px) masquée par le menu en bas de l'écran
     */
    focusIssue(issue, bottomPadding = 0) {
        const lngLat = parseLocation(issue.location);
        if (!lngLat) {
            return false;
        }
        const padding = { top: 40, left: 20, right: 20, bottom: Math.min(bottomPadding + 20, window.innerHeight * 0.7) };

        // un nouveau clic annule l'ouverture de popup prévue par le précédent (vol interrompu)
        if (this.pendingFocus) {
            this.map.off('moveend', this.pendingFocus);
        }
        this.pendingFocus = () => {
            this.pendingFocus = null;
            this.openIssuePopup(issue, lngLat);
        };
        this.map.once('moveend', this.pendingFocus);
        this.map.flyTo({ center: lngLat, zoom: Math.max(this.map.getZoom(), 16), padding, essential: true });

        return true;
    }

    // 3. Fonction pour ajouter une issue dans le layer
    addIssue(issue) {
        const lngLat = parseLocation(issue.location);
        if (!lngLat) return;

        // Ajouter l'issue au tableau interne
        this.issuesData.push({
            type: 'Feature',
            geometry: {
                type: 'Point',
                coordinates: lngLat
            },
            properties: {
                issue: JSON.stringify(issue),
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
        // signalement sans compte : affiché seulement une fois l'email confirmé
        if (issue.state !== 'submitted') {
            this.addIssue(issue);
        }
        this.removeNewMarker();
    }

    /** Retire le marqueur rouge du signalement en cours (envoyé ou abandonné). */
    removeNewMarker() {
        this.newMarker?.remove();
        this.newMarker = null;
    }
}
