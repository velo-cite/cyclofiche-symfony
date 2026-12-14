import singletonFlashBag from "../form/flashbag.js";
// Dans MenuAddIssue.js (extrait simplifié)
import Stepper from "../stepAddIssue/Stepper.js";
import StepLogin from "../stepAddIssue/StepLogin.js";
import StepAddress from "../stepAddIssue/StepAddress.js";
import StepIssueType from "../stepAddIssue/StepIssueType.js";
import StepDescription from "../stepAddIssue/StepDescription.js";
import StepPhoto from "../stepAddIssue/StepPhoto.js";
import { SheetHeader } from "../ui/SheetHeader.js";
import { issueLabel } from "../issueLabel.js";

class MenuAddIssue {
    /**
     * @param {ApiClient} api
     * @param {{back: Function, close: Function}} navigation
     */
    constructor(api, navigation) {
        this.api = api;
        this.container = document.createElement("div");
        this.container.id = "menuIssue";
        this.container.className = "sheet bg-redimportant hidden";

        this.header = new SheetHeader("Signaler un problème", {
            onBack: () => navigation.back(),
            onClose: () => navigation.close(),
        });
        this.container.appendChild(this.header.getDOM());

        // Barre de progression du parcours
        this.progressBar = document.createElement("div");
        this.progressBar.className = "step-progress";
        this.progressBar.setAttribute("aria-hidden", "true");
        this.container.appendChild(this.progressBar);

        // Compte non vérifié : pas de signalement tant que l'email n'est pas confirmé
        this.unverifiedPanel = document.createElement("div");
        this.unverifiedPanel.className = "hidden space-y-4";
        this.unverifiedPanel.dataset.unverified = "";
        this.unverifiedPanel.innerHTML = `
            <p class="text-lg font-semibold">Confirmez votre adresse email</p>
            <p>Pour envoyer une cyclofiche avec votre compte, cliquez d'abord sur le lien de confirmation reçu par email à l'inscription.</p>
            <button type="button" data-resend class="w-full bg-white text-redimportant font-semibold py-2 rounded-lg hover:bg-gray-100">Renvoyer l'email de confirmation</button>
        `;
        this.unverifiedPanel.querySelector("[data-resend]").addEventListener("click", async () => {
            try {
                const res = await this.api.resendVerificationEmail();
                this.flashbag.success(res.message);
            } catch (e) {
                this.flashbag.error(e.message);
            }
        });
        this.container.appendChild(this.unverifiedPanel);

        this.form = document.createElement('form');
        this.form.id = "reportForm";
        this.form.className = "space-y-6"

        // Conteneur des étapes
        this.stepsContainer = document.createElement('div');
        this.stepsContainer.classList.add("steps-container");

        const steps = [
            new StepLogin(api, () => this.checkVerified()),
            new StepAddress(),
            new StepIssueType(api, (hint) => this.stepPhoto.setHint(hint)),
            new StepDescription(),
            this.stepPhoto = new StepPhoto(),
        ];

        // Boutons de navigation
        this.prevBtn = document.createElement('button');
        this.nextBtn = document.createElement('button');
        this.prevBtn.type = "button";
        this.nextBtn.type = "button";
        this.prevBtn.textContent = "‹ Précédent";
        this.prevBtn.classList.add('btn', 'btn-red');
        this.nextBtn.textContent = "Suivant ›";
        this.nextBtn.classList.add('btn', 'btn-red', 'ml-auto');

        this.stepper = new Stepper(
            steps, this.stepsContainer, this.prevBtn, this.nextBtn,
            () => this.submit(),
            (progress) => this.renderProgress(progress),
        );

        this.form.appendChild(this.stepsContainer);
        this.container.appendChild(this.form);

        // <!-- Navigation -->
        this.divNavigation = document.createElement('div');
        this.divNavigation.className = "flex gap-3 mt-6";
        this.divNavigation.appendChild(this.prevBtn);
        this.divNavigation.appendChild(this.nextBtn);
        this.container.appendChild(this.divNavigation);

        this.flashbag = singletonFlashBag.getInstance();
    }

    /**
     * Envoie les photos choisies une fois la fiche créée (avec le jeton remis à la création).
     */
    async uploadPhotos(issue) {
        const uploaded = [];
        for (const file of this.stepPhoto.getFiles()) {
            try {
                uploaded.push(await this.api.uploadPhoto(issue.id, issue.photoUploadToken, file));
            } catch (e) {
                this.flashbag.error(`Photo « ${file.name} » non envoyée : ${e.message}`);
            }
        }
        return uploaded;
    }

