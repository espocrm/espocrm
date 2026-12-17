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
 * @internal
 */
const VersionUtils = {

    /**
     * @param {string} version
     * @return {boolean}
     */
    isPrerelease: function (version) {
        return version.includes('-');
    },

    /**
     * Compares versions like `10.2.0`, `10.2.0-beta.1`, `6.0.0-beta1`. A pre-release is lower than its release.
     *
     * @param {string} a
     * @param {string} b
     * @return {number}
     */
    compareVersions: function (a, b) {
        const [aCore, ...aRest] = a.split('-');
        const [bCore, ...bRest] = b.split('-');

        const aParts = aCore.split('.').map(it => parseInt(it));
        const bParts = bCore.split('.').map(it => parseInt(it));

        for (let i = 0; i < Math.max(aParts.length, bParts.length); i++) {
            const diff = (aParts[i] || 0) - (bParts[i] || 0);

            if (diff !== 0) {
                return diff;
            }
        }

        const aPre = aRest.join('-');
        const bPre = bRest.join('-');

        if (aPre === bPre) {
            return 0;
        }

        if (!aPre) {
            return 1;
        }

        if (!bPre) {
            return -1;
        }

        return aPre.localeCompare(bPre, undefined, {numeric: true});
    },
};

module.exports = VersionUtils;
