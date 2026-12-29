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

namespace Espo\Tools\InstanceManager\Process\PackageRequire;

use Composer\Semver\VersionParser;
use Espo\Core\Console\IO;
use Espo\Core\Upgrades\Util\ConflictUtil;
use Espo\Tools\InstanceManager\Process\Install\InstallProcessor;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\Util\ConstraintUtil;
use Espo\Tools\InstanceManager\Util\LogUtil;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use Espo\Tools\InstanceManager\Util\RequirementsUtil;
use Espo\Tools\InstanceManager\Util\RequireUtil;
use Espo\Tools\InstanceManager\Util\StabilityUtil;
use LogicException;
use RuntimeException;

class RequireProcessor
{
    public function __construct(
        private InstanceManager $manager,
        private RequirementsUtil $requirementsUtil,
        private ConstraintUtil $constraintUtil,
        private InstallManager $installManager,
        private InstallProcessor $installProcessor,
        private ConflictUtil $conflictUtil,
    ) {}

    public function process(Params $params, IO $io): void
    {
        if ($params->dryRun) {
            $io->writeLine("Dry run.\n");
        }

        $changed = false;

        /** @var Release[] $toInstall */
        $toInstall = [];

        foreach (RequireUtil::prepareSplitItems($params->items) as [$name, $constraint]) {
            $this->processItem(
                name: $name,
                constraint: $constraint,
                params: $params,
                toInstall: $toInstall,
                changed: $changed,
                io: $io,
            );
        }

        if (!$params->noUpdate) {
            PackageUtil::assertDependencies($this->manager->lockRegistry->getAllReleases(), $io);
        }

        if (!$params->dryRun) {
            if ($changed) {
                $this->manager->writeInstance();
            }

            if (!$params->noUpdate) {
                $io->writeLine("Writing lock file.");

                $this->manager->writeLock();
            } else if ($changed) {
                $io->writeLine("Lock is out of sync now. Run update to sync.");
            }
        }

        if ($params->noInstall || $params->noUpdate) {
            return;
        }

        $toInstall = PackageUtil::sortByDependencyDepth($toInstall);

        $filePaths = $this->installManager->prepare(
            releases: $toInstall,
            provider: fn ($release) => $this->manager->downloadRelease($release)->filePath,
            dryRun: $params->dryRun,
            io: $io,
            skipInstalled: !$params->reinstall,
        );

        foreach ($toInstall as $release) {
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
     * @param Release[] $toInstall
     */
    private function processItem(
        string $name,
        ?string $constraint,
        Params $params,
        array &$toInstall,
        bool &$changed,
        IO $io,
    ): void {

        $registry = $this->manager->requirementRegistry;

        $requirement = $registry->get($name);

        if (!$requirement) {
            $constraint ??= $this->determineConstraint($name);

            $requirement = new Requirement(
                // Package names are always expected to be in the canonical form.
                name: $name,
                constraint: $constraint,
            );

            $this->logRegisterRequirements($io, $requirement, $params->dryRun);

            $registry->register($requirement);

            $changed = true;
        } else {
            $constraint ??= $requirement->constraint;

            if ($requirement->constraint !== $constraint) {
                $requirement = new Requirement(
                    name: $requirement->name,
                    constraint: $constraint,
                );

                $this->logRegisterRequirements($io, $requirement, $params->dryRun);

                $registry->register($requirement);

                $changed = true;
            }
        }

        $lockRegistry = $this->manager->lockRegistry;

        $lockedRelease = $lockRegistry->getRelease($name);

        $allowedStability = StabilityUtil::parseConstraint($constraint);

        if ($lockedRelease) {
            if ($this->constraintUtil->releaseSatisfies($lockedRelease, $constraint, $allowedStability)) {
                if (!$params->noInstall && !$params->noUpdate) {
                    $toInstall[] = $lockedRelease;
                }

                if (!$params->noUpdate) {
                    $lockRegistry->registerRequirement($requirement);
                }

                return;
            }
        }

        if ($params->noUpdate) {
            return;
        }

        $foundRelease = null;

        foreach ($this->manager->getAvailableReleases($name) as $release) {
            if ($this->constraintUtil->releaseSatisfies($release, $constraint, $allowedStability)) {
                $foundRelease = $release;

                break;
            }
        }

        if (!$foundRelease) {
            throw new RuntimeException("Could not find satisfiable release for '$name'.");
        }

        LogUtil::logRegisterRelease(
            io: $io,
            release: $foundRelease,
            lockedRelease: $lockedRelease,
            dryRun: $params->dryRun,
        );

        $lockRegistry->registerRelease($foundRelease);
        $lockRegistry->registerRequirement($requirement);

        $changed = true;

        if (!$params->noInstall) {
            $toInstall[] = $foundRelease;
        }
    }

    private function determineConstraint(string $name): string
    {
        foreach ($this->manager->getAvailableReleases($name) as $release) {
            if (
                !$this->requirementsUtil->check($release->requirements) ||
                !StabilityUtil::isStabilityAllowed($release->version, StabilityLevel::Stable) ||
                $this->conflictUtil->conflicts($release->name, $release->version)
            ) {
                continue;
            }

            $version = new VersionParser()->normalize($release->version);

            if (!str_contains($version, '.')) {
                throw new RuntimeException("Bad version '$version' in package for '$name'.");
            }

            [$major, $minor] = explode('.', $version);

            return '^' . $major . '.' . $minor;
        }

        throw new RuntimeException("Could not find a satisfiable version for '$name'.");
    }

    private function logRegisterRequirements(IO $io, Requirement $requirement, bool $dryRun): void
    {
        $message = !$dryRun ?
            "Adding requirement '{item}'." :
            "Would add requirement '{item}'.";

        $message = strtr($message, ['{item}' => "$requirement->name:$requirement->constraint"]);

        $io->writeLine($message);
    }
}
