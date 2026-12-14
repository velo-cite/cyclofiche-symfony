import { test } from 'node:test';
import assert from 'node:assert/strict';
import { issueLabel } from '../../assets/js/issueLabel.js';

test('nomme une fiche par son titre', () => {
    assert.equal(issueLabel({ reference: 'F-2026-12-01', title: ' Piste coupée ', category: { libelle: 'Chantiers' } }), 'Piste coupée');
});

test('à défaut, par sa catégorie (objet ou libellé)', () => {
    assert.equal(issueLabel({ reference: 'F-2026-12-01', title: '', category: { libelle: 'Chantiers' } }), 'Chantiers');
    assert.equal(issueLabel({ reference: 'F-2026-12-01', category: 'Chantiers' }), 'Chantiers');
});

test("jamais par sa référence", () => {
    assert.equal(issueLabel({ reference: 'F-2026-12-01' }), 'Cyclofiche');
});
