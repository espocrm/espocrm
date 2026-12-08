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

namespace tests\unit\Espo\Tools\InstanceManager;

use Closure;
use Espo\Core\Console\IO;
use Espo\Core\Utils\System;
use Espo\Entities\Extension;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\RDBRepository;
use Espo\ORM\Repository\RDBSelectBuilder;
use Espo\Tools\InstanceManager\InstallManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Util\IntegrityUtil;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class InstallManagerTest extends TestCase
{
    /** @var string[] */
    private array $tempFiles = [];

    /** @var string[] Release names passed to the provider. */
    private array $provided = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

    /**
     * @param array<string, string> $installed Installed extensions. A name => version.
     */
    private function createManager(array $installed = [], ?System $system = null): InstallManager
    {
        $repository = $this->createStub(RDBRepository::class);

        $repository->method('where')->willReturnCallback(function (array $clause) use ($installed) {
            $name = $clause[Extension::FIELD_CANONICAL_NAME];
            $version = $clause[Extension::FIELD_VERSION] ?? null;

            $isInstalled = array_key_exists($name, $installed) &&
                ($version === null || $installed[$name] === $version);

            $extension = $this->createStub(Extension::class);
            $extension->method('getVersion')->willReturn($installed[$name] ?? '');

            $builder = $this->createStub(RDBSelectBuilder::class);
            $builder->method('findOne')->willReturn($isInstalled ? $extension : null);

            return $builder;
        });

        $entityManager = $this->createStub(EntityManager::class);
        $entityManager->method('getRDBRepositoryByClass')->willReturn($repository);

        return new InstallManager(
            integrityUtil: new IntegrityUtil(),
            system: $system ?? $this->createStub(System::class),
            entityManager: $entityManager,
        );
    }

    /**
     * Creates a package file for each release, named by the release name.
     *
     * @return array<string, string> A release name => file path.
     */
    private function createFiles(string ...$names): array
    {
        $paths = [];

        foreach ($names as $name) {
            $path = tempnam(sys_get_temp_dir(), 'espo-install-manager-test') ?:
                throw new RuntimeException('Could not create a temp file.');

            file_put_contents($path, "content-$name");

            $this->tempFiles[] = $path;
            $paths[$name] = $path;
        }

        return $paths;
    }

    /**
     * Creates a fake PHP binary that logs `command.php` calls, one per line.
     *
     * @return array{System, string} A system and a log file path.
     */
    private function createLoggingSystem(): array
    {
        [$script, $log] = array_values($this->createFiles('script', 'log'));

        file_put_contents($log, '');
        file_put_contents($script, "#!/bin/sh\nshift\necho \"$@\" >> " . escapeshellarg($log) . "\n");
        chmod($script, 0700);

        $system = $this->createStub(System::class);
        $system->method('getPhpBinary')->willReturn($script);

        return [$system, $log];
    }

    /**
     * @return string[]
     */
    private static function readLog(string $log): array
    {
        return file($log, FILE_IGNORE_NEW_LINES) ?: [];
    }

    private static function createRelease(string $name, string $version = '1.0.0', ?string $integrity = null): Release
    {
        return new Release(
            name: $name,
            version: $version,
            integrity: $integrity,
            requirements: new Release\Requirements(espo: '*', php: '*'),
        );
    }

    /**
     * @param array<string, string> $paths
     * @return Closure(Release): string
     */
    private function createProvider(array $paths): Closure
    {
        return function (Release $release) use ($paths): string {
            $this->provided[] = $release->name;

            return $paths[$release->name];
        };
    }

    public function testSkipsInstalledSameVersion(): void
    {
        $paths = $this->createFiles('ext-b', 'ext-c');

        $integrity = 'sha256-' . base64_encode(hash('sha256', 'content-ext-b', true));

        $result = $this->createManager(['ext-a' => '1.0.0', 'ext-c' => '0.9.0'])->prepare(
            releases: [
                self::createRelease('ext-a'),
                self::createRelease('ext-b', integrity: $integrity),
                // Another version is installed.
                self::createRelease('ext-c'),
            ],
            provider: $this->createProvider($paths),
            dryRun: false,
            io: $this->createStub(IO::class),
        );

        $this->assertSame($paths, $result);
        $this->assertSame(['ext-b', 'ext-c'], $this->provided);
    }

    public function testNotSkipInstalled(): void
    {
        $paths = $this->createFiles('ext-a');

        $result = $this->createManager(['ext-a' => '1.0.0'])->prepare(
            releases: [self::createRelease('ext-a')],
            provider: $this->createProvider($paths),
            dryRun: false,
            io: $this->createStub(IO::class),
            skipInstalled: false,
        );

        $this->assertSame($paths, $result);
    }

    public function testDryRun(): void
    {
        $result = $this->createManager(['ext-a' => '1.0.0'])->prepare(
            releases: [
                self::createRelease('ext-a'),
                self::createRelease('ext-b'),
            ],
            provider: $this->createProvider([]),
            dryRun: true,
            io: $this->createStub(IO::class),
        );

        // Only the release to be installed, without a file path.
        $this->assertSame(['ext-b' => null], $result);
        $this->assertSame([], $this->provided);
    }

    public function testIntegrityFailure(): void
    {
        $paths = $this->createFiles('ext-a', 'ext-b');

        $manager = $this->createManager();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot install.');

        try {
            $manager->prepare(
                releases: [
                    self::createRelease('ext-a', integrity: 'sha256-AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA='),
                    self::createRelease('ext-b'),
                ],
                provider: $this->createProvider($paths),
                dryRun: false,
                io: $this->createStub(IO::class),
            );
        } finally {
            // All are downloaded, so that all failures are reported at once.
            $this->assertSame(['ext-a', 'ext-b'], $this->provided);
        }
    }

    public function testInstallOlderUninstallsFirst(): void
    {
        [$system, $log] = $this->createLoggingSystem();

        $manager = $this->createManager(['ext-a' => '1.3.0'], $system);

        $manager->install(self::createRelease('ext-a', '1.2.0'), '/tmp/ext-a.zip', $this->createStub(IO::class));

        $this->assertSame(
            [
                'extension -u --name=ext-a',
                'extension --file=/tmp/ext-a.zip',
            ],
            self::readLog($log)
        );
    }

    public function testInstallNewerOrSameNotUninstalled(): void
    {
        [$system, $log] = $this->createLoggingSystem();

        $manager = $this->createManager(['ext-a' => '1.2.0', 'ext-b' => '1.0.0'], $system);
        $io = $this->createStub(IO::class);

        $manager->install(self::createRelease('ext-a', '1.3.0'), '/tmp/ext-a.zip', $io);
        $manager->install(self::createRelease('ext-b', '1.0.0'), '/tmp/ext-b.zip', $io);
        // Not installed.
        $manager->install(self::createRelease('ext-c', '1.0.0'), '/tmp/ext-c.zip', $io);

        $this->assertSame(
            [
                'extension --file=/tmp/ext-a.zip',
                'extension --file=/tmp/ext-b.zip',
                'extension --file=/tmp/ext-c.zip',
            ],
            self::readLog($log)
        );
    }
}
