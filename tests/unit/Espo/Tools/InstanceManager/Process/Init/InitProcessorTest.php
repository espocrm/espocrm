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

namespace tests\unit\Espo\Tools\InstanceManager\Process\Init;

use Espo\Core\Console\IO;
use Espo\Core\InjectableFactory;
use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Process\Init\InitProcessor;
use Espo\Tools\InstanceManager\Repository\MandatoryRepositoryMetaProvider;
use Espo\Tools\InstanceManager\Repository\RepositoryTypeRegistry;
use Espo\Tools\InstanceManager\RepositoryManager;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class InitProcessorTest extends TestCase
{
    private RequirementRegistry $requirementRegistry;
    private InstanceWriter&MockObject $instanceWriter;
    private LockWriter&MockObject $lockWriter;

    private string $output = '';
    private int $exitStatus = 0;

    protected function setUp(): void
    {
        $this->requirementRegistry = new RequirementRegistry();
        $this->instanceWriter = $this->createMock(InstanceWriter::class);
        $this->lockWriter = $this->createMock(LockWriter::class);
    }

    private function process(bool $instanceExists, bool $lockExists): void
    {
        $instanceReader = $this->createStub(InstanceReader::class);
        $instanceReader->method('fileExists')->willReturn($instanceExists);

        $lockReader = $this->createStub(LockReader::class);
        $lockReader->method('fileExists')->willReturn($lockExists);

        $manager = new InstanceManager(
            requirementRegistry: $this->requirementRegistry,
            lockRegistry: new LockRegistry(new RequirementRegistry()),
            repositoryRegistry: new RepositoryRegistry(),
            repositoryManager: new RepositoryManager($this->createStub(InjectableFactory::class)),
            instanceReader: $instanceReader,
            instanceWriter: $this->instanceWriter,
            lockReader: $lockReader,
            lockWriter: $this->lockWriter,
            repositoryTypeRegistry: new RepositoryTypeRegistry(),
            mandatoryRepositoryMetaProvider: $this->createStub(MandatoryRepositoryMetaProvider::class),
        );

        $io = $this->createStub(IO::class);

        $io->method('writeLine')->willReturnCallback(function (string $string): void {
            $this->output .= $string . "\n";
        });

        $io->method('setExitStatus')->willReturnCallback(function (int $status): void {
            $this->exitStatus = $status;
        });

        new InitProcessor($manager)->process($io);
    }

    public function testCreatesBoth(): void
    {
        $this->instanceWriter->expects($this->once())->method('write');
        $this->lockWriter->expects($this->once())->method('write');

        $this->process(instanceExists: false, lockExists: false);

        $this->assertStringContainsString("'data/instance.json' created.", $this->output);
        $this->assertStringContainsString("'data/instance-lock.json' created.", $this->output);
        $this->assertSame(0, $this->exitStatus);
    }

    public function testAlreadyInitialized(): void
    {
        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->process(instanceExists: true, lockExists: true);

        $this->assertStringContainsString("'data/instance.json' already exists.", $this->output);
        $this->assertStringContainsString("'data/instance-lock.json' already exists.", $this->output);
        $this->assertSame(0, $this->exitStatus);
    }

    public function testCreatesLockForInstanceWithoutRequirements(): void
    {
        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->once())->method('write');

        $this->process(instanceExists: true, lockExists: false);

        $this->assertStringContainsString("'data/instance-lock.json' created.", $this->output);
        $this->assertSame(0, $this->exitStatus);
    }

    public function testNoLockForInstanceWithRequirements(): void
    {
        // An empty lock file would not match the requirements.
        $this->requirementRegistry->register(new Requirement('ext-a', '^1.0'));

        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->process(instanceExists: true, lockExists: false);

        $this->assertStringContainsString('Run `bin/instance install`', $this->output);
        $this->assertSame(1, $this->exitStatus);
    }

    public function testLockWithoutInstanceFails(): void
    {
        $this->instanceWriter->expects($this->never())->method('write');
        $this->lockWriter->expects($this->never())->method('write');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("'data/instance-lock.json' exists but 'data/instance.json' does not exist.");

        $this->process(instanceExists: false, lockExists: true);
    }
}
