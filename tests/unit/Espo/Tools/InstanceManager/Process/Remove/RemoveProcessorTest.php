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

namespace tests\unit\Espo\Tools\InstanceManager\Process\Remove;

use Espo\Tools\InstanceManager\Process\Remove\Params;
use Espo\Tools\InstanceManager\Process\Remove\RemoveProcessor;
use Espo\Tools\InstanceManager\Release;
use RuntimeException;
use tests\unit\Espo\Tools\InstanceManager\Process\ProcessorTestCase;

class RemoveProcessorTest extends ProcessorTestCase
{
    /** @var string[] Names of installed extensions. */
    private array $installedNames = [];

    /** @var string[] */
    private array $uninstalled = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->installManager->method('isInstalledByName')->willReturnCallback(
            fn (string $name) => in_array($name, $this->installedNames, true)
        );

        $this->installManager->method('uninstallAndRemoveByName')->willReturnCallback(
            function (string $name): void {
                $this->uninstalled[] = $name;
            }
        );
    }

    /**
     * @param string[] $items
     */
    private function process(
        array $items,
        bool $noInstall = false,
        bool $dryRun = false,
        bool $lockExists = true,
    ): void {

        $processor = new RemoveProcessor(
            manager: $this->createInstanceManager($lockExists),
            installManager: $this->installManager,
        );

        $processor->process(new Params(items: $items, noInstall: $noInstall, dryRun: $dryRun), $this->createIo());
    }

    public function testRemove(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0', lockedVersion: '2.1.0');
        $this->installedNames = ['ext-a', 'ext-b'];

        $this->instanceWriter->expects($this->once())->method('write');
        $this->lockWriter->expects($this->once())->method('write');

        $this->process(['ext-a']);

        $this->assertSame(['ext-b' => '^2.0'], $this->getRequirements());
        $this->assertSame(['ext-b' => '2.1.0'], $this->getLockedVersions());
        $this->assertNull($this->lockRegistry->getRequirement('ext-a'));
        $this->assertSame(['ext-a'], $this->uninstalled);
    }

    public function testWithoutLockFile(): void
    {
        $this->requireAndLock('ext-a', '^1.0');

        $this->instanceWriter->expects($this->once())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->process(['ext-a'], lockExists: false);

        $this->assertSame([], $this->getRequirements());
    }

    public function testNoInstall(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->installedNames = ['ext-a'];

        $this->lockWriter->expects($this->once())->method('write');

        $this->process(['ext-a', 'ext-c'], noInstall: true);

        $this->assertSame([], $this->getRequirements());
        $this->assertSame([], $this->getLockedVersions());
        $this->assertSame([], $this->uninstalled);
        $this->assertStringContainsString(
            "Note: 'ext-c' was not found in the requirements nor in the lock file.",
            $this->output
        );
    }

    public function testDryRun(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->installedNames = ['ext-a'];

        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->process(['ext-a'], dryRun: true);

        $this->assertSame([], $this->uninstalled);
        $this->assertStringContainsString("Would remove 'ext-a' from the lock file.", $this->output);
        $this->assertStringContainsString("Would remove 'ext-a' from the requirements.", $this->output);
        $this->assertStringContainsString("Would uninstall 'ext-a'.", $this->output);
    }

    public function testNotRequiredButInstalledAndNotFound(): void
    {
        // Installed, but not managed by the instance manager.
        $this->installedNames = ['ext-d'];

        $this->process(['ext-d', 'ext-c']);

        $this->assertSame(['ext-d'], $this->uninstalled);
        $this->assertStringNotContainsString("Note: 'ext-d'", $this->output);
        $this->assertStringContainsString("Note: 'ext-c' was not found anywhere.", $this->output);
    }

    public function testDependentPackagePreventsRemoval(): void
    {
        $this->requireAndLock('ext-a', '^1.0', lockedVersion: '1.0.0');
        $this->requireAndLock('ext-b', '^2.0');
        $this->lockRegistry->registerRelease(
            new Release(
                name: 'ext-b',
                version: '2.1.0',
                integrity: null,
                requirements: new Release\Requirements(espo: '*', php: '*', extensions: ['ext-a' => '^1.0']),
            )
        );
        $this->installedNames = ['ext-a', 'ext-b'];

        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->expectException(RuntimeException::class);

        try {
            $this->process(['ext-a']);
        } finally {
            $this->assertSame([], $this->uninstalled);
            $this->assertStringContainsString("'ext-b' 2.1.0 requires 'ext-a' ^1.0, which is missing.", $this->output);
        }
    }

    public function testDuplicateNames(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Duplicate names requested.');

        // The same after normalization.
        $this->process(['Ext A', 'ext-a']);
    }
}
