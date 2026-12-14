import singletonFlashBag from "../form/flashbag.js";
import { issueLabel } from "../issueLabel.js";

const STORAGE_KEY = 'cyclofiche-known-states';
const CHECK_INTERVAL = 5 * 60 * 1000;

/**
 * Prévient le cycliste quand le statut d'une de ses cyclofiches change (notification système si
 * autorisée, sinon message dans l'application). Vérifié à l'ouverture, au retour sur l'application
 * et toutes les 5 minutes tant qu'elle est ouverte.
 */
export class UpdateNotifier {
    constructor(api) {
        this.api = api;
        this.flashbag = singletonFlashBag.getInstance();
    }

    start() {
        this.check();
        setInterval(() => this.check(), CHECK_INTERVAL);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                this.check();
            }
        });
    }

    static canNotify() {
        return 'Notification' in window && 'serviceWorker' in navigator;
    }

    static isEnabled() {
        return UpdateNotifier.canNotify() && Notification.permission === 'granted';
    }

    static async enable() {
        if (!UpdateNotifier.canNotify()) {
            throw new Error("Votre navigateur ne permet pas les notifications.");
        }
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            throw new Error("Notifications refusées : vous pouvez les autoriser dans les réglages du navigateur.");
        }
    }

    async check() {
        if (!this.api.isLogged()) {
            return;
        }
        let issues;
        try {
            issues = await this.api.fetchMyIssues();
        } catch (e) {
            return;
        }

        const known = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        const current = Object.fromEntries(issues.map(issue => [issue.id, issue.state]));
        localStorage.setItem(STORAGE_KEY, JSON.stringify(current));

        if (known === null) {
            return; // première visite : rien à comparer
        }
        issues
            .filter(issue => known[issue.id] !== undefined && known[issue.id] !== issue.state)
            .forEach(issue => this.notify(issue));
    }

    async notify(issue) {
        const title = `Cyclofiche « ${issueLabel(issue)} » mise à jour`;
        const body = `Nouveau statut : ${issue.stateLabel}`;

        if (UpdateNotifier.isEnabled()) {
            const registration = await navigator.serviceWorker.ready;
            registration.showNotification(title, {
                body,
                icon: '/icons/icon-192.png',
                tag: `issue-${issue.id}`,
                data: { url: '/' },
            });
        } else {
            const div = document.createElement('div');
            div.textContent = `${title} — ${body}`;
            this.flashbag.success(div.innerHTML);
        }
    }
}

/**
 * Enregistre le service worker (application installable, hors ligne).
 */
export function registerServiceWorker() {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(err => console.warn('Service worker non enregistré', err));
    }
}
