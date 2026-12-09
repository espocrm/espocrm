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
use Espo\Tools\InstanceManager\Commands\RepositoryUpdate;
use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Repository\DropInDirectory\DropInDirectoryRepositoryFactory;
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

class RepositoryUpdateTest extends TestCase
{
    private const string URL = 'https://main.example.com/';

    private RepositoryRegistry $registry;
    private InstanceWriter&MockObject $instanceWriter;

    protected function setUp(): void
    {
        $this->instanceWriter = $this->createMock(InstanceWriter::class);

        $this->registry = new RepositoryRegistry();
        $this->registry->register(new RepositoryMeta('first', 'espo', 'https://first.example.com/', null, []));
        $this->registry->register(new RepositoryMeta('main', 'espo', self::URL, ['ext-a', 'ext-b'], ['key' => 'v']));
        $this->registry->register(new RepositoryMeta('last', 'espo', 'https://last.example.com/', null, []));
    }

    /**
     * @param string[] $args Arguments after the command name, e.g. `['main', '--url=https://...']`.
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

        $command = new RepositoryUpdate($manager, new RepositoryTypeRegistry());

        $command->run(Params::fromArgs(['repository:update', ...$args]), $this->createStub(IO::class));
    }

    /**
     * @return string[]
     */
    private function getNames(): array
    {
        return array_map(fn ($it) => $it->name, $this->registry->getAll());
    }

    public function testUpdateUrl(): void
    {
        $this->instanceWriter->expects($this->once())->method('write');

        $this->runCommand(['main', '--url=https://new.example.com/']);

        // Other values are kept.
        $this->assertEquals(
            new RepositoryMeta('main', 'espo', 'https://new.example.com/', ['ext-a', 'ext-b'], ['key' => 'v']),
            $this->registry->get('main')
        );

        // The position is kept.
        $this->assertSame(['first', 'main', 'last'], $this->getNames());
    }

    public function testUpdateTypeAndOwns(): void
    {
        $this->runCommand(['last', '--type=' . DropInDirectoryRepositoryFactory::TYPE, '--owns=ext-c, ,ext-d']);

        $meta = $this->registry->get('last');

        $this->assertSame(DropInDirectoryRepositoryFactory::TYPE, $meta?->type);
        $this->assertSame(['ext-c', 'ext-d'], $meta->owns);

        // Owning repositories are not open.
        $this->assertSame('last', $this->registry->getBound('ext-c')?->name);
        $this->assertSame(['first'], array_map(fn ($it) => $it->name, $this->registry->getOpen()));
        $this->assertSame(['first', 'main', 'last'], $this->getNames());
    }

    public function testClearOwns(): void
    {
        $this->runCommand(['main', '--owns=']);

        $this->assertNull($this->registry->get('main')?->owns);
        $this->assertNull($this->registry->getBound('ext-a'));
        $this->assertSame(['first', 'main', 'last'], array_map(fn ($it) => $it->name, $this->registry->getOpen()));
    }

    /**
     * @return array<string, array{string[]}>
     */
    public static function sameProvider(): array
    {
        return [
            'same URL' => [['main', '--url=' . self::URL]],
            'same owns, other order' => [['main', '--owns=ext-b,ext-a']],
            'same type' => [['main', '--type=espo']],
        ];
    }

    /**
     * @param string[] $args
     */
    #[DataProvider('sameProvider')]
    public function testSameIsNoOp(array $args): void
    {
        $this->instanceWriter->expects($this->never())->method('write');

        $this->runCommand($args);
    }

    /**
     * @return array<string, array{string[], string}>
     */
    public static function invalidProvider(): array
    {
        return [
            'no name' => [[], 'No name argument.'],
            'unknown repository' => [['unknown', '--url=https://x/'], "Repository 'unknown' does not exist."],
            'no options' => [['main'], 'Nothing to update.'],
            'empty URL' => [['main', '--url='], 'Empty URL.'],
            'unsupported type' => [['main', '--type=unknown'], "Type 'unknown' is not supported."],
        ];
    }

    /**
     * @param string[] $args
     */
    #[DataProvider('invalidProvider')]
    public function testInvalid(array $args, string $message): void
    {
        $this->instanceWriter->expects($this->never())->method('write');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        try {
            $this->runCommand($args);
        } finally {
            // Nothing is changed.
            $this->assertSame(self::URL, $this->registry->get('main')?->url);
        }
    }
}
