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

namespace tests\unit\Espo\Tools\InstanceManager\Process\Update;

use Espo\Tools\InstanceManager\Process\Install\InstallProcessor;
use Espo\Tools\InstanceManager\Process\Update\Params;
use Espo\Tools\InstanceManager\Process\Update\UpdateProcessor;
use RuntimeException;
use tests\unit\Espo\Tools\InstanceManager\Process\ProcessorTestCase;

class UpdateProcessorTest extends ProcessorTestCase
{
    /**
     * @param ?string[] $items
     */
    private function process(
        ?array $items = null,
        bool $noInstall = false,
        bool $dryRun = false,
        bool $lockExists = true,
    ): void {

        $manager = $this->createInstanceManager($lockExists);
        $requirementsUtil = $this->createRequirementsUtil();
        $constraintUtil = $this->createConstraintUtil($requirementsUtil);

        $processor = new UpdateProcessor(
            manager: $manager,
            installProcessor: new InstallProcessor(
                manager: $manager,
                requirementsUtil: $requirementsUtil,
                constraintUtil: $constraintUtil,
                installManager: $this->installManager,
                conflictUtil: $this->createConflictUtil(),
            ),
            constraintUtil: $constraintUtil,
            installManager: $this->installManager,
        );

        $processor->process(new Params(items: $items, noInstall: $noInstall, dryRun: $dryRun), $this->createIo());
    }

    public function testUpdateAll(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.1.0');

        $this->lockWriter->expects($this->once())->method('write');

        $this->process();

        $this->assertSame(['ext-a' => '1.5.0', 'ext-b' => '2.1.0'], $this->getLockedVersions());
        $this->assertContains('ext-a 1.5.0', $this->installed);
        $this->assertStringContainsString("Updating 'ext-a' from 1.0.0 to 1.5.0.", $this->output);
        $this->assertStringContainsString("'ext-b' 2.1.0 is up to date.", $this->output);
    }

    public function testUpdateSpecific(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.0.0');

        $this->process(['ext-a']);

        $this->assertSame(['ext-a' => '1.5.0', 'ext-b' => '2.0.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.5.0'], $this->installed);
        // Only ext-a is looked up.
        $this->assertSame(1, $this->repository->fetchCount);
    }

    public function testConflictingReleaseSkipped(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.5.0');
        $this->conflicts['ext-a'] = '>=1.5';

        $this->process(['ext-a']);

        // The locked version conflicts, an older one is selected.
        $this->assertSame(['ext-a' => '1.0.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.0.0'], $this->installed);
    }

    public function testAddsRequiredAndDropsNotRequired(): void
    {
        // Required, but not locked yet.
        $this->requireAndLock('ext-b', '^2.0');
        // Locked, but no longer required.
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requirementRegistry->unregister('ext-a');
        $this->installedNames = ['ext-a'];

        $this->process();

        $this->assertSame(['ext-b' => '2.1.0'], $this->getLockedVersions());
        $this->assertNull($this->lockRegistry->getRequirement('ext-a'));
        $this->assertSame(['ext-a'], $this->uninstalled);
        $this->assertSame(['ext-b 2.1.0'], $this->installed);
        $this->assertStringContainsString("Adding 'ext-b' 2.1.0.", $this->output);
        $this->assertStringContainsString("Dropping 'ext-a' 1.0.0.", $this->output);
    }

    public function testDropsNotInstalledWithoutUninstalling(): void
    {
        // Locked, but never installed, e.g. after `require --no-install`.
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requirementRegistry->unregister('ext-a');

        $this->installManager->expects($this->never())->method('uninstallAndRemoveByName');

        $this->process();

        $this->assertSame([], $this->getLockedVersions());
    }

    public function testNoInstall(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');

        $this->lockWriter->expects($this->once())->method('write');
        $this->installManager->expects($this->never())->method('prepare');

        $this->process(noInstall: true);

        $this->assertSame(['ext-a' => '1.5.0'], $this->getLockedVersions());
    }

    public function testDryRun(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.1.0');
        $this->requirementRegistry->unregister('ext-b');
        $this->installedNames = ['ext-b'];

        $this->lockWriter->expects($this->never())->method('write');
        $this->installManager->expects($this->never())->method('install');
        $this->installManager->expects($this->never())->method('uninstallAndRemoveByName');

        $this->process(dryRun: true);

        $this->assertStringContainsString("Would update 'ext-a' from 1.0.0 to 1.5.0.", $this->output);
        $this->assertStringContainsString("Would install 'ext-a' 1.5.0.", $this->output);
        $this->assertStringContainsString("Would drop 'ext-b' 2.1.0.", $this->output);
        $this->assertStringContainsString("Would uninstall 'ext-b'.", $this->output);
    }

    public function testFailures(): void
    {
        $this->requireAndLock('ext-a', '^3.0', lockedVersion: '1.0.0');

        $this->lockWriter->expects($this->never())->method('write');
        $this->installManager->expects($this->never())->method('install');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot update.');

        try {
            $this->process(['ext-a', 'ext-c']);
        } finally {
            // All problems are reported before failing.
            $this->assertStringContainsString("Satisfiable release for 'ext-a' not found.", $this->output);
            $this->assertStringContainsString(
                "Requested package 'ext-c' is neither in requirements nor in the lock file.",
                $this->output
            );
        }
    }

    public function testWithoutLockFileInstalls(): void
    {
        $this->requireAndLock('ext-a', '^1.0');

        $this->lockWriter->expects($this->once())->method('write');

        $this->process(lockExists: false);

        $this->assertSame(['ext-a' => '1.5.0'], $this->getLockedVersions());
        $this->assertSame(['ext-a 1.5.0'], $this->installed);
    }

    public function testWithoutLockFileSpecificNotAllowed(): void
    {
        $this->requireAndLock('ext-a', '^1.0');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot update specific packages as the lock file does not exist.');

        $this->process(['ext-a'], lockExists: false);
    }
}
