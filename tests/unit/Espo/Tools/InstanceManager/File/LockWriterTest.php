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

namespace tests\unit\Espo\Tools\InstanceManager\File;

use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\TestCase;

class LockWriterTest extends TestCase
{
    private const string PATH = 'data/instance-lock.json';

    private LockRegistry $registry;
    private InMemoryFileManager $fileManager;

    protected function setUp(): void
    {
        $this->fileManager = new InMemoryFileManager();

        $this->registry = new LockRegistry(new RequirementRegistry());
        $this->registry->registerRequirement(new Requirement('ext-a', '^1.0'));
        $this->registry->registerRelease(
            new Release(
                name: 'ext-b',
                version: '2.1.0',
                integrity: null,
                requirements: new Release\Requirements('*', '*'),
                repositoryName: 'main',
            )
        );
        $this->registry->registerRelease(
            new Release(
                name: 'ext-a',
                version: '1.2.0',
                integrity: 'sha256-abc',
                requirements: new Release\Requirements('>=9.0', '>=8.3', ['ext-b' => '^2.0']),
                repositoryName: 'main',
            )
        );
    }

    public function testWrite(): void
    {
        new LockWriter($this->fileManager)->write($this->registry);

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "requirements": {
                    "ext-a": "^1.0"
                },
                "packages": {
                    "ext-a": {
                        "version": "1.2.0",
                        "integrity": "sha256-abc",
                        "requirements": {
                            "espo": ">=9.0",
                            "php": ">=8.3",
                            "dependencies": {"ext-b": "^2.0"}
                        },
                        "repository": "main"
                    },
                    "ext-b": {
                        "version": "2.1.0",
                        "integrity": null,
                        "requirements": {
                            "espo": "*",
                            "php": "*",
                            "dependencies": {}
                        },
                        "repository": "main"
                    }
                }
            }
            JSON,
            $this->fileManager->files[self::PATH] ?? ''
        );

        // Packages are sorted by name.
        $this->assertSame(
            ['ext-a', 'ext-b'],
            array_keys(get_object_vars(json_decode($this->fileManager->files[self::PATH] ?? '')->packages))
        );
    }

    public function testEmpty(): void
    {
        new LockWriter($this->fileManager)->write(new LockRegistry(new RequirementRegistry()));

        // Written as objects, not as arrays.
        $this->assertJsonStringEqualsJsonString(
            '{"requirements": {}, "packages": {}}',
            $this->fileManager->files[self::PATH] ?? ''
        );
    }

    public function testReadBack(): void
    {
        new LockWriter($this->fileManager)->write($this->registry);

        $registry = new LockRegistry(new RequirementRegistry());

        new LockReader($this->fileManager)->read($registry);

        $this->assertEquals($this->registry->getAllReleases(), $registry->getAllReleases());
        $this->assertEquals($this->registry->getAllRequirements(), $registry->getAllRequirements());
    }
}
