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

namespace tests\unit\Espo\Tools\InstanceManager\Process\PackageRequire;

use Espo\Tools\InstanceManager\Process\PackageRequire\Params;
use Espo\Tools\InstanceManager\Process\PackageRequire\RequireProcessor;
use Espo\Tools\InstanceManager\Process\Install\InstallProcessor;
use RuntimeException;
use tests\unit\Espo\Tools\InstanceManager\Process\ProcessorTestCase;

class RequireProcessorTest extends ProcessorTestCase
{
    private function process(
        string $item,
        bool $noInstall = false,
        bool $noUpdate = false,
        bool $reinstall = false,
        bool $dryRun = false,
    ): void {

        $manager = $this->createInstanceManager(lockExists: true);
        $requirementsUtil = $this->createRequirementsUtil();
        $constraintUtil = $this->createConstraintUtil($requirementsUtil);

        $processor = new RequireProcessor(
            manager: $manager,
            requirementsUtil: $requirementsUtil,
            constraintUtil: $constraintUtil,
            installManager: $this->installManager,
            installProcessor: new InstallProcessor(
                manager: $manager,
                requirementsUtil: $requirementsUtil,
                constraintUtil: $constraintUtil,
                installManager: $this->installManager,
                conflictUtil: $this->createConflictUtil(),
            ),
            conflictUtil: $this->createConflictUtil(),
        );

        $params = new Params(
            items: [$item],
            noInstall: $noInstall,
            noUpdate: $noUpdate,
            reinstall: $reinstall,
            dryRun: $dryRun,
        );

        $processor->process($params, $this->createIo());
    }

    public function testWithoutConstraint(): void
    {
        $this->instanceWriter->expects($this->once())->method('write');
        $this->lockWriter->expects($this->once())->method('write');

        $this->process('ext-a');

        // Determined from the newest stable release, pre-releases are skipped.
        $this->assertSame(['ext-a' => '^2.0'], $this->getRequirements());
        $this->assertSame(['ext-a' => '2.0.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 2.0.0'], $this->installed);
    }

    public function testWithConstraint(): void
    {
        $this->process('ext-a:^1.0');

        $this->assertSame(['ext-a' => '^1.0'], $this->getRequirements());
        $this->assertSame(['ext-a' => '1.5.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.5.0'], $this->installed);
    }

    public function testConflictingReleaseSkipped(): void
    {
        $this->conflicts['ext-a'] = '>=1.5';

        $this->process('ext-a:^1.0');

        $this->assertSame(['ext-a' => '1.0.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.0.0'], $this->installed);
    }

    public function testWithoutConstraintConflictingReleaseSkipped(): void
    {
        $this->conflicts['ext-a'] = '>=2.0';

        $this->process('ext-a');

        // Determined from the newest non-conflicting release.
        $this->assertSame(['ext-a' => '^1.5'], $this->getRequirements());
        $this->assertSame(['ext-a' => '1.5.0'], $this->getLockedVersions());
    }

    public function testLockedSatisfyingIsKept(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');

        // Requirements are not changed.
        $this->instanceWriter->expects($this->never())->method('write');

        $this->process('ext-a');

        $this->assertSame(['ext-a' => '1.0.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.0.0'], $this->installed);
        $this->assertSame(0, $this->repository->fetchCount);
    }

    public function testLockedConflictingIsReplaced(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->conflicts['ext-a'] = '<1.5';

        $this->process('ext-a');

        $this->assertSame(['ext-a' => '1.5.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.5.0'], $this->installed);
    }

    public function testConstraintChangeUpdatesLocked(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.5.0');

        $this->instanceWriter->expects($this->once())->method('write');
        $this->lockWriter->expects($this->once())->method('write');

        $this->process('ext-a:^2.0');

        $this->assertSame(['ext-a' => '^2.0'], $this->getRequirements());
        $this->assertSame(
            ['ext-a' => '^2.0'],
            array_column($this->lockRegistry->getAllRequirements(), 'constraint', 'name')
        );
        $this->assertSame(['ext-a' => '2.0.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 2.0.0'], $this->installed);
    }

    public function testNoUpdate(): void
    {
        $this->instanceWriter->expects($this->once())->method('write');
        $this->lockWriter->expects($this->never())->method('write');
        $this->installManager->expects($this->never())->method('install');

        $this->process('ext-a:^1.0', noUpdate: true);

        $this->assertSame(['ext-a' => '^1.0'], $this->getRequirements());
        $this->assertSame([], $this->getLockedVersions());
        $this->assertStringContainsString('Lock is out of sync now.', $this->output);
    }

    public function testNoInstall(): void
    {
        $this->lockWriter->expects($this->once())->method('write');
        $this->installManager->expects($this->never())->method('prepare');

        $this->process('ext-a:^1.0', noInstall: true);

        $this->assertSame(['ext-a' => '1.5.0'], $this->getLockedVersions());
    }

    public function testInstalledSkippedByDefault(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');

        $this->process('ext-a');

        $this->assertTrue($this->prepareSkipInstalled);
    }

    public function testReinstall(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');

        $this->process('ext-a', reinstall: true);

        $this->assertFalse($this->prepareSkipInstalled);
        $this->assertSame(['ext-a' => '1.0.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.0.0'], $this->installed);
    }

    public function testDryRun(): void
    {
        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');
        $this->installManager->expects($this->never())->method('install');

        $this->process('ext-a:^1.0', dryRun: true);

        $this->assertStringContainsString("Would add requirement 'ext-a:^1.0'.", $this->output);
        $this->assertStringContainsString("Would install 'ext-a' 1.5.0.", $this->output);
    }

    public function testReleaseNotFound(): void
    {
        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Could not find satisfiable release for 'ext-a'.");

        $this->process('ext-a:^3.0');
    }
}
