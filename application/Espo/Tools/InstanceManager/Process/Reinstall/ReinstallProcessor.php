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

namespace Espo\Tools\InstanceManager\Process\Reinstall;

use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\Util\ConflictUtil;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use LogicException;
use RuntimeException;
use Throwable;

class ReinstallProcessor
{
    public function __construct(
        private InstanceManager $manager,
        private InstallManager $installManager,
        private ConflictUtil $conflictUtil,
    ) {}

    public function process(Params $params, IO $io): void
    {
        if ($params->dryRun) {
            $io->writeLine("Dry run.\n");
        }

        if (!$this->manager->lockFileExists()) {
            throw new RuntimeException("Lock file not found.");
        }

        $releases = $this->getReleases($params, $io);

        $this->warnAboutConflicts($releases, $io);

        $releases = PackageUtil::sortByDependencyDepth($releases);

        // Downloads packages, checks checksums. Fails if any does not match.
        $filePaths = $this->installManager->prepare(
            releases: $releases,
            provider: fn ($release) => $this->manager->downloadRelease($release)->filePath,
            dryRun: $params->dryRun,
            io: $io,
            skipInstalled: false,
        );

        if ($releases === []) {
            $io->writeLine("Nothing to reinstall.");
        }

        foreach ($releases as $release) {
            if ($params->dryRun) {
                $io->writeLine("Would install '$release->name' $release->version.");

                continue;
            }

            $filePath = $filePaths[$release->name] ?? throw new LogicException();

            $this->installItem(
                release: $release,
                io: $io,
                filePath: $filePath,
            );
        }
    }

    /**
     * @return Release[]
     */
    private function getReleases(Params $params, IO $io): array
    {
        $items = $params->items;

        if ($items === null) {
            return $this->manager->lockRegistry->getAllReleases();
        }

        foreach ($items as $i => $name) {
            Requirement::assertNameValid($name);

            $items[$i] = PackageUtil::assertAndNormalizeName($name);
        }

        if (count($items) !== count(array_unique($items))) {
            throw new RuntimeException("Duplicate names requested.");
        }

        $fail = false;

        $releases = [];

        foreach ($items as $name) {
            $release = $this->manager->lockRegistry->getRelease($name);

            if (!$release) {
                $io->writeLine("'$name' is not in the lock file.");

                $fail = true;

                continue;
            }

            $releases[] = $release;
        }

        if ($fail) {
            throw new RuntimeException("Cannot proceed.");
        }

        return $releases;
    }

    /**
     * @param Release[] $releases
     */
    private function warnAboutConflicts(array $releases, IO $io): void
    {
        foreach ($releases as $release) {
            if (!$this->conflictUtil->conflicts($release->name, $release->version)) {
                continue;
            }

            $message =
                "Warning: '$release->name' $release->version is incompatible with the current EspoCRM version. " .
                "To update the package, run `bin/instance update $release->name`.";

            $io->writeLine($message);
        }
    }

    private function installItem(Release $release, IO $io, string $filePath): void
    {
        $name = $release->name;

        $io->write("Installing '$name'...");

        try {
            $this->installManager->install($release, $filePath, $io);
        } catch (Throwable $e) {
            $io->writeLine('');

            throw new RuntimeException($e->getMessage(), previous: $e);
        }

        $io->writeLine(" Done.");
    }
}
