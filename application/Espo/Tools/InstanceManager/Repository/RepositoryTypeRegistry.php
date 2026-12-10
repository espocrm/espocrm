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

namespace Espo\Tools\InstanceManager\Repository;

use Espo\Tools\InstanceManager\Repository\DropInDirectory\DropInDirectoryRepositoryFactory;
use Espo\Tools\InstanceManager\Repository\Espo\EspoRepositoryFactory;
use Espo\Tools\InstanceManager\Repository\Github\GithubRepositoryFactory;
use RuntimeException;

class RepositoryTypeRegistry
{
    private const string TYPE_ESPO = EspoRepositoryFactory::TYPE;
    private const string TYPE_DROP_IN_DIRECTORY = DropInDirectoryRepositoryFactory::TYPE;
    private const string TYPE_GITHUB = GithubRepositoryFactory::TYPE;

    /** @var array<string, class-string<RepositoryFactory>> */
    private array $factoryClassNameMap = [
        self::TYPE_ESPO => EspoRepositoryFactory::class,
        self::TYPE_DROP_IN_DIRECTORY => DropInDirectoryRepositoryFactory::class,
        self::TYPE_GITHUB => GithubRepositoryFactory::class,
    ];

    public function isSupported(string $type): bool
    {
        return in_array($type, $this->getSupportedTypes());
    }

    /**
     * @return string[]
     */
    public function getSupportedTypes(): array
    {
        return [
            self::TYPE_ESPO,
            self::TYPE_DROP_IN_DIRECTORY,
            self::TYPE_GITHUB,
        ];
    }

    /**
     * @return class-string<RepositoryFactory>
     */
    public function getFactoryClassName(string $type): string
    {
        return $this->factoryClassNameMap[$type] ??
            throw new RuntimeException("Repository type '$type' is not supported.");
    }
}
