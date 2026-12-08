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

namespace Espo\Tools\InstanceManager\Process\Init;

use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\InstanceManager;
use RuntimeException;

class InitProcessor
{
    private const string FILE_INSTANCE = 'data/instance.json';
    private const string FILE_LOCK = 'data/instance-lock.json';

    public function __construct(
        private InstanceManager $manager,
    ) {}

    public function process(IO $io): void
    {
        if (!$this->manager->instanceFileExists() && $this->manager->lockFileExists()) {
            $message = "Failed. `" . self::FILE_LOCK . "` exists but `" . self::FILE_INSTANCE . "` does not exist.";

            throw new RuntimeException($message);
        }

        if (!$this->manager->instanceFileExists()) {
            $this->manager->writeInstance();

            $io->writeLine("`" . self::FILE_INSTANCE . "` created.");
        } else {
            $io->writeLine("`" . self::FILE_INSTANCE . "` already exists.");

            if (!$this->manager->lockFileExists() && $this->manager->requirementRegistry->getAll() !== []) {
                $message =
                    "`" . self::FILE_LOCK . "` does not exist. " .
                    "Run `bin/instance install` to install the required packages and write the lock file.";

                $io->writeLine($message);
                $io->setExitStatus(1);

                return;
            }
        }

        if (!$this->manager->lockFileExists()) {
            $this->manager->writeLock();

            $io->writeLine("`" . self::FILE_LOCK . "` created.");
        } else {
            $io->writeLine("`" . self::FILE_LOCK . "` already exists.");
        }
    }
}
