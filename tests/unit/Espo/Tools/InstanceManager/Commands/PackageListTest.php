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

namespace tests\unit\Espo\Tools\InstanceManager\Commands;

use Closure;
use Espo\Core\Console\Command\Params;
use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\Commands\PackageList;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class PackageListTest extends TestCase
{
    /**
     * @return array<string, array{array{string, string}[], string[]}>
     */
    public static function provider(): array
    {
        return [
            'long' => [
                [
                    ['test-hello', '10.0.0'],
                    ['test-long-long-long-long-long-long-long-long-long-long', '5.0.0'],
                ],
                [
                    'test-hello                                                10.0.0',
                    'test-long-long-long-long-long-long-long-long-long-long    5.0.0',
                ]
            ],
            'short' => [
                [
                    ['test-hello', '10.0.0'],
                    ['test-short', '5.0.0'],
                ],
                [
                    'test-hello                        10.0.0',
                    'test-short                        5.0.0',
                ]
            ],
        ];
    }

    /**
     * @param array{array{string, string}[] $releases
     * @param string[] $expected
     */
    #[DataProvider('provider')]
    public function testList(array $releases, array $expected): void
    {
        $command = $this->createCommand(function ($lockRegistry) use ($releases) {
            foreach ($releases as $it) {
                $lockRegistry->registerRelease(
                    new Release(
                        name: $it[0],
                        version: $it[1],
                        integrity: null,
                        requirements: new Release\Requirements(
                            espo: '*',
                            php: '*',
                            dependencies: [],
                        ),
                    ),
                );
            }
        });

        $params = Params::fromArgs([]);
        $io = $this->createMock(IO::class);

        $io->expects(self::exactly(2))
            ->method('writeLine')
            ->willReturnCallback(function ($it) use (&$expected) {
                self::assertSame(array_shift($expected), $it);
            });

        $command->run($params, $io);
    }

    /**
     * @param Closure(LockRegistry): void $init
     */
    private function createCommand(Closure $init): PackageList
    {
        $lockRegistry = new LockRegistry(
            requirementRegistry: $this->createStub(RequirementRegistry::class),
        );

        $init($lockRegistry);

        $instanceManager = $this->createMock(InstanceManager::class);

        $reflection = new ReflectionProperty(InstanceManager::class, 'lockRegistry');
        $reflection->setValue($instanceManager, $lockRegistry);

        return new PackageList(
            manager: $instanceManager,
        );
    }
}
