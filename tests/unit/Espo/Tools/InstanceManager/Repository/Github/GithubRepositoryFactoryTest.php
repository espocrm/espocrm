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

namespace tests\unit\Espo\Tools\InstanceManager\Repository\Github;

use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Config;
use Espo\Tools\InstanceManager\Repository\Github\GithubRepository;
use Espo\Tools\InstanceManager\Repository\Github\GithubRepositoryFactory;
use Espo\Tools\InstanceManager\RepositoryMeta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class GithubRepositoryFactoryTest extends TestCase
{
    private function createFactory(): GithubRepositoryFactory
    {
        $injectableFactory = $this->createStub(InjectableFactory::class);
        $injectableFactory->method('createWithBinding')->willReturn($this->createStub(GithubRepository::class));

        return new GithubRepositoryFactory($injectableFactory, $this->createStub(Config::class));
    }

    public function testCreate(): void
    {
        $meta = new RepositoryMeta('my-ext', 'github', 'https://github.com/owner/my-ext', ['my-ext'], []);

        $this->assertInstanceOf(GithubRepository::class, $this->createFactory()->create($meta));
    }

    /**
     * @return array<string, array{string, ?string[]}>
     */
    public static function invalidProvider(): array
    {
        return [
            'not GitHub URL' => ['https://example.com/owner/my-ext', ['my-ext']],
            'no owns' => ['https://github.com/owner/my-ext', null],
            'multiple owns' => ['https://github.com/owner/my-ext', ['my-ext', 'other']],
        ];
    }

    /**
     * @param ?string[] $owns
     */
    #[DataProvider('invalidProvider')]
    public function testInvalid(string $url, ?array $owns): void
    {
        $this->expectException(RuntimeException::class);

        $this->createFactory()->create(new RepositoryMeta('my-ext', 'github', $url, $owns, []));
    }
}
