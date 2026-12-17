const {describe, it} = require('node:test');
const assert = require('node:assert/strict');

const {isPrerelease, compareVersions} = require('../diff/version-utils');

describe('isPrerelease', () => {
    it('detects pre-release suffixes', () => {
        assert.equal(isPrerelease('10.2.0-beta.1'), true);
        assert.equal(isPrerelease('6.0.0-beta1'), true);
        assert.equal(isPrerelease('10.2.0-rc.1'), true);
        assert.equal(isPrerelease('10.2.0-alpha'), true);
    });

    it('does not treat releases as pre-releases', () => {
        assert.equal(isPrerelease('10.2.0'), false);
        assert.equal(isPrerelease('10.0.13'), false);
    });
});

describe('compareVersions', () => {
    it('returns 0 for equal versions', () => {
        assert.equal(compareVersions('10.1.7', '10.1.7'), 0);
        assert.equal(compareVersions('10.2.0-beta.1', '10.2.0-beta.1'), 0);
    });

    it('compares numerically, not as strings', () => {
        assert.ok(compareVersions('10.0.10', '10.0.9') > 0);
        assert.ok(compareVersions('10.0.0', '9.3.4') > 0);
        assert.ok(compareVersions('10.2.0-beta.10', '10.2.0-beta.2') > 0);
    });

    it('puts a pre-release below its release', () => {
        assert.ok(compareVersions('10.2.0-beta.1', '10.2.0') < 0);
        assert.ok(compareVersions('10.2.0', '10.2.0-rc.1') > 0);
        assert.ok(compareVersions('10.2.0-beta.1', '10.1.7') > 0);
    });

    it('sorts a mixed list', () => {
        const list = [
            '10.0.10',
            '6.0.0',
            '10.0.0-rc.1',
            '6.0.0-beta10',
            '10.0.0',
            '6.0.0-beta2',
            '10.0.0-alpha.1',
            '6.0.1',
            '10.0.0-beta.1',
            '6.0.0-beta1',
        ];

        assert.deepEqual([...list].sort(compareVersions), [
            '6.0.0-beta1',
            '6.0.0-beta2',
            '6.0.0-beta10',
            '6.0.0',
            '6.0.1',
            '10.0.0-alpha.1',
            '10.0.0-beta.1',
            '10.0.0-rc.1',
            '10.0.0',
            '10.0.10',
        ]);
    });
});
