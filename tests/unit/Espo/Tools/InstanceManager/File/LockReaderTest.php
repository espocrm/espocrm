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
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class LockReaderTest extends TestCase
{
    private const string PATH = 'data/instance-lock.json';

    private LockRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new LockRegistry(new RequirementRegistry());
    }

    private function createReader(?string $contents): LockReader
    {
        $files = $contents !== null ? [self::PATH => $contents] : [];

        return new LockReader(new InMemoryFileManager($files));
    }

    public function testRead(): void
    {
        $reader = $this->createReader(<<<'JSON'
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
                    "requirements": {"espo": "*"},
                    "repository": "main"
                }
            }
        }
        JSON);

        $this->assertTrue($reader->fileExists());

        $reader->read($this->registry);

        $this->assertEquals(
            [
                new Release(
                    name: 'ext-a',
                    version: '1.2.0',
                    integrity: 'sha256-abc',
                    requirements: new Release\Requirements('>=9.0', '>=8.3', ['ext-b' => '^2.0']),
                    repositoryName: 'main',
                ),
                new Release(
                    name: 'ext-b',
                    version: '2.1.0',
                    integrity: null,
                    // PHP defaults to any.
                    requirements: new Release\Requirements('*', '*', []),
                    repositoryName: 'main',
                ),
            ],
            $this->registry->getAllReleases()
        );

        $this->assertSame('^1.0', $this->registry->getRequirement('ext-a')?->constraint);
    }

    public function testNoFile(): void
    {
        $reader = $this->createReader(null);

        $this->assertFalse($reader->fileExists());

        $reader->read($this->registry);

        $this->assertSame([], $this->registry->getAllReleases());
        $this->assertSame([], $this->registry->getAllRequirements());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidProvider(): array
    {
        $package = fn (string $json) => '{"packages": {"ext-a": ' . $json . '}}';

        return [
            'invalid JSON' => ['{'],
            'bad packages' => ['{"packages": []}'],
            'bad requirements' => ['{"requirements": []}'],
            'non-string constraint' => ['{"requirements": {"ext-a": 1}}'],
            'invalid version' => [$package('{"version": "x", "requirements": {"espo": "*"}, "repository": "main"}')],
            'no repository' => [$package('{"version": "1.0.0", "requirements": {"espo": "*"}}')],
            'no espo requirement' => [$package('{"version": "1.0.0", "requirements": {}, "repository": "main"}')],
            'bad integrity' => [
                $package('{"version": "1.0.0", "integrity": 1, "requirements": {"espo": "*"}, "repository": "main"}'),
            ],
        ];
    }

    #[DataProvider('invalidProvider')]
    public function testInvalid(string $contents): void
    {
        $this->expectException(RuntimeException::class);

        $this->createReader($contents)->read($this->registry);
    }
}
