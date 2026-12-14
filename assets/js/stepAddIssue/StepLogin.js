import singletonFlashBag from "../form/flashbag.js";
import LoaderManager from "../LoaderManager.js";

/**
 * Première étape du signalement : qui signale ?
 *  - « Se connecter » : compte existant (avec « Mot de passe oublié »)
 *  - « Créer mon compte » : inscription ; tant que l'email n'est pas confirmé, la fiche part avec les
 *    coordonnées saisies (elle apparaîtra dans « Mes cyclofiches », rattachée par l'email)
 *  - « Continuer sans compte » : prénom, nom, email (téléphone facultatif)
 *
 * « Suivant › » exécute l'action du choix (connexion, inscription, contrôle des coordonnées).
 */
class StepLogin {
    /**
     * @param {ApiClient} api
     * @param {function(): Promise<boolean>} afterLogin appelée après connexion ; false bloque la suite
     */
    constructor(api, afterLogin = async () => true) {
        this.api = api;
        this.afterLogin = afterLogin;
        this.mode = null;
        this.element = document.createElement("div");
        this.element.classList.add("step");

        this.element.innerHTML = `
      <h2 class="text-xl font-semibold mb-1">Vos coordonnées</h2>
      <p class="mb-4 text-sm opacity-90">Elles permettent de vous tenir informé·e du suivi. Elles ne sont jamais affichées publiquement. <a href="/confidentialite" target="_blank" rel="noopener" class="underline">En savoir plus</a></p>

      <div class="grid gap-2 mb-4" role="radiogroup">
        <button type="button" data-mode="login" role="radio" class="identity-choice">J'ai déjà un compte</button>
        <button type="button" data-mode="signup" role="radio" class="identity-choice">Créer mon compte</button>
        <button type="button" data-mode="guest" role="radio" class="identity-choice">Continuer sans compte</button>
      </div>

      <div data-panel="login" class="hidden space-y-3">
        <input name="loginEmail" type="email" placeholder="Email" autocomplete="username" class="input" />
        <input name="loginPassword" type="password" placeholder="Mot de passe" autocomplete="current-password" class="input" />
        <button type="button" data-forgot class="underline text-sm">Mot de passe oublié ?</button>
      </div>

      <div data-panel="signup" class="hidden space-y-3">
        <input name="signupFirstname" type="text" placeholder="Prénom" autocomplete="given-name" class="input" />
        <input name="signupLastname" type="text" placeholder="Nom" autocomplete="family-name" class="input" />
        <input name="signupEmail" type="email" placeholder="Email" autocomplete="email" class="input" />
        <input name="signupPhone" type="tel" placeholder="Téléphone" autocomplete="tel" class="input" />
        <input name="signupPassword" type="password" placeholder="Mot de passe" autocomplete="new-password" class="input" />
        <input name="signupPasswordRepeated" type="password" placeholder="Mot de passe (confirmation)" autocomplete="new-password" class="input" />
        <p class="text-sm opacity-90">Un email de confirmation vous sera envoyé.</p>
      </div>

      <div data-panel="guest" class="hidden space-y-3">
        <input name="firstname" type="text" placeholder="Prénom" autocomplete="given-name" class="input" />
        <input name="lastname" type="text" placeholder="Nom" autocomplete="family-name" class="input" />
        <input name="email" type="email" placeholder="Email" autocomplete="email" class="input" />
        <input name="phone" type="tel" placeholder="Téléphone (facultatif)" autocomplete="tel" class="input" />
      </div>
    `;

        this.flashbag = singletonFlashBag.getInstance();
        this.loader = new LoaderManager("Connexion en cours...");

        this.element.querySelectorAll("[data-mode]").forEach(btn =>
            btn.addEventListener("click", () => this.setMode(btn.dataset.mode))
        );
        this.element.querySelector("[data-forgot]").addEventListener("click", () => this.forgotPassword());
    }

    field(name) {
        return this.element.querySelector(`[name='${name}']`);
    }

    value(name) {
        return this.field(name).value.trim();
    }

