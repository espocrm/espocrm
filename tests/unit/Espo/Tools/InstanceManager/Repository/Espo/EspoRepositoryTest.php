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

namespace tests\unit\Espo\Tools\InstanceManager\Repository\Espo;

use Espo\Core\HttpClient\Client;
use Espo\Core\HttpClient\ClientFactory;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository\Espo\EspoRepository;
use Espo\Tools\InstanceManager\Repository\Espo\Fetcher;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

class EspoRepositoryTest extends TestCase
{
    private const string URL = 'https://repo.example.com/espo/';

    /** @var RequestInterface[] */
    private array $requests = [];

    /** @var string[] */
    private array $tempFiles = [];

    private ?string $tempDir = null;

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        if ($this->tempDir !== null) {
            self::removeDir($this->tempDir);
        }
    }

    private static function removeDir(string $dir): void
    {
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;

            is_dir($path) ? self::removeDir($path) : unlink($path);
        }

        rmdir($dir);
    }

    /**
     * Creates files in a temporary directory.
     *
     * @param array<string, string> $files A relative path => content.
     * @return string The directory path.
     */
    private function createTempDir(array $files): string
    {
        $dir = sys_get_temp_dir() . '/espo-repository-test-' . bin2hex(random_bytes(6));

        mkdir($dir);

        $this->tempDir = $dir;

        foreach ($files as $path => $content) {
            $filePath = $dir . '/' . $path;

            if (!is_dir(dirname($filePath))) {
                mkdir(dirname($filePath), recursive: true);
            }

            file_put_contents($filePath, $content);
        }

        return $dir;
    }

    private static function pathToFileUrl(string $path): string
    {
        return 'file://' . implode('/', array_map(rawurlencode(...), explode('/', $path)));
    }

    /**
     * @param array<string, Response> $responses URL => response. Not listed URLs return 404.
     */
    private function createRepository(
        array $responses,
        ?string $token = null,
        string $url = self::URL,
    ): EspoRepository {

        $client = $this->createStub(Client::class);

        $client->method('send')->willReturnCallback(function (RequestInterface $request) use ($responses) {
            $this->requests[] = $request;

            return $responses[(string) $request->getUri()] ?? new Response(404);
        });

        $clientFactory = $this->createStub(ClientFactory::class);
        $clientFactory->method('create')->willReturn($client);

        $fileManager = new FileManager();

        return new EspoRepository(
            fileManager: $fileManager,
            fetcher: new Fetcher($clientFactory, $fileManager),
            url: $url,
            token: $token,
        );
    }

    /**
     * @noinspection PhpSameParameterValueInspection
     */
    private static function json(mixed $data, int $status = 200): Response
    {
        return new Response($status, [], json_encode($data, JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<int, array<string, mixed>> $protocols
     */
    private static function discovery(array $protocols = [['version' => 1]]): Response
    {
        return self::json(['protocols' => $protocols]);
    }

    private static function createRelease(): Release
    {
        return new Release(
            name: 'my-ext',
            version: '1.2.0',
            integrity: null,
            requirements: new Release\Requirements(espo: '*', php: '*'),
        );
    }

    public function testFetchReleases(): void
    {
        $repository = $this->createRepository([
            self::URL => self::discovery(),
            self::URL . 'packages/my-ext/meta.json' => self::json([
                'releases' => [
                    [
                        'version' => '1.2.0',
                        'integrity' => 'sha256-abc',
                        'requirements' => [
                            'espo' => '>=9.0',
                            'php' => '>=8.3',
                            'dependencies' => ['other-ext' => '^2.0'],
                        ],
                    ],
                    [
                        'version' => '1.1.0',
                        'requirements' => ['espo' => '>=8.0'],
                    ],
                ],
            ]),
        ]);

        $releases = $repository->fetchReleases('my-ext');

        $this->assertNotNull($releases);

        $releases = iterator_to_array($releases, false);
        $this->assertCount(2, $releases);

        $this->assertEquals(
            new Release(
                name: 'my-ext',
                version: '1.2.0',
                integrity: 'sha256-abc',
                requirements: new Release\Requirements(
                    espo: '>=9.0',
                    php: '>=8.3',
                    dependencies: ['other-ext' => '^2.0'],
                ),
            ),
            $releases[0]
        );

        // Defaults for omitted fields.
        $this->assertNull($releases[1]->integrity);
        $this->assertSame('*', $releases[1]->requirements->php);
        $this->assertSame([], $releases[1]->requirements->dependencies);

        // The discovery document is fetched only once.
        $repository->fetchReleases('my-ext');

        $this->assertCount(3, $this->requests);
    }

    public function testFetchReleasesNotFound(): void
    {
        $repository = $this->createRepository([
            self::URL => self::discovery(),
        ]);

        $this->assertNull($repository->fetchReleases('my-ext'));
    }

    public function testDiscoveryCustomTemplatesAndUnsupportedProtocolSkipped(): void
    {
        $repository = $this->createRepository([
            self::URL => self::discovery([
                [
                    'version' => 99,
                    'resources' => ['package' => ['urlTemplate' => 'v99/{name}.json']],
                ],
                [
                    'version' => 1,
                    'resources' => ['package' => ['urlTemplate' => '/api/{name}/releases']],
                ],
            ]),
            'https://repo.example.com/api/my-ext/releases' => self::json(['releases' => []]),
        ]);

        $this->assertSame([], $repository->fetchReleases('my-ext'));
    }

    public function testNoSupportedProtocol(): void
    {
        $repository = $this->createRepository([
            self::URL => self::discovery([['version' => 99]]),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No supported protocols.');

        $repository->fetchReleases('my-ext');
    }

    public function testTokenSentOnlyToSameOrigin(): void
    {
        $repository = $this->createRepository(
            responses: [
                self::URL => self::discovery([
                    [
                        'version' => 1,
                        'resources' => ['package' => ['urlTemplate' => 'https://cdn.example.com/{name}.json']],
                    ],
                ]),
                'https://cdn.example.com/my-ext.json' => self::json(['releases' => []]),
            ],
            token: 'secret',
        );

        $repository->fetchReleases('my-ext');

        $this->assertCount(2, $this->requests);
        $this->assertSame(['Bearer secret'], $this->requests[0]->getHeader('Authorization'));
        $this->assertFalse($this->requests[1]->hasHeader('Authorization'));
    }

    public function testUnauthorized(): void
    {
        $repository = $this->createRepository([
            self::URL => new Response(401),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Check the token');

        $repository->fetchReleases('my-ext');
    }

    public function testDiscoveryNotFound(): void
    {
        $repository = $this->createRepository([]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('returned 404');

        $repository->fetchReleases('my-ext');
    }

    public function testNonHttpsNotAllowed(): void
    {
        $repository = $this->createRepository([], url: 'http://repo.example.com/');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only HTTPS is supported.');

        try {
            $repository->fetchReleases('my-ext');
        } finally {
            $this->assertSame([], $this->requests);
        }
    }

    public function testDownload(): void
    {
        // Larger than a single read chunk.
        $content = str_repeat('0123456789', 30_000);

        $repository = $this->createRepository([
            self::URL => self::discovery(),
            self::URL . 'packages/my-ext/downloads/my-ext-1.2.0.zip' => new Response(200, [], $content),
        ]);

        $result = $repository->download(self::createRelease());

        $this->tempFiles[] = $result->filePath;

        // Comparing hashes to avoid a huge diff on failure.
        $this->assertSame(strlen($content), filesize($result->filePath));
        $this->assertSame(md5($content), md5_file($result->filePath));
    }

    public function testLocalRepositoryWithSpacesInPath(): void
    {
        $content = 'zip-content';

        $dir = $this->createTempDir([
            'my repo/repository.json' => json_encode(['protocols' => [['version' => 1]]], JSON_THROW_ON_ERROR),
            'my repo/packages/my-ext/meta.json' => json_encode([
                'releases' => [
                    ['version' => '1.2.0', 'requirements' => ['espo' => '*']],
                ],
            ], JSON_THROW_ON_ERROR),
            'my repo/packages/my-ext/downloads/my-ext-1.2.0.zip' => $content,
        ]);

        $url = self::pathToFileUrl($dir . '/my repo/repository.json');

        $this->assertStringContainsString('my%20repo', $url);

        $repository = $this->createRepository([], url: $url);

        $releases = $repository->fetchReleases('my-ext');

        $this->assertNotNull($releases);

        $releases = iterator_to_array($releases, false);
        $this->assertCount(1, $releases);
        $this->assertSame('1.2.0', $releases[0]->version);

        $this->assertNull($repository->fetchReleases('other-ext'));

        $result = $repository->download(self::createRelease());

        $this->tempFiles[] = $result->filePath;

        $this->assertSame($content, file_get_contents($result->filePath));

        // No HTTP requests for a local repository.
        $this->assertSame([], $this->requests);
    }
}
