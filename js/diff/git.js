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

const cp = require('child_process');

/**
 * Git operations used for building upgrade packages. Can be replaced with a fake in tests.
 *
 * @internal
 */
class Git {

    /**
     * @param {string} cwd A repository path.
     */
    constructor(cwd) {
        this.cwd = cwd;
    }

    /**
     * @private
     * @param {string} command
     * @return {string}
     */
    _run(command) {
        return cp.execSync('git ' + command, {cwd: this.cwd}).toString();
    }

    /**
     * @private
     * @param {string} command
     * @return {string[]}
     */
    _runList(command) {
        return this._run(command)
            .trim()
            .split('\n')
            .filter(it => it !== '');
    }

    /**
     * Tags sorted by version, descending. Pre-releases (e.g. 6.0.0-beta1) go below their release (6.0.0).
     *
     * @return {string[]}
     */
    getTagList() {
        return this._runList('-c versionsort.suffix=- tag -l --sort=-v:refname');
    }

    /**
     * Files changed in the working tree since a ref.
     *
     * @param {string} ref
     * @return {string[]}
     */
    getChangedFileList(ref) {
        return this._runList('diff --name-only ' + ref);
    }

    /**
     * Files deleted in the working tree since a ref.
     *
     * @param {string} ref
     * @return {string[]}
     */
    getDeletedFileList(ref) {
        return this._runList('diff --name-only --diff-filter=D ' + ref);
    }

    /**
     * All files in a ref.
     *
     * @param {string} ref
     * @return {string[]}
     */
    getFileList(ref) {
        return this._runList('ls-tree -r --name-only ' + ref);
    }

    /**
     * @param {string} ref
     * @return {string|null}
     */
    getCommitHash(ref) {
        const output = this._run('show ' + ref + ' --format=%H');

        return output.trim().split('\n')[3] || null;
    }

    /**
     * @param {string} ref
     * @param {string} path
     * @return {string}
     */
    getFileContents(ref, path) {
        return this._run('show ' + ref + ':' + path);
    }

    /**
     * @return {string}
     */
    getCurrentBranch() {
        return this._run('rev-parse --abbrev-ref HEAD').trim();
    }
}

module.exports = Git;
