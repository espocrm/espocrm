/************************************************************************
 * This file is part of EspoCRM.
 *
 * EspoCRM – Open Source CRM application.
 * Copyright (C) 2014-2026 EspoCRM, Inc.
 * Website: https://www.espocrm.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * The interactive user interfaces in modified source and object code versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License version 3,
 * these Appropriate Legal Notices must retain the display of the "EspoCRM" word.
 ************************************************************************/

const fs = require('fs');
const cp = require('child_process');
const archiver = require('archiver');
const process = require('process');
const buildUtils = require('./build-utils');
const Git = require('./diff/git');
const {isPrerelease, compareVersions} = require('./diff/version-utils');

const bundleConfig = require('../frontend/bundle-config.json');

const exec = cp.exec;

/**
 * Builds upgrade packages.
 *

 */
class Diff
{
    /**
     * @param {string} espoPath
     * @param {Object} [params]
     * @param {Git} [git]
     */
    constructor(espoPath, params, git) {
        this.espoPath = espoPath;
        this.params = params || {};
        this.git = git || new Git(espoPath);
    }

    /**
     * @return {string[]}
     */
    _getTagList() {
        return this.git.getTagList();
    }

    buildClosestUpgradePackages() {
        const versionFromList = this._getPreviousVersionList(true);

        return this.buildMultipleUpgradePackages(versionFromList, this._getLinePackageList());
    }

    buildAllUpgradePackages() {
        const versionFromList = this._getPreviousVersionList();

        return this.buildMultipleUpgradePackages(versionFromList, this._getLinePackageList());
    }

    _getPreviousVersionList(closest) {
        const version = this.getTargetVersion();

        const versionFromList = [];

        const majorVersionNumber = version.split('-')[0].split('.')[0];
        const minorVersionNumber = version.split('-')[0].split('.')[1];
        const hotfixVersionNumber = version.split('-')[0].split('.')[2];

        const tagList = this._getTagList()
            .filter(it => {
                const itMajor = parseInt(it.split('.')[0]);
                const itMinor = parseInt(it.split('.')[1]);

                if (Number.isNaN(itMajor) || Number.isNaN(itMinor)) {
                    return false;
                }

                if (itMajor > parseInt(majorVersionNumber)) {
                    return false;
                }

                if (
                    itMajor === parseInt(majorVersionNumber) &&
                    itMinor > parseInt(minorVersionNumber)
                ) {
                    return false;
                }

                return true;
            });

        for (let i = 0; i < tagList.length; i++) {
            const tag = tagList[i];

            if (tag === '') {
                continue;
            }

            if (tag === version) {
                continue;
            }

            if (!isPrerelease(tag)) {
                const minorVersionNumberI = tag.split('.')[1];

                if (minorVersionNumberI !== minorVersionNumber) {
                    versionFromList.push(tag);

                    break;
                }
            }
        }

        if (hotfixVersionNumber !== '0') {
            for (let i = 0; i < tagList.length; i++) {
                const tag = tagList[i];

                const patchVersionNumberI = tag.split('.')[2];
                const minorVersionNumberI = tag.split('.')[1];
                const majorVersionNumberI = tag.split('.')[0];

                if (
                    closest &&
                    (
                        minorVersionNumberI !== minorVersionNumber ||
                        majorVersionNumberI !== majorVersionNumber ||
                        parseInt(patchVersionNumberI) !== parseInt(hotfixVersionNumber) - 1
                    )
                ) {
                    continue;
                }

                if (tag === version) {
                    continue;
                }

                if (!isPrerelease(tag)) {
                    versionFromList.push(tag);

                    if (patchVersionNumberI === '0') {
                        break;
                    }
                }
            }
        }

        for (const tag of this._getClosestPrereleaseVersionList()) {
            if (!versionFromList.includes(tag)) {
                versionFromList.push(tag);
            }
        }

        return versionFromList;
    }

    /**
     * Pre-releases lower than the target version with no release between them and the target.
     *
     * @return {string[]}
     */
    _getClosestPrereleaseVersionList() {
        const version = this.getTargetVersion();

        const list = [];

        for (const tag of this._getTagList()) {
            if (!/^\d+\.\d+\.\d+/.test(tag)) {
                continue;
            }

            if (compareVersions(tag, version) >= 0) {
                continue;
            }

            if (!isPrerelease(tag)) {
                break;
            }

            list.push(tag);
        }

        return list;
    }

