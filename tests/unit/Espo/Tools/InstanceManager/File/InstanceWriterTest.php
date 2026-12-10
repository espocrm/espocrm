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

use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\RepositoryMeta;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\TestCase;

class InstanceWriterTest extends TestCase
{
    private const string PATH = 'data/instance.json';

    private RepositoryRegistry $repositoryRegistry;
    private RequirementRegistry $requirementRegistry;
    private InMemoryFileManager $fileManager;

    protected function setUp(): void
    {
        $this->fileManager = new InMemoryFileManager();

        $this->repositoryRegistry = new RepositoryRegistry();
        $this->repositoryRegistry->register(
            new RepositoryMeta('main', 'espo', 'https://main.example.com/', null, [])
        );
        $this->repositoryRegistry->register(
            new RepositoryMeta('private', 'espo', 'https://private.example.com/', ['ext-b'], ['key' => 'value'])
        );

        $this->requirementRegistry = new RequirementRegistry();
        $this->requirementRegistry->register(new Requirement('ext-b', '^2.0'));
        $this->requirementRegistry->register(new Requirement('ext-a', '^1.0'));
    }

    private function write(): void
    {
        new InstanceWriter($this->fileManager)->write($this->requirementRegistry, $this->repositoryRegistry);
    }

    public function testWrite(): void
    {
        $this->write();

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "repositories": [
                    {"name": "main", "url": "https://main.example.com/", "type": "espo"},
                    {
                        "name": "private",
                        "url": "https://private.example.com/",
                        "type": "espo",
                        "owns": ["ext-b"],
                        "params": {"key": "value"}
                    }
                ],
                "requirements": {
                    "ext-a": "^1.0",
                    "ext-b": "^2.0"
                }
            }
            JSON,
            $this->fileManager->files[self::PATH] ?? ''
        );
    }

    public function testEmpty(): void
    {
        new InstanceWriter($this->fileManager)->write(new RequirementRegistry(), new RepositoryRegistry());

        // Empty requirements are written as an object, not as an array.
        $this->assertJsonStringEqualsJsonString(
            '{"repositories": [], "requirements": {}}',
            $this->fileManager->files[self::PATH] ?? ''
        );
    }

    public function testMandatoryNotWritten(): void
    {
        $repositoryRegistry = new RepositoryRegistry();

        $repositoryRegistry->register(
            new RepositoryMeta('mandatory', 'espo', 'https://mandatory.example.com/'),
            mandatory: true
        );
        $repositoryRegistry->register(new RepositoryMeta('main', 'espo', 'https://main.example.com/'));

        new InstanceWriter($this->fileManager)->write(new RequirementRegistry(), $repositoryRegistry);

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "repositories": [
                    {"name": "main", "url": "https://main.example.com/", "type": "espo"}
                ],
                "requirements": {}
            }
            JSON,
            $this->fileManager->files[self::PATH] ?? ''
        );
    }

    public function testReadBack(): void
    {
        $this->write();

        $repositoryRegistry = new RepositoryRegistry();
        $requirementRegistry = new RequirementRegistry();

        new InstanceReader($this->fileManager)->read($repositoryRegistry, $requirementRegistry);

        $this->assertEquals($this->repositoryRegistry->getAll(), $repositoryRegistry->getAll());
        $this->assertEquals($this->requirementRegistry->getAll(), $requirementRegistry->getAll());
    }
}
