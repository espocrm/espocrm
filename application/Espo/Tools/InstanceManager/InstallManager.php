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

namespace Espo\Tools\InstanceManager;

use Closure;
use Composer\Semver\Comparator;
use Espo\Core\Console\IO;
use Espo\Core\Utils\System;
use Espo\Entities\Extension;
use Espo\ORM\EntityManager;
use Espo\Tools\InstanceManager\Util\IntegrityUtil;
use RuntimeException;
use Symfony\Component\Process\Process;

class InstallManager
{
    public function __construct(
        private IntegrityUtil $integrityUtil,
        private System $system,
        private EntityManager $entityManager,
    ) {}

    public function isInstalledByName(string $name): bool
    {
        $one = $this->entityManager
            ->getRDBRepositoryByClass(Extension::class)
            ->where([
                Extension::FIELD_CANONICAL_NAME => $name,
                Extension::FIELD_IS_INSTALLED => true,
            ])
            ->findOne();

        return $one !== null;
    }

    private function getInstalledVersion(string $name): ?string
    {
        $extension = $this->entityManager
            ->getRDBRepositoryByClass(Extension::class)
            ->where([
                Extension::FIELD_CANONICAL_NAME => $name,
                Extension::FIELD_IS_INSTALLED => true,
            ])
            ->findOne();

        return $extension?->getVersion();
    }

    private function isInstalledSameVersion(Release $release): bool
    {
        $one = $this->entityManager
            ->getRDBRepositoryByClass(Extension::class)
            ->where([
                Extension::FIELD_CANONICAL_NAME => $release->name,
                Extension::FIELD_VERSION => $release->version,
                Extension::FIELD_IS_INSTALLED => true,
            ])
            ->findOne();

        return $one !== null;
    }

    /**
     * If a newer version is installed, it's uninstalled first, as the extension installer does not allow downgrades.
     */
    public function install(Release $release, string $filePath, IO $io): void
    {
        $installedVersion = $this->getInstalledVersion($release->name);

        if ($installedVersion !== null && Comparator::greaterThan($installedVersion, $release->version)) {
            $this->uninstallAndRemoveByName($release->name, $io);
        }

        $args = [
            'extension',
            "--file=$filePath",
        ];

        $this->runProcess($args, $io, "Extension '$release->name' $release->version install");
    }

    public function uninstallAndRemoveByName(string $name, IO $io): void
    {
        $args = [
            'extension',
            '-u',
            "--name=$name",
        ];

        $this->runProcess($args, $io, "Extension '$name' uninstall");
    }

    /**
     * Downloads not-already-installed packages, checks checksums. Fails if any does not match.
     * Already installed are not written to the output map.
     *
     * @param Release[] $releases
     * @param Closure(Release): string $provider
     * @return array<string, ?string> A package name => file path. Contains only packages to be installed.
     *   In dry-run mode, file paths are null.
     */
    public function prepare(
        array $releases,
        Closure $provider,
        bool $dryRun,
        IO $io,
        bool $skipInstalled = true,
    ): array {

        $output = [];
        $fail = false;

        foreach ($releases as $release) {
            if ($skipInstalled && $this->isInstalledSameVersion($release)) {
                $io->writeLine("'$release->name' $release->version is already installed.");

                continue;
            }

            if ($dryRun) {
                $io->writeLine("Would download '$release->name' $release->version.");

                $output[$release->name] = null;

                continue;
            }

            $filePath = $this->prepareItem($release, $provider, $io);

            if (!$filePath) {
                $fail = true;

                continue;
            }

            $output[$release->name] = $filePath;
        }

        if ($fail) {
            throw new RuntimeException("Cannot install.");
        }

        return $output;
    }

    private function prepareItem(Release $release, Closure $provider, IO $io): ?string
    {
        $io->write("Downloading '$release->name' $release->version...");

        $filePath = $provider($release);

        $io->writeLine(" Done.");

        if (
            $release->integrity !== null &&
            !$this->integrityUtil->verify($filePath, $release->integrity)
        ) {
            $io->writeLine("Failed integrity check for the package '$release->name'.");

            return null;
        }

        return $filePath;
    }

    /**
     * @param string[] $args
     */
    private function runProcess(array $args, IO $io, string $hint): void
    {
        $phpPath = $this->system->getPhpBinary() ?? throw new RuntimeException("No PHP binary.");

        $process = new Process(
            command: [$phpPath, 'command.php', ...$args],
            timeout: null,
        );

        $process->setTimeout(null);

        $process->run(function (string $type, string $buffer) use ($io): void {
            if ($type === Process::ERR) {
                $io->writeError($buffer);
            }
        });

        if (!$process->isSuccessful()) {
            throw new RuntimeException("$hint failed with exit code {$process->getExitCode()}.");
        }
    }
}
