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
use Espo\Tools\InstanceManager\RepositoryMeta;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class InstanceReaderTest extends TestCase
{
    private const string PATH = 'data/instance.json';

    private RepositoryRegistry $repositoryRegistry;
    private RequirementRegistry $requirementRegistry;

    protected function setUp(): void
    {
        $this->repositoryRegistry = new RepositoryRegistry();
        $this->requirementRegistry = new RequirementRegistry();
    }

    private function read(?string $contents): void
    {
        $files = $contents !== null ? [self::PATH => $contents] : [];

        new InstanceReader(new InMemoryFileManager($files))
            ->read($this->repositoryRegistry, $this->requirementRegistry);
    }

    public function testRead(): void
    {
        $this->read(<<<'JSON'
        {
            "repositories": [
                {"name": "main", "type": "espo", "url": "https://main.example.com/"},
                {
                    "name": "private",
                    "type": "espo",
                    "url": "https://private.example.com/",
                    "owns": ["ext-b"],
                    "params": {"key": "value"}
                }
            ],
            "requirements": {
                "ext-a": "^1.0",
                "ext-b": ">=2.0 <3.0"
            }
        }
        JSON);

        $this->assertEquals(
            [
                new RepositoryMeta('main', 'espo', 'https://main.example.com/', null, []),
                new RepositoryMeta('private', 'espo', 'https://private.example.com/', ['ext-b'], ['key' => 'value']),
            ],
            $this->repositoryRegistry->getAll()
        );

        $this->assertSame(
            ['ext-a' => '^1.0', 'ext-b' => '>=2.0 <3.0'],
            array_column($this->requirementRegistry->getAll(), 'constraint', 'name')
        );
    }

    public function testNoFile(): void
    {
        $this->read(null);

        $this->assertSame([], $this->repositoryRegistry->getAll());
        $this->assertSame([], $this->requirementRegistry->getAll());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidProvider(): array
    {
        return [
            'invalid JSON' => ['{'],
            'not an object' => ['[]'],
            'bad repositories' => ['{"repositories": {}}'],
            'no repository URL' => ['{"repositories": [{"name": "main", "type": "espo"}]}'],
            'bad owns' => [
                '{"repositories": [{"name": "main", "type": "espo", "url": "https://x/", "owns": "ext-a"}]}',
            ],
            'bad requirements' => ['{"requirements": []}'],
            'non-string constraint' => ['{"requirements": {"ext-a": 1}}'],
            'invalid constraint' => ['{"requirements": {"ext-a": "not a constraint"}}'],
        ];
    }

    #[DataProvider('invalidProvider')]
    public function testInvalid(string $contents): void
    {
        $this->expectException(RuntimeException::class);

        $this->read($contents);
    }
}
