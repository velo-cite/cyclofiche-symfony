class MenuPrincipal {
    constructor() {
        this.element = document.createElement("div");
        this.element.id = "menu";
        this.element.className = "fixed z-10 bottom-0 w-full md:max-w-lg -translate-x-1/2 left-1/2 bg-velocite rounded-t-3xl px-4 sm:px-6 md:px-8 py-4 shadow-lg text-white space-y-3 opacity-95";

        this.element.innerHTML = `
      <button id="btn-signaler-un-probleme" class="w-full bg-white text-sky-600 font-semibold py-2 rounded-lg hover:bg-gray-100">
        Signaler un problème
      </button>

      <a href="/stationnement-genant" class="block text-center text-sm underline hover:text-gray-100">Voir la carte du stationnement gênant</a>

      <div class="flex justify-between">
        <button id="btn-my-account" class="font-medium py-2 px-4 rounded-lg rounded-white border hover:bg-gray-100 hover:text-velocite">Mon compte</button>
        <button class="font-medium py-2 px-4 rounded-lg rounded-white border hover:bg-gray-100 hover:text-velocite">Tutoriel</button>
      </div>
    `;

        this.buttonReport = this.element.querySelector("#btn-signaler-un-probleme");
        this.myAccountBtn = this.element.querySelector("#btn-my-account");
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
}

export default MenuPrincipal;
