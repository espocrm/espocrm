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

namespace tests\unit\Espo\Tools\InstanceManager\Util;

use Espo\Core\Utils\Log;
use Espo\Core\Utils\Metadata;
use Espo\Tools\InstanceManager\Util\ConflictUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ConflictUtilTest extends TestCase
{
    private function createMetadata(mixed $conflict): Metadata
    {
        $metadata = $this->createMock(Metadata::class);

        $metadata
            ->expects($this->once())
            ->method('get')
            ->with('app.extensions.ext-a.conflict')
            ->willReturn($conflict);

        return $metadata;
    }

    /**
     * @return array<string, array{mixed, string, bool}>
     */
    public static function conflictsProvider(): array
    {
        return [
            'in range' => ['<2.0', '1.5.0', true],
            'out of range' => ['<2.0', '2.0.0', false],
            'range' => ['>=1.2 <1.4', '1.3.1', true],
            'no conflict' => [null, '1.0.0', false],
            'not a string' => [['<2.0'], '1.0.0', false],
        ];
    }

    #[DataProvider('conflictsProvider')]
    public function testConflicts(mixed $conflict, string $version, bool $expected): void
    {
        $util = new ConflictUtil($this->createMetadata($conflict), $this->createStub(Log::class));

        $this->assertSame($expected, $util->conflicts('ext-a', $version));
    }

    public function testInvalidConstraintIsLoggedAndIgnored(): void
    {
        $log = $this->createMock(Log::class);
        $log->expects($this->once())->method('warning');

        $util = new ConflictUtil($this->createMetadata('not a constraint'), $log);

        $this->assertFalse($util->conflicts('ext-a', '1.0.0'));
    }
}