    getTargetVersion() {
        return this.params.targetVersion ?? (require(this.espoPath + '/package.json') || {}).version;
    }

    /**
     * @param {string[]} versionFromList
     * @param {{
     *     name: string,
     *     versionFromList: string[],
     *     acceptableVersions: string[],
     *     upgradeDataFolder: string,
     * }[]} [linePackageList]
     * @return {Promise<void>}
     */
    buildMultipleUpgradePackages(versionFromList, linePackageList = []) {
        const params = this.params;
        const espoPath = this.espoPath;
        const git = this.git;

        async function buildMultiple() {
            for (const versionFrom of versionFromList) {
                const diff = new Diff(espoPath, params, git);

                await diff.buildUpgradePackage(versionFrom);
            }

            for (const item of linePackageList) {
                const diff = new Diff(espoPath, params, git);

                await diff._buildPackage(item);
            }
        }

        return buildMultiple();
    }

    _versionExists(version) {
        return ~this._getTagList().indexOf(version);
    }

    buildUpgradePackage(versionFrom) {
        if (!this._versionExists(versionFrom)) {
            throw new Error('Version ' + versionFrom + ' does not exist.');
        }

        const version = this.getTargetVersion();

        let upgradeDataFolder = versionFrom + '-' + version;

        const isMinorVersion =
            versionFrom.split('.')[1] !== version.split('.')[1] ||
            versionFrom.split('.')[0] !== version.split('.')[0];

        if (isMinorVersion) {
            upgradeDataFolder = version.split('.')[0] + '.' + version.split('.')[1];
        }

        return this._buildPackage({
            name: this.params.acceptedVersionName || versionFrom,
            versionFromList: [versionFrom],
            acceptableVersions: [versionFrom],
            upgradeDataFolder: upgradeDataFolder,
        });
    }

    /**
     * A package that upgrades any version of the current minor line to the target version.
     * None if the target is the first version in the line (x.y.0).
     *
     * @return {{
     *     name: string,
     *     versionFromList: string[],
     *     acceptableVersions: string[],
     *     upgradeDataFolder: string,
     * }[]}
     */
    _getLinePackageList() {
        const version = this.getTargetVersion();

        const [major, minor, patch] = version.split('-')[0].split('.').map(it => parseInt(it));

        if (patch === 0) {
            return [];
        }

        const line = major + '.' + minor;
        const name = line + '.x';

        const getLine = tag => tag.split('-')[0].split('.').slice(0, 2).join('.');

        const versionFromList = this._getTagList()
            .filter(tag => /^\d+\.\d+\.\d+/.test(tag))
            .filter(tag => getLine(tag) === line && compareVersions(tag, version) < 0);

        const upgradeDataFolder = name + '-' + version;

        if (!fs.existsSync(this.espoPath + '/upgrades/' + upgradeDataFolder)) {
            const pairFolderList = versionFromList
                .map(tag => tag + '-' + version)
                .filter(folder => fs.existsSync(this.espoPath + '/upgrades/' + folder));

            if (pairFolderList.length) {
                throw new Error(
                    "Upgrade data exists in 'upgrades/" + pairFolderList.join("', 'upgrades/") + "', " +
                    "but not in 'upgrades/" + upgradeDataFolder + "'. " +
                    "Create it for the " + name + " upgrade package."
                );
            }
        }

        if (!versionFromList.length) {
            return [];
        }

        return [{
            name: name,
            versionFromList: versionFromList,
            acceptableVersions: ['>=' + line + '.0 <' + version],
            upgradeDataFolder: upgradeDataFolder,
        }];
    }

