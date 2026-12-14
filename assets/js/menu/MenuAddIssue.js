import singletonFlashBag from "../form/flashbag.js";
// Dans MenuAddIssue.js (extrait simplifié)
import Stepper from "../stepAddIssue/Stepper.js";
import StepLogin from "../stepAddIssue/StepLogin.js";
import StepAddress from "../stepAddIssue/StepAddress.js";
import StepIssueType from "../stepAddIssue/StepIssueType.js";
import StepDescription from "../stepAddIssue/StepDescription.js";
import StepPhoto from "../stepAddIssue/StepPhoto.js";

class MenuAddIssue {
    constructor(api) {
        this.api = api;
        // Construire le DOM de ton menu (ou récupérer avec querySelector)
        this.container = document.createElement("div");
        this.container.id = "menuIssue";
        this.container.className = "fixed z-1 bottom-0 w-full md:max-w-lg -translate-x-1/2 left-1/2 bg-redimportant text-white rounded-t-3xl p-6 rounded-white border hidden";

        this.form = document.createElement('form');
        this.form.id = "reportForm";
        this.form.className = "space-y-6"

        // Conteneur des étapes
        this.stepsContainer = document.createElement('div');
        this.stepsContainer.classList.add("steps-container");

        const steps = [
            new StepLogin(api, () => this.stepper.nextStep()),
            new StepAddress(),
            new StepIssueType(api, (hint) => this.stepPhoto.setHint(hint)),
            new StepDescription(),
            this.stepPhoto = new StepPhoto(),
        ];

        // Boutons de navigation
        this.prevBtn = document.createElement('button');
        this.nextBtn = document.createElement('button');
        this.prevBtn.textContent = "< Précédent";
        this.prevBtn.classList.add('btn', 'btn-red');
        this.nextBtn.textContent = "Suivant >";
        this.nextBtn.classList.add('btn', 'btn-red');

        this.stepper = new Stepper(steps, this.stepsContainer, this.prevBtn, this.nextBtn, () => this.submit());

        this.form.appendChild(this.stepsContainer);
        this.container.appendChild(this.form);

        // <!-- Navigation -->
        this.divNavigation = document.createElement('div');
        this.divNavigation.className = "flex justify-between mt-6";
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
            .map(i => `• ${i.reference} — ${i.category ?? ''} (${i.distance} m) : ${i.title || i.description || ''}`)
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
            this.flashbag.success('Merci pour votre contribution !');
            this.stepper.reset();

            this.hide();
        } catch (e) {
            console.error(e);
        }
    }

    getDOM() {
        return this.container;
    }

    show() {
        this.container.classList.remove("hidden");
    }

    hide() {
        this.container.classList.add("hidden");
    }
}

export default MenuAddIssue;
