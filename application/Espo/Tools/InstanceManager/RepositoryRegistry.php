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

use RuntimeException;

class RepositoryRegistry
{
    /**
     * @var RepositoryMeta[]
     */
    private array $registry = [];

    /**
     * @var array<string, string>
     */
    private array $boundRegistry = [];

    /**
     * @var array<string, true>
     */
    private array $openMap = [];

    public function register(RepositoryMeta $meta): void
    {
        $names = array_reduce($this->registry, function ($o, $it) {
            $o[$it->name] = true;

            return $o;
        }, []);

        if (array_key_exists($meta->name, $names)) {
            throw new RuntimeException("Repository with name '$meta->name' already exists.");
        }

        $this->registry[] = $meta;

        $this->index($meta);
    }

    public function unregister(string $name): void
    {
        $this->registry = array_values(array_filter($this->registry, fn ($it) => $it->name !== $name));

        $this->reindex();
    }

    /**
     * Replaces a repository with the same name.
     */
    public function replace(RepositoryMeta $meta): void
    {
        $index = array_find_key($this->registry, fn ($it) => $it->name === $meta->name);

        if ($index === null) {
            throw new RuntimeException("Repository with name '$meta->name' does not exist.");
        }

        $this->registry[$index] = $meta;

        $this->reindex();
    }

    private function reindex(): void
    {
        $this->boundRegistry = [];
        $this->openMap = [];

        foreach ($this->registry as $meta) {
            $this->index($meta);
        }
    }

    private function index(RepositoryMeta $meta): void
    {
        if ($meta->owns === null) {
            $this->openMap[$meta->name] = true;

            return;
        }

        foreach ($meta->owns as $extension) {
            if (array_key_exists($extension, $this->boundRegistry)) {
                continue;
            }

            $this->boundRegistry[$extension] = $meta->name;
        }
    }

    public function getBound(string $extensionName): ?RepositoryMeta
    {
        $name = $this->boundRegistry[$extensionName] ?? null;

        if (!$name) {
            return null;
        }

        return $this->get($name);
    }

    public function get(string $name): ?RepositoryMeta
    {
        return array_find($this->registry, fn ($it) => $it->name === $name);
    }

    /**
     * @return RepositoryMeta[]
     */
    public function getOpen(): array
    {
        $output = array_filter($this->registry, fn ($it) => array_key_exists($it->name, $this->openMap));

        return array_values($output);
    }

    /**
     * @return RepositoryMeta[]
     */
    public function getAll(): array
    {
        return $this->registry;
    }
}
