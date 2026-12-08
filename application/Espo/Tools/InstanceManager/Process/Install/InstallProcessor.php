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

namespace Espo\Tools\InstanceManager\Process\Install;

use Composer\Semver\Semver;
use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\RequirementRegistry;
use Espo\Tools\InstanceManager\Util\ConflictUtil;
use Espo\Tools\InstanceManager\Util\ConstraintUtil;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use Espo\Tools\InstanceManager\Util\RequirementsUtil;
use Espo\Tools\InstanceManager\Util\StabilityUtil;
use LogicException;
use RuntimeException;
use Throwable;

class InstallProcessor
{
    public function __construct(
        private InstanceManager $manager,
        private RequirementsUtil $requirementsUtil,
        private ConstraintUtil $constraintUtil,
        private InstallManager $installManager,
        private ConflictUtil $conflictUtil,
    ) {}

    public function process(Params $params, IO $io): void
    {
        if ($params->dryRun) {
            $io->writeLine("Dry run.\n");
        }

        $lockExists = $this->manager->lockFileExists();

        /** @var Release[] $toInstall */
        $toInstall = [];

        if ($lockExists) {
            $this->processWithLock(
                toInstall: $toInstall,
                io: $io,
            );
        } else {
            $this->processWithoutLock(
                params: $params,
                io: $io,
                toInstall: $toInstall,
            );
        }

        $toInstall = PackageUtil::sortByDependencyDepth($toInstall);

        // Downloads not-already-installed packages, checks checksums. Fails if any does not match.
        // Already installed are not written to the output map.
        $filePaths = $this->installManager->prepare(
            releases: $toInstall,
            provider: fn ($release) => $this->manager->downloadRelease($release)->filePath,
            dryRun: $params->dryRun,
            io: $io,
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

            $this->installRelease($release, $io, $filePath);
        }
    }

    public function installRelease(Release $release, IO $io, string $filePath): void
    {
        $io->write("Installing '$release->name' $release->version...");

        try {
            $this->installManager->install($release, $filePath, $io);
        } catch (Throwable $e) {
            $io->writeLine('');

            throw new RuntimeException($e->getMessage(), previous: $e);
        }

        $io->writeLine(" Done.");
    }

    /**
     * @param Release[] $toInstall
     */
    private function processWithLock(
        array &$toInstall,
        IO $io,
    ): void {

        $satisfies = true;

        $lockRegistry = $this->manager->lockRegistry;
        $requirementRegistry = $this->manager->requirementRegistry;

        $this->processCheckLockRequirementMatch($io);

        foreach ($requirementRegistry->getAll() as $requirement) {
            if (!$lockRegistry->getRelease($requirement->name)) {
                $io->writeLine("'$requirement->name' is required but missing in the lock file.");

                $satisfies = false;
            }
        }

        foreach ($lockRegistry->getAllReleases() as $release) {
            $itemSatisfies = $this->processCheckLockedSatisfies(
                release: $release,
                requirementRegistry: $requirementRegistry,
                io: $io,
            );

            if (!$itemSatisfies) {
                $satisfies = false;
            }
        }

        if (!$satisfies) {
            throw new RuntimeException("Cannot install as the locked packages do not satisfy the requirements.");
        }

        foreach ($lockRegistry->getAllReleases() as $release) {
            $toInstall[] = $release;
        }
    }

    /**
     * @param Release[] $toInstall
     */
    public function processWithoutLock(
        Params $params,
        IO $io,
        array &$toInstall = [],
    ): void {

        $this->logNoLockFile($params, $io);

        $requirementRegistry = $this->manager->requirementRegistry;
        $lockRegistry = $this->manager->lockRegistry;

        $notFound = false;

        foreach ($requirementRegistry->getAll() as $requirement) {
            $foundRelease = null;
            $allowedStability = StabilityUtil::parseConstraint($requirement->constraint);

            foreach ($this->manager->getAvailableReleases($requirement->name) as $release) {
                if ($this->constraintUtil->releaseSatisfies($release, $requirement->constraint, $allowedStability)) {
                    $foundRelease = $release;

                    break;
                }
            }

            if (!$foundRelease) {
                $notFound = true;

                $io->writeLine("Satisfiable release for '$requirement->name' not found.");

                continue;
            }

            $toInstall[] = $foundRelease;

            $lockRegistry->registerRelease($foundRelease);
            $lockRegistry->registerRequirement($requirement);
        }

        if ($notFound) {
            throw new RuntimeException("Cannot proceed as at least one release was not found.");
        }

        PackageUtil::assertDependencies($this->manager->lockRegistry->getAllReleases(), $io);

        foreach ($toInstall as $release) {
            $this->logRegisterInLock($io, $release, $params->dryRun);
        }

        if (!$params->dryRun) {
            $this->manager->writeLock();

            $io->writeLine("Lock file created.");
        }
    }

