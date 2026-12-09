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

namespace tests\unit\Espo\Core\Utils\Database\Schema\ColumnPreparators;

use Espo\Core\Utils\Database\Helper;
use Espo\Core\Utils\Database\Schema\ColumnPreparators\MysqlColumnPreparator;
use Espo\ORM\Defs\AttributeDefs;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MysqlColumnPreparatorTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, mixed}>
     */
    public static function defaultProvider(): array
    {
        $value = 'test';

        return [
            'int' => [['type' => 'int', 'default' => $value], 0],
            'int numeric string' => [['type' => 'int', 'default' => '5'], 5],
            'int non-scalar' => [['type' => 'int', 'default' => ['1']], null],
            'db type bigint' => [['type' => 'int', 'dbType' => 'bigint', 'default' => $value], 0],
            'db type smallint' => [['type' => 'int', 'dbType' => 'smallint', 'default' => $value], 0],
            'db type upper case' => [['type' => 'int', 'dbType' => 'INTEGER', 'default' => $value], 0],
            'varchar db type int' => [['type' => 'varchar', 'dbType' => 'int', 'default' => $value], 0],
            'varchar db type boolean' => [['type' => 'varchar', 'dbType' => 'boolean', 'default' => $value], true],
            'bool' => [['type' => 'bool', 'default' => true], 1],
            'float' => [['type' => 'float', 'default' => '1.5'], '1.5'],
            'varchar' => [['type' => 'varchar', 'default' => $value], $value],
        ];
    }

    /**
     * @param array<string, mixed> $raw
     */
    #[DataProvider('defaultProvider')]
    public function testDefault(array $raw, mixed $expected): void
    {
        $preparator = new MysqlColumnPreparator($this->createMock(Helper::class));

        $column = $preparator->prepare(AttributeDefs::fromRaw($raw, 'test'));

        $this->assertSame($expected, $column->getDefault());
    }
}