    /**
     * @param {{
     *     name: string,
     *     versionFromList: string[],
     *     acceptableVersions: string[],
     *     upgradeDataFolder: string,
     * }} dto
     * @return {Promise<void>}
     */
    _buildPackage(dto) {
        const params = this.params;
        const espoPath = this.espoPath;

        const versionFromList = dto.versionFromList;
        const upgradeDataFolder = dto.upgradeDataFolder;

        return new Promise(resolve => {
            const acceptedVersionName = dto.name;
            const isDev = params.isDev;
            const withVendor = params.withVendor ?? true;
            const forceScripts = params.forceScripts;

            const version = this.getTargetVersion();
            const composerData = require(espoPath + '/composer.json') || {};

            const currentPath = espoPath;
            const buildRelPath = 'build/EspoCRM-' + version;
            const buildPath = currentPath + '/' + buildRelPath;
            const diffFilePath = currentPath + '/build/diff';
            const diffBeforeUpgradeFolderPath = currentPath + '/build/diffBeforeUpgrade';

            const tempFolderPath = currentPath + '/build/upgradeTmp';
            const folderName = 'EspoCRM-upgrade-' + acceptedVersionName + '-to-' + version;
            const upgradesPath = currentPath + '/build/upgrades';
            const upgradePath = upgradesPath + '/' + folderName;
            const zipPath = upgradesPath + '/' + folderName + '.zip';

            const upgradeDataFolderPath = currentPath + '/upgrades/' + upgradeDataFolder;
            const upgradeFolderExists = fs.existsSync(upgradeDataFolderPath);

            let upgradeData = {};

            if (upgradeFolderExists) {
                upgradeData = require(upgradeDataFolderPath + '/data.json') || {};
            }

            const beforeUpgradeFileList = upgradeData.beforeUpgradeFiles || [];

            deleteDirRecursively(diffFilePath);
            deleteDirRecursively(diffBeforeUpgradeFolderPath);
            deleteDirRecursively(upgradePath);
            deleteDirRecursively(tempFolderPath);

            if (fs.existsSync(zipPath)) {
                fs.unlinkSync(zipPath);
            }

            process.chdir(espoPath);

            this._notifyIfBadBranch();

            if (!fs.existsSync(buildPath)) {
                throw new Error(
                    "EspoCRM is not built. You need to run 'npm run build' before building an upgrade package."
                );
            }

            if (!fs.existsSync(upgradePath)) {
                fs.mkdirSync(upgradePath, {recursive: true});
            }

            if (!fs.existsSync(upgradePath + '/files')) {
                fs.mkdirSync(upgradePath + '/files');
            }

            if (fs.existsSync(upgradeDataFolderPath + '/beforeUpgradeFiles')) {
                cp.execSync(
                    'cp -r ' + upgradeDataFolderPath + '/beforeUpgradeFiles ' + upgradePath + '/beforeUpgradeFiles'
                );
            }

            if (beforeUpgradeFileList.length) {
                if (!fs.existsSync(upgradePath + '/beforeUpgradeFiles')) {
                    fs.mkdirSync(upgradePath + '/beforeUpgradeFiles');
                }
            }

            const libFilesToCopy = [];
            let deleteFileList = [];

            for (const versionFrom of versionFromList) {
                const libData = this._getLibData({
                    versionFrom: versionFrom,
                    currentPath: currentPath,
                });

                libFilesToCopy.push(...libData.filesToCopy);

                deleteFileList.push(...this._getDeletedFileList(versionFrom), ...libData.filesToDelete);
            }

            deleteFileList = deleteFileList.filter((item, i, list) => list.indexOf(item) === i);

            process.chdir(buildPath);

            let fileList = [...(upgradeData.mandatoryFiles || [])];

            for (const versionFrom of versionFromList) {
                fileList.push(...this.git.getChangedFileList(versionFrom));
            }

            libFilesToCopy.forEach(item => fileList.push(item));

            fileList.push('application/Espo/Resources/defaults/config.php');

            fileList.push('client/lib/espo.js');
            fileList.push('client/lib/espo.js.map');
            fileList.push('client/lib/templates.tpl');
            fileList.push('client/lib/original/espo.js');

            Object.keys(bundleConfig.chunks)
                .map(name => {
                    const namePart = `espo-${name}`;

                    fileList.push(`client/lib/${namePart}.js`);
                    fileList.push(`client/lib/${namePart}.js.map`);
                    fileList.push(`client/lib/original/${namePart}.js`);
                });

            fs.readdirSync('client/css/espo/').forEach(file => {
                fileList.push('client/css/espo/' + file);
            });

            fileList = fileList
                .filter((item, i, list) => list.indexOf(item) === i)
                .filter(item => fs.existsSync(item));

            fs.writeFileSync(diffFilePath, fileList.join('\n'));

            if (beforeUpgradeFileList.length) {
                fs.writeFileSync(diffBeforeUpgradeFolderPath, beforeUpgradeFileList.join('\n'));
            }

            if (beforeUpgradeFileList.length) {
                cp.execSync(
                    'xargs -a ' + diffBeforeUpgradeFolderPath +
                    ' cp -p --parents -t ' + upgradePath + '/beforeUpgradeFiles'
                );
            }

            if (!isDev || forceScripts) {
                if (fs.existsSync(upgradeDataFolderPath + '/scripts')) {
                    cp.execSync('cp -r ' + upgradeDataFolderPath + '/scripts ' + upgradePath + '/scripts');
                }
            }

            execute('xargs -a ' + diffFilePath + ' cp -p --parents -t ' + upgradePath + '/files' , () => {
                const date = this._getCurrentDate();

                let versionList = [...dto.acceptableVersions];

                if (isDev) {
                    versionList = [];
                }

                const upgradeName = acceptedVersionName + " to " + version;

                const manifestData = {
                    "name": "EspoCRM Upgrade " + upgradeName,
                    "type": "upgrade",
                    "version": version,
                    "acceptableVersions": versionList,
                    "php": [composerData.require.php],
                    "releaseDate": date,
                    "author": "EspoCRM",
                    "description": "",
                    "delete": deleteFileList,
                };

                const additionalManifestData = upgradeData.manifest || {};

                for (const item in additionalManifestData) {
                    if (Array.isArray(manifestData[item])) {
                        manifestData[item] = manifestData[item].concat(additionalManifestData[item]);

                        continue;
                    }

                    manifestData[item] = additionalManifestData[item];
                }

                fs.writeFileSync(upgradePath + '/manifest.json', JSON.stringify(manifestData, null, '  '));

                if (fs.existsSync(diffFilePath)) {
                    fs.unlinkSync(diffFilePath);
                }

                if (fs.existsSync(diffBeforeUpgradeFolderPath)) {
                    fs.unlinkSync(diffBeforeUpgradeFolderPath);
                }

                if (withVendor) {
                    this._processVendor({
                        versionFromList: versionFromList,
                        currentPath: currentPath,
                        tempFolderPath: tempFolderPath,
                        upgradePath: upgradePath,
                    });
                }

                this._processArchive({
                    upgradeName: upgradeName,
                    zipPath: zipPath,
                    upgradePath: upgradePath,
                })
                .then(() => resolve());
            });
        });
    }

