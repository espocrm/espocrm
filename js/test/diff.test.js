const {describe, it, before, after, beforeEach, afterEach, mock} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const os = require('os');
const path = require('path');

const Diff = require('../diff');
const {compareVersions} = require('../diff/version-utils');

const RELEASES = [
    '9.3.0',
    '9.3.1',
    '10.0.0',
    '10.0.1',
    '10.0.2',
    '10.1.0',
    '10.1.1',
    '10.1.2',
    '10.1.3',
];

/**
 * Replaces the real repository. Versions are tags, commit hashes are `hash-{tag}`.
 */
class FakeGit {
    /**
     * @param {{
     *     tags?: string[],
     *     changed?: Record<string, string[]>,
     *     deleted?: Record<string, string[]>,
     *     files?: Record<string, string[]>,
     *     contents?: Record<string, string>,
     *     branch?: string,
     * }} data
     */
    constructor(data = {}) {
        this.tags = data.tags || RELEASES;
        this.changed = data.changed || {};
        this.deleted = data.deleted || {};
        this.files = data.files || {};
        this.contents = data.contents || {};
        this.branch = data.branch || 'master';
    }

    getTagList() {
        const versions = this.tags
            .filter(tag => /^\d+\.\d+\.\d+/.test(tag))
            .sort((a, b) => compareVersions(b, a));

        const other = this.tags.filter(tag => !/^\d+\.\d+\.\d+/.test(tag));

        return [...other, ...versions];
    }

    getChangedFileList(ref) {
        return this.changed[this._toTag(ref)] || [];
    }

    getDeletedFileList(ref) {
        return this.deleted[this._toTag(ref)] || [];
    }

    getFileList(ref) {
        return this.files[this._toTag(ref)] || [];
    }

    getCommitHash(ref) {
        return this.tags.includes(ref) ? 'hash-' + ref : null;
    }

    getFileContents(ref, file) {
        const key = this._toTag(ref) + ':' + file;

        if (!(key in this.contents)) {
            throw new Error(`No '${file}' in '${ref}'.`);
        }

        return this.contents[key];
    }

    getCurrentBranch() {
        return this.branch;
    }

    _toTag(ref) {
        return ref.startsWith('hash-') ? ref.slice(5) : ref;
    }
}

/** @type {string} */
let espoPath;

/**
 * @param {Record<string, string>} files
 */
function writeFiles(files) {
    for (const [file, contents] of Object.entries(files)) {
        fs.mkdirSync(path.dirname(path.join(espoPath, file)), {recursive: true});
        fs.writeFileSync(path.join(espoPath, file), contents);
    }
}

/**
 * @param {string} targetVersion
 * @param {FakeGit} [git]
 * @param {Object} [params]
 * @return {Diff}
 */
function createDiff(targetVersion, git = new FakeGit(), params = {}) {
    return new Diff(espoPath, {targetVersion: targetVersion, ...params}, git);
}

beforeEach(() => {
    espoPath = fs.mkdtempSync(path.join(os.tmpdir(), 'espo-diff-test-'));
});

afterEach(() => {
    fs.rmSync(espoPath, {recursive: true, force: true});

    mock.restoreAll();
});

