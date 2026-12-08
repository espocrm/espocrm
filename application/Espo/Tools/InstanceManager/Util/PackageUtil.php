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

use Composer\Semver\VersionParser;
use Espo\Core\Console\IO;
use Espo\Core\Upgrades\Util\CanonicalNameUtil;
use Espo\Tools\InstanceManager\Release;
use Composer\Semver\Comparator;
use RuntimeException;

class PackageUtil
{
    /**
     * From semver.org.
     */
    private const string SEMVER_PATTERN =
        '/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)' .
        '(?:-((?:0|[1-9]\d*|\d*[a-zA-Z-][0-9a-zA-Z-]*)(?:\.(?:0|[1-9]\d*|\d*[a-zA-Z-][0-9a-zA-Z-]*))*))?' .
        '(?:\+([0-9a-zA-Z-]+(?:\.[0-9a-zA-Z-]+)*))?$/';

    /**
     * @param Release[] $releases
     * @return Release[]
     */
    public static function sortPackageReleases(array $releases): array
    {
        usort($releases, function (Release $a, Release $b) {
            if (Comparator::equalTo($a->version, $b->version)) {
                return 0;
            }

            return Comparator::greaterThan($a->version, $b->version) ? -1 : 1;
        });

        return $releases;
    }

    /**
     * @param string[] $versions
     * @return string[]
     */
    public static function sortVersions(array $versions): array
    {
        usort($versions, function ($a, $b) {
            if (Comparator::equalTo($a, $b)) {
                return 0;
            }

            return Comparator::greaterThan($a, $b) ? -1 : 1;
        });

        return $versions;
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

    /**
     * Sorts releases so that the deepest in the dependency tree come first.
     * Releases at the same depth keep their original order.
     *
     * @param Release[] $releases
     * @return Release[]
     */
    public static function sortByDependencyDepth(array $releases): array
    {
        $releases = array_values($releases);

        $names = [];

        foreach ($releases as $release) {
            $names[$release->name] = true;
        }

        /** @var array<string, string[]> $dependents */
        $dependents = [];

        foreach ($releases as $release) {
            foreach (array_keys($release->requirements->dependencies) as $dependency) {
                $dependency = (string) $dependency;

                if ($dependency === $release->name || !isset($names[$dependency])) {
                    continue;
                }

                $dependents[$dependency][] = $release->name;
            }
        }

        /** @var array<string, int> $depths */
        $depths = [];
        /** @var array<string, true> $visiting */
        $visiting = [];

        $getDepth = function (string $name) use (&$getDepth, &$depths, &$visiting, $dependents): int {
            if (isset($depths[$name])) {
                return $depths[$name];
            }

            if (isset($visiting[$name])) {
                throw new RuntimeException("Circular dependency involving '$name'.");
            }

            $visiting[$name] = true;

            $depth = 0;

            foreach ($dependents[$name] ?? [] as $dependent) {
                $depth = max($depth, $getDepth($dependent) + 1);
            }

            unset($visiting[$name]);

            return $depths[$name] = $depth;
        };

        foreach ($releases as $release) {
            $getDepth($release->name);
        }

        usort($releases, fn ($a, $b) => $depths[$b->name] <=> $depths[$a->name]);

        return $releases;
    }

    /**
     * @param Release[] $releases
     */
    public static function assertDependencies(array $releases, IO $io): void
    {
        $dependencyProblems = RequirementsUtil::massCheckDependencies($releases);

        if ($dependencyProblems !== []) {
            foreach ($dependencyProblems as $problem) {
                $io->writeLine($problem);
            }

            throw new RuntimeException("Could not process because of problems.");
        }
    }

    /**
     * Strict semver (no `v` prefix, exactly three parts) that Composer can also compare.
     */
    public static function isValidSemver(string $version): bool
    {
        return
            preg_match(self::SEMVER_PATTERN, $version) === 1 &&
            new VersionParser()->isValid($version);
    }
}
