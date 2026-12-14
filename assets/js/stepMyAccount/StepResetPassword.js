import singletonFlashBag from "../form/flashbag.js";
import LoaderManager from "../LoaderManager.js";

/**
 * Étape "Mot de passe oublié" : envoie un lien de réinitialisation par email.
 * Le changement de mot de passe se fait ensuite sur la page ouverte depuis ce lien.
 */
class StepResetPassword {
    /**
     * @param {ApiClient} api
     * @param {Function} callbackOnSuccess appelée une fois le lien envoyé
     * @param {Function} callbackOnBack appelée quand l'utilisateur revient en arrière
     */
    constructor(api, callbackOnSuccess, callbackOnBack) {
        this.api = api;
        this.callbackOnSuccess = callbackOnSuccess;
        this.callbackOnBack = callbackOnBack;

        this.element = document.createElement("div");
        this.element.classList.add("step");

        this.element.innerHTML = `
            <h2 class="text-xl font-semibold mb-4">Réinitialisation du mot de passe</h2>
            <p class="mb-4">Saisissez votre adresse email et nous vous enverrons un lien pour réinitialiser votre mot de passe.</p>

            <form id="resetRequestForm" class="space-y-3">
                <input name="email" type="email" placeholder="Votre email" class="input" autocomplete="email" />
                <button type="submit" id="sendResetLink" class="btn w-full bg-blue-500 hover:bg-blue-600">Envoyer le lien</button>
                <button type="button" id="backToLogin" class="underline">Retour</button>
            </form>
        `;

        this.resetRequestForm = this.element.querySelector("#resetRequestForm");
        this.backBtn = this.element.querySelector("#backToLogin");

        this.flashbag = singletonFlashBag.getInstance();
        this.loader = new LoaderManager("Traitement en cours...");

        this._bindEvents();
        this.hide();
    }

    _bindEvents() {
        this.resetRequestForm.addEventListener("submit", async (event) => {
            event.preventDefault();

            const email = this.resetRequestForm.querySelector("[name='email']").value.trim();
            if (!email) {
                this.flashbag.error("Veuillez saisir un email");
                return;
            }

            this.loader.show();
            try {
                const data = await this.api.requestPasswordReset(email);
                this.flashbag.success(data.message || "Si l'email existe, un lien a été envoyé");
                this.reset();
                this.hide();
                this.callbackOnSuccess();
            } catch (err) {
                this.flashbag.error(err.message || "Erreur lors de l'envoi du lien");
            } finally {
                this.loader.hide();
            }
        });

        this.backBtn.addEventListener("click", () => {
            this.reset();
            this.hide();
            this.callbackOnBack();
        });
    }

    getDOM() {
        return this.element;
    }

    show() {
        this.element.classList.remove("hidden");
    }

    hide() {
        this.element.classList.add("hidden");
    }

    reset() {
        this.resetRequestForm.reset();
    }
}

export default StepResetPassword;
