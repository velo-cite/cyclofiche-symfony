import StepLoginOrSignIn from "../stepMyAccount/StepLoginOrSignIn.js";
import singletonFlashBag from "../form/flashbag.js";
import StepResetPassword from "../stepMyAccount/StepResetPassword.js";
import StepMyIssues from "../stepMyAccount/StepMyIssues.js";
import StepMyProfile from "../stepMyAccount/StepMyProfile.js";
import StepChangePassword from "../stepMyAccount/StepChangePassword.js";
import StepDeleteAccount from "../stepMyAccount/StepDeleteAccount.js";
import { SheetHeader } from "../ui/SheetHeader.js";

/**
 * « Mon compte » : connexion / inscription si déconnecté, sinon la liste des actions du compte.
 * Chaque action s'ouvre dans un sous-écran ; « ‹ » (ou le retour du navigateur) revient à la liste.
 */
class MenuMyAccount {
    /**
     * @param {ApiClient} api
     * @param {{back: Function, close: Function}} navigation
     */
    constructor(api, navigation) {
        this.api = api;
        this.navigation = navigation;
        this.flashbag = singletonFlashBag.getInstance();

        this.element = document.createElement("div");
        this.element.className = "sheet bg-sky-600 opacity-95";

        this.header = new SheetHeader("Mon compte", {
            onBack: () => navigation.back(),
            onClose: () => navigation.close(),
        });
        this.element.appendChild(this.header.getDOM());

        this.menu = document.createElement("div");
        this.menu.id = "menu-my-account";
        this.menu.className = "space-y-3";
        this.menu.innerHTML = `
            <button type="button" id="btn-my-issues" class="sheet-item"><span aria-hidden="true">📋</span> Mes cyclofiches</button>
            <button type="button" id="btn-my-profile" class="sheet-item"><span aria-hidden="true">👤</span> Mes infos personnelles</button>
            <button type="button" id="btn-change-password" class="sheet-item"><span aria-hidden="true">🔑</span> Changer de mot de passe</button>
            <button type="button" id="btn-deconnexion" class="w-full py-2 text-sm underline opacity-90 hover:opacity-100">Se déconnecter</button>
            <button type="button" id="btn-delete-account" class="w-full py-1 text-xs underline opacity-75 hover:opacity-100">Supprimer mon compte</button>
        `;
        this.element.appendChild(this.menu);

        const backToMenu = () => this.showView('menu');
        const closeAndReset = () => this.navigation.close();

        this.stepMyIssues = new StepMyIssues(this.api, backToMenu);
        this.stepMyProfile = new StepMyProfile(this.api, backToMenu);
        this.stepChangePassword = new StepChangePassword(this.api, backToMenu);
        this.stepDeleteAccount = new StepDeleteAccount(this.api, closeAndReset);
        this.stepResetPassword = new StepResetPassword(this.api, closeAndReset, () => this.showView('login'));
        this.stepLoginOrSignIn = new StepLoginOrSignIn(this.api, this.stepResetPassword, closeAndReset);

        // Sous-écrans : [étape, titre de l'en-tête, vue à laquelle « ‹ » ramène]
        this.views = {
            issues: [this.stepMyIssues, "Mes cyclofiches", 'menu'],
            profile: [this.stepMyProfile, "Mes infos personnelles", 'menu'],
            password: [this.stepChangePassword, "Mot de passe", 'menu'],
            delete: [this.stepDeleteAccount, "Supprimer mon compte", 'menu'],
            login: [this.stepLoginOrSignIn, "Connexion / Inscription", null],
            reset: [this.stepResetPassword, "Mot de passe oublié", 'login'],
        };
        Object.values(this.views).forEach(([step]) => {
            this.element.appendChild(step.getDOM());
            step.hide();
            // le titre est porté par l'en-tête du menu
            step.getDOM().querySelector('h2')?.classList.add('hidden');
        });
        // « Mot de passe oublié » est déclenché depuis l'étape de connexion
        this.stepLoginOrSignIn.forgotPasswordBtn.addEventListener('click', () => this.showView('reset'));

        this.menu.querySelector("#btn-my-issues").addEventListener('click', () => this.showView('issues'));
        this.menu.querySelector("#btn-my-profile").addEventListener('click', () => this.showView('profile'));
        this.menu.querySelector("#btn-change-password").addEventListener('click', () => this.showView('password'));
        this.menu.querySelector("#btn-delete-account").addEventListener('click', () => this.showView('delete'));
        this.menu.querySelector("#btn-deconnexion").addEventListener('click', () => {
            this.api.logout();
            this.flashbag.success('Déconnexion réussie');
            this.navigation.close();
        });

        this.view = null;
        this.hide();
    }

    /** Vue racine : la liste des actions si connecté, sinon directement la connexion. */
    rootView() {
        return this.api.isLogged() ? 'menu' : 'login';
    }

    showView(name) {
        this.menu.classList.add('hidden');
        Object.values(this.views).forEach(([step]) => step.hide());

        if (name === 'menu') {
            this.menu.classList.remove('hidden');
            this.header.setTitle("Mon compte");
        } else {
            const [step, title] = this.views[name];
            step.show();
            this.header.setTitle(title);
        }
        this.view = name;
        this.header.toggleBack(name !== this.rootView());
        this.element.scrollTop = 0;
    }

    show() {
        this.showView(this.rootView());
        this.element.classList.remove("hidden");
    }

    hide() {
        this.element.classList.add("hidden");
    }

    /** Retour d'un cran dans le menu ; false quand on est déjà à la racine. */
    back() {
        if (this.view === this.rootView() || this.view === null) {
            return false;
        }
        const parent = this.view === 'menu' ? null : this.views[this.view][2];
        this.showView(parent ?? this.rootView());
        return true;
    }

    reset() {
        this.stepChangePassword.reset();
        this.stepDeleteAccount.reset();
        this.stepResetPassword.reset();
        this.stepLoginOrSignIn.reset();
        this.view = null;
    }

    getDOM() {
        return this.element;
    }
}

export default MenuMyAccount;
