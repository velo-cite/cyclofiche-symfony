import { test } from 'node:test';
import assert from 'node:assert/strict';
import { parseLocation } from '../../assets/js/map/location.js';

test('renvoie [lng, lat] pour « lat,lng »', () => {
    assert.deepEqual(parseLocation('44.84,-0.58'), [-0.58, 44.84]);
    assert.deepEqual(parseLocation(' 44.84 , -0.58 '), [-0.58, 44.84]);
});

test('rejette une position vide ou incomplète (pas de point en 0,0)', () => {
    for (const value of [',', '', null, undefined, '44.84,', ',-0.58', 'abc,def', '1,2,3']) {
        assert.equal(parseLocation(value), null, String(value));
    }
});