describe('_getPreviousVersionList', () => {
    it('picks the previous minor release and the previous hotfix with --closest', () => {
        const diff = createDiff('10.1.4');

        assert.deepEqual(diff._getPreviousVersionList(true), ['10.0.2', '10.1.3']);
    });

    it('picks the previous minor release and all hotfixes of the line with --all', () => {
        const diff = createDiff('10.1.4');

        assert.deepEqual(
            diff._getPreviousVersionList(false),
            ['10.0.2', '10.1.3', '10.1.2', '10.1.1', '10.1.0']
        );
    });

    it('picks only the previous minor release for a minor target', () => {
        assert.deepEqual(createDiff('10.2.0')._getPreviousVersionList(true), ['10.1.3']);
        assert.deepEqual(createDiff('10.2.0')._getPreviousVersionList(false), ['10.1.3']);
    });

    it('adds the closest pre-releases', () => {
        const git = new FakeGit({tags: [...RELEASES, '10.2.0-beta.1', '10.2.0-beta.2']});

        const expected = ['10.1.3', '10.2.0-beta.2', '10.2.0-beta.1'];

        assert.deepEqual(createDiff('10.2.0', git)._getPreviousVersionList(true), expected);
        assert.deepEqual(createDiff('10.2.0', git)._getPreviousVersionList(false), expected);
    });

    it('skips pre-releases that have a release between them and the target', () => {
        const git = new FakeGit({tags: [...RELEASES, '10.1.3-rc.1', '10.1.3-beta.1']});

        assert.deepEqual(createDiff('10.1.4', git)._getPreviousVersionList(true), ['10.0.2', '10.1.3']);

        assert.deepEqual(
            createDiff('10.1.4', git)._getPreviousVersionList(false),
            ['10.0.2', '10.1.3', '10.1.2', '10.1.1', '10.1.0']
        );
    });

    it('handles an x.y.0 pre-release target with --all', () => {
        const git = new FakeGit({tags: [...RELEASES, '10.2.0-beta.1']});

        assert.deepEqual(
            createDiff('10.2.0-beta.2', git)._getPreviousVersionList(false),
            ['10.1.3', '10.2.0-beta.1']
        );
    });

    it('ignores versions newer than the target', () => {
        const git = new FakeGit({tags: [...RELEASES, '10.2.0', '10.2.1-beta.1', '11.0.0']});

        assert.deepEqual(createDiff('10.1.4', git)._getPreviousVersionList(true), ['10.0.2', '10.1.3']);
    });

    it('ignores non-version tags', () => {
        const git = new FakeGit({tags: [...RELEASES, 'foo', 'test-tag']});

        assert.deepEqual(createDiff('10.1.4', git)._getPreviousVersionList(true), ['10.0.2', '10.1.3']);
    });
});

describe('_getClosestPrereleaseVersionList', () => {
    it('returns pre-releases newer than the latest release, newest first', () => {
        const git = new FakeGit({
            tags: [...RELEASES, '10.1.3-rc.1', '10.1.4-beta.1', '10.1.4-beta.2'],
        });

        assert.deepEqual(
            createDiff('10.1.4', git)._getClosestPrereleaseVersionList(),
            ['10.1.4-beta.2', '10.1.4-beta.1']
        );
    });

    it('returns nothing if there are no pre-releases after the latest release', () => {
        assert.deepEqual(createDiff('10.1.4')._getClosestPrereleaseVersionList(), []);
    });

    it('excludes the target and newer pre-releases for a pre-release target', () => {
        const git = new FakeGit({
            tags: [...RELEASES, '10.2.0-beta.1', '10.2.0-beta.2', '10.2.0-beta.3', '10.2.0-beta.4'],
        });

        assert.deepEqual(
            createDiff('10.2.0-beta.3', git)._getClosestPrereleaseVersionList(),
            ['10.2.0-beta.2', '10.2.0-beta.1']
        );
    });
});

describe('_getLinePackageList', () => {
    it('builds a package from the current minor line for a hotfix target', () => {
        assert.deepEqual(createDiff('10.1.4')._getLinePackageList(), [{
            name: '10.1.x',
            versionFromList: ['10.1.3', '10.1.2', '10.1.1', '10.1.0'],
            acceptableVersions: ['>=10.1.0 <10.1.4'],
            upgradeDataFolder: '10.1.x-10.1.4',
        }]);
    });

    it('includes pre-releases of the line as sources', () => {
        const git = new FakeGit({tags: [...RELEASES, '10.1.0-beta.1']});

        const [item] = createDiff('10.1.4', git)._getLinePackageList();

        assert.deepEqual(item.versionFromList, ['10.1.3', '10.1.2', '10.1.1', '10.1.0', '10.1.0-beta.1']);
    });

    it('builds nothing for the first version in a line', () => {
        assert.deepEqual(createDiff('10.2.0')._getLinePackageList(), []);
        assert.deepEqual(createDiff('10.2.0-beta.1')._getLinePackageList(), []);
    });

    it('fails if hotfix upgrade data exists without the line upgrade data', () => {
        writeFiles({'upgrades/10.1.3-10.1.4/data.json': '{}'});

        assert.throws(
            () => createDiff('10.1.4')._getLinePackageList(),
            /upgrades\/10\.1\.3-10\.1\.4.*upgrades\/10\.1\.x-10\.1\.4/
        );
    });

    it('does not fail if the line upgrade data exists', () => {
        writeFiles({
            'upgrades/10.1.3-10.1.4/data.json': '{}',
            'upgrades/10.1.x-10.1.4/data.json': '{}',
        });

        assert.equal(createDiff('10.1.4')._getLinePackageList().length, 1);
    });
});

