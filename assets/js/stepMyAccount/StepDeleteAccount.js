import singletonFlashBag from "../form/flashbag.js";
import LoaderManager from "../LoaderManager.js";

/**
 * « Supprimer mon compte » (RGPD) : mot de passe requis, puis confirmation.
 * Les cyclofiches restent visibles mais ne sont plus rattachées à la personne.
 */
class StepDeleteAccount {
    /**
     * @param {ApiClient} api
     * @param {function} onDeleted appelée une fois le compte supprimé
     */
    constructor(api, onDeleted) {
        this.api = api;
        this.element = document.createElement("div");
        this.element.classList.add("step");
        this.element.innerHTML = `
            <h2 class="text-xl font-semibold mb-4">Supprimer mon compte</h2>
            <form id="deleteAccountForm" class="space-y-3">
                <p class="text-sm">La suppression est définitive :</p>
                <ul class="text-sm list-disc pl-5 space-y-1">
                    <li>vos informations personnelles (nom, email, téléphone) sont effacées ;</li>
                    <li>vos cyclofiches restent sur la carte, sans aucun lien avec vous, et vous ne recevrez plus leur suivi ;</li>
                    <li>vos soutiens et observations de terrain sont supprimés.</li>
                </ul>
                <label class="block text-sm">Mot de passe
                    <input name="password" type="password" class="input" autocomplete="current-password" required />
                </label>
                <button type="submit" class="btn w-full">Supprimer définitivement mon compte</button>
            </form>
        `;
        this.form = this.element.querySelector("#deleteAccountForm");
        this.flashbag = singletonFlashBag.getInstance();
        this.loader = new LoaderManager("Suppression...");

        this.form.addEventListener("submit", async (event) => {
            event.preventDefault();
            if (!window.confirm("Supprimer définitivement votre compte ?")) {
                return;
            }
            this.loader.show();
            try {
                await this.api.deleteAccount(this.form.password.value);
                this.reset();
                this.flashbag.success("Votre compte a été supprimé.");
                onDeleted();
            } catch (err) {
                this.flashbag.error(err.message);
            } finally {
                this.loader.hide();
            }
        });
        this.hide();
    }

    reset() {
        this.form.reset();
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

export default StepDeleteAccount;
