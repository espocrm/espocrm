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

use Espo\Core\Utils\Config\SystemConfig;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Release\Requirements;
use Espo\Tools\InstanceManager\Util\PhpVersionProvider;
use Espo\Tools\InstanceManager\Util\RequirementsUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RequirementsUtilTest extends TestCase
{
    private function createUtil(string $espoVersion, string $phpVersion): RequirementsUtil
    {
        $systemConfig = $this->createStub(SystemConfig::class);
        $systemConfig->method('getVersion')->willReturn($espoVersion);

        $phpVersionProvider = $this->createStub(PhpVersionProvider::class);
        $phpVersionProvider->method('get')->willReturn($phpVersion);

        return new RequirementsUtil($systemConfig, $phpVersionProvider);
    }

    #[DataProvider('espoProvider')]
    public function testCheckEspo(string $espoVersion, string $constraint, bool $expected): void
    {
        $util = $this->createUtil($espoVersion, '8.3.0');

        $this->assertSame($expected, $util->checkEspo(new Requirements($constraint, '*')));
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function espoProvider(): array
    {
        return [
            'satisfied' => ['9.1.2', '>=9.0', true],
            'satisfied caret' => ['9.1.2', '^9.1', true],
            'wildcard' => ['9.1.2', '*', true],
            'too old' => ['8.4.0', '>=9.0', false],
            'too new' => ['10.0.0', '^9.0', false],
            'dev version always satisfies' => ['@@version', '>=100.0', true],
        ];
    }

    #[DataProvider('phpProvider')]
    public function testCheckPhp(string $phpVersion, string $constraint, bool $expected): void
    {
        $util = $this->createUtil('9.0.0', $phpVersion);

        $this->assertSame($expected, $util->checkPhp(new Requirements('*', $constraint)));
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function phpProvider(): array
    {
        return [
            'satisfied' => ['8.3.12', '>=8.2', true],
            'satisfied or' => ['8.4.1', '^8.2 || ^9.0', true],
            'too old' => ['8.1.0', '>=8.2', false],
            'too new' => ['9.0.0', '^8.2', false],
        ];
    }

    public function testCheckDependencies(): void
    {
        $util = $this->createUtil('9.0.0', '8.3.0');

        $this->assertTrue($util->checkDependencies(new Requirements('*', '*', ['other' => '^1.0'])));
    }

    #[DataProvider('checkProvider')]
    public function testCheck(string $espoConstraint, string $phpConstraint, bool $expected): void
    {
        $util = $this->createUtil('9.1.0', '8.3.0');

        $this->assertSame($expected, $util->check(new Requirements($espoConstraint, $phpConstraint)));
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function checkProvider(): array
    {
        return [
            'all satisfied' => ['^9.0', '>=8.2', true],
            'espo fails' => ['^10.0', '>=8.2', false],
            'php fails' => ['^9.0', '>=8.4', false],
            'both fail' => ['^10.0', '>=8.4', false],
        ];
    }

    /**
     * @param array<string, string> $dependencies
     */
    private function createRelease(string $name, string $version, array $dependencies = []): Release
    {
        return new Release(
            name: $name,
            version: $version,
            integrity: null,
            requirements: new Requirements('*', '*', $dependencies),
        );
    }

    public function testMassCheckDependenciesEmpty(): void
    {
        $this->assertSame([], RequirementsUtil::massCheckDependencies([]));
    }

    public function testMassCheckDependenciesSatisfied(): void
    {
        $releases = [
            $this->createRelease('app', '1.0.0', ['lib' => '^2.0', 'util' => '>=1.1']),
            $this->createRelease('lib', '2.3.0', ['util' => '^1.0']),
            $this->createRelease('util', '1.4.0'),
        ];

        $this->assertSame([], RequirementsUtil::massCheckDependencies($releases));
    }

    public function testMassCheckDependenciesMissing(): void
    {
        $releases = [
            $this->createRelease('app', '1.0.0', ['lib' => '^2.0']),
        ];

        $this->assertSame(
            [
                "'app' 1.0.0 requires 'lib' ^2.0, which is missing. Add it with `bin/instance require lib`, " .
                "or run update if it is already required.",
            ],
            RequirementsUtil::massCheckDependencies($releases)
        );
    }

    public function testMassCheckDependenciesVersionMismatch(): void
    {
        $releases = [
            $this->createRelease('app', '1.0.0', ['lib' => '^2.0']),
            $this->createRelease('lib', '3.0.0'),
        ];

        $this->assertSame(
            ["'app' 1.0.0 requires 'lib' ^2.0, but 3.0.0 is selected."],
            RequirementsUtil::massCheckDependencies($releases)
        );
    }

    public function testMassCheckDependenciesPreReleaseWithinRange(): void
    {
        $releases = [
            $this->createRelease('app', '1.0.0', ['lib' => '^2.0']),
            $this->createRelease('lib', '2.1.0-beta1'),
        ];

        $this->assertSame([], RequirementsUtil::massCheckDependencies($releases));
    }

    public function testMassCheckDependenciesMultipleProblems(): void
    {
        $releases = [
            $this->createRelease('app', '1.0.0', ['lib' => '^2.0', 'missing' => '*']),
            $this->createRelease('lib', '1.5.0', ['util' => '>=2.0']),
            $this->createRelease('util', '1.0.0'),
        ];

        $problems = RequirementsUtil::massCheckDependencies($releases);

        $this->assertCount(3, $problems);
        $this->assertSame("'app' 1.0.0 requires 'lib' ^2.0, but 1.5.0 is selected.", $problems[0]);
        $this->assertStringStartsWith("'app' 1.0.0 requires 'missing' *, which is missing.", $problems[1]);
        $this->assertSame("'lib' 1.5.0 requires 'util' >=2.0, but 1.0.0 is selected.", $problems[2]);
    }
}
