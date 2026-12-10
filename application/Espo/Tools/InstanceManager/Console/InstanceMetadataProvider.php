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

namespace Espo\Tools\InstanceManager\Console;

use Espo\Core\Console\MetadataProvider;

class InstanceMetadataProvider implements MetadataProvider
{
    public function __construct(
        private CommandRegistry $registry,
    ) {}

    public function noSystemUser(string $name): bool
    {
        return true;
    }

    public function getAllowedFlags(string $name): ?array
    {
        $definition = $this->registry->get($name);

        if (!$definition) {
            return null;
        }

        return array_keys($definition->flags);
    }

    public function getAllowedOptions(string $name): ?array
    {
        $definition = $this->registry->get($name);

        if (!$definition) {
            return null;
        }

        return array_keys($definition->options);
    }

    /**
     * Derived from the argument usages. Null if any argument is variadic (`...`).
     */
    public function getMaxArgumentCount(string $name): ?int
    {
        $definition = $this->registry->get($name);

        if (!$definition) {
            return null;
        }

        foreach (array_keys($definition->arguments) as $usage) {
            if (str_contains($usage, '...')) {
                return null;
            }
        }

        return count($definition->arguments);
    }
}
