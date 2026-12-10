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

namespace Espo\Tools\InstanceManager;

use LogicException;

class LockRegistry
{
    /**
     * @var array<string, Release>
     */
    private array $releaseRegistry = [];

    public function __construct(
        private RequirementRegistry $requirementRegistry,
    ) {}

    public function registerRequirement(Requirement $requirement): void
    {
        $this->requirementRegistry->register($requirement);
    }

    public function unregisterRequirement(string $name): void
    {
        $this->requirementRegistry->unregister($name);
    }

    public function getRequirement(string $name): ?Requirement
    {
        return $this->requirementRegistry->get($name);
    }

    /**
     * @return Requirement[]
     */
    public function getAllRequirements(): array
    {
        return $this->requirementRegistry->getAll();
    }

    public function registerRelease(Release $release): void
    {
        $this->releaseRegistry[$release->name] = $release;
    }

    public function getRelease(string $name): ?Release
    {
        return $this->releaseRegistry[$name] ?? null;
    }

    /**
     * @return Release[]
     */
    public function getAllReleases(): array
    {
        $keys = array_keys($this->releaseRegistry);

        sort($keys);

        return array_map(function ($name) {
            return $this->getRelease($name) ?? throw new LogicException();
        }, $keys);
    }

    public function unregisterAllReleases(): void
    {
        $this->releaseRegistry = [];
    }

    public function unregisterRelease(string $name): void
    {
        unset($this->releaseRegistry[$name]);
    }
}
