<?php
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

namespace Espo\Tools\InstanceManager\Util;

use Espo\Core\Upgrades\Util\CanonicalNameUtil;
use Espo\Tools\InstanceManager\Release;
use Composer\Semver\Comparator;
use RuntimeException;

class PackageUtil
{
    /**
     * @param Release[] $releases
     * @return Release[]
     */
    public static function prepareAndSortReleases(array $releases, string $repositoryName): array
    {
        usort($releases, function (Release $a, Release $b) {
            if (Comparator::equalTo($a->version, $b->version)) {
                return 0;
            }

            return Comparator::lessThan($a->version, $b->version) ? -1 : 1;
        });

        foreach ($releases as $i => $release) {
            $releases[$i] = $release->withRepositoryName($repositoryName);
        }

        return $releases;
    }

    public static function assertAndNormalizeName(string $name): string
    {
        $name = trim($name);
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);

        if ($name === '') {
            throw new RuntimeException("Invalid name '$name'.");
        }

        if (preg_match('/\A[A-Za-z0-9 -]*\z/', $name) !== 1) {
            $message = "Invalid name '$name'. Can contain only ASCII letters, digits, space and hyphen.";

            throw new RuntimeException($message);
        }

        if (preg_match('/\A[a-zA-Z]/', $name) !== 1) {
            throw new RuntimeException("Invalid name '$name'. Should start with a letter.");
        }

        return CanonicalNameUtil::toCanonicalName($name);
    }
}