    private function processCheckLockedSatisfies(
        Release $release,
        RequirementRegistry $requirementRegistry,
        IO $io,
    ): bool {

        $output = true;

        $namePart = "'$release->name' $release->version";

        $requirements = $release->requirements;

        if (!$this->requirementsUtil->checkPhp($requirements)) {
            $io->writeLine("$namePart does not satisfy the PHP version requirement '$requirements->php'.");

            $output = false;
        }

        if (!$this->requirementsUtil->checkEspo($requirements)) {
            $io->writeLine("$namePart does not satisfy the Espo version requirement '$requirements->espo'.");

            $output = false;
        }

        if (!$this->requirementsUtil->checkDependencies($requirements)) {
            $part = implode(', ', array_keys($requirements->dependencies));

            $io->writeLine("$namePart does not satisfy the dependencies requirement '$part'.");

            $output = false;
        }

        if ($output && !$this->requirementsUtil->check($requirements)) {
            throw new LogicException();
        }

        if ($this->conflictUtil->conflicts($release->name, $release->version)) {
            $message =
                "$namePart is incompatible with the current EspoCRM version. " .
                "To update the package, run `bin/instance update $release->name`.";

            $io->writeLine($message);

            $output = false;
        }

        $requirement = $requirementRegistry->get($release->name);

        if (!$requirement) {
            $message = "Warning: '$release->name' is not in the requirements but listed in the lock file. ".
                "Adding it to the requirements or run 'update' to remove it.";

            $io->writeLine($message);

            return $output;
        }

        if (!Semver::satisfies($release->version, $requirement->constraint)) {
            $io->writeLine("$namePart does not satisfy the constraint '$requirement->constraint'.");

            $output = false;
        }

        $allowedStability = StabilityUtil::parseConstraint($requirement->constraint);

        if (!StabilityUtil::isStabilityAllowed($release->version, $allowedStability)) {
            $io->writeLine("$namePart does not satisfy the allowed stability '$allowedStability->value'.");

            $output = false;
        }

        return $output;
    }

    /**
     * @param Requirement[] $expected
     * @param Requirement[] $actual
     */
    private function processCompareRequirements(array $expected, array $actual, IO $io): bool
    {
        $mapExpected = array_column($expected, 'constraint', 'name');
        $mapActual = array_column($actual, 'constraint', 'name');

        $identical = true;

        foreach ($mapExpected as $name => $constraint) {
            if (!array_key_exists($name, $mapActual)) {
                $message = sprintf(
                    "Warning: Lock file misses the requirement: '%s:%s'.",
                    $name,
                    $constraint,
                );
                $io->writeLine($message);

                $identical = false;
            } else if ($mapActual[$name] !== $constraint) {
                $message = sprintf(
                    "Warning: Lock file constraint mismatch for '%s'. Expected '%s', got '%s'",
                    $name,
                    $constraint,
                    $mapActual[$name],
                );

                $io->writeLine($message);

                $identical = false;
            }
        }

        foreach (array_diff_key($mapActual, $mapExpected) as $name => $constraint) {
            $message = sprintf(
                "Warning: Lock file contains the extra requirement '%s:%s'.",
                $name,
                $constraint,
            );

            $io->writeLine($message);

            $identical = false;
        }

        return $identical;
    }

    private function processCheckLockRequirementMatch(IO $io): void
    {
        $lockRegistry = $this->manager->lockRegistry;
        $requirementRegistry = $this->manager->requirementRegistry;

        if (
            !$this->processCompareRequirements(
                expected: $requirementRegistry->getAll(),
                actual: $lockRegistry->getAllRequirements(),
                io: $io,
            )
        ) {
            $io->writeLine("Note: Recommended to run 'update' to reconcile the lock file with the requirements.");
        }
    }

    private function logNoLockFile(Params $params, IO $io): void
    {
        if (!$params->dryRun) {
            $io->writeLine("Lock file not found. Now will be created.");
        } else {
            $io->writeLine("Lock file not found. Would be created.");
        }
    }

    private function logRegisterInLock(IO $io, Release $release, bool $dryRun): void
    {
        $message = !$dryRun ?
            "Adding '{name}' {version} to the lock file." :
            "Would add '{name}' {version} to the lock file.";

        $message = strtr($message, [
            '{name}' => $release->name,
            '{version}' => $release->version,
        ]);

        $io->writeLine($message);
    }
}
