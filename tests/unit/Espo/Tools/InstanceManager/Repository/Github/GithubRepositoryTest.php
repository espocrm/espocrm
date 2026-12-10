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

use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Log;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository\Github\GitHubAsset;
use Espo\Tools\InstanceManager\Repository\Github\GitHubFetcher;
use Espo\Tools\InstanceManager\Repository\Github\GithubRepository;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

class GithubRepositoryTest extends TestCase
{
    private const string URL = 'https://github.com/owner/my-ext';
    private const string REPO_NAME = 'my-repo';

    private Log&MockObject $log;

    /** @var string[] Tags for which an asset was requested. */
    private array $assetRequests = [];

    /** @var string[] Tags for which extension.json was requested. */
    private array $jsonRequests = [];

    /** @var string[] */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->log = $this->createMock(Log::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

    /**
     * @param ?string[] $tags Null if the repository does not exist.
     * @param array<string, ?GitHubAsset> $assets A tag => asset.
     * @param array<string, ?stdClass> $jsons A tag => extension.json.
     */
    private function createRepository(?array $tags, array $assets = [], array $jsons = []): GithubRepository
    {
        $fetcher = $this->createStub(GitHubFetcher::class);

        $fetcher->method('fetchAllTags')->willReturn($tags);

        $fetcher->method('fetchAsset')->willReturnCallback(
            function (
                string $url,
                ?string $token,
                string $tag,
                string $assetName,
                ?string $repoName = null,
            ) use ($assets): ?GitHubAsset {

                $this->assertSame("my-ext-$tag.zip", $assetName);
                // Passed for messages.
                $this->assertSame(self::REPO_NAME, $repoName);

                $this->assetRequests[] = $tag;

                return $assets[$tag] ?? null;
            }
        );

        $fetcher->method('fetchExtensionJson')->willReturnCallback(
            function (string $url, ?string $token, string $tag) use ($jsons): ?stdClass {
                $this->jsonRequests[] = $tag;

                return $jsons[$tag] ?? null;
            }
        );

        $fetcher->method('downloadAsset')->willReturnCallback(
            fn (string $url, ?string $token, int $id) => new Response(200, [], "content-$id")
        );

        return $this->createRepositoryWithFetcher($fetcher);
    }

    private function createRepositoryWithFetcher(GitHubFetcher $fetcher): GithubRepository
    {
        return new GithubRepository(
            fetcher: $fetcher,
            fileManager: new FileManager(),
            log: $this->log,
            name: self::REPO_NAME,
            url: self::URL,
            token: null,
        );
    }

    /**
     * @param string[] $tags
     * @return array<string, GitHubAsset>
     */
    private static function assets(array $tags): array
    {
        $output = [];

        foreach ($tags as $i => $tag) {
            $output[$tag] = new GitHubAsset($i + 1, "sha256-$tag");
        }

        return $output;
    }

    /**
     * @param string[] $tags
     * @return array<string, stdClass>
     */
    private static function jsons(array $tags): array
    {
        return array_fill_keys($tags, (object) []);
    }

    /**
     * @return Release[]
     */
    private static function fetch(GithubRepository $repository): array
    {
        $releases = $repository->fetchReleases('my-ext');

        self::assertNotNull($releases);

        return iterator_to_array($releases, false);
    }

    public function testFetchReleases(): void
    {
        $valid = ['1.0.0', '2.0.0', '1.10.0', '2.1.0-beta.1'];

        $repository = $this->createRepository(
            tags: ['1.0.0', 'v3.0.0', '2.0.0', 'latest', '1.10.0', '1.2', '2.1.0-beta.1'],
            assets: self::assets($valid),
            jsons: [
                ...self::jsons($valid),
                '2.0.0' => (object) [
                    'acceptableVersions' => '>=9.0',
                    'php' => ['>=8.3'],
                    'dependencies' => (object) ['Other Ext' => '^1.0'],
                ],
            ],
        );

        $releases = self::fetch($repository);

        // Only semver tags, newest first.
        $this->assertSame(['2.1.0-beta.1', '2.0.0', '1.10.0', '1.0.0'], array_map(fn ($it) => $it->version, $releases));

        $this->assertEquals(
            new Release(
                name: 'my-ext',
                version: '2.0.0',
                integrity: 'sha256-2.0.0',
                requirements: new Release\Requirements('>=9.0', '>=8.3', ['other-ext' => '^1.0']),
            ),
            $releases[1]
        );
    }

    public function testRepositoryNotFound(): void
    {
        $this->assertNull($this->createRepository(null)->fetchReleases('my-ext'));
    }

    public function testLazy(): void
    {
        $tags = ['1.0.0', '2.0.0', '3.0.0'];

        $repository = $this->createRepository($tags, self::assets($tags), self::jsons($tags));

        $releases = $repository->fetchReleases('my-ext');

        $this->assertNotNull($releases);
        $this->assertSame([], $this->assetRequests);

        foreach ($releases as $release) {
            $this->assertSame('3.0.0', $release->version);

            break;
        }

        // Only the newest is read.
        $this->assertSame(['3.0.0'], $this->assetRequests);
        $this->assertSame(['3.0.0'], $this->jsonRequests);
    }

    public function testInvalidTagsSkipped(): void
    {
        $repository = $this->createRepository(
            tags: ['1.0.0', '2.0.0', '3.0.0', '4.0.0'],
            assets: self::assets(['1.0.0', '2.0.0', '3.0.0']),
            jsons: [
                '1.0.0' => (object) [],
                // Malformed requirements.
                '3.0.0' => (object) ['php' => 8],
            ],
        );

        $this->assertSame(['1.0.0'], array_map(fn ($it) => $it->version, self::fetch($repository)));

        // extension.json is not read for a tag without an asset.
        $this->assertNotContains('4.0.0', $this->jsonRequests);
    }

    public function testFetchErrorsNotSkipped(): void
    {
        $fetcher = $this->createStub(GitHubFetcher::class);
        $fetcher->method('fetchAllTags')->willReturn(['1.0.0', '2.0.0']);
        $fetcher->method('fetchAsset')->willThrowException(new RuntimeException('GitHub returned 500.'));

        $repository = $this->createRepositoryWithFetcher($fetcher);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('GitHub returned 500.');

        self::fetch($repository);
    }

    public function testDownload(): void
    {
        $repository = $this->createRepository(['1.0.0'], ['1.0.0' => new GitHubAsset(7, null)]);

        $release = new Release('my-ext', '1.0.0', null, new Release\Requirements('*', '*'));

        $filePath = $repository->download($release)->filePath;

        $this->tempFiles[] = $filePath;

        $this->assertSame('content-7', file_get_contents($filePath));
    }

    public function testDownloadNoAsset(): void
    {
        $repository = $this->createRepository(['1.0.0']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("No 'my-ext-1.0.0.zip' asset");

        $repository->download(new Release('my-ext', '1.0.0', null, new Release\Requirements('*', '*')));
    }
}
