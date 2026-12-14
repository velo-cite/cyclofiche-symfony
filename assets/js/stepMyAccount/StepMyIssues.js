import singletonFlashBag from "../form/flashbag.js";
import LoaderManager from "../LoaderManager.js";
import { escapeHtml } from "../map/MapManager.js";
import { UpdateNotifier } from "../pwa/UpdateNotifier.js";

export const FINAL_STATES = ['refused', 'intervention_refused', 'resolved'];

/**
 * Liste des cyclofiches de l'utilisateur connecté, avec leur statut et leur historique.
 */
class StepMyIssues {
    /**
     * @param {ApiClient} api
     * @param {Function} callbackOnBack
     */
    constructor(api, callbackOnBack) {
        this.api = api;
        this.callbackOnBack = callbackOnBack;

        this.element = document.createElement("div");
        this.element.classList.add("step");
        this.element.innerHTML = `
            <h2 class="text-xl font-semibold mb-4">Mes cyclofiches</h2>
            <button type="button" id="myIssuesNotify" class="btn mb-3 hidden">🔔 Me prévenir des mises à jour</button>
            <div id="myIssuesList" class="space-y-3 max-h-96 overflow-y-auto"></div>
            <button type="button" id="myIssuesBack" class="underline mt-4">Retour</button>
        `;
        this.list = this.element.querySelector("#myIssuesList");
        this.issues = new Map();
        this.list.addEventListener("click", (event) => {
            const id = event.target.dataset?.resolve;
            if (id) {
                this.resolve(id);
                return;
            }
            // Clic sur une fiche : la carte se rend sur le point
            const details = event.target.closest('summary')?.closest('details');
            const issue = details && this.issues.get(Number(details.dataset.issueId));
            if (issue) {
                const menu = this.element.closest('.fixed') ?? this.element;
                window.dispatchEvent(new CustomEvent('focusIssue', { detail: { issue, bottomPadding: menu.offsetHeight } }));
            }
        });
        this.notifyBtn = this.element.querySelector("#myIssuesNotify");
        this.notifyBtn.classList.toggle("hidden", !UpdateNotifier.canNotify() || UpdateNotifier.isEnabled());
        this.notifyBtn.addEventListener("click", async () => {
            try {
                await UpdateNotifier.enable();
                this.flashbag.success("Vous serez prévenu·e des changements de statut de vos cyclofiches.");
                this.notifyBtn.classList.add("hidden");
            } catch (err) {
                this.flashbag.error(err.message);
            }
        });
        this.element.querySelector("#myIssuesBack").addEventListener("click", () => {
            this.hide();
            this.callbackOnBack();
        });

        this.flashbag = singletonFlashBag.getInstance();
        this.loader = new LoaderManager("Chargement de vos cyclofiches...");
        this.hide();
    }

    async resolve(issueId) {
        const comment = window.prompt("C'est résolu ? Vous pouvez ajouter un commentaire (facultatif) :", "");
        if (comment === null) {
            return;
        }
        this.loader.show();
        try {
            await this.api.resolveIssue(issueId, comment);
            this.flashbag.success('Merci ! La cyclofiche est marquée comme résolue.');
            await this.load();
        } catch (err) {
            this.flashbag.error(err.message);
        } finally {
            this.loader.hide();
        }
    }

    async load() {
        this.loader.show();
        try {
            const issues = await this.api.fetchMyIssues();
            this.render(issues);
        } catch (err) {
            this.flashbag.error(err.message);
        } finally {
            this.loader.hide();
        }
    }

    render(issues) {
        if (issues.length === 0) {
            this.list.innerHTML = `<p>Vous n'avez pas encore signalé de problème.</p>`;
            return;
        }

        this.issues = new Map(issues.map(issue => [issue.id, issue]));
        this.list.innerHTML = issues.map(issue => {
            const history = (issue.statusChanges || []).map(change => `
                <li>${new Date(change.changedAt).toLocaleDateString('fr-FR')} : ${escapeHtml(change.toStateLabel)}
                    ${change.comment ? `<br><em>${escapeHtml(change.comment)}</em>` : ''}</li>
            `).join('');

            return `
                <details class="bg-white text-gray-800 rounded-lg p-3" data-issue-id="${issue.id}">
                    <summary class="cursor-pointer">
                        <strong>${escapeHtml(issue.reference)}</strong> — ${escapeHtml(issue.category?.libelle ?? '')}<br>
                        <span class="text-sm">${escapeHtml(issue.stateLabel)}</span>
                        ${this.waitingText(issue)}
                    </summary>
                    <p class="text-sm mt-2">${escapeHtml([issue.address, issue.city].map(v => (v ?? '').trim()).filter(Boolean).join(', '))}</p>
                    <p class="text-sm mt-1">${escapeHtml(issue.description ?? '')}</p>
                    <ul class="text-sm mt-2 list-disc ml-4">${history}</ul>
                    ${issue.url ? `<a href="${escapeHtml(issue.url)}" class="inline-block mt-2 mr-2 text-sky-700 font-semibold underline">Voir la fiche</a>` : ''}
                    ${FINAL_STATES.includes(issue.state) ? '' : `<button type="button" data-resolve="${issue.id}" class="mt-2 px-4 py-2 rounded bg-green-600 hover:bg-green-700 text-white transition">C'est résolu !</button>`}
                </details>
            `;
        }).join('');
    }

    waitingText(issue) {
        if (!issue.waitingFor || issue.waitingDelay == null) {
            return '';
        }
        const days = Math.floor(issue.waitingDelay / 86400);
        const who = issue.waitingFor === 'moderation' ? 'En attente de relecture par Vélo-Cité' : 'Sans réponse du service compétent';
        return `<br><span class="text-xs">${who} depuis ${days < 1 ? "moins d'un jour" : days + ' jour' + (days > 1 ? 's' : '')}</span>`;
    }

    getDOM() {
        return this.element;
    }

    show() {
        this.element.classList.remove("hidden");
        this.load();
    }

    hide() {
        this.element.classList.add("hidden");
    }
}

export default StepMyIssues;
