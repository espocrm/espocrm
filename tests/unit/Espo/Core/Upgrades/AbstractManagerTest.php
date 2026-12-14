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

namespace tests\unit\Espo\Core\Upgrades;

use Espo\Core\Exceptions\Error;
use Espo\Core\InjectableFactory;
use Espo\Core\Upgrades\Actions\Upgrade\Install;
use Espo\Core\Upgrades\UpgradeManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AbstractManagerTest extends TestCase
{
    private function createManager(Install&MockObject $action): UpgradeManager
    {
        $injectableFactory = $this->createMock(InjectableFactory::class);

        $injectableFactory
            ->method('createWithBinding')
            ->with(Install::class)
            ->willReturn($action);

        return new UpgradeManager($injectableFactory);
    }

    public function testRunInstallStep(): void
    {
        $calledWith = null;

        $action = $this->createMock(Install::class);

        $action
            ->method('getStepMap')
            ->willReturn([
                'copyBefore' => function (array $data) use (&$calledWith): void {
                    $calledWith = $data;
                },
            ]);

        // The upgrade-step command passes a capitalized step name.
        $this->createManager($action)->runInstallStep('CopyBefore', ['id' => 'test-id']);

        $this->assertSame(['id' => 'test-id'], $calledWith);
    }

    public function testRunInstallStepNotFoundRemovesPackage(): void
    {
        $action = $this->createMock(Install::class);

        $action->method('getStepMap')->willReturn([]);

        $action
            ->expects($this->once())
            ->method('setProcessId')
            ->with('test-id');

        $action
            ->expects($this->once())
            ->method('throwErrorAndRemovePackage')
            ->with('Step "unknown" is not found.')
            ->willThrowException(new Error('error'));

        $this->expectException(Error::class);

        $this->createManager($action)->runInstallStep('unknown', ['id' => 'test-id']);
    }

    public function testRunInstallStepNotFoundWithoutId(): void
    {
        $action = $this->createMock(Install::class);

        $action->method('getStepMap')->willReturn([]);
        $action->expects($this->never())->method('throwErrorAndRemovePackage');

        $this->expectException(Error::class);
        $this->expectExceptionMessage('Step "unknown" is not found.');

        $this->createManager($action)->runInstallStep('unknown');
    }
}
