/**
 * En-tête commun des menus du bas : bouton « ‹ » (retour d'un cran), titre, bouton « ✕ » (fermer).
 * Reste visible en haut du menu quand son contenu défile.
 */
export class SheetHeader {
    /**
     * @param {string} title
     * @param {{onBack?: Function, onClose: Function}} callbacks
     */
    constructor(title, { onBack, onClose }) {
        this.element = document.createElement('div');
        this.element.className = 'sheet-header';
        this.element.innerHTML = `
            <button type="button" class="sheet-header-btn" data-sheet-back aria-label="Retour" title="Retour">‹</button>
            <div class="sheet-header-titles">
                <h2 class="sheet-header-title" data-sheet-title></h2>
                <p class="sheet-header-subtitle hidden" data-sheet-subtitle></p>
            </div>
            <button type="button" class="sheet-header-btn" data-sheet-close aria-label="Fermer" title="Fermer">✕</button>
        `;
        this.backBtn = this.element.querySelector('[data-sheet-back]');
        this.titleEl = this.element.querySelector('[data-sheet-title]');
        this.subtitleEl = this.element.querySelector('[data-sheet-subtitle]');

        this.backBtn.addEventListener('click', () => onBack?.());
        this.element.querySelector('[data-sheet-close]').addEventListener('click', () => onClose());

        this.setTitle(title);
        this.toggleBack(false);
    }

    setTitle(title) {
        this.titleEl.textContent = title;
    }

    setSubtitle(text) {
        this.subtitleEl.textContent = text ?? '';
        this.subtitleEl.classList.toggle('hidden', !text);
    }

    /** Le bouton « ‹ » garde sa place (invisible) pour que le titre reste centré. */
    toggleBack(visible) {
        this.backBtn.classList.toggle('invisible', !visible);
    }

    getDOM() {
        return this.element;
    }
}
