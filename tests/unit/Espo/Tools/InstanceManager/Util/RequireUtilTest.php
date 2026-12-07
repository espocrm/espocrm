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

use Espo\Tools\InstanceManager\Util\RequireUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class RequireUtilTest extends TestCase
{
    public function testPrepareSplitItemsEmpty(): void
    {
        $this->assertSame([], RequireUtil::prepareSplitItems([]));
    }

    public function testPrepareSplitItems(): void
    {
        $result = RequireUtil::prepareSplitItems([
            'ext-a',
            'My Extension:^1.0',
            '  Other Ext  :  >=1.0 <2.0  ',
            'beta-ext:^2.0.0-beta1',
            'or-ext:^1.0 || ^2.0',
        ]);

        $this->assertSame([
            ['ext-a', null],
            ['my-extension', '^1.0'],
            ['other-ext', '>=1.0 <2.0'],
            ['beta-ext', '^2.0.0-beta1'],
            ['or-ext', '^1.0 || ^2.0'],
        ], $result);
    }

    public function testPrepareSplitItemsDuplicate(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Duplicate name 'my-ext'");

        RequireUtil::prepareSplitItems(['my-ext', 'My Ext:^1.0']);
    }

    #[DataProvider('invalidItemProvider')]
    public function testPrepareSplitItemsInvalid(string $item): void
    {
        $this->expectException(RuntimeException::class);

        RequireUtil::prepareSplitItems([$item]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidItemProvider(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ['   '],
            'empty name with constraint' => [':^1.0'],
            'empty constraint' => ['ext:'],
            'whitespace constraint' => ['ext:   '],
            'slash in name' => ['vendor/ext'],
            'colon in name' => ['a:b:^1.0'],
            'name starting with digit' => ['1ext:^1.0'],
            'name with underscore' => ['my_ext'],
            'invalid constraint' => ['ext:foo'],
            'dev constraint' => ['ext:dev-master'],
        ];
    }

    #[DataProvider('validConstraintProvider')]
    public function testAssertConstraintValid(string $constraint): void
    {
        $this->expectNotToPerformAssertions();

        RequireUtil::assertConstraintValid($constraint);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validConstraintProvider(): array
    {
        return [
            'exact' => ['1.0.0'],
            'caret' => ['^1.0'],
            'tilde' => ['~1.2'],
            'wildcard' => ['*'],
            'x-range' => ['1.2.*'],
            'range' => ['>=1.0 <2.0'],
            'comma range' => ['>=1.0, <2.0'],
            'or' => ['^1.0 || ^2.0'],
            'hyphen range' => ['1.0 - 2.0'],
            'rc' => ['^1.0.0-RC1'],
            'beta' => ['>=1.0.0-beta1'],
            'alpha' => ['^2.0-alpha1'],
        ];
    }

    #[DataProvider('invalidConstraintProvider')]
    public function testAssertConstraintInvalid(string $constraint, string $message): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        RequireUtil::assertConstraintValid($constraint);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidConstraintProvider(): array
    {
        return [
            'empty' => ['', 'Empty constraint not allowed'],
            'alias' => ['^1.0 as 2.0', 'Aliases are not supported'],
            'alias uppercase' => ['^1.0 AS 2.0', 'Aliases are not supported'],
            'stability flag' => ['^1.0@beta', 'Stability flags are not supported'],
            'stability flag alone' => ['@dev', 'Stability flags are not supported'],
            'commit reference' => ['dev-master#abc123', 'Commit references are not supported'],
            'garbage' => ['not a version', "Invalid constraint 'not a version'"],
            'dev branch' => ['dev-master', "Stability level 'dev' is not supported"],
            'dev suffix' => ['1.0.x-dev', "Stability level 'dev' is not supported"],
            'dev in or' => ['^1.0 || dev-master', "Stability level 'dev' is not supported"],
        ];
    }
}
