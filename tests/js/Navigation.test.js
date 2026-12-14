import { test } from 'node:test';
import assert from 'node:assert/strict';
import { Navigation } from '../../assets/js/ui/Navigation.js';

function fakeMenu(name, backHandler = () => false) {
    return {
        name, visible: false, resets: 0,
        show() { this.visible = true; },
        hide() { this.visible = false; },
        back() { return backHandler(); },
        reset() { this.resets++; },
    };
}

function fakeHistory() {
    const h = {
        pushed: 0, backs: 0, listener: null,
        pushState() { this.pushed++; },
        back() { this.backs++; queueMicrotask(() => this.listener?.()); },
        pop() { this.listener?.(); }, // bouton « retour » du navigateur / Android
    };
    return h;
}

function setup() {
    const history = fakeHistory();
    const home = fakeMenu('home');
    const nav = new Navigation(home, {
        history,
        onPopState: (cb) => { history.listener = cb; },
    });
    return { history, home, nav };
}

test('affiche le menu principal au démarrage', () => {
    const { home, nav } = setup();
    assert.equal(home.visible, true);
    assert.equal(nav.current, home);
});

test("ouvrir un menu masque l'accueil et ajoute une entrée d'historique", () => {
    const { history, home, nav } = setup();
    const account = fakeMenu('account');
    nav.open(account);
    assert.equal(home.visible, false);
    assert.equal(account.visible, true);
    assert.equal(history.pushed, 1);
});

test("passer d'un menu à un autre n'empile pas l'historique", () => {
    const { history, nav } = setup();
    const a = fakeMenu('a'), b = fakeMenu('b');
    nav.open(a);
    nav.open(b);
    assert.equal(a.visible, false);
    assert.equal(b.visible, true);
    assert.equal(history.pushed, 1);
});

test("fermer revient à l'accueil, réinitialise le menu et consomme l'entrée d'historique", async () => {
    const { history, home, nav } = setup();
    const account = fakeMenu('account');
    nav.open(account);
    nav.close();
    await Promise.resolve();
    assert.equal(account.visible, false);
    assert.equal(account.resets, 1);
    assert.equal(home.visible, true);
    assert.equal(history.backs, 1);
    // le popstate provoqué par history.back() ne doit pas ré-ouvrir/fermer autre chose
    assert.equal(nav.current, home);
});

test("le bouton retour du navigateur revient d'abord en arrière dans le menu s'il le gère", () => {
    const { history, home, nav } = setup();
    let depth = 1;
    const account = fakeMenu('account', () => (depth > 0 ? (depth--, true) : false));
    nav.open(account);
    history.pop();
    assert.equal(account.visible, true, 'reste dans le menu (sous-écran fermé)');
    assert.equal(history.pushed, 2, "ré-empile une entrée pour le prochain retour");
    history.pop();
    assert.equal(account.visible, false);
    assert.equal(home.visible, true);
    assert.equal(history.pushed, 2);
});

test("back() (touche Échap, bouton ‹) ferme le menu quand il n'a plus de sous-écran", async () => {
    const { history, home, nav } = setup();
    const account = fakeMenu('account');
    nav.open(account);
    nav.back();
    await Promise.resolve();
    assert.equal(home.visible, true);
    assert.equal(history.backs, 1);
});

test("back() sur l'accueil ne fait rien", () => {
    const { history, home, nav } = setup();
    nav.back();
    assert.equal(home.visible, true);
    assert.equal(history.backs, 0);
});

test('un menu sans méthode back() se ferme directement', () => {
    const { home, nav } = setup();
    const simple = { visible: false, show() { this.visible = true; }, hide() { this.visible = false; } };
    nav.open(simple);
    nav.back();
    assert.equal(simple.visible, false);
    assert.equal(home.visible, true);
});
