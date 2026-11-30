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

namespace Espo\Tools\InstanceManager\Repository\Espo;


use Espo\Core\Binding\BindingContainerBuilder;
use Espo\Core\Binding\ContextualBinder;
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Config;
use Espo\Tools\InstanceManager\Repository\RepositoryFactory;
use Espo\Tools\InstanceManager\RepositoryMeta;

class EspoRepositoryFactory implements RepositoryFactory
{
    public const string TYPE = 'espo';

    public function __construct(
        private Config $config,
        private InjectableFactory $injectableFactory,
    ) {}

    public function create(RepositoryMeta $meta): EspoRepository
    {
        $name = $meta->name;
        $url = $meta->url;

        $token = $this->config->get("instanceRepositories.$name.token");

        $binding = BindingContainerBuilder::create()
            ->inContext(EspoRepository::class, function (ContextualBinder $binder) use ($url, $token) {
                $binder->bindValue('$url', $url);
                $binder->bindValue('$token', $token);
            })
            ->build();

        return $this->injectableFactory->createWithBinding(EspoRepository::class, $binding);
    }
}
