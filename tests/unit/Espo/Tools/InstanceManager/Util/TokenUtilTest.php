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

namespace tests\unit\Espo\Tools\InstanceManager\Util;

use Espo\Core\Utils\Config;
use Espo\Core\Utils\Config\ConfigWriter;
use Espo\Tools\InstanceManager\Util\TokenUtil;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;

class TokenUtilTest extends TestCase
{
    private ConfigWriter&MockObject $configWriter;

    protected function setUp(): void
    {
        $this->configWriter = $this->createMock(ConfigWriter::class);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createUtil(array $data): TokenUtil
    {
        $config = $this->createStub(Config::class);

        // Mimics the dot-path traversal of Config::get.
        $config->method('get')->willReturnCallback(function (string $name, $default = null) use ($data) {
            $branch = $data;

            foreach (explode('.', $name) as $key) {
                if (is_array($branch) && array_key_exists($key, $branch)) {
                    $branch = $branch[$key];

                    continue;
                }

                if (is_object($branch) && property_exists($branch, $key)) {
                    $branch = $branch->$key;

                    continue;
                }

                return $default;
            }

            return $branch;
        });

        return new TokenUtil($config, $this->configWriter);
    }

    private function expectWrite(mixed $value): void
    {
        $this->configWriter
            ->expects($this->once())
            ->method('set')
            ->with('instanceRepositories', $value);

        $this->configWriter
            ->expects($this->once())
            ->method('save');
    }

    private function expectNoWrite(): void
    {
        $this->configWriter->expects($this->never())->method('set');
        $this->configWriter->expects($this->never())->method('save');
    }

    // store

    public function testStoreWhenNotConfigured(): void
    {
        $this->expectWrite(['repo' => ['token' => 'secret']]);

        $this->createUtil([])->store('repo', 'secret');
    }

    public function testStoreKeepsOtherRepositories(): void
    {
        $this->expectWrite([
            'other' => ['token' => 'other-secret'],
            'repo' => ['token' => 'secret'],
        ]);

        $this->createUtil([
            'instanceRepositories' => ['other' => ['token' => 'other-secret']],
        ])->store('repo', 'secret');
    }

    public function testStoreKeepsOtherKeys(): void
    {
        $this->expectWrite(['repo' => ['url' => 'https://example.com', 'token' => 'new']]);

        $this->createUtil([
            'instanceRepositories' => ['repo' => ['url' => 'https://example.com', 'token' => 'old']],
        ])->store('repo', 'new');
    }

    public function testStoreSameTokenDoesNotWrite(): void
    {
        $this->expectNoWrite();

        $this->createUtil([
            'instanceRepositories' => ['repo' => ['token' => 'secret']],
        ])->store('repo', 'secret');
    }

    public function testStoreConvertsObjectEntry(): void
    {
        $entry = new stdClass();
        $entry->url = 'https://example.com';

        $this->expectWrite(['repo' => ['url' => 'https://example.com', 'token' => 'secret']]);

        $this->createUtil([
            'instanceRepositories' => ['repo' => $entry],
        ])->store('repo', 'secret');
    }

    public function testStoreResetsInvalidEntry(): void
    {
        $this->expectWrite(['repo' => ['token' => 'secret']]);

        $this->createUtil([
            'instanceRepositories' => ['repo' => 'invalid'],
        ])->store('repo', 'secret');
    }

    public function testStoreResetsInvalidValue(): void
    {
        $this->expectWrite(['repo' => ['token' => 'secret']]);

        $this->createUtil([
            'instanceRepositories' => 'invalid',
        ])->store('repo', 'secret');
    }

    // remove

    public function testRemoveWhenNotConfigured(): void
    {
        $this->expectNoWrite();

        $this->createUtil([])->remove('repo');
    }

    public function testRemoveWhenNoToken(): void
    {
        $this->expectNoWrite();

        $this->createUtil([
            'instanceRepositories' => ['repo' => ['url' => 'https://example.com']],
        ])->remove('repo');
    }

    public function testRemoveWhenRepositoryMissing(): void
    {
        $this->expectNoWrite();

        $this->createUtil([
            'instanceRepositories' => ['other' => ['token' => 'secret']],
        ])->remove('repo');
    }

    public function testRemoveDropsEmptyEntry(): void
    {
        $this->expectWrite(['other' => ['token' => 'other-secret']]);

        $this->createUtil([
            'instanceRepositories' => [
                'other' => ['token' => 'other-secret'],
                'repo' => ['token' => 'secret'],
            ],
        ])->remove('repo');
    }

    public function testRemoveOnlyLastEntryLeavesEmptyArray(): void
    {
        $this->expectWrite([]);

        $this->createUtil([
            'instanceRepositories' => ['repo' => ['token' => 'secret']],
        ])->remove('repo');
    }

    public function testRemoveKeepsOtherKeys(): void
    {
        $this->expectWrite(['repo' => ['url' => 'https://example.com']]);

        $this->createUtil([
            'instanceRepositories' => ['repo' => ['url' => 'https://example.com', 'token' => 'secret']],
        ])->remove('repo');
    }

    public function testRemoveObjectEntryDoesNotWrite(): void
    {
        $entry = new stdClass();
        $entry->token = 'secret';

        $this->expectNoWrite();

        $this->createUtil([
            'instanceRepositories' => ['repo' => $entry],
        ])->remove('repo');
    }
}
