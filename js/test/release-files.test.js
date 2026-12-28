const {describe, it, beforeEach, afterEach} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const os = require('os');
const path = require('path');
const crypto = require('crypto');

const {buildFileList} = require('../scripts/release-files');

const tag = '9.1.0';

/** @type {string} */
let dir;

/**
 * @param {string} name
 * @param {string} content
 * @return {{name: string, size: number, digest: string}}
 */
function addAsset(name, content) {
    fs.writeFileSync(path.join(dir, name), content);

    return {
        name: name,
        size: Buffer.byteLength(content),
        digest: 'sha256:' + sha256(content),
    };
}

/**
 * @param {string} content
 * @return {string}
 */
function sha256(content) {
    return crypto.createHash('sha256').update(content).digest('hex');
}

/**
 * @param {Object[]} assets
 * @return {Object}
 */
function release(assets) {
    return {tag_name: tag, draft: false, assets: assets};
}

describe('buildFileList', () => {
    beforeEach(() => {
        dir = fs.mkdtempSync(path.join(os.tmpdir(), 'espo-release-files-'));
    });

    afterEach(() => {
        fs.rmSync(dir, {recursive: true});
    });

    it('lists release and upgrade packages sorted by name', () => {
        const assets = [
            addAsset('EspoCRM-upgrade-9.0.5-to-9.1.0.zip', 'upgrade-a'),
            addAsset('EspoCRM-9.1.0.zip', 'release'),
            addAsset('EspoCRM-upgrade-9.0-to-9.1.0.zip', 'upgrade-b'),
        ];

        assert.deepEqual(buildFileList(tag, release(assets), dir), {
            version: tag,
            files: [
                {name: 'EspoCRM-9.1.0.zip', type: 'release', sha256: sha256('release')},
                {name: 'EspoCRM-upgrade-9.0-to-9.1.0.zip', type: 'upgrade', sha256: sha256('upgrade-b')},
                {name: 'EspoCRM-upgrade-9.0.5-to-9.1.0.zip', type: 'upgrade', sha256: sha256('upgrade-a')},
            ],
        });
    });

    it('handles a pre-release tag', () => {
        const preTag = '9.1.0-beta.1';

        const assets = [
            addAsset('EspoCRM-9.1.0-beta.1.zip', 'release'),
            addAsset('EspoCRM-upgrade-9.0-to-9.1.0-beta.1.zip', 'upgrade'),
        ];

        const result = buildFileList(preTag, {tag_name: preTag, draft: false, assets: assets}, dir);

        assert.deepEqual(result.files.map(it => it.type), ['release', 'upgrade']);
    });

    it('fails if the release data is for another tag', () => {
        const assets = [addAsset('EspoCRM-9.1.0.zip', 'release')];

        assert.throws(
            () => buildFileList('9.1.1', release(assets), dir),
            /is for tag '9\.1\.0', not '9\.1\.1'/
        );
    });

    it('fails for a draft', () => {
        const assets = [addAsset('EspoCRM-9.1.0.zip', 'release')];

        assert.throws(
            () => buildFileList(tag, {...release(assets), draft: true}, dir),
            /is a draft/
        );
    });

    it('fails for an asset name with unexpected characters', () => {
        const assets = [
            addAsset('EspoCRM-9.1.0.zip', 'release'),
            {name: '../EspoCRM-9.1.0.zip', size: 1, digest: 'sha256:00'},
        ];

        assert.throws(() => buildFileList(tag, release(assets), dir), /Unexpected asset name/);
    });

    it('fails for an asset that is not a package of the tag', () => {
        const assetsList = [
            [addAsset('EspoCRM-9.1.0.zip', 'release'), addAsset('notes.txt', 'notes')],
            [addAsset('EspoCRM-9.1.0.zip', 'release'), addAsset('EspoCRM-9.0.0.zip', 'old')],
            [addAsset('EspoCRM-9.1.0.zip', 'release'), addAsset('EspoCRM-upgrade-9.0-to-9.0.5.zip', 'old')],
        ];

        for (const assets of assetsList) {
            assert.throws(() => buildFileList(tag, release(assets), dir), /Unexpected asset '/);
        }
    });

    it('fails if an asset was not downloaded', () => {
        const assets = [addAsset('EspoCRM-9.1.0.zip', 'release')];

        fs.rmSync(path.join(dir, 'EspoCRM-9.1.0.zip'));

        assert.throws(() => buildFileList(tag, release(assets), dir), /was not downloaded/);
    });

    it('fails if an asset has no SHA-256 digest', () => {
        const asset = addAsset('EspoCRM-9.1.0.zip', 'release');

        for (const digest of [null, undefined, 'sha1:abc']) {
            assert.throws(
                () => buildFileList(tag, release([{...asset, digest: digest}]), dir),
                /has no SHA-256 digest/
            );
        }
    });

    it('fails on a size mismatch', () => {
        const asset = addAsset('EspoCRM-9.1.0.zip', 'release');

        assert.throws(
            () => buildFileList(tag, release([{...asset, size: asset.size + 1}]), dir),
            /Size mismatch/
        );
    });

    it('fails on a checksum mismatch', () => {
        const asset = addAsset('EspoCRM-9.1.0.zip', 'release');

        fs.writeFileSync(path.join(dir, asset.name), 'releasX');

        assert.throws(() => buildFileList(tag, release([asset]), dir), /Checksum mismatch/);
    });

    it('fails if the release package is missing', () => {
        const assets = [addAsset('EspoCRM-upgrade-9.0-to-9.1.0.zip', 'upgrade')];

        assert.throws(() => buildFileList(tag, release(assets), dir), /'EspoCRM-9\.1\.0\.zip' is missing/);
    });
});
