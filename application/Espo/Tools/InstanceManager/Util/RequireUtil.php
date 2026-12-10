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
use Espo\Tools\InstanceManager\Process\PackageRequire\StabilityLevel;
use Espo\Tools\InstanceManager\Requirement;
use Exception;
use LogicException;
use RuntimeException;

class RequireUtil
{
    /**
     * @param string[] $items
     * @return array{string, ?string}[]
     */
    public static function prepareSplitItems(array $items): array
    {
        $names = [];

        /** @var array{string, ?string}[] $splitItems */
        $splitItems = [];

        foreach ($items as $item) {
            $splitItem = self::splitItem($item);

            $name = $splitItem[0];

            if (array_key_exists($name, $names)) {
                throw new RuntimeException("Duplicate name '$name' in requirement.");
            }

            $splitItems[] = $splitItem;

            $names[$name] = true;
        }

        return $splitItems;
    }

    /**
     * @return array{string, ?string}
     */
    private static function splitItem(string $item): array
    {
        $name = trim($item);
        $constraint = null;

        if (str_contains($item, ':')) {
            $index = strrpos($item, ':');

            if ($index === false) {
                throw new LogicException();
            }

            $name = substr($item, 0, $index);
            $constraint = substr($item, $index + 1);

            $name = trim($name);
            $constraint = trim($constraint);
        }

        if ($name === '') {
            throw new RuntimeException("Invalid requirement '$item'.");
        }

        Requirement::assertNameValid($name);

        if ($constraint !== null) {
            self::assertConstraintValid($constraint);
        }

        $name = PackageUtil::assertAndNormalizeName($name);

        return [$name, $constraint];
    }

    public static function assertConstraintValid(string $constraint): void
    {
        if ($constraint === '') {
            throw new RuntimeException("Empty constraint not allowed.");
        }

        $parts = preg_split('{\s*(?:\|\||,|\s)\s*}', $constraint) ?: [];

        foreach ($parts as $part) {
            if (strcasecmp($part, 'as') === 0) {
                throw new RuntimeException("Invalid constraint '$constraint'. Aliases are not supported.");
            }

            if (str_contains($part, '@')) {
                $message = "Invalid constraint '$constraint'. Stability flags are not supported.";

                throw new RuntimeException($message);
            }

            if (str_contains($part, '#')) {
                throw new RuntimeException("Invalid constraint '$constraint'. Commit references are not supported.");
            }
        }

        try {
            new VersionParser()->parseConstraints($constraint);
        } catch (Exception $e) {
            throw new RuntimeException("Invalid constraint '$constraint'.", previous: $e);
        }

        if (StabilityUtil::parseConstraint($constraint) === StabilityLevel::Dev) {
            throw new RuntimeException("Invalid constraint '$constraint'. Stability level 'dev' is not supported.");
        }
    }
}