    _notifyIfBadBranch() {
        const currentBranch = this.git.getCurrentBranch();

        if (
            currentBranch !== 'master' &&
            currentBranch !== 'stable' &&
            currentBranch !== 'fix'
        ) {
            console.log('\x1b[33m%s\x1b[0m', "Warning! You are on " + currentBranch + " branch.");
        }
    }

    _getCurrentDate() {
        const d = new Date();

        let monthN = ((d.getMonth() + 1).toString());
        monthN = monthN.length === 1 ? '0' + monthN : monthN;

        let dateN = d.getDate().toString();
        dateN = dateN.length === 1 ? '0' + dateN : dateN;

        return d.getFullYear().toString() + '-' + monthN + '-' + dateN.toString();
    }

    _getDeletedFileList(versionFrom) {
        let deletedFileList = this.git.getDeletedFileList(versionFrom);
        const previousAllFileList = this.git.getFileList(versionFrom);
        const actualAllFileList = this.git.getFileList('HEAD');

        previousAllFileList.forEach(file => {
            if (
                !~actualAllFileList.indexOf(file) &&
                !~deletedFileList.indexOf(file)
            ) {
                deletedFileList.push(file);
            }
        });

        deletedFileList = deletedFileList.filter(item => {
            if (
                item.indexOf('tests/') === 0 ||
                item.indexOf('upgrades/') === 0 ||
                item.indexOf('frontend/') === 0||
                item.indexOf('js/') === 0
            ) {
                return false;
            }

            return true;
        });

        return deletedFileList;
    }

