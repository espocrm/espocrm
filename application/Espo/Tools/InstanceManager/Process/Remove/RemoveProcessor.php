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

namespace Espo\Tools\InstanceManager\Process\Remove;

use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use RuntimeException;
use Throwable;

class RemoveProcessor
{
    public function __construct(
        private InstanceManager $manager,
        private InstallManager $installManager,
    ) {}

    public function process(Params $params, IO $io): void
    {
        if ($params->dryRun) {
            $io->writeLine("Dry run.\n");
        }

        $items = $this->getItems($params);

        /** @var array<string, true> $changeMap */
        $changeMap = [];

        foreach ($items as $name) {
            $this->processItem(
                name: $name,
                params: $params,
                io: $io,
                changeMap: $changeMap,
            );
        }

        PackageUtil::assertDependencies($this->manager->lockRegistry->getAllReleases(), $io);

        if (!$params->dryRun) {
            if ($this->manager->lockFileExists()) {
                $this->manager->writeLock();
            }

            $this->manager->writeInstance();
        }

        if ($params->noInstall) {
            foreach ($items as $name) {
                if (!array_key_exists($name, $changeMap)) {
                    $io->writeLine("Note: '$name' was not found in the requirements nor in the lock file.");
                }
            }

            return;
        }

        foreach ($items as $name) {
            $this->uninstallItem(
                name: $name,
                params: $params,
                io: $io,
                changeMap: $changeMap,
            );
        }

        foreach ($items as $name) {
            if (!array_key_exists($name, $changeMap)) {
                $io->writeLine("Note: '$name' was not found anywhere.");
            }
        }
    }

    /**
     * @param array<string, true> $changeMap
     */
    private function processItem(string $name, Params $params, IO $io, array &$changeMap): void
    {
        $lockRegistry = $this->manager->lockRegistry;
        $requirementRegistry = $this->manager->requirementRegistry;

        if ($lockRegistry->getRequirement($name)) {
            $changeMap[$name] = true;

            $lockRegistry->unregisterRequirement($name);
        }

        $lockedRelease = $lockRegistry->getRelease($name);

        if ($lockedRelease) {
            $changeMap[$name] = true;

            $lockRegistry->unregisterRelease($name);

            $this->logUnregisterInLock($lockedRelease, $params->dryRun, $io);
        }

        $requirement = $requirementRegistry->get($name);

        if ($requirement) {
            $changeMap[$name] = true;

            $requirementRegistry->unregister($name);

            $this->logUnregister($requirement, $params->dryRun, $io);
        }
    }

    /**
     * @return string[]
     */
    private function getItems(Params $params): array
    {
        $items = $params->items;

        if ($items === []) {
            throw new RuntimeException("No packages specified. Specify packages to remove.");
        }

        foreach ($items as $i => $name) {
            Requirement::assertNameValid($name);

            $items[$i] = PackageUtil::assertAndNormalizeName($name);
        }

        if (count($items) !== count(array_unique($items))) {
            throw new RuntimeException("Duplicate names requested.");
        }

        return $items;
    }

    private function logUnregisterInLock(Release $release, bool $dryRun, IO $io): void
    {
        $message = !$dryRun ?
            "Removing '{name}' from the lock file." :
            "Would remove '{name}' from the lock file.";

        $message = strtr($message, ['{name}' => $release->name]);

        $io->writeLine($message);
    }

    private function logUnregister(Requirement $requirement, bool $dryRun, IO $io): void
    {
        $message = !$dryRun ?
            "Removing '{name}' from the requirements." :
            "Would remove '{name}' from the requirements.";

        $message = strtr($message, ['{name}' => $requirement->name]);

        $io->writeLine($message);
    }

    /**
     * @param array<string, true> $changeMap
     */
    private function uninstallItem(string $name, Params $params, IO $io, array &$changeMap): void
    {
        if (!$this->installManager->isInstalledByName($name)) {
            return;
        }

        $changeMap[$name] = true;

        if ($params->dryRun) {
            $io->writeLine("Would uninstall '$name'.");

            return;
        }

        $io->write("Uninstalling '$name'...");

        try {
            $this->installManager->uninstallAndRemoveByName($name, $io);
        } catch (Throwable $e) {
            $io->writeLine('');

            throw new RuntimeException($e->getMessage(), previous: $e);
        }

        $io->writeLine(" Done.");
    }
}
