class MenuPrincipal {
    constructor() {
        this.element = document.createElement("div");
        this.element.id = "menu";
        this.element.className = "sheet bg-velocite pt-4 space-y-3 opacity-95";

        this.element.innerHTML = `
      <button type="button" id="btn-signaler-un-probleme" class="w-full bg-white text-sky-600 font-semibold py-3 rounded-xl shadow hover:bg-gray-100">
        <span aria-hidden="true">📍</span> Signaler un problème
      </button>

      <nav class="grid grid-cols-3 gap-2" aria-label="Menu principal">
        <button type="button" id="btn-my-account" class="home-tile"><span class="home-tile-icon" aria-hidden="true">👤</span><span data-account-label>Mon compte</span></button>
        <a href="/stationnement-genant" id="link-heatmap" class="home-tile"><span class="home-tile-icon" aria-hidden="true">🚗</span>Stationnement gênant</a>
        <button type="button" id="btn-help" class="home-tile"><span class="home-tile-icon" aria-hidden="true">❓</span>Comment ça marche ?</button>
      </nav>
    `;

        this.buttonReport = this.element.querySelector("#btn-signaler-un-probleme");
        this.myAccountBtn = this.element.querySelector("#btn-my-account");
        this.helpBtn = this.element.querySelector("#btn-help");
        this.accountLabel = this.element.querySelector("[data-account-label]");
    }

    /** « Mon compte » si connecté, « Se connecter » sinon. */
    setLogged(isLogged) {
        this.accountLabel.textContent = isLogged ? "Mon compte" : "Se connecter";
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

    onReportClick(callback) {
        this.buttonReport.addEventListener("click", callback);
    }

    myAccountClick(callback) {
        this.myAccountBtn.addEventListener("click", callback);
    }

    onHelpClick(callback) {
        this.helpBtn.addEventListener("click", callback);
    }
}

export default MenuPrincipal;