    _deleteGitFolderInVendor(dir) {
        const folderList = fs.readdirSync(dir, {withFileTypes: true})
            .filter(dirent => dirent.isDirectory())
            .map(dirent => dirent.name);

        folderList.forEach(folder => {
            const path = dir + '/' + folder;

            const gitPath = path + '/.git';

            if (fs.existsSync(gitPath)) {
                deleteDirRecursively(gitPath);
            }
        });
    }

    _getLibData(dto) {
        const data = {
            filesToDelete: [],
            filesToCopy: [],
        };

        const versionFrom = dto.versionFrom;
        const currentPath = dto.currentPath;

        const commitHash = this.git.getCommitHash(versionFrom);

        if (!commitHash) {
            throw new Error("Couldn't find commit hash.");
        }

        const packageLockOldContents = this.git.getFileContents(commitHash, 'package-lock.json');
        const packageLockNewContents = fs.readFileSync(currentPath + '/package-lock.json').toString();

        const depsOld = JSON.parse(packageLockOldContents).dependencies || {};
        const depsNew = JSON.parse(packageLockNewContents).dependencies || {};

        if (packageLockOldContents === packageLockNewContents) {
            return data;
        }

        let libOldDataList = [];
        let bundledOldDataList = [];

        if (~this._getVersionAllFileList(versionFrom).indexOf('frontend/libs.json')) {
            libOldDataList = JSON
                .parse(
                    this.git.getFileContents(commitHash, 'frontend/libs.json') || '[]'
                )
                .filter(item => !item.bundle);

            bundledOldDataList = JSON
                .parse(
                    this.git.getFileContents(commitHash, 'frontend/libs.json') || '[]'
                )
                .filter(item => item.bundle)
                .filter(item => item.src || item.files);
        }

        const libNewDataAllList = JSON.parse(fs.readFileSync(this.espoPath + '/frontend/libs.json').toString());

        const libNewDataList = libNewDataAllList
            .filter(item => !item.bundle);

        const bundledNewDataList = libNewDataAllList
            .filter(item => item.bundle)
            .filter(item => item.src || item.files);

        const resolveItemDest = item =>
            item.dest || 'client/lib/' + item.src.split('/').pop();

        /*const resolveBundledItemDest = item => {
            if (item.amdId) {
                return `client/lib/original/${item.amdId}.js`;
            }

            return 'client/lib/original/' + item.src.split('/').pop();
        };*/

        const resolveItemName = item => {
            if (item.name) {
                return item.name;
            }

            const src = /** @type string */item.src;

            if (!src) {
                throw new Error("Bad lib data in `frontend/libs.json`.");
            }

            const name = src.split('/')[1];

            if (!name) {
                throw new Error("Bad lib data in `frontend/libs.json`.");
            }

            if (name.startsWith('@')) {
                return src.split('/').slice(1, 3).join('/');
            }

            return name;
        };

        const changedLibList = [];
        const currentLibList = [];

        const changedBundledList = [];
        const currentBundledList = [];

        const toMinifyOldMap = {};
        const libOldDataMap = {};
        const bundledOldDataMap = {};

        libOldDataList.forEach(item => {
            const name = resolveItemName(item);

            toMinifyOldMap[name] = item.minify || false;
            libOldDataMap[name] = item;
        });

        bundledOldDataList.forEach(item => {
            const name = resolveItemName(item);

            bundledOldDataMap[name] = item;
        })

        libNewDataList.forEach(item => {
            const name = resolveItemName(item);

            const minify = item.minify || false;

            if (!depsNew[name]) {
                throw new Error("Not installed lib '" + name + "' `frontend/libs.json`.");
            }

            currentLibList.push(name);

            const isAdded = !(name in depsOld);

            const versionNew = depsNew[name].version || null;
            const versionOld = (depsOld[name] || {}).version || null;

            const wasMinified = (toMinifyOldMap || {})[name];

            const isDefsChanged = libOldDataMap[name] ?
                JSON.stringify(item) !== JSON.stringify(libOldDataMap[name]) :
                false;

            if (
                !isAdded &&
                versionNew === versionOld &&
                minify === wasMinified &&
                !isDefsChanged
            ) {
                return;
            }

            changedLibList.push(name);

            if (item.files) {
                item.files.forEach(item =>
                    data.filesToCopy.push(resolveItemDest(item))
                );

                if (minify) {
                    item.files.forEach(item => {
                        data.filesToCopy.push(resolveItemDest(item) + '.map');
                        data.filesToCopy.push(
                            buildUtils.destToOriginalDest(resolveItemDest(item))
                        );
                    });

                }

                return;
            }

            data.filesToCopy.push(resolveItemDest(item));

            if (minify) {
                data.filesToCopy.push(resolveItemDest(item) + '.map');
                data.filesToCopy.push(
                    buildUtils.destToOriginalDest(resolveItemDest(item))
                );
            }
        });

        libOldDataList.forEach(item => {
            const name = resolveItemName(item);

            const minify = item.minify || false;

            let toRemove = false;

            if (
                ~changedLibList.indexOf(name) ||
                !~currentLibList.indexOf(name)
            ) {
                toRemove = true;
            }

            if (!toRemove) {
                return;
            }

            if (item.files) {
                item.files.forEach(item =>
                    data.filesToDelete.push(resolveItemDest(item))
                );

                if (minify) {
                    item.files.forEach(item => {
                        data.filesToDelete.push(resolveItemDest(item) + '.map');
                        data.filesToDelete.push(
                            buildUtils.destToOriginalDest(resolveItemDest(item))
                        );
                    });
                }

                return;
            }

            data.filesToDelete.push(resolveItemDest(item));

            if (minify) {
                data.filesToDelete.push(resolveItemDest(item) + '.map');
                data.filesToDelete.push(
                    buildUtils.destToOriginalDest(resolveItemDest(item))
                );
            }
        });

        bundledNewDataList.forEach(item => {
            const name = resolveItemName(item);

            if (!depsNew[name]) {
                throw new Error("Not installed lib '" + name + "' `frontend/libs.json`.");
            }

            currentBundledList.push(name);

            const isAdded = !(name in depsOld);

            const versionNew = depsNew[name].version || null;
            const versionOld = (depsOld[name] || {}).version || null;

            const isDefsChanged = libOldDataMap[name] ?
                JSON.stringify(item) !== JSON.stringify(libOldDataMap[name]) :
                false;

            if (
                !isAdded &&
                versionNew === versionOld &&
                !isDefsChanged
            ) {
                return;
            }

            changedBundledList.push(name);

            /*if (item.files) {
                item.files.forEach(item =>
                    data.filesToCopy.push(resolveBundledItemDest(item))
                );

                return;
            }

            if (!item.src) {
                return;
            }

            data.filesToCopy.push(resolveBundledItemDest(item));*/
        });

        bundledOldDataList.forEach(item => {
            const name = resolveItemName(item);

            let toRemove = false;

            if (
                ~changedBundledList.indexOf(name) ||
                !~currentBundledList.indexOf(name)
            ) {
                toRemove = true;
            }

            if (!toRemove) {
                // noinspection UnnecessaryReturnStatementJS
                return;
            }

            /*if (item.files) {
                item.files.forEach(item =>
                    data.filesToDelete.push(resolveBundledItemDest(item))
                );

                return;
            }

            if (!item.src) {
                return;
            }

            data.filesToDelete.push(resolveBundledItemDest(item));*/
        });

        return data;
    }

