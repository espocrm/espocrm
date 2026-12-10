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

namespace tests\unit\Espo\Tools\InstanceManager\Process;

use Espo\Core\Console\IO;
use Espo\Core\InjectableFactory;
use Espo\Core\Upgrades\Util\ConflictUtil;
use Espo\Core\Utils\Config\SystemConfig;
use Espo\Core\Utils\Log;
use Espo\Core\Utils\Metadata;
use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository\Espo\EspoRepositoryFactory;
use Espo\Tools\InstanceManager\Repository\MandatoryRepositoryMetaProvider;
use Espo\Tools\InstanceManager\Repository\RepositoryFactory;
use Espo\Tools\InstanceManager\Repository\RepositoryTypeRegistry;
use Espo\Tools\InstanceManager\RepositoryManager;
use Espo\Tools\InstanceManager\RepositoryMeta;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\RequirementRegistry;
use Espo\Tools\InstanceManager\Util\ConstraintUtil;
use Espo\Tools\InstanceManager\Util\PhpVersionProvider;
use Espo\Tools\InstanceManager\Util\RequirementsUtil;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use tests\unit\Espo\Tools\InstanceManager\FakeRepository;

/**
 * A base for processor tests. Uses real registries and a real instance manager with a single
 * in-memory repository. File writing and installing are mocked.
 */
abstract class ProcessorTestCase extends TestCase
{
    protected RequirementRegistry $requirementRegistry;
    protected LockRegistry $lockRegistry;
    protected RepositoryRegistry $repositoryRegistry;

    protected FakeRepository $repository;
    protected InstanceWriter&MockObject $instanceWriter;
    protected LockWriter&MockObject $lockWriter;
    protected InstallManager&MockObject $installManager;

    /** @var string[] Releases installed during the test as 'name version'. */
    protected array $installed = [];

    /** @var string[] Names of extensions installed before the test, for `isInstalledByName`. */
    protected array $installedNames = [];

    /** @var string[] Names of extensions uninstalled during the test. */
    protected array $uninstalled = [];

    /** The `skipInstalled` argument of the last `InstallManager::prepare` call. */
    protected ?bool $prepareSkipInstalled = null;

    /** @var array<string, string> Conflicts in metadata. A name => a constraint. */
    protected array $conflicts = [];

    protected string $output = '';

    protected function setUp(): void
    {
        $this->requirementRegistry = new RequirementRegistry();
        $this->lockRegistry = new LockRegistry(new RequirementRegistry());
        $this->repositoryRegistry = new RepositoryRegistry();

        $this->repositoryRegistry->register(
            new RepositoryMeta(
                name: 'repo',
                type: EspoRepositoryFactory::TYPE,
                url: 'https://repo.example.com/',
                owns: null,
                params: [],
            )
        );

        $this->repository = new FakeRepository([
            'ext-a' => ['1.0.0', '1.5.0', '2.0.0', '2.1.0-beta1'],
            'ext-b' => ['2.1.0'],
        ]);

        $this->instanceWriter = $this->createMock(InstanceWriter::class);
        $this->lockWriter = $this->createMock(LockWriter::class);
        $this->installManager = $this->createMock(InstallManager::class);

        // Mimics InstallManager: nothing is installed yet; no file paths in dry-run mode.
        $this->installManager->method('prepare')->willReturnCallback(
            function (array $releases, $provider, bool $dryRun, $io, bool $skipInstalled = true): array {
                $this->prepareSkipInstalled = $skipInstalled;

                $map = [];

                foreach ($releases as $release) {
                    $map[$release->name] = $dryRun ? null : "/tmp/$release->name.zip";
                }

                return $map;
            }
        );

        $this->installManager->method('install')->willReturnCallback(
            function (Release $release, string $filePath): void {
                $this->assertSame("/tmp/$release->name.zip", $filePath);

                $this->installed[] = "$release->name $release->version";
            }
        );

        $this->installManager->method('isInstalledByName')->willReturnCallback(
            fn (string $name) => in_array($name, $this->installedNames, true)
        );

        $this->installManager->method('uninstallAndRemoveByName')->willReturnCallback(
            function (string $name): void {
                $this->uninstalled[] = $name;
            }
        );
    }