describe('buildUpgradePackage', () => {
    it('uses the hotfix upgrade data for a version from the same line', async () => {
        const diff = createDiff('10.1.4');
        const buildPackage = mock.method(diff, '_buildPackage', async () => {});

        await diff.buildUpgradePackage('10.1.3');

        assert.deepEqual(buildPackage.mock.calls[0].arguments[0], {
            name: '10.1.3',
            versionFromList: ['10.1.3'],
            acceptableVersions: ['10.1.3'],
            upgradeDataFolder: '10.1.3-10.1.4',
        });
    });

    it('uses the minor upgrade data for a version from another line', async () => {
        const diff = createDiff('10.1.4');
        const buildPackage = mock.method(diff, '_buildPackage', async () => {});

        await diff.buildUpgradePackage('10.0.2');

        assert.equal(buildPackage.mock.calls[0].arguments[0].upgradeDataFolder, '10.1');
    });

    it('names the package after the accepted version param', async () => {
        const diff = createDiff('10.1.4', new FakeGit(), {acceptedVersionName: '10.1.x'});
        const buildPackage = mock.method(diff, '_buildPackage', async () => {});

        await diff.buildUpgradePackage('10.1.0');

        assert.equal(buildPackage.mock.calls[0].arguments[0].name, '10.1.x');
        assert.deepEqual(buildPackage.mock.calls[0].arguments[0].acceptableVersions, ['10.1.0']);
    });

    it('fails for a non-existing version', () => {
        assert.throws(() => createDiff('10.1.4').buildUpgradePackage('10.1.9'), /10\.1\.9 does not exist/);
    });
});

describe('buildClosestUpgradePackages and buildAllUpgradePackages', () => {
    /** @type {string[]} */
    let names;

    beforeEach(() => {
        names = [];

        mock.method(Diff.prototype, '_buildPackage', async dto => {
            names.push(dto.name);
        });
    });

    it('builds the closest packages and the line package', async () => {
        await createDiff('10.1.4').buildClosestUpgradePackages();

        assert.deepEqual(names, ['10.0.2', '10.1.3', '10.1.x']);
    });

    it('builds all packages and the line package', async () => {
        await createDiff('10.1.4').buildAllUpgradePackages();

        assert.deepEqual(names, ['10.0.2', '10.1.3', '10.1.2', '10.1.1', '10.1.0', '10.1.x']);
    });

    it('builds packages from pre-releases', async () => {
        const git = new FakeGit({tags: [...RELEASES, '10.2.0-beta.1']});

        await createDiff('10.2.0', git).buildClosestUpgradePackages();

        assert.deepEqual(names, ['10.1.3', '10.2.0-beta.1']);
    });
});

describe('_getDeletedFileList', () => {
    it('combines deleted and missing files, skipping non-distributed folders', () => {
        const git = new FakeGit({
            deleted: {
                '10.1.3': ['application/a.php', 'tests/unit/a.php'],
            },
            files: {
                '10.1.3': [
                    'application/a.php',
                    'application/b.php',
                    'application/kept.php',
                    'client/c.js',
                    'frontend/libs.json',
                    'js/diff.js',
                    'tests/unit/b.php',
                    'upgrades/10.1/data.json',
                ],
                'HEAD': [
                    'application/kept.php',
                ],
            },
        });

        assert.deepEqual(
            createDiff('10.1.4', git)._getDeletedFileList('10.1.3'),
            ['application/a.php', 'application/b.php', 'client/c.js']
        );
    });
});

