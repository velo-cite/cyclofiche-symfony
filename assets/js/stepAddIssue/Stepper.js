import singletonFlashBag from "../form/flashbag.js";
class Stepper {
    /**
     * @param {Array} steps - tableau d'instances des étapes (objets avec méthodes show, hide, validate, reset, getDOM)
     * @param {HTMLElement} container - élément DOM parent où injecter les étapes
     * @param {HTMLElement} prevBtn - bouton "Précédent"
     * @param {HTMLElement} nextBtn - bouton "Suivant"
     * @param {callback} onComplete - callback appelée lorsque le stepper arrive à la fin
     * @param {callback} onChange - appelée à chaque changement d'étape avec {current, total} (étapes sautées exclues)
     */
    constructor(steps, container, prevBtn, nextBtn, onComplete = () => {}, onChange = () => {}) {
        this.steps = steps;
        this.container = container;
        this.prevBtn = prevBtn;
        this.nextBtn = nextBtn;
        this.currentStepIndex = 0;
        this.onComplete = onComplete;
        this.onChange = onChange;
        this.flashbag = singletonFlashBag.getInstance();

        this._init();
    }

    _calculFirstStep(steps) {
        for (let i = 0; i < steps.length; i++){
            if (typeof steps[i].shouldBeSkip === "function") {
                if (!steps[i].shouldBeSkip()) {
                    this.currentStepIndex = i;
                    return;
                }
            } else {
                this.currentStepIndex = i;
                return;
            }
        }
    }

    _init() {
        // Injecter toutes les étapes dans le container, cachées sauf la première
        this.container.innerHTML = "";

        this._calculFirstStep(this.steps);

        this.steps.forEach((step, i) => {
            const dom = step.getDOM();
            if (i !== this.currentStepIndex) dom.classList.add("hidden");
            this.container.appendChild(dom);
        });

        this._updateButtons();

        this.prevBtn.addEventListener("click", () => this.prevStep());
        this.nextBtn.addEventListener("click", () => this.nextStep());
    }

    _updateButtons() {
        this.prevBtn.classList.toggle("hidden", !this.canGoBack());
        this.nextBtn.textContent = this.currentStepIndex === this.steps.length - 1 ? "Envoyer" : "Suivant ›";
        this.onChange(this.progress());
    }

    _isSkipped(step) {
        return typeof step.shouldBeSkip === "function" && step.shouldBeSkip();
    }

    /** Position dans le parcours, sans compter les étapes sautées (ex : connexion déjà faite). */
    progress() {
        const active = this.steps.filter(step => !this._isSkipped(step));
        const current = this.steps.slice(0, this.currentStepIndex + 1).filter(step => !this._isSkipped(step)).length;
        return { current: Math.max(current, 1), total: active.length };
    }

    /** Une étape précédente (non sautée) existe-t-elle ? */
    canGoBack() {
        return this.currentStepIndex > 0 && !this._isSkipped(this.steps[this.currentStepIndex - 1]);
    }

    nextStep() {
        const currentStep = this.steps[this.currentStepIndex];

        // Étape avec une action asynchrone sur « Suivant » (ex : connexion, création de compte) :
        // elle affiche elle-même ses erreurs et ne laisse passer qu'en cas de succès.
        if (typeof currentStep.onNext === "function") {
            if (this.pending) return;
            this.pending = true;
            Promise.resolve(currentStep.onNext())
                .then(ok => { if (ok) this._advance(); })
                .finally(() => { this.pending = false; });
            return;
        }

        // Valider l'étape actuelle
        if (!currentStep.validate()) {
            this.flashbag.error("Merci de remplir correctement cette étape avant de continuer.");
            return;
        }

        this._advance();
    }

    _advance() {
        const currentStep = this.steps[this.currentStepIndex];
        currentStep.hide();

        if (this.currentStepIndex < this.steps.length - 1) {
            this.currentStepIndex++;
            if (typeof this.steps[this.currentStepIndex].shouldBeSkip === "function") {
                if (this.steps[this.currentStepIndex].shouldBeSkip()) {
                    this.nextStep();
                }
            }
            this.steps[this.currentStepIndex].show();
            this._updateButtons();
        } else {
            // Terminé
            this._onComplete();
        }
    }

    prevStep() {
        if (!this.canGoBack()) return;

        this.steps[this.currentStepIndex].hide();
        this.currentStepIndex--;
        this.steps[this.currentStepIndex].show();
        this._updateButtons();
    }

    reset() {
        this.steps.forEach(step => {
            step.reset();
            step.hide();
        });
        this._calculFirstStep(this.steps);
        this.steps[this.currentStepIndex].show();
        this._updateButtons();
    }

    _onComplete() {
        this.onComplete();
    }
}

export default Stepper;