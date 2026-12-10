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
use Espo\Tools\InstanceManager\Release\Requirements;
use RuntimeException;
use stdClass;

class ManifestRequirementsUtil
{
    /**
     * @param stdClass $data Manifest data with optional `acceptableVersions`, `php`, `dependencies`.
     * @param string $source A source for error messages.
     * @throws RuntimeException If the metadata is malformed.
     */
    public static function fromManifest(stdClass $data, string $source): Requirements
    {
        $acceptableVersions = self::prepareList($data->acceptableVersions ?? null, $source, 'acceptableVersions');
        $php = self::prepareList($data->php ?? null, $source, 'php');

        $dependencies = $data->dependencies ?? (object) [];

        if (!$dependencies instanceof stdClass) {
            throw new RuntimeException("Bad 'dependencies' in '$source'.");
        }

        return new Requirements(
            espo: $acceptableVersions ? implode(' || ', $acceptableVersions) : '*',
            php: $php ? implode(' || ', $php) : '*',
            dependencies: self::prepareDependencies($dependencies, $source),
        );
    }

    /**
     * @return ?string[]
     */
    private static function prepareList(mixed $value, string $source, string $key): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return [$value];
        }

        if (!is_array($value)) {
            throw new RuntimeException("Bad '$key' in '$source'.");
        }

        foreach ($value as $it) {
            if (!is_string($it)) {
                throw new RuntimeException("Bad '$key' in '$source'.");
            }
        }

        return $value;
    }

    /**
     * @return array<string, string> A canonical name => constraint.
     */
    private static function prepareDependencies(stdClass $dependencies, string $source): array
    {
        $output = [];

        foreach (get_object_vars($dependencies) as $name => $value) {
            $list = self::prepareList($value, $source, 'dependencies') ??
                throw new RuntimeException("Bad 'dependencies' in '$source'.");

            $output[CanonicalNameUtil::toCanonicalName((string) $name)] = implode(' || ', $list);
        }

        return $output;
    }
}
