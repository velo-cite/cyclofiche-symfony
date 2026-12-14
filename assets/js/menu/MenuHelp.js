import { SheetHeader } from "../ui/SheetHeader.js";

/**
 * « Comment ça marche ? » : courte aide en remplacement de l'ancien bouton « Tutoriel » inactif.
 */
class MenuHelp {
    /**
     * @param {{back: Function, close: Function}} navigation
     * @param {Function} onReport ouvre directement le signalement
     */
    constructor(navigation, onReport) {
        this.element = document.createElement("div");
        this.element.id = "menuHelp";
        this.element.className = "sheet bg-velocite opacity-95 hidden";

        const header = new SheetHeader("Comment ça marche ?", {
            onClose: () => navigation.close(),
        });
        this.element.appendChild(header.getDOM());

        const content = document.createElement("div");
        content.className = "sheet-section text-sm";
        content.innerHTML = `
            <p>Cyclofiche permet de signaler à Vélo-Cité un problème rencontré à vélo dans la métropole bordelaise.</p>
            <h3>📍 1. Signaler</h3>
            <p>Touchez « Signaler un problème », placez le point sur la carte (ou saisissez l'adresse), choisissez le type de problème, décrivez-le et ajoutez jusqu'à 3 photos.</p>
            <h3>🔎 2. Suivre</h3>
            <p>Vélo-Cité vérifie la fiche puis la transmet à la Métropole. Suivez son statut dans « Mon compte › Mes cyclofiches » ; un email vous prévient à chaque étape.</p>
            <h3>👍 3. Soutenir</h3>
            <p>Touchez un point de la carte pour voir une fiche. Connecté·e, vous pouvez la soutenir ou indiquer que le problème est réglé.</p>
            <h3>🚗 Stationnement gênant</h3>
            <p>Les voitures garées sur les pistes et trottoirs alimentent une carte de chaleur dédiée plutôt que des points individuels.</p>
            <button type="button" data-help-report class="w-full mt-5 bg-white text-sky-600 font-semibold py-3 rounded-xl shadow hover:bg-gray-100">📍 Signaler un problème</button>
        `;
        content.querySelector("[data-help-report]").addEventListener("click", onReport);
        this.element.appendChild(content);
    }

    show() {
        this.element.classList.remove("hidden");
        this.element.scrollTop = 0;
    }

    hide() {
        this.element.classList.add("hidden");
    }

    getDOM() {
        return this.element;
    }
}

export default MenuHelp;
