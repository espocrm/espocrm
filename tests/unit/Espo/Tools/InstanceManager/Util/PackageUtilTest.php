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

use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Release\Requirements;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PackageUtilTest extends TestCase
{
    /**
     * @param array<string, string> $dependencies
     */
    private function createRelease(
        string $name,
        string $version,
        array $dependencies = [],
        string $repositoryName = '',
        ?string $integrity = null,
    ): Release {

        return new Release(
            name: $name,
            version: $version,
            integrity: $integrity,
            requirements: new Requirements(
                espo: '*',
                php: '*',
                dependencies: $dependencies,
            ),
            repositoryName: $repositoryName,
        );
    }

    /**
     * @param Release[] $releases
     * @return string[]
     */
    private function getNames(array $releases): array
    {
        return array_map(fn (Release $release) => $release->name, $releases);
    }

    /**
     * @param Release[] $releases
     * @return string[]
     */
    private function getVersions(array $releases): array
    {
        return array_map(fn (Release $release) => $release->version, $releases);
    }

    public function testPrepareAndSortEmpty(): void
    {
        $this->assertSame([], PackageUtil::prepareAndSortPackageReleases([], 'repo'));
    }

    public function testPrepareAndSortByVersionDescending(): void
    {
        $releases = [
            $this->createRelease('ext', '1.10.0'),
            $this->createRelease('ext', '1.2.0'),
            $this->createRelease('ext', '2.0.0'),
            $this->createRelease('ext', '1.9.3'),
            $this->createRelease('ext', '0.1.0'),
        ];

        $result = PackageUtil::prepareAndSortPackageReleases($releases, 'repo');

        $this->assertSame(['2.0.0', '1.10.0', '1.9.3', '1.2.0', '0.1.0'], $this->getVersions($result));
    }

    public function testPrepareAndSortStableBeforePreRelease(): void
    {
        $releases = [
            $this->createRelease('ext', '1.0.0'),
            $this->createRelease('ext', '1.0.0-rc1'),
            $this->createRelease('ext', '1.0.0-alpha1'),
            $this->createRelease('ext', '1.0.0-beta1'),
            $this->createRelease('ext', '0.9.0'),
        ];

        $result = PackageUtil::prepareAndSortPackageReleases($releases, 'repo');

        $this->assertSame(
            ['1.0.0', '1.0.0-rc1', '1.0.0-beta1', '1.0.0-alpha1', '0.9.0'],
            $this->getVersions($result)
        );
    }

    public function testPrepareAndSortEqualVersionsKeepOrder(): void
    {
        $releases = [
            $this->createRelease('ext', '1.0.0', integrity: 'b'),
            $this->createRelease('ext', '0.5.0', integrity: 'x'),
            $this->createRelease('ext', '1.0.0', integrity: 'a'),
        ];

        $result = PackageUtil::prepareAndSortPackageReleases($releases, 'repo');

        $this->assertSame(['1.0.0', '1.0.0', '0.5.0'], $this->getVersions($result));
        $this->assertSame('b', $result[0]->integrity);
        $this->assertSame('a', $result[1]->integrity);
    }

    public function testPrepareAndSortSetsRepositoryName(): void
    {
        $releases = [
            $this->createRelease('ext', '2.0.0', repositoryName: 'old'),
            $this->createRelease('ext', '1.0.0'),
        ];

        $result = PackageUtil::prepareAndSortPackageReleases($releases, 'new-repo');

        $this->assertCount(2, $result);

        foreach ($result as $release) {
            $this->assertSame('new-repo', $release->repositoryName);
        }

        // Original releases are not modified.
        $this->assertSame('old', $releases[0]->repositoryName);
        $this->assertSame('', $releases[1]->repositoryName);
    }

    public function testPrepareAndSortKeepsOtherProperties(): void
    {
        $requirements = new Requirements(
            espo: '>=9.0',
            php: '>=8.2',
            dependencies: ['dep' => '^1.0'],
        );

        $release = new Release(
            name: 'ext',
            version: '1.2.3',
            integrity: 'sha384-abc',
            requirements: $requirements,
        );

        $result = PackageUtil::prepareAndSortPackageReleases([$release], 'repo');

        $this->assertCount(1, $result);
        $this->assertSame('ext', $result[0]->name);
        $this->assertSame('1.2.3', $result[0]->version);
        $this->assertSame('sha384-abc', $result[0]->integrity);
        $this->assertSame($requirements, $result[0]->requirements);
        $this->assertSame('repo', $result[0]->repositoryName);
    }

    public function testPrepareAndSortReturnsList(): void
    {
        $releases = [
            'a' => $this->createRelease('ext', '1.0.0'),
            'b' => $this->createRelease('ext', '2.0.0'),
        ];

        $result = PackageUtil::prepareAndSortPackageReleases($releases, 'repo');

        $this->assertTrue(array_is_list($result));
        $this->assertSame(['2.0.0', '1.0.0'], $this->getVersions($result));
    }

    // assertAndNormalizeName

    #[DataProvider('validNameProvider')]
    public function testAssertAndNormalizeNameValid(string $name, string $expected): void
    {
        $this->assertSame($expected, PackageUtil::assertAndNormalizeName($name));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function validNameProvider(): array
    {
        /** @noinspection SpellCheckingInspection */
        return [
            'lowercase' => ['extension', 'extension'],
            'mixed case' => ['MyExtension', 'myextension'],
            'with space' => ['My Extension', 'my-extension'],
            'with hyphen' => ['my-extension', 'my-extension'],
            'with digits' => ['Ext2 Pro 10', 'ext2-pro-10'],
            'single letter' => ['A', 'a'],
            'surrounding whitespace' => ["  My Extension \t\n", 'my-extension'],
            'multiple inner spaces' => ['My    Extension', 'my-extension'],
            'inner tab and newline' => ["My\t\nExtension", 'my-extension'],
            'non-breaking space' => ["My\u{00A0}Extension", 'my-extension'],
            'consecutive hyphens' => ['My--Extension', 'my-extension'],
            'trailing hyphen' => ['Extension-', 'extension'],
            'hyphen and space' => ['My - Extension', 'my-extension'],
        ];
    }

    #[DataProvider('invalidNameProvider')]
    public function testAssertAndNormalizeNameInvalid(string $name): void
    {
        $this->expectException(RuntimeException::class);

        PackageUtil::assertAndNormalizeName($name);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNameProvider(): array
    {
        return [
            'empty' => [''],
            'whitespace only' => ["  \t\n "],
            'starts with digit' => ['1Extension'],
            'starts with hyphen' => ['-extension'],
            'hyphen only' => ['-'],
            'underscore' => ['my_extension'],
            'dot' => ['my.extension'],
            'slash' => ['vendor/extension'],
            'non-ascii letter' => ['Ünicode'],
            'cyrillic' => ['Розширення'],
            'special chars' => ['ext!'],
        ];
    }

    public function testAssertAndNormalizeNameStartsWithLetterMessage(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Should start with a letter');

        PackageUtil::assertAndNormalizeName('9 Lives');
    }

    public function testAssertAndNormalizeNameInvalidCharsMessage(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Can contain only ASCII letters, digits, space and hyphen');

        PackageUtil::assertAndNormalizeName('my_extension');
    }

    // sortByDependencyDepth

    public function testSortByDependencyDepthEmpty(): void
    {
        $this->assertSame([], PackageUtil::sortByDependencyDepth([]));
    }

    public function testSortByDependencyDepthNoDependenciesKeepsOrder(): void
    {
        $releases = [
            $this->createRelease('c', '1.0.0'),
            $this->createRelease('a', '1.0.0'),
            $this->createRelease('b', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['c', 'a', 'b'], $this->getNames($result));
    }

    public function testSortByDependencyDepthSimple(): void
    {
        $releases = [
            $this->createRelease('app', '1.0.0', dependencies: ['lib' => '^1.0']),
            $this->createRelease('lib', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['lib', 'app'], $this->getNames($result));
    }

    public function testSortByDependencyDepthChain(): void
    {
        $releases = [
            $this->createRelease('a', '1.0.0', dependencies: ['b' => '*']),
            $this->createRelease('b', '1.0.0', dependencies: ['c' => '*']),
            $this->createRelease('c', '1.0.0', dependencies: ['d' => '*']),
            $this->createRelease('d', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['d', 'c', 'b', 'a'], $this->getNames($result));
    }

    public function testSortByDependencyDepthDiamond(): void
    {
        $releases = [
            $this->createRelease('top', '1.0.0', dependencies: ['left' => '*', 'right' => '*']),
            $this->createRelease('right', '1.0.0', dependencies: ['base' => '*']),
            $this->createRelease('left', '1.0.0', dependencies: ['base' => '*']),
            $this->createRelease('base', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        // Same-depth 'right' and 'left' keep their original relative order.
        $this->assertSame(['base', 'right', 'left', 'top'], $this->getNames($result));
    }

    public function testSortByDependencyDepthUsesLongestPath(): void
    {
        // 'base' is required directly by 'top' and indirectly via 'mid'.
        $releases = [
            $this->createRelease('top', '1.0.0', dependencies: ['base' => '*', 'mid' => '*']),
            $this->createRelease('base', '1.0.0'),
            $this->createRelease('mid', '1.0.0', dependencies: ['base' => '*']),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['base', 'mid', 'top'], $this->getNames($result));
    }

    public function testSortByDependencyDepthIndependentTreesStable(): void
    {
        $releases = [
            $this->createRelease('x-app', '1.0.0', dependencies: ['x-lib' => '*']),
            $this->createRelease('y-app', '1.0.0', dependencies: ['y-lib' => '*']),
            $this->createRelease('standalone', '1.0.0'),
            $this->createRelease('y-lib', '1.0.0'),
            $this->createRelease('x-lib', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['y-lib', 'x-lib', 'x-app', 'y-app', 'standalone'], $this->getNames($result));
    }

    public function testSortByDependencyDepthIgnoresMissingDependencies(): void
    {
        $releases = [
            $this->createRelease('a', '1.0.0', dependencies: ['not-in-list' => '*']),
            $this->createRelease('b', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['a', 'b'], $this->getNames($result));
    }

    public function testSortByDependencyDepthIgnoresSelfDependency(): void
    {
        $releases = [
            $this->createRelease('a', '1.0.0', dependencies: ['a' => '*']),
            $this->createRelease('b', '1.0.0', dependencies: ['a' => '*']),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['a', 'b'], $this->getNames($result));
    }

    public function testSortByDependencyDepthNumericNames(): void
    {
        // Numeric string array keys get cast to int by PHP.
        $releases = [
            $this->createRelease('app', '1.0.0', dependencies: ['123' => '*']), // @phpstan-ignore argument.type
            $this->createRelease('123', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertSame(['123', 'app'], $this->getNames($result));
    }

    public function testSortByDependencyDepthReturnsList(): void
    {
        $releases = [
            'first' => $this->createRelease('app', '1.0.0', dependencies: ['lib' => '*']),
            'second' => $this->createRelease('lib', '1.0.0'),
        ];

        $result = PackageUtil::sortByDependencyDepth($releases);

        $this->assertTrue(array_is_list($result));
        $this->assertSame(['lib', 'app'], $this->getNames($result));
    }

    public function testSortByDependencyDepthReturnsSameInstances(): void
    {
        $app = $this->createRelease('app', '1.0.0', dependencies: ['lib' => '*']);
        $lib = $this->createRelease('lib', '1.0.0');

        $result = PackageUtil::sortByDependencyDepth([$app, $lib]);

        $this->assertSame($lib, $result[0]);
        $this->assertSame($app, $result[1]);
    }

    public function testSortByDependencyDepthCircularThrows(): void
    {
        $releases = [
            $this->createRelease('a', '1.0.0', dependencies: ['b' => '*']),
            $this->createRelease('b', '1.0.0', dependencies: ['a' => '*']),
        ];

        $this->expectException(RuntimeException::class);

        PackageUtil::sortByDependencyDepth($releases);
    }

    public function testSortByDependencyDepthIndirectCircularThrows(): void
    {
        $releases = [
            $this->createRelease('a', '1.0.0', dependencies: ['b' => '*']),
            $this->createRelease('b', '1.0.0', dependencies: ['c' => '*']),
            $this->createRelease('c', '1.0.0', dependencies: ['a' => '*']),
            $this->createRelease('d', '1.0.0'),
        ];

        $this->expectException(RuntimeException::class);

        PackageUtil::sortByDependencyDepth($releases);
    }
}
