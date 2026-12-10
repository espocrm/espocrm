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

namespace Espo\Tools\InstanceManager\Process\Update;

use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\Process\Install\InstallProcessor;
use Espo\Tools\InstanceManager\Process\Install\Params as InstallParams;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\Util\ConstraintUtil;
use Espo\Tools\InstanceManager\Util\LogUtil;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use Espo\Tools\InstanceManager\Util\StabilityUtil;
use LogicException;
use RuntimeException;
use Throwable;

class UpdateProcessor
{
    public function __construct(
        private InstanceManager $manager,
        private InstallProcessor $installProcessor,
        private ConstraintUtil $constraintUtil,
        private InstallManager $installManager,
    ) {}

    public function process(Params $params, IO $io): void
    {
        if (!$this->manager->lockFileExists()) {
            if ($params->items !== null) {
                throw new RuntimeException("Cannot update specific packages as the lock file does not exist.");
            }

            if ($params->noInstall) {
                if ($params->dryRun) {
                    $io->writeLine("Dry run.\n");
                }

                // Will create the lock file if not dry-run.
                $this->installProcessor->processWithoutLock(
                    params: new InstallParams(
                        dryRun: $params->dryRun,
                    ),
                    io: $io,
                );

                return;
            }

            $this->installProcessor->process(
                params: new InstallParams(
                    dryRun: $params->dryRun,
                ),
                io: $io,
            );

            return;
        }

        if ($params->dryRun) {
            $io->writeLine("Dry run.\n");
        }

        /** @var Release[] $toRemove */
        $toRemove = [];
        /** @var Release[] $toUpdate */
        $toUpdate = [];
        $isFail = false;

        foreach ($this->getItems($params) as $name) {
            $this->processItem(
                name: $name,
                toRemove: $toRemove,
                toUpdate: $toUpdate,
                isFail: $isFail,
                io: $io,
                params: $params,
            );
        }

        if ($isFail) {
            throw new RuntimeException("Cannot update.");
        }

        PackageUtil::assertDependencies($this->manager->lockRegistry->getAllReleases(), $io);

        if (!$params->dryRun) {
            $this->manager->writeLock();
        }

        if ($params->noInstall) {
            return;
        }

        foreach ($toRemove as $release) {
            $this->uninstall($release, $params, $io);
        }

        $toUpdate = PackageUtil::sortByDependencyDepth($toUpdate);

        // Downloads not-already-installed packages, checks checksums. Fails if any does not match.
        // Already installed are not written to the output map.
        $filePaths = $this->installManager->prepare(
            releases: $toUpdate,
            provider: fn ($release) => $this->manager->downloadRelease($release)->filePath,
            dryRun: $params->dryRun,
            io: $io,
        );

        foreach ($toUpdate as $release) {
            if (!array_key_exists($release->name, $filePaths)) {
                continue;
            }

            if ($params->dryRun) {
                $io->writeLine("Would install '$release->name' $release->version.");

                continue;
            }

            $filePath = $filePaths[$release->name] ?? throw new LogicException();

            $this->installProcessor->installRelease(
                release: $release,
                io: $io,
                filePath: $filePath,
            );
        }
    }

    /**
     * @param Release[] $toUpdate
     * @param Release[] $toRemove
     */
    private function processItem(
        string $name,
        array &$toRemove,
        array &$toUpdate,
        bool &$isFail,
        IO $io,
        Params $params,
    ): void {

        $lockRegistry = $this->manager->lockRegistry;
        $requirementRegistry = $this->manager->requirementRegistry;

        $requirement = $requirementRegistry->get($name);

        $lockedRelease = $lockRegistry->getRelease($name);

        if (!$requirement) {
            if ($lockedRelease) {
                $toRemove[] = $lockedRelease;

                $lockRegistry->unregisterRequirement($name);
                $lockRegistry->unregisterRelease($name);

                LogUtil::logUnregisterRelease(
                    io: $io,
                    release: $lockedRelease,
                    dryRun: $params->dryRun,
                );

                return;
            }

            if ($lockRegistry->getRequirement($name)) {
                $lockRegistry->unregisterRequirement($name);

                return;
            }

            $io->writeLine("Requested package '$name' is neither in requirements nor in the lock file.");

            $isFail = true;

            return;
        }

        $allowedStability = StabilityUtil::parseConstraint($requirement->constraint);

        $foundRelease = null;

        foreach ($this->manager->getAvailableReleases($requirement->name) as $release) {
            if ($this->constraintUtil->releaseSatisfies($release, $requirement->constraint, $allowedStability)) {
                $foundRelease = $release;

                break;
            }
        }

        if (!$foundRelease) {
            $io->writeLine("Satisfiable release for '$requirement->name' not found.");

            $isFail = true;

            return;
        }

        $toUpdate[] = $foundRelease;

        $lockRegistry->registerRequirement($requirement);
        $lockRegistry->registerRelease($foundRelease);

        LogUtil::logRegisterRelease(
            io: $io,
            release: $foundRelease,
            lockedRelease: $lockedRelease,
            dryRun: $params->dryRun,
        );
    }

    private function uninstall(Release $release, Params $params, IO $io): void
    {
        if (!$this->installManager->isInstalledByName($release->name)) {
            return;
        }

        if ($params->dryRun) {
            $io->writeLine("Would uninstall '$release->name'.");

            return;
        }

        $io->write("Uninstalling '$release->name'...");

        try {
            $this->installManager->uninstallAndRemoveByName($release->name, $io);
        } catch (Throwable $e) {
            $io->writeLine('');

            throw new RuntimeException($e->getMessage(), previous: $e);
        }

        $io->writeLine(" Done.");
    }

    /**
     * @return string[]
     */
    private function getItems(Params $params): array
    {
        $items = $params->items;

        if ($items !== null) {
            foreach ($items as $i => $name) {
                Requirement::assertNameValid($name);

                $items[$i] = PackageUtil::assertAndNormalizeName($name);
            }

            if (count($items) !== count(array_unique($items))) {
                throw new RuntimeException("Duplicate names requested.");
            }

            return $items;
        }

        $items = array_merge(
            array_map(fn ($it) => $it->name, $this->manager->lockRegistry->getAllReleases()),
            array_map(fn ($it) => $it->name, $this->manager->requirementRegistry->getAll()),
            array_map(fn ($it) => $it->name, $this->manager->lockRegistry->getAllRequirements()),
        );

        return array_values(array_unique($items));
    }
}