    protected function createInstanceManager(bool $lockExists): InstanceManager
    {
        $repositoryFactory = $this->createStub(RepositoryFactory::class);
        $repositoryFactory->method('create')->willReturn($this->repository);

        $injectableFactory = $this->createStub(InjectableFactory::class);
        $injectableFactory->method('create')->willReturn($repositoryFactory);

        $lockReader = $this->createStub(LockReader::class);
        $lockReader->method('fileExists')->willReturn($lockExists);

        return new InstanceManager(
            requirementRegistry: $this->requirementRegistry,
            lockRegistry: $this->lockRegistry,
            repositoryRegistry: $this->repositoryRegistry,
            repositoryManager: new RepositoryManager($injectableFactory),
            instanceReader: $this->createStub(InstanceReader::class),
            instanceWriter: $this->instanceWriter,
            lockReader: $lockReader,
            lockWriter: $this->lockWriter,
            repositoryTypeRegistry: new RepositoryTypeRegistry(),
            mandatoryRepositoryMetaProvider: $this->createStub(MandatoryRepositoryMetaProvider::class),
        );
    }

    protected function createRequirementsUtil(): RequirementsUtil
    {
        $systemConfig = $this->createStub(SystemConfig::class);
        $systemConfig->method('getVersion')->willReturn('9.2.0');

        $phpVersionProvider = $this->createStub(PhpVersionProvider::class);
        $phpVersionProvider->method('get')->willReturn('8.4.0');

        return new RequirementsUtil($systemConfig, $phpVersionProvider);
    }

    /**
     * Reads conflicts from the `conflicts` property.
     */
    protected function createConflictUtil(): ConflictUtil
    {
        $metadata = $this->createStub(Metadata::class);

        $metadata->method('get')->willReturnCallback(function (mixed $key): ?string {
            if (!is_string($key) || !preg_match('/^app\.extensions\.(.+)\.conflict$/', $key, $matches)) {
                return null;
            }

            return $this->conflicts[$matches[1]] ?? null;
        });

        return new ConflictUtil($metadata, $this->createStub(Log::class));
    }

    protected function createConstraintUtil(RequirementsUtil $requirementsUtil): ConstraintUtil
    {
        return new ConstraintUtil($requirementsUtil, $this->createConflictUtil());
    }

    /**
     * Collects the output into the `output` property.
     */
    protected function createIo(): IO
    {
        $io = $this->createStub(IO::class);

        $io->method('write')->willReturnCallback(function (string $string): void {
            $this->output .= $string;
        });

        $io->method('writeLine')->willReturnCallback(function (string $string): void {
            $this->output .= $string . "\n";
        });

        return $io;
    }

    /**
     * Adds a requirement and, if a version is specified, locks it.
     */
    protected function requireAndLock(string $name, string $constraint, ?string $lockedVersion = null): void
    {
        $requirement = new Requirement($name, $constraint);

        $this->requirementRegistry->register($requirement);

        if ($lockedVersion === null) {
            return;
        }

        $this->lockRegistry->registerRequirement($requirement);
        $this->lockRegistry->registerRelease(
            new Release(
                name: $name,
                version: $lockedVersion,
                integrity: null,
                requirements: new Release\Requirements(espo: '*', php: '*'),
            )
        );
    }

    /**
     * @return array<string, string> A name => version.
     */
    protected function getLockedVersions(): array
    {
        return array_column($this->lockRegistry->getAllReleases(), 'version', 'name');
    }

    /**
     * @return array<string, string> A name => constraint.
     */
    protected function getRequirements(): array
    {
        return array_column($this->requirementRegistry->getAll(), 'constraint', 'name');
    }
}
