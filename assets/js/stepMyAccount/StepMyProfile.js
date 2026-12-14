import singletonFlashBag from "../form/flashbag.js";
import LoaderManager from "../LoaderManager.js";
import { escapeHtml } from "../map/MapManager.js";

/**
 * Affiche les erreurs de validation renvoyées par l'API ({errors: {champ: [messages]}}).
 */
export function errorMessage(err) {
    const details = Object.values(err.errors ?? {}).flat();
    return escapeHtml(details.length ? details.join(' ') : err.message);
}

/**
 * « Modifier mes infos personnelles » (prénom, nom, téléphone).
 */
class StepMyProfile {
    constructor(api, callbackOnBack) {
        this.api = api;
        this.callbackOnBack = callbackOnBack;

        this.element = document.createElement("div");
        this.element.classList.add("step");
        this.element.innerHTML = `
            <h2 class="text-xl font-semibold mb-4">Mes infos personnelles</h2>
            <form id="profileForm" class="space-y-3">
                <label class="block text-sm">Email (identifiant du compte)
                    <input name="email" type="email" class="input" disabled />
                </label>
                <label class="block text-sm">Prénom
                    <input name="firstname" type="text" class="input" autocomplete="given-name" required />
                </label>
                <label class="block text-sm">Nom
                    <input name="lastname" type="text" class="input" autocomplete="family-name" required />
                </label>
                <label class="block text-sm">Téléphone
                    <input name="phone" type="tel" class="input" autocomplete="tel" />
                </label>
                <button type="submit" class="btn w-full">Enregistrer</button>
                <button type="button" data-back class="underline">Retour</button>
            </form>
        `;
        this.form = this.element.querySelector("#profileForm");
        this.flashbag = singletonFlashBag.getInstance();
        this.loader = new LoaderManager("Enregistrement...");

        this.element.querySelector("[data-back]").addEventListener("click", () => {
            this.hide();
            this.callbackOnBack();
        });
        this.form.addEventListener("submit", async (event) => {
            event.preventDefault();
            this.loader.show();
            try {
                await this.api.updateMe({
                    firstname: this.form.firstname.value.trim(),
                    lastname: this.form.lastname.value.trim(),
                    phone: this.form.phone.value.trim(),
                });
                this.flashbag.success("Vos informations ont été enregistrées.");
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

    async show() {
        this.element.classList.remove("hidden");
        try {
            const me = await this.api.fetchMe();
            this.form.email.value = me.email ?? '';
            this.form.firstname.value = me.firstname ?? '';
            this.form.lastname.value = me.lastname ?? '';
            this.form.phone.value = me.phone ?? '';
        } catch (err) {
            this.flashbag.error(errorMessage(err));
        }
    }

    hide() {
        this.element.classList.add("hidden");
    }

    getDOM() {
        return this.element;
    }
}

export default StepMyProfile;
