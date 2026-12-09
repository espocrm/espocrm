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

namespace tests\unit\Espo\Tools\InstanceManager\Repository;

use Espo\Core\Utils\Config;
use Espo\Tools\InstanceManager\Repository\MandatoryRepositoryMetaProvider;
use Espo\Tools\InstanceManager\RepositoryMeta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

class MandatoryRepositoryMetaProviderTest extends TestCase
{
    /**
     * @return RepositoryMeta[]
     */
    private function getAll(mixed $value): array
    {
        $config = $this->createStub(Config::class);

        $config->method('get')
            ->willReturnCallback(fn (string $name) => $name === 'instanceMandatoryRepositoryList' ? $value : null);

        return new MandatoryRepositoryMetaProvider($config)->getAll();
    }

    public function testGetAll(): void
    {
        $result = $this->getAll([
            ['name' => 'repo-1', 'url' => 'https://repo-1.example.com/'],
            // As decoded from JSON.
            (object) ['name' => 'repo-2', 'type' => 'drop-in-directory', 'url' => 'custom/packages'],
        ]);

        $this->assertEquals(
            [
                new RepositoryMeta('repo-1', 'espo', 'https://repo-1.example.com/'),
                new RepositoryMeta('repo-2', 'drop-in-directory', 'custom/packages'),
            ],
            $result
        );
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidProvider(): array
    {
        return [
            'no name' => [['url' => 'https://repo.example.com/']],
            'no url' => [['name' => 'repo']],
            'non-string type' => [['name' => 'repo', 'type' => 1, 'url' => 'https://repo.example.com/']],
            'non-string url' => [['name' => 'repo', 'url' => ['https://repo.example.com/']]],
        ];
    }

    /**
     * @param array<string, mixed> $item
     */
    #[DataProvider('invalidProvider')]
    public function testInvalidDefinition(array $item): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->getAll([
            ['name' => 'repo-1', 'url' => 'https://repo-1.example.com/'],
            (object) $item,
        ]);
    }
}
