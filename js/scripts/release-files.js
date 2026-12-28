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

/**
 * Verifies the assets of a published GitHub release and builds the file list (`files.json`)
 * uploaded to R2 along with them.
 *
 * Run within the GitHub workflow `.github/workflows/release-upload.yml`. The workflow checks out
 * only this file, from the same commit as the workflow file: the release tag, or the selected
 * branch on a manual run.
 *
 * Does not use npm: no packages are installed before it runs. Use Node built-in modules only,
 * do not require anything from `node_modules` or other project files.
 *
 * Usage: `node release-files.js {tag} {release.json} {assets dir} > files.json`
 *
 * - `release.json` – the response of `GET /repos/{owner}/{repo}/releases/tags/{tag}`.
 * - `assets dir` – the release assets downloaded with `gh release download`.
 *
 * Fails if an asset is missing, does not match the SHA-256 digest or size reported by GitHub,
 * or is not a release or upgrade package of the tag.
 */

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

/**
 * @typedef {{
 *     version: string,
 *     files: {
 *         name: string,
 *         type: 'release'|'upgrade',
 *         sha256: string,
 *     }[],
 * }} ReleaseFileList
 */

/**
 * @param {string} tag
 * @param {{
 *     tag_name: string,
 *     draft: boolean,
 *     assets: {name: string, size: number, digest?: string|null}[],
 * }} release
 * @param {string} assetsDir
 * @return {ReleaseFileList}
 */
function buildFileList(tag, release, assetsDir) {
    if (release.tag_name !== tag) {
        throw new Error(`Release data is for tag '${release.tag_name}', not '${tag}'.`);
    }

    if (release.draft) {
        throw new Error(`Release '${tag}' is a draft.`);
    }

    const files = release.assets.map(asset => {
        const name = asset.name;

        if (!/^[A-Za-z0-9._-]+$/.test(name)) {
            throw new Error(`Unexpected asset name '${name}'.`);
        }

        const type = getType(name, tag);

        if (!type) {
            throw new Error(`Unexpected asset '${name}'.`);
        }

        const file = path.join(assetsDir, name);

        if (!fs.existsSync(file)) {
            throw new Error(`Asset '${name}' was not downloaded.`);
        }

        if (!asset.digest || !asset.digest.startsWith('sha256:')) {
            throw new Error(`Asset '${name}' has no SHA-256 digest.`);
        }

        if (fs.statSync(file).size !== asset.size) {
            throw new Error(`Size mismatch for '${name}'.`);
        }

        const sha256 = crypto.createHash('sha256')
            .update(fs.readFileSync(file))
            .digest('hex');

        if (sha256 !== asset.digest.substring('sha256:'.length)) {
            throw new Error(`Checksum mismatch for '${name}'.`);
        }

        return {name, type, sha256};
    });

    if (!files.some(file => file.type === 'release')) {
        throw new Error(`Release package 'EspoCRM-${tag}.zip' is missing.`);
    }

    files.sort((a, b) => a.name.localeCompare(b.name));

    return {
        version: tag,
        files: files,
    };
}

/**
 * @param {string} name
 * @param {string} tag
 * @return {'release'|'upgrade'|null}
 */
function getType(name, tag) {
    if (name === `EspoCRM-${tag}.zip`) {
        return 'release';
    }

    if (name.startsWith('EspoCRM-upgrade-') && name.endsWith(`-to-${tag}.zip`)) {
        return 'upgrade';
    }

    return null;
}

if (require.main === module) {
    const [tag, releaseFile, assetsDir] = process.argv.slice(2);

    if (!tag || !releaseFile || !assetsDir) {
        console.error('Usage: node release-files.js {tag} {release.json} {assets dir}');

        process.exit(1);
    }

    try {
        const release = JSON.parse(fs.readFileSync(releaseFile, 'utf8'));

        const fileList = buildFileList(tag, release, assetsDir);

        process.stdout.write(JSON.stringify(fileList, null, 4) + '\n');
    } catch (e) {
        // A GitHub workflow command; shown as an error annotation on the run.
        console.error(`::error::${e.message}`);

        process.exit(1);
    }
}

module.exports = {buildFileList};
