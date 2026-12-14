import singletonFlashBag from "../form/flashbag.js";

export const MAX_PHOTOS = 3;

/**
 * Étape facultative : jusqu'à 3 photos, envoyées après la création de la cyclofiche.
 */
class StepPhoto {
    constructor() {
        this.element = document.createElement("div");
        this.element.classList.add("step");
        this.files = [];

        this.element.innerHTML = `
            <h2 class="text-xl font-semibold mb-2">Photos (facultatif)</h2>
            <p class="text-sm mb-2">Jusqu'à ${MAX_PHOTOS} photos.</p>
            <p id="photoHint" class="text-sm mb-2 hidden"></p>
            <input name="photo" type="file" accept="image/*" multiple class="input">
            <div id="photoPreview" class="flex gap-2 mt-3"></div>
        `;
        this.input = this.element.querySelector("input[name='photo']");
        this.preview = this.element.querySelector("#photoPreview");
        this.hint = this.element.querySelector("#photoHint");
        this.flashbag = singletonFlashBag.getInstance();

        this.input.addEventListener("change", () => {
            const selected = Array.from(this.input.files);
            if (this.files.length + selected.length > MAX_PHOTOS) {
                this.flashbag.warning(`${MAX_PHOTOS} photos maximum : les suivantes sont ignorées.`);
            }
            this.files = [...this.files, ...selected].slice(0, MAX_PHOTOS);
            this.input.value = "";
            this.renderPreview();
        });
    }

    /**
     * Message contextuel (ex. rappel pour les travaux).
     */
    setHint(text) {
        this.hint.textContent = text || "";
        this.hint.classList.toggle("hidden", !text);
    }

    renderPreview() {
        this.preview.innerHTML = "";
        this.files.forEach((file, index) => {
            const wrapper = document.createElement("div");
            wrapper.className = "relative";
            const img = document.createElement("img");
            img.src = URL.createObjectURL(file);
            img.className = "h-20 w-20 object-cover rounded";
            const remove = document.createElement("button");
            remove.type = "button";
            remove.textContent = "×";
            remove.className = "absolute top-0 right-0 bg-white text-black rounded-full w-5 h-5 leading-5";
            remove.addEventListener("click", () => {
                this.files.splice(index, 1);
                this.renderPreview();
            });
            wrapper.append(img, remove);
            this.preview.appendChild(wrapper);
        });
        this.input.disabled = this.files.length >= MAX_PHOTOS;
    }

    getFiles() {
        return this.files;
    }

    validate() {
        return true;
    }

    reset() {
        this.files = [];
        this.input.value = "";
        this.renderPreview();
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

export default StepPhoto;
