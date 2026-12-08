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

namespace Espo\Tools\InstanceManager\Repository\Github;

use Espo\Core\Binding\BindingContainerBuilder;
use Espo\Core\Binding\ContextualBinder;
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Config;
use Espo\Tools\InstanceManager\Repository\RepositoryFactory;
use Espo\Tools\InstanceManager\RepositoryMeta;
use InvalidArgumentException;
use RuntimeException;

class GithubRepositoryFactory implements RepositoryFactory
{
    public const string TYPE = 'github';

    public function __construct(
        private InjectableFactory $injectableFactory,
        private Config $config,
    ) {}

    public function create(RepositoryMeta $meta): GithubRepository
    {
        $this->assertValid($meta);

        $token = $this->config->get("instanceRepositories.$meta->name.token");

        $binding = BindingContainerBuilder::create()
            ->inContext(GithubRepository::class, function (ContextualBinder $binder) use ($meta, $token) {
                $binder->bindValue('$url', $meta->url);
                $binder->bindValue('$token', $token);
                $binder->bindValue('$name', $meta->name);
            })
            ->build();

        return $this->injectableFactory->createWithBinding(GithubRepository::class, $binding);
    }

    private function assertValid(RepositoryMeta $meta): void
    {
        try {
            GitHubUrl::parse($meta->url);
        } catch (InvalidArgumentException $e) {
            throw new RuntimeException($e->getMessage(), previous: $e);
        }

        if ($meta->owns === null || count($meta->owns) !== 1) {
            throw new RuntimeException("GitHub repository must have exactly one package specified in the 'owns'.");
        }
    }
}
