import singletonFlashBag from "../form/flashbag.js";
import LoaderManager from "../LoaderManager.js";
import { errorMessage } from "./StepMyProfile.js";

/**
 * « Changer de mot de passe » pour le cycliste connecté (mot de passe actuel requis).
 */
class StepChangePassword {
    constructor(api, callbackOnBack) {
        this.api = api;
        this.callbackOnBack = callbackOnBack;

        this.element = document.createElement("div");
        this.element.classList.add("step");
        this.element.innerHTML = `
            <h2 class="text-xl font-semibold mb-4">Changer de mot de passe</h2>
            <form id="changePasswordForm" class="space-y-3">
                <label class="block text-sm">Mot de passe actuel
                    <input name="currentPassword" type="password" class="input" autocomplete="current-password" required />
                </label>
                <label class="block text-sm">Nouveau mot de passe
                    <input name="newPassword" type="password" class="input" autocomplete="new-password" required />
                </label>
                <label class="block text-sm">Confirmation du nouveau mot de passe
                    <input name="confirmPassword" type="password" class="input" autocomplete="new-password" required />
                </label>
                <p class="text-xs">Choisissez un mot de passe long et difficile à deviner (une phrase par exemple).</p>
                <button type="submit" class="btn w-full">Changer le mot de passe</button>
                <button type="button" data-back class="underline">Retour</button>
            </form>
        `;
        this.form = this.element.querySelector("#changePasswordForm");
        this.flashbag = singletonFlashBag.getInstance();
        this.loader = new LoaderManager("Enregistrement...");

        this.element.querySelector("[data-back]").addEventListener("click", () => {
            this.reset();
            this.hide();
            this.callbackOnBack();
        });
        this.form.addEventListener("submit", async (event) => {
            event.preventDefault();
            if (this.form.newPassword.value !== this.form.confirmPassword.value) {
                this.flashbag.error("Les deux nouveaux mots de passe ne correspondent pas.");
                return;
            }
            this.loader.show();
            try {
                await this.api.changePassword(this.form.currentPassword.value, this.form.newPassword.value);
                this.flashbag.success("Votre mot de passe a été modifié.");
                this.reset();
                this.hide();
                this.callbackOnBack();
            } catch (err) {
                this.flashbag.error(errorMessage(err));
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

export default StepChangePassword;
