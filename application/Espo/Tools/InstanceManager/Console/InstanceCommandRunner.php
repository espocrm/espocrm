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

use Espo\Core\Application\Runner;
use Espo\Core\Binding\BindingContainer;
use Espo\Core\Binding\BindingContainerBuilder;
use Espo\Core\Console\CommandFactory;
use Espo\Core\Console\CommandManager;
use Espo\Core\Console\MetadataProvider;
use Espo\Core\InjectableFactory;
use Exception;

class InstanceCommandRunner implements Runner
{
    public function __construct(
        private InjectableFactory $injectableFactory,
    ) {}

    public function run(): void
    {
        $commandManager = $this->injectableFactory->createWithBinding(CommandManager::class, $this->prepareBinding());

        try {
            $exitStatus = $commandManager->run($_SERVER['argv']);
        } catch (Exception $e) {
            echo "\n\n" . "\033[31m" . "Error" . "\033[31m" . "\n\n  ". $e->getMessage() . "\n";

            exit(1);
        }

        exit($exitStatus);
    }

    private function prepareBinding(): BindingContainer
    {
        return BindingContainerBuilder::create()
            ->bindImplementation(MetadataProvider::class, InstanceMetadataProvider::class)
            ->bindImplementation(CommandFactory::class, InstanceCommandFactory::class)
            ->build();
    }
}