    _getVersionAllFileList(version) {
        return this.git.getFileList(this.git.getCommitHash(version));
    }

    _processVendor(dto) {
        const versionFromList = dto.versionFromList;
        const currentPath = dto.currentPath;
        const tempFolderPath = dto.tempFolderPath;
        const upgradePath = dto.upgradePath;

        const composerLockNewContents = fs.readFileSync(currentPath + '/composer.lock').toString()
            .replace(/(\r\n)/g, '\n');
        const composerNewContents = fs.readFileSync(currentPath + '/composer.json').toString()
            .replace(/(\r\n)/g, '\n');

        const folderList = this._getVendorFolderList(versionFromList, composerNewContents, composerLockNewContents);

        if (!folderList) {
            return;
        }

        fs.mkdirSync(tempFolderPath);
        fs.mkdirSync(tempFolderPath + '/new');

        const vendorPath = tempFolderPath + '/new/vendor/';

        cp.execSync(`cp -r ${currentPath}/dev ${tempFolderPath}/new/dev`);

        fs.writeFileSync(tempFolderPath + '/new/composer.lock', composerLockNewContents);
        fs.writeFileSync(tempFolderPath + '/new/composer.json', composerNewContents);

        cp.execSync(
            "composer install --no-dev --ignore-platform-reqs",
            {
                cwd: tempFolderPath + "/new",
                stdio: 'ignore',
            }
        );

        fs.mkdirSync(upgradePath + '/vendorFiles');

        cp.execSync("mv " + vendorPath + "/autoload.php " + upgradePath + "/vendorFiles/autoload.php");
        cp.execSync("mv " + vendorPath + "/composer " + upgradePath + "/vendorFiles/composer");
        cp.execSync("mv " + vendorPath + "/bin "+ upgradePath + "/vendorFiles/bin");

        for (const folder of folderList) {
            this._deleteGitFolderInVendor(vendorPath + '/' + folder);

            if (fs.existsSync(vendorPath + '/'+ folder)) {
                cp.execSync(
                    'mv ' + vendorPath + '/' + folder + " " + upgradePath + '/vendorFiles/' + folder
                );
            }
        }

        deleteDirRecursively(tempFolderPath);
    }

