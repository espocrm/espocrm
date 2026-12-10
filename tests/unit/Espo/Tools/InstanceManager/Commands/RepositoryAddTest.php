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

use Espo\Core\Console\Command\Params;
use Espo\Core\Console\IO;
use Espo\Core\InjectableFactory;
use Espo\Tools\InstanceManager\Commands\RepositoryAdd;
use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Repository\MandatoryRepositoryMetaProvider;
use Espo\Tools\InstanceManager\Repository\RepositoryTypeRegistry;
use Espo\Tools\InstanceManager\RepositoryManager;
use Espo\Tools\InstanceManager\RepositoryMeta;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class RepositoryAddTest extends TestCase
{
    private const string URL = 'https://repo.example.com/';

    private RepositoryRegistry $registry;
    private InstanceWriter&MockObject $instanceWriter;

    protected function setUp(): void
    {
        $this->registry = new RepositoryRegistry();
        $this->instanceWriter = $this->createMock(InstanceWriter::class);
    }

    /**
     * @param string[] $args Arguments after the command name, e.g. `['main', 'https://...', '--owns=a,b']`.
     */
    private function runCommand(array $args): void
    {
        $manager = new InstanceManager(
            requirementRegistry: new RequirementRegistry(),
            lockRegistry: new LockRegistry(new RequirementRegistry()),
            repositoryRegistry: $this->registry,
            repositoryManager: new RepositoryManager($this->createStub(InjectableFactory::class)),
            instanceReader: $this->createStub(InstanceReader::class),
            instanceWriter: $this->instanceWriter,
            lockReader: $this->createStub(LockReader::class),
            lockWriter: $this->createStub(LockWriter::class),
            repositoryTypeRegistry: new RepositoryTypeRegistry(),
            mandatoryRepositoryMetaProvider: $this->createStub(MandatoryRepositoryMetaProvider::class),
        );

        $command = new RepositoryAdd($manager, new RepositoryTypeRegistry());

        $command->run(Params::fromArgs(['repository:add', ...$args]), $this->createStub(IO::class));
    }

    /**
     * @param ?string[] $owns
     */
    private function addExisting(?array $owns = null): void
    {
        $this->registry->register(new RepositoryMeta('main', 'espo', self::URL, $owns, []));
    }

    public function testAdd(): void
    {
        $this->instanceWriter->expects($this->once())->method('write');

        $this->runCommand(['main', self::URL, '--owns=ext-a, ext-b']);

        $this->assertEquals(
            new RepositoryMeta('main', 'espo', self::URL, ['ext-a', 'ext-b'], []),
            $this->registry->get('main')
        );
    }

    /**
     * @return array<string, array{?string[], string[]}>
     */
    public static function sameProvider(): array
    {
        return [
            'no owns' => [null, []],
            'same owns' => [['ext-a', 'ext-b'], ['--owns=ext-a,ext-b']],
            'same owns, other order' => [['ext-a', 'ext-b'], ['--owns=ext-b,ext-a']],
        ];
    }

    /**
     * @param ?string[] $existingOwns
     * @param string[] $options
     */
    #[DataProvider('sameProvider')]
    public function testSameIsNoOp(?array $existingOwns, array $options): void
    {
        $this->addExisting($existingOwns);

        $this->instanceWriter->expects($this->never())->method('write');

        $this->runCommand(['main', self::URL, ...$options]);

        $this->assertCount(1, $this->registry->getAll());
    }

    /**
     * @return array<string, array{?string[], string[]}>
     */
    public static function changedProvider(): array
    {
        return [
            'owns added' => [null, [self::URL, '--owns=ext-a']],
            'owns removed' => [['ext-a'], [self::URL]],
            'owns extended' => [['ext-a'], [self::URL, '--owns=ext-a,ext-b']],
            'other URL' => [null, ['https://other.example.com/']],
        ];
    }

    /**
     * There's no update path, a changed repository is to be removed and added again.
     *
     * @param ?string[] $existingOwns
     * @param string[] $args A URL and options.
     */
    #[DataProvider('changedProvider')]
    public function testChangedExistingFails(?array $existingOwns, array $args): void
    {
        $this->addExisting($existingOwns);

        $this->instanceWriter->expects($this->never())->method('write');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Repository with name 'main' already exists.");

        $this->runCommand(['main', ...$args]);
    }

    public function testUnsupportedType(): void
    {
        $this->instanceWriter->expects($this->never())->method('write');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Type 'unknown' is not supported.");

        $this->runCommand(['main', self::URL, '--type=unknown']);
    }

    public function testInvalidName(): void
    {
        $this->instanceWriter->expects($this->never())->method('write');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Repository name is not allowed.");

        try {
            $this->runCommand(['my.repo', self::URL]);
        } finally {
            $this->assertSame([], $this->registry->getAll());
        }
    }
}
