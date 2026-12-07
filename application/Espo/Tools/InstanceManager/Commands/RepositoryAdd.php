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

namespace Espo\Tools\InstanceManager\Commands;

use Espo\Core\Console\Command;
use Espo\Core\Console\Command\Params;
use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\Repository\Espo\EspoRepositoryFactory;
use Espo\Tools\InstanceManager\Repository\RepositoryTypeRegistry;
use Espo\Tools\InstanceManager\RepositoryMeta;
use RuntimeException;

/**
 * @noinspection PhpUnused
 */
class RepositoryAdd implements Command
{
    public function __construct(
        private InstanceManager $instanceManager,
        private RepositoryTypeRegistry $typeRegistry,
    ) {}

    public function run(Params $params, IO $io): void
    {
        $name = $params->getArgument(0) ?? null;
        $url = $params->getArgument(1) ?? null;
        $type = $params->getOption('type') ?? EspoRepositoryFactory::TYPE;

        if (!$name) {
            throw new RuntimeException("No name and URL arguments. Specify the name and URL as arguments.");
        }

        if (!$url) {
            throw new RuntimeException("No URL argument.");
        }

        if (!$this->typeRegistry->isSupported($type)) {
            throw new RuntimeException("Type '$type' is not supported.");
        }

        $owns = null;

        if ($params->getOption('owns')) {
            $owns = explode(',', $params->getOption('owns'));
            $owns = array_map(fn ($it) => trim($it), $owns);
        }

        $meta = new RepositoryMeta(
            name: $name,
            type: $type,
            url: $url,
            owns: $owns,
            params: [],
        );

        if (self::areSame($this->instanceManager->repositoryRegistry->get($name), $meta)) {
            return;
        }

        $this->instanceManager->repositoryRegistry->register($meta);
        $this->instanceManager->writeInstance();
    }

    private static function areSame(?RepositoryMeta $arg1, RepositoryMeta $arg2): bool
    {
        if (!$arg1) {
            return false;
        }

        if (
            $arg1->name !== $arg2->name ||
            $arg1->url !== $arg2->url ||
            $arg1->type !== $arg2->type ||
            self::ownsAreSame($arg1, $arg2) ||
            $arg1->params !== $arg2->params
        ) {
            return false;
        }

        return true;
    }

    private static function ownsAreSame(RepositoryMeta $arg1, RepositoryMeta $arg2): bool
    {
        if ($arg1->owns === null || $arg2->owns === null) {
            if (
                $arg1->owns === null && $arg2->owns !== null ||
                $arg1->owns !== null && $arg2->owns === null
            ) {
                return false;
            }

            return true;
        }

        return
            array_diff($arg1->owns, $arg2->owns) !== [] &&
            array_diff($arg2->owns, $arg1->owns) !== [];
    }
}