describe('_getLibData', () => {
    /**
     * @param {Record<string, string>} deps
     * @return {string}
     */
    const lock = deps => JSON.stringify({
        dependencies: Object.fromEntries(Object.entries(deps).map(([name, version]) => [name, {version}])),
    });

    /**
     * @param {Object} data
     * @return {FakeGit}
     */
    const createGit = data => new FakeGit({
        files: {'10.1.3': ['frontend/libs.json', 'package-lock.json']},
        contents: {
            '10.1.3:package-lock.json': data.lock,
            '10.1.3:frontend/libs.json': JSON.stringify(data.libs),
        },
    });

    const getLibData = git => createDiff('10.1.4', git)._getLibData({
        versionFrom: '10.1.3',
        currentPath: espoPath,
    });

    it('returns nothing if package-lock.json is not changed', () => {
        const libs = [{src: 'node_modules/lib-a/dist/a.js'}];

        writeFiles({
            'package-lock.json': lock({'lib-a': '1.0.0'}),
            'frontend/libs.json': JSON.stringify(libs),
        });

        const git = createGit({lock: lock({'lib-a': '1.0.0'}), libs: libs});

        assert.deepEqual(getLibData(git), {filesToDelete: [], filesToCopy: []});
    });

    it('replaces changed libs, adds new ones and deletes removed ones', () => {
        writeFiles({
            'package-lock.json': lock({'lib-a': '1.1.0', 'lib-c': '1.0.0', 'lib-d': '1.0.0'}),
            'frontend/libs.json': JSON.stringify([
                {src: 'node_modules/lib-a/dist/a.js'},
                {src: 'node_modules/lib-c/dist/c.js', minify: true},
                {src: 'node_modules/lib-d/dist/d.js'},
            ]),
        });

        const git = createGit({
            lock: lock({'lib-a': '1.0.0', 'lib-b': '1.0.0', 'lib-d': '1.0.0'}),
            libs: [
                {src: 'node_modules/lib-a/dist/a.js'},
                {src: 'node_modules/lib-b/dist/b.js'},
                {src: 'node_modules/lib-d/dist/d.js'},
            ],
        });

        assert.deepEqual(getLibData(git), {
            filesToCopy: [
                'client/lib/a.js',
                'client/lib/c.js',
                'client/lib/c.js.map',
                'client/lib/original/c.js',
            ],
            filesToDelete: [
                'client/lib/a.js',
                'client/lib/b.js',
            ],
        });
    });

    it('fails if a lib is not installed', () => {
        writeFiles({
            'package-lock.json': lock({'lib-a': '1.1.0'}),
            'frontend/libs.json': JSON.stringify([{src: 'node_modules/lib-x/dist/x.js'}]),
        });

        const git = createGit({lock: lock({'lib-a': '1.0.0'}), libs: []});

        assert.throws(() => getLibData(git), /Not installed lib 'lib-x'/);
    });
});

describe('_getVendorFolderList', () => {
    const composer = '{"require": {}}';

    /**
     * @param {Record<string, string>} packages
     * @return {string}
     */
    const lock = packages => JSON.stringify({
        packages: Object.entries(packages).map(([name, version]) => ({name, version})),
    });

    const newLock = lock({
        'vendor-a/x': '2.0.0',
        'vendor-b/y': '1.0.0',
        'vendor-c/z': '1.0.0',
        'composer/installers': '2.0.0',
    });

    const git = new FakeGit({
        contents: {
            '10.1.1:composer.json': composer,
            '10.1.1:composer.lock': newLock,
            '10.1.2:composer.json': composer,
            '10.1.2:composer.lock': lock({
                'vendor-a/x': '1.0.0',
                'vendor-b/y': '1.0.0',
                'vendor-c/z': '1.0.0',
                'composer/installers': '1.0.0',
            }),
            '10.1.3:composer.json': composer,
            '10.1.3:composer.lock': lock({
                'vendor-a/x': '2.0.0',
                'vendor-b/y': '1.0.0',
            }),
        },
    });

    it('returns null if Composer files are not changed', () => {
        assert.equal(createDiff('10.1.4', git)._getVendorFolderList(['10.1.1'], composer, newLock), null);
    });

    it('returns folders of changed packages, skipping composer', () => {
        assert.deepEqual(
            createDiff('10.1.4', git)._getVendorFolderList(['10.1.2'], composer, newLock),
            ['vendor-a']
        );
    });

    it('returns folders of added packages', () => {
        assert.deepEqual(
            createDiff('10.1.4', git)._getVendorFolderList(['10.1.3'], composer, newLock),
            ['vendor-c']
        );
    });

    it('combines folders for multiple versions', () => {
        assert.deepEqual(
            createDiff('10.1.4', git)._getVendorFolderList(['10.1.1', '10.1.2', '10.1.3'], composer, newLock),
            ['vendor-a', 'vendor-c']
        );
    });
});
