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

use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\TestCase;

class LockRegistryTest extends TestCase
{
    private LockRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new LockRegistry(new RequirementRegistry());
    }

    private static function createRelease(string $name, string $version = '1.0.0'): Release
    {
        return new Release(
            name: $name,
            version: $version,
            integrity: null,
            requirements: new Release\Requirements(espo: '*', php: '*'),
        );
    }

    /**
     * @param array<Release|Requirement> $items
     * @return string[]
     */
    private static function names(array $items): array
    {
        return array_map(fn ($it) => $it->name, $items);
    }

    public function testRequirements(): void
    {
        $this->registry->registerRequirement(new Requirement('ext-b', '^1.0'));
        $this->registry->registerRequirement(new Requirement('ext-a', '^2.0'));
        $this->registry->registerRequirement(new Requirement('ext-b', '^1.5'));

        $this->assertSame('^1.5', $this->registry->getRequirement('ext-b')?->constraint);
        $this->assertSame(['ext-a', 'ext-b'], self::names($this->registry->getAllRequirements()));

        $this->registry->unregisterRequirement('ext-a');

        $this->assertNull($this->registry->getRequirement('ext-a'));
        $this->assertSame(['ext-b'], self::names($this->registry->getAllRequirements()));
    }

    public function testReleasesSortedByNameAndReplaced(): void
    {
        $this->registry->registerRelease(self::createRelease('ext-c'));
        $this->registry->registerRelease(self::createRelease('ext-a'));
        $this->registry->registerRelease(self::createRelease('ext-b'));
        $this->registry->registerRelease(self::createRelease('ext-a', '1.1.0'));

        $releases = $this->registry->getAllReleases();

        $this->assertSame(['ext-a', 'ext-b', 'ext-c'], self::names($releases));
        $this->assertSame('1.1.0', $releases[0]->version);
        $this->assertSame('1.1.0', $this->registry->getRelease('ext-a')?->version);
        $this->assertNull($this->registry->getRelease('ext-d'));
    }

    public function testUnregisterReleases(): void
    {
        $this->registry->registerRequirement(new Requirement('ext-a', '^1.0'));
        $this->registry->registerRelease(self::createRelease('ext-a'));
        $this->registry->registerRelease(self::createRelease('ext-b'));

        $this->registry->unregisterRelease('ext-a');

        $this->assertNull($this->registry->getRelease('ext-a'));
        $this->assertSame(['ext-b'], self::names($this->registry->getAllReleases()));

        $this->registry->unregisterAllReleases();

        $this->assertSame([], $this->registry->getAllReleases());

        // Requirements are not affected.
        $this->assertNotNull($this->registry->getRequirement('ext-a'));
    }
}
