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

use Espo\Core\InjectableFactory;
use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\InstanceManager;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository\Espo\EspoRepositoryFactory;
use Espo\Tools\InstanceManager\Repository\RepositoryFactory;
use Espo\Tools\InstanceManager\Repository\RepositoryTypeRegistry;
use Espo\Tools\InstanceManager\RepositoryManager;
use Espo\Tools\InstanceManager\RepositoryMeta;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use Espo\Tools\InstanceManager\RequirementRegistry;
use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class InstanceManagerTest extends TestCase
{
    /** @var array<string, FakeRepository> */
    private array $repositories = [];

    private RepositoryRegistry $repositoryRegistry;

    protected function setUp(): void
    {
        $this->repositoryRegistry = new RepositoryRegistry();
    }

    /**
     * @param array<string, string[]> $packages A package name => versions.
     * @param ?string[] $owns
     */
    private function addRepository(string $name, array $packages, ?array $owns = null): FakeRepository
    {
        $this->repositoryRegistry->register(
            new RepositoryMeta(
                name: $name,
                type: EspoRepositoryFactory::TYPE,
                url: "https://$name.example.com/",
                owns: $owns,
                params: [],
            )
        );

        return $this->repositories[$name] = new FakeRepository($packages);
    }

    private function createManager(): InstanceManager
    {
        $repositoryFactory = $this->createStub(RepositoryFactory::class);

        $repositoryFactory->method('create')->willReturnCallback(
            fn (RepositoryMeta $meta) => $this->repositories[$meta->name] ?? throw new LogicException()
        );

        $injectableFactory = $this->createStub(InjectableFactory::class);
        $injectableFactory->method('create')->willReturn($repositoryFactory);

        return new InstanceManager(
            requirementRegistry: new RequirementRegistry(),
            lockRegistry: new LockRegistry(new RequirementRegistry()),
            repositoryRegistry: $this->repositoryRegistry,
            repositoryManager: new RepositoryManager($injectableFactory),
            instanceReader: $this->createStub(InstanceReader::class),
            instanceWriter: $this->createStub(InstanceWriter::class),
            lockReader: $this->createStub(LockReader::class),
            lockWriter: $this->createStub(LockWriter::class),
            repositoryTypeRegistry: new RepositoryTypeRegistry(),
        );
    }

    /**
     * @param Release[] $releases
     * @return string[]
     */
    private static function versions(array $releases): array
    {
        return array_map(fn ($it) => $it->version, $releases);
    }

    public function testFirstOpenRepositoryContainingPackage(): void
    {
        $this->addRepository('open-1', ['other-ext' => ['1.0.0']]);
        $this->addRepository('open-2', ['my-ext' => ['1.10.0', '1.2.0', '2.0.0']]);
        $this->addRepository('open-3', ['my-ext' => ['3.0.0']]);

        $releases = iterator_to_array($this->createManager()->getAvailableReleases('my-ext'), false);

        // Newest first.
        $this->assertSame(['2.0.0', '1.10.0', '1.2.0'], self::versions($releases));

        foreach ($releases as $release) {
            $this->assertSame('open-2', $release->repositoryName);
        }

        $this->assertSame(0, $this->repositories['open-3']->fetchCount);
    }

    public function testBoundRepositoryHasPriority(): void
    {
        $this->addRepository('open', ['my-ext' => ['2.0.0']]);
        $this->addRepository('bound', ['my-ext' => ['1.0.0']], owns: ['my-ext']);

        $releases = iterator_to_array($this->createManager()->getAvailableReleases('my-ext'), false);

        $this->assertSame(['1.0.0'], self::versions($releases));
        $this->assertSame('bound', $releases[0]->repositoryName);
        $this->assertSame(0, $this->repositories['open']->fetchCount);
    }

    public function testBoundRepositoryWithoutPackageDoesNotFallBack(): void
    {
        $this->addRepository('open', ['my-ext' => ['2.0.0']]);
        $this->addRepository('bound', [], owns: ['my-ext']);

        $manager = $this->createManager();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Bound repository 'bound' does not contain 'my-ext'.");

        $manager->getAvailableReleases('my-ext');
    }

    public function testNotFound(): void
    {
        $this->addRepository('open', ['other-ext' => ['1.0.0']]);
        // Owns another extension, so it's not used for my-ext.
        $this->addRepository('bound', ['my-ext' => ['1.0.0']], owns: ['other-bound-ext']);

        $manager = $this->createManager();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("No repository containing 'my-ext' found.");

        $manager->getAvailableReleases('my-ext');
    }

    public function testCached(): void
    {
        $repository = $this->addRepository('open', ['my-ext' => ['1.0.0']]);

        $manager = $this->createManager();

        $manager->getAvailableReleases('my-ext');
        $manager->getAvailableReleases('my-ext');

        $this->assertSame(1, $repository->fetchCount);
    }
}
