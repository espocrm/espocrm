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

use Espo\Tools\InstanceManager\Process\PackageRequire\StabilityLevel;
use Espo\Tools\InstanceManager\Util\StabilityUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StabilityUtilTest extends TestCase
{
    #[DataProvider('constraintProvider')]
    public function testParseConstraint(string $constraint, StabilityLevel $expected): void
    {
        $this->assertSame($expected, StabilityUtil::parseConstraint($constraint));
    }

    /**
     * @return array<string, array{string, StabilityLevel}>
     */
    public static function constraintProvider(): array
    {
        return [
            'exact stable' => ['1.0.0', StabilityLevel::Stable],
            'caret stable' => ['^1.0', StabilityLevel::Stable],
            'tilde stable' => ['~1.2.3', StabilityLevel::Stable],
            'wildcard' => ['*', StabilityLevel::Stable],
            'range stable' => ['>=1.0 <2.0', StabilityLevel::Stable],
            'patch is stable' => ['1.0.0-patch1', StabilityLevel::Stable],
            'rc' => ['^1.0.0-rc1', StabilityLevel::Rc],
            'uppercase RC' => ['1.0.0-RC2', StabilityLevel::Rc],
            'beta' => ['>=1.0.0-beta1', StabilityLevel::Beta],
            'alpha' => ['~2.0.0-alpha3', StabilityLevel::Alpha],
            'dev branch' => ['dev-master', StabilityLevel::Dev],
            'dev suffix' => ['1.0.x-dev', StabilityLevel::Dev],
            'least stable in range wins' => ['>=1.0.0-beta1 <2.0.0-alpha1', StabilityLevel::Alpha],
            'least stable in comma list wins' => ['>=1.0.0-rc1, <2.0', StabilityLevel::Rc],
            'least stable in or wins' => ['^1.0 || ^2.0-beta1', StabilityLevel::Beta],
            'or without spaces' => ['^1.0-alpha1||^2.0', StabilityLevel::Alpha],
            'not-equal operator' => ['!=1.0.0-beta1', StabilityLevel::Beta],
            'surrounding whitespace' => ['  ^1.0.0-rc1  ', StabilityLevel::Rc],
        ];
    }

    #[DataProvider('allowedProvider')]
    public function testIsStabilityAllowed(string $version, StabilityLevel $allowed, bool $expected): void
    {
        $this->assertSame($expected, StabilityUtil::isStabilityAllowed($version, $allowed));
    }

    /**
     * @return array<string, array{string, StabilityLevel, bool}>
     */
    public static function allowedProvider(): array
    {
        return [
            'stable allows stable' => ['1.0.0', StabilityLevel::Stable, true],
            'stable rejects rc' => ['1.0.0-RC1', StabilityLevel::Stable, false],
            'stable rejects beta' => ['1.0.0-beta1', StabilityLevel::Stable, false],
            'rc allows stable' => ['1.0.0', StabilityLevel::Rc, true],
            'rc allows rc' => ['1.0.0-rc1', StabilityLevel::Rc, true],
            'rc rejects beta' => ['1.0.0-beta1', StabilityLevel::Rc, false],
            'beta allows beta' => ['1.0.0-beta1', StabilityLevel::Beta, true],
            'beta rejects alpha' => ['1.0.0-alpha1', StabilityLevel::Beta, false],
            'alpha allows alpha' => ['1.0.0-alpha1', StabilityLevel::Alpha, true],
            'alpha allows rc' => ['1.0.0-rc1', StabilityLevel::Alpha, true],
            'alpha rejects dev' => ['dev-master', StabilityLevel::Alpha, false],
            'dev allows dev' => ['dev-master', StabilityLevel::Dev, true],
        ];
    }
}
