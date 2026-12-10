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

namespace tests\unit\Espo\Tools\InstanceManager\Process\Reinstall;

use Espo\Tools\InstanceManager\Process\Reinstall\Params;
use Espo\Tools\InstanceManager\Process\Reinstall\ReinstallProcessor;
use Espo\Tools\InstanceManager\Release;
use RuntimeException;
use tests\unit\Espo\Tools\InstanceManager\Process\ProcessorTestCase;

class ReinstallProcessorTest extends ProcessorTestCase
{
    /**
     * @param ?string[] $items
     */
    private function process(?array $items = null, bool $dryRun = false, bool $lockExists = true): void
    {
        $processor = new ReinstallProcessor(
            manager: $this->createInstanceManager($lockExists),
            installManager: $this->installManager,
            conflictUtil: $this->createConflictUtil(),
        );

        $processor->process(new Params(items: $items, dryRun: $dryRun), $this->createIo());
    }

    public function testReinstallAll(): void
    {
        // Locked to an older release, while a newer one is available.
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.1.0');
        $this->installedNames = ['ext-a', 'ext-b'];

        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->process();

        $this->assertSame(['ext-a 1.0.0', 'ext-b 2.1.0'], $this->installed);
        // Installed packages are not skipped.
        $this->assertFalse($this->prepareSkipInstalled);
        // Locked versions are used, the repository is not queried.
        $this->assertSame(0, $this->repository->fetchCount);
    }

    public function testReinstallSpecific(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.1.0');

        $this->process(['ext-b']);

        $this->assertSame(['ext-b 2.1.0'], $this->installed);
    }

    public function testConflictingIsReinstalledWithWarning(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.1.0');
        $this->conflicts['ext-a'] = '<1.5';

        $this->process();

        // Not checked, only warned about.
        $this->assertSame(['ext-a 1.0.0', 'ext-b 2.1.0'], $this->installed);
        $this->assertStringContainsString(
            "Warning: 'ext-a' 1.0.0 is incompatible with the current EspoCRM version.",
            $this->output
        );
        $this->assertStringNotContainsString("'ext-b' 2.1.0 is incompatible", $this->output);
    }

    public function testConflictingSpecificIsReinstalledWithWarning(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->conflicts['ext-a'] = '<1.5';

        $this->process(['ext-a']);

        $this->assertSame(['ext-a 1.0.0'], $this->installed);
        $this->assertStringContainsString("Warning: 'ext-a' 1.0.0 is incompatible", $this->output);
    }

    public function testDependenciesFirst(): void
    {
        $this->requireAndLock('ext-a', '^1.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.1.0');
        $this->lockRegistry->registerRelease(
            new Release(
                name: 'ext-a',
                version: '1.0.0',
                integrity: null,
                requirements: new Release\Requirements(espo: '*', php: '*', dependencies: ['ext-b' => '^2.0']),
            )
        );

        $this->process();

        $this->assertSame(['ext-b 2.1.0', 'ext-a 1.0.0'], $this->installed);
    }

    public function testNotInLock(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        // Required, but not locked.
        $this->requireAndLock('ext-b', '^2.0');

        $this->installManager->expects($this->never())->method('prepare');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot proceed.');

        try {
            $this->process(['ext-a', 'ext-b', 'ext-c']);
        } finally {
            $this->assertSame([], $this->installed);
            $this->assertStringContainsString("'ext-b' is not in the lock file.", $this->output);
            $this->assertStringContainsString("'ext-c' is not in the lock file.", $this->output);
        }
    }

    public function testDryRun(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');

        $this->installManager->expects($this->never())->method('install');

        $this->process(dryRun: true);

        $this->assertStringContainsString("Would install 'ext-a' 1.0.0.", $this->output);
    }

    public function testNothingToReinstall(): void
    {
        $this->process();

        $this->assertSame([], $this->installed);
        $this->assertStringContainsString('Nothing to reinstall.', $this->output);
    }

    public function testWithoutLockFile(): void
    {
        $this->requireAndLock('ext-a', '^1.0');

        $this->installManager->expects($this->never())->method('prepare');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Lock file not found.');

        $this->process(lockExists: false);
    }
}
