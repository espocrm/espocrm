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

namespace tests\unit\Espo\Tools\InstanceManager\Process\Install;

use Espo\Tools\InstanceManager\Process\Install\InstallProcessor;
use Espo\Tools\InstanceManager\Process\Install\Params;
use RuntimeException;
use tests\unit\Espo\Tools\InstanceManager\Process\ProcessorTestCase;

class InstallProcessorTest extends ProcessorTestCase
{
    private function createProcessor(bool $lockExists): InstallProcessor
    {
        $requirementsUtil = $this->createRequirementsUtil();

        return new InstallProcessor(
            manager: $this->createInstanceManager($lockExists),
            requirementsUtil: $requirementsUtil,
            constraintUtil: $this->createConstraintUtil($requirementsUtil),
            installManager: $this->installManager,
            conflictUtil: $this->createConflictUtil(),
        );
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

    public function testWithLockConflicting(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->conflicts['ext-a'] = '<1.5';

        $this->installManager->expects($this->never())->method('install');

        $this->expectException(RuntimeException::class);

        try {
            $this->createProcessor(lockExists: true)->process(new Params(), $this->createIo());
        } finally {
            $this->assertStringContainsString(
                "'ext-a' 1.0.0 is incompatible with the current EspoCRM version.",
                $this->output
            );
        }
    }
}
