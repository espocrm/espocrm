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
use Espo\Tools\InstanceManager\Release;
use Espo\Core\Utils\Log;
use Espo\Core\Utils\Metadata;
use Espo\Tools\InstanceManager\Release\Requirements;
use Espo\Tools\InstanceManager\Util\ConflictUtil;
use Espo\Tools\InstanceManager\Util\ConstraintUtil;
use Espo\Tools\InstanceManager\Util\RequirementsUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ConstraintUtilTest extends TestCase
{
    private function createRelease(string $version): Release
    {
        return new Release(
            name: 'ext',
            version: $version,
            integrity: null,
            requirements: new Requirements('*', '*'),
        );
    }

    private function createUtil(bool $requirementsMet): ConstraintUtil
    {
        $requirementsUtil = $this->createStub(RequirementsUtil::class);
        $requirementsUtil->method('check')->willReturn($requirementsMet);

        return new ConstraintUtil($requirementsUtil, $this->createConflictUtil());
    }

    private function createConflictUtil(): ConflictUtil
    {
        return new ConflictUtil($this->createStub(Metadata::class), $this->createStub(Log::class));
    }

    #[DataProvider('satisfiesProvider')]
    public function testReleaseSatisfies(
        string $version,
        string $constraint,
        StabilityLevel $stability,
        bool $expected,
    ): void {

        $util = $this->createUtil(true);

        $this->assertSame(
            $expected,
            $util->releaseSatisfies($this->createRelease($version), $constraint, $stability)
        );
    }

    /**
     * @return array<string, array{string, string, StabilityLevel, bool}>
     */
    public static function satisfiesProvider(): array
    {
        return [
            'stable matches' => ['1.2.0', '^1.0', StabilityLevel::Stable, true],
            'wildcard' => ['3.0.0', '*', StabilityLevel::Stable, true],
            'version out of range' => ['2.0.0', '^1.0', StabilityLevel::Stable, false],
            'version below range' => ['0.9.0', '>=1.0', StabilityLevel::Stable, false],
            'beta not allowed' => ['1.1.0-beta1', '^1.0', StabilityLevel::Stable, false],
            'beta allowed' => ['1.1.0-beta1', '^1.0', StabilityLevel::Beta, true],
            'rc allowed by alpha' => ['1.1.0-RC1', '^1.0', StabilityLevel::Alpha, true],
            'alpha not allowed by beta' => ['1.1.0-alpha1', '^1.0', StabilityLevel::Beta, false],
            'stable with unstable allowed' => ['1.2.0', '^1.0', StabilityLevel::Alpha, true],
        ];
    }

    public function testReleaseSatisfiesRequirementsNotMet(): void
    {
        $util = $this->createUtil(false);

        $this->assertFalse(
            $util->releaseSatisfies($this->createRelease('1.2.0'), '^1.0', StabilityLevel::Stable)
        );
    }

    public function testReleaseSatisfiesPassesRequirements(): void
    {
        $release = $this->createRelease('1.2.0');

        $requirementsUtil = $this->createMock(RequirementsUtil::class);
        $requirementsUtil
            ->expects($this->once())
            ->method('check')
            ->with($this->identicalTo($release->requirements))
            ->willReturn(true);

        $util = new ConstraintUtil($requirementsUtil, $this->createConflictUtil());

        $this->assertTrue($util->releaseSatisfies($release, '^1.0', StabilityLevel::Stable));
    }
}