    /**
     * Prévient le cycliste si des cyclofiches encore ouvertes existent déjà tout près (doublons probables).
     * @returns {Promise<boolean>} true pour envoyer quand même
     */
    async confirmNoDuplicate(location) {
        let nearby = [];
        try {
            nearby = await this.api.fetchNearbyIssues(location);
        } catch (e) {
            return true; // position inconnue (adresse saisie à la main) : pas de vérification
        }
        if (!nearby.length) {
            return true;
        }
        const list = nearby
            .map(i => `• ${issueLabel(i)} (${i.distance} m)${i.description ? ' : ' + i.description : ''}`)
            .join('\n');

        return window.confirm(
            `Des cyclofiches sont déjà ouvertes à proximité :\n${list}\n\n`
            + `S'il s'agit du même problème, vous pouvez la soutenir depuis la carte.\n`
            + `Envoyer quand même votre cyclofiche ?`
        );
    }

    async submit() {
        const data = {
            category: this.form.categoryLabel.value,
            city: this.form.city.value,
            address: this.form.streetNumber.value + ' ' + this.form.streetName.value,
            location: `${this.form.latitude.value},${this.form.longitude.value}`,
            title: this.form.title.value,
            description: this.form.description.value,
            firstname: this.form.firstname.value,
            lastname: this.form.lastname.value,
            email: this.form.email.value,
            phone: this.form.phone.value,
        };

        if (!(await this.confirmNoDuplicate(data.location))) {
            return;
        }

        try {
            let res = await this.api.submitIssue(data);
            const photos = await this.uploadPhotos(res);
            if (photos.length) {
                res.photos = photos;
            }
            window.dispatchEvent(new CustomEvent("issueAdded", {detail: res}));
            if (res.state === 'submitted') {
                this.flashbag.success(`Merci ! Dernière étape : cliquez sur le lien envoyé à ${data.email} pour confirmer votre signalement.`, 15000);
            } else {
                this.flashbag.success('Merci pour votre contribution !');
            }
        } catch (e) {
            this.flashbag.error(e.message);
        }
    }

    getDOM() {
        return this.container;
    }

    renderProgress({ current, total }) {
        this.header.setSubtitle(`Étape ${current} sur ${total}`);
        this.header.toggleBack(current > 1);
        this.progressBar.innerHTML = Array.from({ length: total }, (_, i) =>
            `<span class="step-progress-segment${i < current ? ' is-done' : ''}"></span>`
        ).join('');
    }

    show() {
        // Chaque ouverture repart du début (l'étape de connexion dépend de l'état de connexion)
        this.stepper.reset();
        this.toggleUnverified(false);
        this.container.classList.remove("hidden");
        this.container.scrollTop = 0;
        this.checkVerified();
    }

    /**
     * Connecté avec un compte dont l'email n'est pas confirmé : on bloque le signalement.
     * @returns {Promise<boolean>} true si le signalement est possible
     */
    async checkVerified() {
        if (!this.api.isLogged()) {
            return true;
        }
        try {
            const me = await this.api.fetchMe();
            this.toggleUnverified(me.verified === false);
            return me.verified !== false;
        } catch (e) {
            return true; // en cas d'erreur réseau, l'API refusera de toute façon l'envoi
        }
    }

    toggleUnverified(blocked) {
        this.unverifiedPanel.classList.toggle("hidden", !blocked);
        [this.form, this.divNavigation, this.progressBar].forEach(el => el.classList.toggle("hidden", blocked));
        if (blocked) {
            this.header.setSubtitle("");
            this.header.toggleBack(false);
        } else {
            this.renderProgress(this.stepper.progress());
        }
    }

    hide() {
        this.container.classList.add("hidden");
    }

    /** Retour d'un cran : étape précédente s'il y en a une. */
    back() {
        if (this.stepper.canGoBack()) {
            this.stepper.prevStep();
            return true;
        }
        return false;
    }

    /** Quelque chose a-t-il été saisi (champ, position, photo) ? */
    hasUserInput() {
        const filled = Array.from(this.form.elements).some(el =>
            !['checkbox', 'radio', 'button', 'submit', 'file'].includes(el.type)
            && el.tagName !== 'BUTTON'
            && String(el.value ?? '').trim() !== ''
        );
        return filled || this.stepPhoto.getFiles().length > 0;
    }

    /** Demande confirmation avant d'abandonner un signalement commencé. */
    confirmLeave() {
        return !this.hasUserInput()
            || window.confirm("Abandonner ce signalement ? Les informations saisies seront perdues.");
    }

    /** Abandon du signalement : formulaire vidé, marqueur retiré. */
    reset() {
        this.stepper.reset();
    }
}

export default MenuAddIssue;
