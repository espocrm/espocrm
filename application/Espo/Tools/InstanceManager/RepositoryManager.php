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

use Espo\Core\InjectableFactory;
use Espo\Tools\InstanceManager\Repository\RepositoryFactory;
use LogicException;
use RuntimeException;

class RepositoryManager
{
    /**
     * @var array<string, class-string<RepositoryFactory>>
     */
    private array $typeRegistry = [];

    /**
     * @var array<string, Repository>
     */
    private array $loaded = [];

    private ?RepositoryRegistry $registry = null;


    public function __construct(
        private InjectableFactory $injectableFactory,
    ) {}

    /**
     * @param class-string<RepositoryFactory> $factoryClassName
     */
    public function registerType(string $type, string $factoryClassName): void
    {
        $this->typeRegistry[$type] = $factoryClassName;
    }

    public function get(string $name): Repository
    {
        if (!array_key_exists($name, $this->loaded)) {
            $this->loaded[$name] = $this->load($name);
        }

        return $this->loaded[$name];
    }

    private function load(string $name): Repository
    {
        $meta = $this->registry?->get($name);

        if (!$meta) {
            throw new RuntimeException("Repository '$name' is not registered.");
        }

        $type = $meta->type;

        $factoryClassName = $this->typeRegistry[$type] ?? null;

        if (!$factoryClassName) {
            throw new RuntimeException("Repository type '$type' is not registered.");
        }

        $factory = $this->injectableFactory->create($factoryClassName);

        if (!$factory instanceof RepositoryFactory) {
            throw new LogicException();
        }

        return $factory->create($meta);
    }

    public function setRegistry(RepositoryRegistry $registry): void
    {
        $this->registry = $registry;
    }
}
