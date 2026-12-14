/*
 * Page publique d'une cyclofiche : actions du cycliste connecté (soutien, observation de terrain, résolution).
 */
import './styles/app.css';
import { ApiClient } from './js/api/ApiClient.js';
import singletonFlashBag from './js/form/flashbag.js';
import { initCarousels } from './js/ui/carousel.js';

const api = new ApiClient();
api.loadTokens();
const flashbag = singletonFlashBag.getInstance();

const BUTTON = 'px-4 py-2 rounded text-white transition';

function button(label, color, onClick) {
    const el = document.createElement('button');
    el.type = 'button';
    el.textContent = label;
    el.className = `${BUTTON} ${color}`;
    el.addEventListener('click', () => onClick(el));
    return el;
}

document.addEventListener('DOMContentLoaded', async () => {
    initCarousels();
    const section = document.querySelector('[data-issue-actions]');
    if (!section || !api.isLogged()) {
        return;
    }
    document.querySelector('[data-issue-login-hint]')?.remove();

    const issueId = Number(section.dataset.issueId);
    const closed = section.dataset.issueClosed === '1';
    const buttons = section.querySelector('[data-issue-buttons]');
    const counter = document.querySelector('[data-vote-count]');

    let myIssueIds = [];
    let myVotes = [];
    try {
        [myIssueIds, myVotes] = await Promise.all([
            api.fetchMyIssues().then(issues => issues.map(i => i.id)),
            api.fetchMyVotes(),
        ]);
    } catch (e) {
        return; // session expirée : la page reste consultable
    }
    const isMine = myIssueIds.includes(issueId);
    let voted = myVotes.includes(issueId);

    if (isMine && !closed) {
        buttons.append(button("C'est résolu !", 'bg-green-600 hover:bg-green-700', async (el) => {
            const comment = window.prompt("C'est résolu ? Vous pouvez ajouter un commentaire (facultatif) :", '');
            if (comment === null) return;
            try {
                await api.resolveIssue(issueId, comment);
                window.location.reload();
            } catch (err) {
                flashbag.error(err.message);
            }
        }));
    }

    if (!isMine) {
        buttons.append(button(voted ? 'Retirer mon soutien' : 'Je soutiens', 'bg-blue-600 hover:bg-blue-700', async (el) => {
            try {
                const { voteCount } = voted ? await api.unvoteIssue(issueId) : await api.voteIssue(issueId);
                voted = !voted;
                counter.textContent = voteCount;
                el.textContent = voted ? 'Retirer mon soutien' : 'Je soutiens';
            } catch (err) {
                flashbag.error(err.message);
            }
        }));

        if (!closed) {
            buttons.append(button('Le traitement a été fait', 'bg-green-600 hover:bg-green-700', async (el) => {
                const comment = window.prompt("Qu'avez-vous constaté sur place ? (facultatif)", '');
                if (comment === null) return;
                try {
                    await api.reportFieldTreatment(issueId, comment);
                    flashbag.success('Merci ! Vélo-Cité va vérifier et mettre à jour la cyclofiche.');
                    el.remove();
                } catch (err) {
                    flashbag.error(err.message);
                }
            }));
        }
    }

    if (buttons.children.length) {
        section.classList.remove('hidden');
    }
});
