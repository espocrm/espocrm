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

/**
 * @noinspection PhpUnused
 */
class PackageList implements Command
{
    private const int MIN_NAME_WIDTH = 30;

    public function __construct(
        private InstanceManager $manager,
    ) {}

    public function run(Params $params, IO $io): void
    {
        $nameWidth = self::MIN_NAME_WIDTH;

        foreach ($this->manager->lockRegistry->getAllReleases() as $it) {
            $nameWidth = max($nameWidth, strlen($it->name));
        }

        foreach ($this->manager->lockRegistry->getAllReleases() as $it) {
            $line = str_pad($it->name, $nameWidth) . '    ';
            $line .= $it->version;

            $io->writeLine($line);
        }
    }
}
