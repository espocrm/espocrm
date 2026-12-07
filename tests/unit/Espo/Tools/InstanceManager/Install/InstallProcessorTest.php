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

namespace tests\unit\Espo\Tools\InstanceManager\Install;

use Espo\Core\Console\IO;
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Config\SystemConfig;
use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\Install\InstallProcessor;
use Espo\Tools\InstanceManager\Install\Params;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository\Espo\EspoRepositoryFactory;
use Espo\Tools\InstanceManager\Repository\RepositoryFactory;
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
use RuntimeException;
use tests\unit\Espo\Tools\InstanceManager\FakeRepository;

class InstallProcessorTest extends TestCase
{
    private RequirementRegistry $requirementRegistry;
    private LockRegistry $lockRegistry;
    private RepositoryRegistry $repositoryRegistry;

    private FakeRepository $repository;
    private LockWriter&MockObject $lockWriter;
    private InstallManager&MockObject $installManager;

    /** @var string[] Installed releases as 'name version'. */
    private array $installed = [];

    private string $output = '';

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
            'ext-a' => ['1.0.0', '1.5.0', '2.0.0'],
            'ext-b' => ['2.1.0'],
        ]);

        $this->lockWriter = $this->createMock(LockWriter::class);

        $this->installManager = $this->createMock(InstallManager::class);

        // Mimics InstallManager: nothing is installed yet; no file paths in dry-run mode.
        $this->installManager->method('prepare')->willReturnCallback(
            function (array $releases, $provider, bool $dryRun): array {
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
    }

    private function createProcessor(bool $lockExists): InstallProcessor
    {
        $repositoryFactory = $this->createStub(RepositoryFactory::class);
        $repositoryFactory->method('create')->willReturn($this->repository);

        $injectableFactory = $this->createStub(InjectableFactory::class);
        $injectableFactory->method('create')->willReturn($repositoryFactory);

        $lockReader = $this->createStub(LockReader::class);
        $lockReader->method('fileExists')->willReturn($lockExists);

        $manager = new InstanceManager(
            requirementRegistry: $this->requirementRegistry,
            lockRegistry: $this->lockRegistry,
            repositoryRegistry: $this->repositoryRegistry,
            repositoryManager: new RepositoryManager($injectableFactory),
            instanceReader: $this->createStub(InstanceReader::class),
            instanceWriter: $this->createStub(InstanceWriter::class),
            lockReader: $lockReader,
            lockWriter: $this->lockWriter,
        );

        $systemConfig = $this->createStub(SystemConfig::class);
        $systemConfig->method('getVersion')->willReturn('9.2.0');

        $phpVersionProvider = $this->createStub(PhpVersionProvider::class);
        $phpVersionProvider->method('get')->willReturn('8.4.0');

        $requirementsUtil = new RequirementsUtil($systemConfig, $phpVersionProvider);

        return new InstallProcessor(
            manager: $manager,
            requirementsUtil: $requirementsUtil,
            constraintUtil: new ConstraintUtil($requirementsUtil),
            installManager: $this->installManager,
        );
    }

    private function createIo(): IO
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

    private function requireAndLock(string $name, string $constraint, ?string $lockedVersion = null): void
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
    private function getLockedVersions(): array
    {
        return array_column($this->lockRegistry->getAllReleases(), 'version', 'name');
    }

    public function testWithoutLock(): void
    {
        $this->requireAndLock('ext-a', '^1.0');
        $this->requireAndLock('ext-b', '^2.0');

        $this->lockWriter->expects($this->once())->method('write');

        $this->createProcessor(lockExists: false)->process(new Params(), $this->createIo());

        // The newest satisfying releases.
        $this->assertSame(['ext-a' => '1.5.0', 'ext-b' => '2.1.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.5.0', 'ext-b 2.1.0'], $this->installed);
        $this->assertStringContainsString('Lock file created.', $this->output);
    }

    public function testWithoutLockDryRun(): void
    {
        $this->requireAndLock('ext-a', '^1.0');

        $this->lockWriter->expects($this->never())->method('write');
        $this->installManager->expects($this->never())->method('install');

        $this->createProcessor(lockExists: false)->process(new Params(dryRun: true), $this->createIo());

        $this->assertStringContainsString("Would add 'ext-a' 1.5.0 to the lock file.", $this->output);
        $this->assertStringContainsString("Would install 'ext-a' 1.5.0.", $this->output);
    }

    public function testWithoutLockReleaseNotFound(): void
    {
        $this->requireAndLock('ext-a', '^3.0');

        $this->lockWriter->expects($this->never())->method('write');
        $this->installManager->expects($this->never())->method('install');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('at least one release was not found');

        try {
            $this->createProcessor(lockExists: false)->process(new Params(), $this->createIo());
        } finally {
            $this->assertStringContainsString("Satisfiable release for 'ext-a' not found.", $this->output);
        }
    }

    public function testWithLock(): void
    {
        // Locked to an older release, while a newer one is available.
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');

        $this->lockWriter->expects($this->never())->method('write');

        $this->createProcessor(lockExists: true)->process(new Params(), $this->createIo());

        $this->assertSame(['ext-a 1.0.0'], $this->installed);
        // The lock file is used as is, the repository is not queried.
        $this->assertSame(0, $this->repository->fetchCount);
    }

    public function testWithLockNotSatisfying(): void
    {
        $this->requireAndLock('ext-a', '^2.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0');

        $this->installManager->expects($this->never())->method('install');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('locked packages do not satisfy the requirements');

        try {
            $this->createProcessor(lockExists: true)->process(new Params(), $this->createIo());
        } finally {
            $this->assertStringContainsString("'ext-a' 1.0.0 does not satisfy the constraint '^2.0'.", $this->output);
            $this->assertStringContainsString("'ext-b' is required but missing in the lock file.", $this->output);
        }
    }
}
