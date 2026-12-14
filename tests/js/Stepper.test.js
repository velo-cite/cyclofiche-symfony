import { test } from 'node:test';
import assert from 'node:assert/strict';

// DOM minimal : le flashbag et le stepper n'ont besoin que de quelques méthodes
const el = () => ({
    classList: { _s: new Set(), add(c) { this._s.add(c); }, remove(c) { this._s.delete(c); }, toggle(c, f) { (f ?? !this._s.has(c)) ? this._s.add(c) : this._s.delete(c); }, contains(c) { return this._s.has(c); } },
    listeners: {}, addEventListener(t, f) { this.listeners[t] = f; }, appendChild() {}, innerHTML: '', textContent: '',
});
const flashes = [];
globalThis.document = { getElementById: () => el(), createElement: () => el() };
const { default: singletonFlashBag } = await import('../../assets/js/form/flashbag.js');
const bag = singletonFlashBag.getInstance();
Object.getPrototypeOf(bag).error = (m) => flashes.push(m);
const { default: Stepper } = await import('../../assets/js/stepAddIssue/Stepper.js');

const step = (extra = {}) => {
    const dom = el();
    return { dom, shown: 0, validate: () => true, show() { this.shown++; dom.classList.remove('hidden'); }, hide() { dom.classList.add('hidden'); }, reset() {}, getDOM: () => dom, ...extra };
};
const tick = () => new Promise(r => setTimeout(r, 0));

test('une étape avec onNext() garde la main tant que son action asynchrone échoue', async () => {
    flashes.length = 0;
    const first = step({ onNext: async () => false });
    const second = step();
    const stepper = new Stepper([first, second], el(), el(), el());
    stepper.nextStep();
    await tick();
    assert.equal(stepper.currentStepIndex, 0);
    assert.deepEqual(flashes, [], "pas de message générique : l'étape affiche sa propre erreur");
});

test("une étape avec onNext() passe à la suite quand l'action réussit", async () => {
    const first = step({ onNext: async () => true });
    const second = step();
    const stepper = new Stepper([first, second], el(), el(), el());
    stepper.nextStep();
    await tick();
    assert.equal(stepper.currentStepIndex, 1);
    assert.ok(second.shown >= 1);
});

test("une étape sans onNext() reste validée par validate()", async () => {
    flashes.length = 0;
    const first = step({ validate: () => false });
    const stepper = new Stepper([first, step()], el(), el(), el());
    stepper.nextStep();
    assert.equal(stepper.currentStepIndex, 0);
    assert.equal(flashes.length, 1);
});
