/**
 * Navigation entre les menus du bas (« bottom sheets »).
 *
 * - un seul menu visible à la fois, l'accueil (menu principal) par défaut ;
 * - ouvrir un menu ajoute UNE entrée d'historique : le bouton « retour » du navigateur / d'Android
 *   revient en arrière au lieu de quitter l'application ;
 * - « retour » (bouton ‹, touche Échap, retour navigateur) demande d'abord au menu de fermer son
 *   sous-écran (méthode back() qui renvoie true), sinon on revient à l'accueil.
 *
 * Un menu expose show(), hide() et, facultativement, back(): boolean, reset() et confirmLeave(): boolean
 * (false pour rester, ex : abandon d'un signalement non confirmé).
 */
export class Navigation {
    /**
     * @param {{show: Function, hide: Function}} home menu principal
     * @param {{history?: History, onPopState?: (cb: Function) => void}} env (injectable pour les tests)
     */
    constructor(home, env = {}) {
        this.home = home;
        this.history = env.history ?? window.history;
        this.current = home;
        this.hasHistoryEntry = false;
        this.ignoreNextPop = false;

        // un rechargement de page conserve l'état d'historique d'un menu ouvert : on le neutralise
        if (this.history.state?.cyclofiche) {
            this.history.replaceState(null, '');
        }

        const onPopState = env.onPopState ?? ((cb) => window.addEventListener('popstate', cb));
        onPopState(() => this._onPopState());

        home.show();
    }

    open(menu) {
        if (menu === this.current) {
            return;
        }
        if (this.current !== this.home) {
            if (!this._confirmLeave()) {
                return;
            }
            this.current.reset?.();
        }
        this.current.hide();
        this.current = menu;
        menu.show();
        if (menu !== this.home && !this.hasHistoryEntry) {
            this.history.pushState({ cyclofiche: 'menu' }, '');
            this.hasHistoryEntry = true;
        }
    }

    /**
     * Retour à l'accueil depuis l'interface (bouton ✕, fin d'un parcours…).
     * @param {{force?: boolean}} options force : sans demander confirmation (parcours terminé)
     */
    close({ force = false } = {}) {
        if (this.current === this.home) {
            return;
        }
        if (!force && !this._confirmLeave()) {
            return;
        }
        this._closeCurrent();
        if (this.hasHistoryEntry) {
            this.hasHistoryEntry = false;
            this.ignoreNextPop = true;
            this.history.back();
        }
    }

    /** Retour d'un cran depuis l'interface (bouton ‹, touche Échap). */
    back() {
        if (this.current === this.home) {
            return;
        }
        if (!this._menuHandlesBack()) {
            this.close();
        }
    }

    _onPopState() {
        if (this.ignoreNextPop) {
            this.ignoreNextPop = false;
            return;
        }
        this.hasHistoryEntry = false;
        if (this.current === this.home) {
            return;
        }
        if (this._menuHandlesBack() || !this._confirmLeave()) {
            this.history.pushState({ cyclofiche: 'menu' }, '');
            this.hasHistoryEntry = true;
            return;
        }
        this._closeCurrent();
    }

    _confirmLeave() {
        return typeof this.current.confirmLeave !== 'function' || this.current.confirmLeave() !== false;
    }

    _menuHandlesBack() {
        return typeof this.current.back === 'function' && this.current.back() === true;
    }

    _closeCurrent() {
        const menu = this.current;
        menu.hide();
        menu.reset?.();
        this.current = this.home;
        this.home.show();
    }
}
