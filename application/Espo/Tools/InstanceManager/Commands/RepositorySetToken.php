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
use Espo\Tools\InstanceManager\Util\TokenUtil;
use LogicException;
use RuntimeException;

/**
 * @noinspection PhpUnused
 */
class RepositorySetToken implements Command
{
    public function __construct(
        private TokenUtil $tokenUtil,
    ) {}

    public function run(Params $params, IO $io): void
    {
        $name = $params->getArgument(0);

        if ($name === null) {
            throw new RuntimeException("No repository name specified. Specify it as an argument.");
        }

        if ($params->hasOption('token')) {
            $token = $params->getOption('token') ?? throw new LogicException();
        } else {
            $io->writeLine("Enter token:");

            $token = $io->readSecretLine();

            if (!$token) {
                $io->writeLine("Token cannot be empty.");
                $io->setExitStatus(1);

                return;
            }
        }

        $this->tokenUtil->store($name, $token);

        $io->writeLine("Token for repository '$name' is set.");
    }
}
