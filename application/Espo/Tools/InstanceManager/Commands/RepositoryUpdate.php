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
use Espo\Tools\InstanceManager\Repository\RepositoryTypeRegistry;
use Espo\Tools\InstanceManager\RepositoryMeta;
use RuntimeException;

/**
 * @noinspection PhpUnused
 */
class RepositoryUpdate implements Command
{
    private const string OPTION_URL = 'url';
    private const string OPTION_TYPE = 'type';
    private const string OPTION_OWNS = 'owns';

    public function __construct(
        private InstanceManager $instanceManager,
        private RepositoryTypeRegistry $typeRegistry,
    ) {}

    public function run(Params $params, IO $io): void
    {
        $name = $params->getArgument(0);

        if (!$name) {
            throw new RuntimeException("No name argument.");
        }

        $registry = $this->instanceManager->repositoryRegistry;

        $existing = $registry->get($name) ?? throw new RuntimeException("Repository '$name' does not exist.");

        if (
            !$params->hasOption(self::OPTION_URL) &&
            !$params->hasOption(self::OPTION_TYPE) &&
            !$params->hasOption(self::OPTION_OWNS)
        ) {
            throw new RuntimeException("Nothing to update. Specify --url, --type or --owns.");
        }

        $meta = new RepositoryMeta(
            name: $existing->name,
            type: $this->prepareType($params, $existing),
            url: $this->prepareUrl($params, $existing),
            owns: $this->prepareOwns($params, $existing),
            params: $existing->params,
        );

        if ($existing->equals($meta)) {
            $io->writeLine("Nothing to change. Repository '$name' already has the same values.");

            return;
        }

        $registry->replace($meta);

        $this->instanceManager->writeInstance();

        $io->writeLine("Repository '$name' updated.");
    }

    private function prepareUrl(Params $params, RepositoryMeta $existing): string
    {
        if (!$params->hasOption(self::OPTION_URL)) {
            return $existing->url;
        }

        $url = $params->getOption(self::OPTION_URL);

        if (!$url) {
            throw new RuntimeException("Empty URL.");
        }

        return $url;
    }

    private function prepareType(Params $params, RepositoryMeta $existing): string
    {
        if (!$params->hasOption(self::OPTION_TYPE)) {
            return $existing->type;
        }

        $type = $params->getOption(self::OPTION_TYPE) ?? '';

        if (!$this->typeRegistry->isSupported($type)) {
            throw new RuntimeException("Type '$type' is not supported.");
        }

        return $type;
    }

    /**
     * @return ?string[]
     */
    private function prepareOwns(Params $params, RepositoryMeta $existing): ?array
    {
        if (!$params->hasOption(self::OPTION_OWNS)) {
            return $existing->owns;
        }

        $value = trim($params->getOption(self::OPTION_OWNS) ?? '');

        // An empty value removes the restriction.
        if ($value === '') {
            return null;
        }

        $output = array_map(fn ($it) => trim($it), explode(',', $value));
        $output = array_filter($output, fn ($it) => $it !== '');

        return array_values($output);
    }
}
