import MenuPrincipal from "./menu/MenuPrincipal.js";
import MenuAddIssue from "./menu/MenuAddIssue.js";
import MenuMyAccount from "./menu/MenuMyAccount.js";
import MenuHelp from "./menu/MenuHelp.js";
import { Navigation } from "./ui/Navigation.js";

export class AppController {
    constructor(api, mapManager) {
        this.api = api;
        this.menuPrincipal = new MenuPrincipal();
        [this.menuPrincipal].forEach(menu => document.body.appendChild(menu.getDOM()));
        this.menuPrincipal.hide();

        // Proxy : les menus reçoivent la navigation avant qu'elle soit construite
        const navigation = { back: () => this.nav.back(), close: () => this.nav.close() };
        this.menuAddIssue = new MenuAddIssue(api, navigation);
        this.menuMyAccount = new MenuMyAccount(api, navigation);
        this.menuHelp = new MenuHelp(navigation, () => this.nav.open(this.menuAddIssue));

        [this.menuAddIssue, this.menuMyAccount, this.menuHelp].forEach(menu => {
            menu.hide();
            document.body.appendChild(menu.getDOM());
        });

        const home = {
            show: () => {
                this.menuPrincipal.setLogged(api.isLogged());
                this.menuPrincipal.show();
            },
            hide: () => this.menuPrincipal.hide(),
        };
        this.nav = new Navigation(home);

        this.menuPrincipal.onReportClick(() => this.nav.open(this.menuAddIssue));
        this.menuPrincipal.myAccountClick(() => this.nav.open(this.menuMyAccount));
        this.menuPrincipal.onHelpClick(() => this.nav.open(this.menuHelp));

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && !event.defaultPrevented) {
                this.nav.back();
            }
        });

        window.addEventListener("issueAdded", (e) => {
            this.nav.close({ force: true }); // fiche envoyée : rien à abandonner
            mapManager.acceptNewIssue(e.detail);
        });
    }
}
