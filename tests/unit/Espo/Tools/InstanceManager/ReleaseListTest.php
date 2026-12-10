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

namespace tests\unit\Espo\Tools\InstanceManager;

use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\ReleaseList;
use Generator;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ReleaseListTest extends TestCase
{
    /** Number of releases produced by the source. */
    private int $pulled = 0;

    /**
     * @param string[] $versions
     * @return Generator<int, Release>
     */
    private function createSource(array $versions): Generator
    {
        foreach ($versions as $version) {
            $this->pulled++;

            yield self::createRelease($version);
        }
    }

    private static function createRelease(string $version): Release
    {
        return new Release(
            name: 'ext',
            version: $version,
            integrity: 'sha256-abc',
            requirements: new Release\Requirements(espo: '>=9.0', php: '*', dependencies: ['dep' => '^1.0']),
            repositoryName: 'old',
        );
    }

    /**
     * @return string[]
     */
    private static function versions(ReleaseList $list): array
    {
        return array_map(fn ($it) => $it->version, iterator_to_array($list, false));
    }

    public function testIterateMultipleTimes(): void
    {
        $list = new ReleaseList($this->createSource(['2.0.0', '1.1.0', '1.0.0']), 'repo');

        $this->assertSame(['2.0.0', '1.1.0', '1.0.0'], self::versions($list));
        $this->assertSame(['2.0.0', '1.1.0', '1.0.0'], self::versions($list));

        // The source is consumed only once.
        $this->assertSame(3, $this->pulled);
    }

    public function testLazy(): void
    {
        $list = new ReleaseList($this->createSource(['3.0.0', '2.0.0', '1.0.0']), 'repo');

        $this->assertSame(0, $this->pulled);

        foreach ($list as $release) {
            break;
        }

        // No reading ahead.
        $this->assertSame(1, $this->pulled);

        // A next iteration replays the fetched ones and continues.
        $this->assertSame(['3.0.0', '2.0.0', '1.0.0'], self::versions($list));
        $this->assertSame(3, $this->pulled);
    }

    public function testConcurrentIterations(): void
    {
        $list = new ReleaseList($this->createSource(['3.0.0', '2.0.0', '1.0.0']), 'repo');

        $pairs = [];

        foreach ($list as $outer) {
            foreach ($list as $inner) {
                $pairs[] = "$outer->version/$inner->version";
            }
        }

        $this->assertCount(9, $pairs);
        $this->assertSame(['3.0.0/3.0.0', '3.0.0/2.0.0', '3.0.0/1.0.0'], array_slice($pairs, 0, 3));
        $this->assertSame(3, $this->pulled);
    }

    public function testSetsRepositoryName(): void
    {
        $list = new ReleaseList([self::createRelease('1.0.0')], 'repo');

        $release = iterator_to_array($list, false)[0];

        $this->assertSame('repo', $release->repositoryName);
        // Other properties are kept.
        $this->assertEquals(self::createRelease('1.0.0')->withRepositoryName('repo'), $release);
    }

    public function testEqualVersionsAllowed(): void
    {
        $list = new ReleaseList([self::createRelease('1.0.0'), self::createRelease('1.0.0')], 'repo');

        $this->assertSame(['1.0.0', '1.0.0'], self::versions($list));
    }

    public function testEmpty(): void
    {
        $this->assertSame([], self::versions(new ReleaseList([], 'repo')));
    }

    public function testOutOfOrder(): void
    {
        $list = new ReleaseList($this->createSource(['2.0.0', '1.0.0', '1.5.0']), 'repo');

        $fetched = [];

        try {
            foreach ($list as $release) {
                $fetched[] = $release->version;
            }

            $this->fail('No exception.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString(
                "Repository 'repo' returned releases of 'ext' out of order.",
                $e->getMessage()
            );
        }

        // Releases before the violation are used.
        $this->assertSame(['2.0.0', '1.0.0'], $fetched);

        // A next iteration fails again rather than skipping the bad release.
        $this->expectException(RuntimeException::class);

        iterator_to_array($list, false);
    }
}