    setMode(mode) {
        this.mode = mode;
        this.element.querySelectorAll("[data-mode]").forEach(btn => {
            const active = btn.dataset.mode === mode;
            btn.classList.toggle("is-active", active);
            btn.setAttribute("aria-checked", active ? "true" : "false");
        });
        this.element.querySelectorAll("[data-panel]").forEach(panel =>
            panel.classList.toggle("hidden", panel.dataset.panel !== mode)
        );
        this.element.querySelector(`[data-panel='${mode}'] input`)?.focus();
    }

    shouldBeSkip() {
        return this.api.isLogged();
    }

    /** Action de « Suivant › ». */
    async onNext() {
        switch (this.mode) {
            case "login": return this.login();
            case "signup": return this.signup();
            case "guest": return this.validateGuest();
            default:
                this.flashbag.error("Choisissez comment vous souhaitez signaler : avec votre compte, en créant un compte ou sans compte.");
                return false;
        }
    }

    async login() {
        const email = this.value("loginEmail");
        const password = this.field("loginPassword").value;
        if (!email || !password) {
            this.flashbag.error("Saisissez votre email et votre mot de passe.");
            return false;
        }
        this.loader.show();
        try {
            await this.api.login(email, password);
        } catch (reason) {
            this.flashbag.error(reason.message || reason);
            return false;
        } finally {
            this.loader.hide();
        }
        this.flashbag.success("Connexion réussie");
        return this.afterLogin();
    }

    async forgotPassword() {
        const email = this.value("loginEmail");
        if (!email) {
            this.flashbag.error("Saisissez votre email, puis cliquez sur « Mot de passe oublié ? ».");
            return;
        }
        try {
            const data = await this.api.requestPasswordReset(email);
            this.flashbag.success(data.message || "Un email de réinitialisation vous a été envoyé.");
        } catch (e) {
            this.flashbag.error(e.message);
        }
    }

    async signup() {
        const firstname = this.value("signupFirstname");
        const lastname = this.value("signupLastname");
        const email = this.value("signupEmail");
        const phone = this.value("signupPhone");
        const password = this.field("signupPassword").value;

        if (!firstname || !lastname || !email || !phone || !password) {
            this.flashbag.error("Tous les champs sont obligatoires pour créer un compte.");
            return false;
        }
        if (password !== this.field("signupPasswordRepeated").value) {
            this.flashbag.error("Les 2 mots de passe sont différents.");
            return false;
        }

        this.loader.show();
        try {
            await this.api.signIn(firstname, lastname, email, phone, password);
        } catch (e) {
            this.flashbag.error(e.message || "Une erreur est survenue");
            return false;
        } finally {
            this.loader.hide();
        }

        // Compte pas encore confirmé : la fiche part avec ces coordonnées
        this.field("firstname").value = firstname;
        this.field("lastname").value = lastname;
        this.field("email").value = email;
        this.field("phone").value = phone;
        this.setMode("guest");
        this.flashbag.success("Compte créé ! Confirmez votre email avec le lien reçu. Votre signalement sera envoyé avec ces coordonnées et apparaîtra dans « Mes cyclofiches ».");
        return true;
    }

    validateGuest() {
        const missing = ["firstname", "lastname", "email"].some(name => this.value(name) === "");
        if (missing) {
            this.flashbag.error("Prénom, nom et email sont obligatoires.");
            return false;
        }
        if (!this.field("email").checkValidity()) {
            this.flashbag.error("L'adresse email n'est pas valide.");
            return false;
        }
        return true;
    }

    /** L'étape a été faite (connexion, inscription ou coordonnées) : le stepper peut revenir dessus. */
    validate() {
        return this.mode === "guest" ? this.validateGuest() : this.api.isLogged();
    }

    reset() {
        this.element.querySelectorAll("input").forEach(input => { input.value = ""; });
        this.mode = null;
        this.element.querySelectorAll("[data-mode]").forEach(btn => {
            btn.classList.remove("is-active");
            btn.setAttribute("aria-checked", "false");
        });
        this.element.querySelectorAll("[data-panel]").forEach(panel => panel.classList.add("hidden"));
    }

    show() {
        this.element.classList.remove("hidden");
    }

    hide() {
        this.element.classList.add("hidden");
    }

    getDOM() {
        return this.element;
    }
}

export default StepLogin;