    /**
     * Vendor folders of packages that are added or changed compared to any of the versions.
     *
     * @param {string[]} versionFromList
     * @param {string} composerNewContents
     * @param {string} composerLockNewContents
     * @return {string[]|null} Null if Composer files are not changed compared to all the versions.
     */
    _getVendorFolderList(versionFromList, composerNewContents, composerLockNewContents) {
        /** @type {Record<string, *>[][]} */
        const oldPackagesList = [];

        for (const versionFrom of versionFromList) {
            const commitHash = this.git.getCommitHash(versionFrom);

            if (!commitHash) {
                throw new Error("Couldn't find commit hash.");
            }

            const composerLockOldContents = this.git.getFileContents(commitHash, 'composer.lock');
            const composerOldContents = this.git.getFileContents(commitHash, 'composer.json');

            if (
                composerLockNewContents === composerLockOldContents &&
                composerOldContents === composerNewContents
            ) {
                continue;
            }

            oldPackagesList.push(JSON.parse(composerLockOldContents).packages);
        }

        if (!oldPackagesList.length) {
            return null;
        }

        const newPackages = JSON.parse(composerLockNewContents).packages;

        const folderList = [];

        for (const item of newPackages) {
            const name = item.name;

            if (name.indexOf('composer/') === 0) {
                continue;
            }

            let toAdd = false;

            for (const oldPackages of oldPackagesList) {
                let isFound = false;

                for (const oItem of oldPackages) {
                    if (oItem.name !== name) {
                        continue;
                    }

                    isFound = true;

                    if (item.version !== oItem.version) {
                        toAdd = true;
                    }
                }

                if (!isFound) {
                    toAdd = true;
                }
            }

            if (toAdd) {
                const folder = name.split('/')[0];

                if (!~folderList.indexOf(folder)) {
                    folderList.push(folder);
                }
            }
        }

        return folderList;
    }

    _processArchive(dto) {
        const zipPath = dto.zipPath;
        const upgradePath = dto.upgradePath;
        const upgradeName = dto.upgradeName;

        return new Promise(resolve => {
            const zipOutput = fs.createWriteStream(zipPath);

            const archive = archiver('zip');

            archive.on('error', err => {
                throw err;
            });

            zipOutput.on('close', () => {
                console.log("Upgrade package has been built: " + upgradeName + "");

                deleteDirRecursively(upgradePath);

                resolve();
            });

            archive.directory(upgradePath, false).pipe(zipOutput);
            archive.finalize();
        });
    }
}

function deleteDirRecursively(path) {
    if (fs.existsSync(path) && fs.lstatSync(path).isDirectory()) {
        fs.readdirSync(path).forEach(file => {
            const curPath = path + "/" + file;

            if (fs.lstatSync(curPath).isDirectory()) {
                deleteDirRecursively(curPath);
            }
            else {
                fs.unlinkSync(curPath);
            }
        });

        fs.rmdirSync(path);

        return;
    }

    if (fs.existsSync(path) && fs.lstatSync(path).isFile()) {
        fs.unlinkSync(path);
    }
}

function execute(command, callback) {
    exec(command, (error, stdout) => callback(stdout));
}

module.exports = Diff;
