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

namespace tests\unit\Espo\Core\Upgrades\Actions;

use Espo\Core\Exceptions\Error;
use Espo\Core\Upgrades\Actions\AbstractAction;
use Espo\Core\Upgrades\Actions\Helper;
use Espo\Core\Upgrades\Util\ConflictUtil;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Log;
use Espo\Core\Utils\Metadata;
use Espo\ORM\EntityManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class HelperTest extends TestCase
{
    /**
     * @param array<string, mixed> $manifest
     * @param array<string, string> $conflicts A name => a constraint.
     */
    private function createHelper(array $manifest, array $conflicts, AbstractAction&MockObject $action): Helper
    {
        $metadata = $this->createStub(Metadata::class);

        $metadata->method('get')->willReturnCallback(function (mixed $key) use ($conflicts): ?string {
            if (!is_string($key) || !preg_match('/^app\.extensions\.(.+)\.conflict$/', $key, $matches)) {
                return null;
            }

            return $conflicts[$matches[1]] ?? null;
        });

        $action->method('getManifest')->willReturn($manifest);

        $helper = new Helper(
            $this->createStub(EntityManager::class),
            new ConflictUtil($metadata, $this->createStub(Log::class)),
            $this->createStub(FileManager::class),
        );

        $helper->setActionObject($action);

        return $helper;
    }

    public function testConflictThrowsAndRemovesPackage(): void
    {
        $action = $this->createMock(AbstractAction::class);

        $action
            ->expects($this->once())
            ->method('throwErrorAndRemovePackage')
            ->with("Extension 'Some Extension' 2.3.0 is incompatible with the current EspoCRM version.")
            ->willThrowException(new Error('error'));

        // The manifest name is converted to the canonical form.
        $helper = $this->createHelper(
            manifest: ['name' => 'Some Extension', 'version' => '2.3.0'],
            conflicts: ['some-extension' => '<2.3.1'],
            action: $action,
        );

        $this->expectException(Error::class);

        $helper->assertConflict();
    }

    public function testNoConflict(): void
    {
        $action = $this->createMock(AbstractAction::class);
        $action->expects($this->never())->method('throwErrorAndRemovePackage');

        $helper = $this->createHelper(
            manifest: ['name' => 'Some Extension', 'version' => '2.3.1'],
            conflicts: ['some-extension' => '<2.3.1'],
            action: $action,
        );

        $helper->assertConflict();
    }

    public function testNoNameOrVersion(): void
    {
        $action = $this->createMock(AbstractAction::class);
        $action->expects($this->never())->method('throwErrorAndRemovePackage');

        $helper = $this->createHelper(
            manifest: ['name' => 'Some Extension'],
            conflicts: ['some-extension' => '*'],
            action: $action,
        );

        $helper->assertConflict();
    }
}
