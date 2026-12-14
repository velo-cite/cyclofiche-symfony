class StepIssueType {
    /**
     * @param {ApiClient} api
     * @param {Function} onHintChange appelée avec le message d'aide de la catégorie choisie (ou null)
     */
    constructor(api, onHintChange = () => {}) {
        this.api = api;
        this.onHintChange = onHintChange;
        this.hints = {};
        this.element = document.createElement("div");
        this.element.classList.add("step");

        this.element.innerHTML = `
          <label class="text-xl font-semibold mb-4" for="categoryLabel">Type de signalement</label>
          <select name="categoryLabel" id="categoryLabel" required class="input">
            <option value="">-- Choisissez un type --</option>
          </select>
          <p id="categoryHint" class="mt-2 text-sm bg-yellow-100 text-yellow-900 rounded p-2 hidden"></p>
        `;

        this.select = this.element.querySelector("#categoryLabel");
        this.hint = this.element.querySelector("#categoryHint");
        this.select.addEventListener("change", () => this.updateHint());
        this.loadCategories();
    }

    loadCategories() {
        this.api.fetchCategories()
            .then((categories) => {
                categories.forEach((category) => {
                    const option = document.createElement('option');
                    option.value = category['@id'];
                    option.textContent = category['libelle'];
                    this.hints[category['@id']] = category['hint'] || null;
                    this.select.appendChild(option);
                });
            });
    }

    updateHint() {
        const hint = this.hints[this.select.value] || null;
        this.hint.textContent = hint || "";
        this.hint.classList.toggle("hidden", !hint);
        this.onHintChange(hint);
    }

    validate() {
        return this.select.value !== "";
    }

    reset() {
        this.select.value = "";
        this.updateHint();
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

export default StepIssueType;
