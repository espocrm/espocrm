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

use Espo\Core\HttpClient\Client;
use Espo\Core\HttpClient\ClientFactory;
use Espo\Core\HttpClient\Options;
use Espo\Tools\InstanceManager\Repository\Github\GitHubFetcher;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

class GitHubFetcherTest extends TestCase
{
    private const string URL = 'https://github.com/owner/repo';
    private const string API = 'https://api.github.com/repos/owner/repo';

    /** @var RequestInterface[] */
    private array $requests = [];

    /** @var Options[] */
    private array $options = [];

    /**
     * @param array<string, Response> $responses A URL => response. Not listed URLs return 404.
     */
    private function createFetcher(array $responses): GitHubFetcher
    {
        $client = $this->createStub(Client::class);

        $client->method('send')->willReturnCallback(function (RequestInterface $request) use ($responses) {
            $this->requests[] = $request;

            return $responses[(string) $request->getUri()] ?? new Response(404);
        });

        $clientFactory = $this->createStub(ClientFactory::class);

        $clientFactory->method('create')->willReturnCallback(function (Options $options) use ($client) {
            $this->options[] = $options;

            return $client;
        });

        return new GitHubFetcher($clientFactory);
    }

    private static function json(mixed $data): Response
    {
        return new Response(200, [], json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function testFetchAllTagsPaginated(): void
    {
        $page2 = self::API . '/tags?per_page=100&page=2';

        $fetcher = $this->createFetcher([
            self::API . '/tags?per_page=100' => self::json([['name' => '1.1.0'], ['name' => 'v1.0.0']])
                ->withHeader('Link', "<$page2>; rel=\"next\", <$page2>; rel=\"last\""),
            $page2 => self::json([['name' => '1.0.0']]),
        ]);

        $this->assertSame(['1.1.0', 'v1.0.0', '1.0.0'], $fetcher->fetchAllTags(self::URL, 'secret'));
        $this->assertCount(2, $this->requests);

        foreach ($this->requests as $request) {
            $this->assertSame('Bearer secret', $request->getHeaderLine('Authorization'));
            $this->assertSame('application/vnd.github+json', $request->getHeaderLine('Accept'));
            $this->assertNotSame('', $request->getHeaderLine('User-Agent'));
            $this->assertNotSame('', $request->getHeaderLine('X-GitHub-Api-Version'));
        }
    }

    public function testFetchAllTagsNoToken(): void
    {
        $fetcher = $this->createFetcher([self::API . '/tags?per_page=100' => self::json([])]);

        $this->assertSame([], $fetcher->fetchAllTags(self::URL, null));
        $this->assertFalse($this->requests[0]->hasHeader('Authorization'));
    }

    public function testFetchAllTagsRepositoryNotFound(): void
    {
        $this->assertNull($this->createFetcher([])->fetchAllTags(self::URL, null));
    }

    public function testNextPageOnOtherHostNotFollowed(): void
    {
        $fetcher = $this->createFetcher([
            self::API . '/tags?per_page=100' => self::json([['name' => '1.0.0']])
                ->withHeader('Link', '<https://example.com/steal>; rel="next"'),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Not allowed GitHub API URL');

        try {
            $fetcher->fetchAllTags(self::URL, 'secret');
        } finally {
            // The token is not sent anywhere else.
            $this->assertCount(1, $this->requests);
        }
    }

    public function testFetchExtensionJson(): void
    {
        $fetcher = $this->createFetcher([
            // A tag with build metadata is encoded.
            self::API . '/contents/extension.json?ref=1.0.0%2Bbuild.1' =>
                new Response(200, [], '{"acceptableVersions": ">=9.0"}'),
            self::API . '/contents/extension.json?ref=2.0.0' => new Response(200, [], '{'),
            self::API . '/contents/extension.json?ref=3.0.0' => new Response(200, [], '[]'),
        ]);

        $this->assertEquals(
            (object) ['acceptableVersions' => '>=9.0'],
            $fetcher->fetchExtensionJson(self::URL, null, '1.0.0+build.1')
        );
        $this->assertSame('application/vnd.github.raw+json', $this->requests[0]->getHeaderLine('Accept'));

        // Invalid JSON, not an object, not existing.
        $this->assertNull($fetcher->fetchExtensionJson(self::URL, null, '2.0.0'));
        $this->assertNull($fetcher->fetchExtensionJson(self::URL, null, '3.0.0'));
        $this->assertNull($fetcher->fetchExtensionJson(self::URL, null, '4.0.0'));
    }

    public function testFetchAsset(): void
    {
        $hex = hash('sha256', 'package');

        $fetcher = $this->createFetcher([
            self::API . '/releases/tags/1.0.0' => self::json([
                'draft' => false,
                'assets' => [
                    ['id' => 1, 'name' => 'source.zip'],
                    ['id' => 2, 'name' => 'my-ext-1.0.0.zip', 'digest' => "sha256:$hex"],
                ],
            ]),
            self::API . '/releases/tags/1.1.0' => self::json([
                'assets' => [['id' => 3, 'name' => 'my-ext-1.1.0.zip']],
            ]),
            self::API . '/releases/tags/2.0.0' => self::json([
                'draft' => true,
                'assets' => [['id' => 4, 'name' => 'my-ext-2.0.0.zip']],
            ]),
            self::API . '/releases/tags/3.0.0' => self::json([
                'assets' => [['id' => 5, 'name' => 'my-ext-3.0.0.zip'], ['id' => 6, 'name' => 'my-ext-3.0.0.zip']],
            ]),
        ]);

        $asset = $fetcher->fetchAsset(self::URL, null, '1.0.0', 'my-ext-1.0.0.zip');

        $this->assertSame(2, $asset?->id);
        // Converted to the integrity format.
        $this->assertSame('sha256-' . base64_encode(hash('sha256', 'package', true)), $asset->integrity);

        // No digest.
        $this->assertNull($fetcher->fetchAsset(self::URL, null, '1.1.0', 'my-ext-1.1.0.zip')?->integrity);
        // Draft, ambiguous, no such asset, no release.
        $this->assertNull($fetcher->fetchAsset(self::URL, null, '2.0.0', 'my-ext-2.0.0.zip'));
        $this->assertNull($fetcher->fetchAsset(self::URL, null, '3.0.0', 'my-ext-3.0.0.zip'));
        $this->assertNull($fetcher->fetchAsset(self::URL, null, '1.0.0', 'other-1.0.0.zip'));
        $this->assertNull($fetcher->fetchAsset(self::URL, null, '9.0.0', 'my-ext-9.0.0.zip'));
    }

    public function testDownloadAsset(): void
    {
        $fetcher = $this->createFetcher([
            self::API . '/releases/assets/2' => new Response(200, [], 'zip-content'),
        ]);

        $response = $fetcher->downloadAsset(
            url: self::URL,
            token: 'secret',
            assetId: 2,
        );

        $this->assertSame('zip-content', (string) $response->getBody());
        $this->assertSame('application/octet-stream', $this->requests[0]->getHeaderLine('Accept'));
        $this->assertTrue($this->options[0]->stream);
        // Redirects to the storage host are allowed, HTTPS only.
        $this->assertTrue($this->options[0]->redirect->allow);
    }

    /**
     * @return array<string, array{Response, string}>
     */
    public static function errorProvider(): array
    {
        return [
            'code 401' => [new Response(401), 'Check the token'],
            'code 403, rate limit' => [new Response(403, ['X-RateLimit-Remaining' => '0']), 'rate limit exceeded'],
            'code 429' => [new Response(429), 'rate limit exceeded'],
            'code 403' => [new Response(403), 'Access forbidden'],
            'code 500' => [new Response(500), 'returned 500'],
        ];
    }

    #[DataProvider('errorProvider')]
    public function testErrors(Response $response, string $message): void
    {
        $fetcher = $this->createFetcher([self::API . '/tags?per_page=100' => $response]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        $fetcher->fetchAllTags(self::URL, null);
    }

    public function testRateLimitMessageWithRepositoryName(): void
    {
        $page2 = self::API . '/tags?per_page=100&page=2';

        $fetcher = $this->createFetcher([
            self::API . '/tags?per_page=100' => self::json([['name' => '1.0.0']])
                ->withHeader('Link', "<$page2>; rel=\"next\""),
            // On a next page.
            $page2 => new Response(429),
        ]);

        try {
            $fetcher->fetchAllTags(self::URL, null, 'my-repo');

            $this->fail('No exception.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('GitHub API rate limit exceeded.', $e->getMessage());
            // The command with the repository name, on its own line.
            $this->assertStringContainsString("\nbin/instance repository:set-token my-repo", $e->getMessage());
        }
    }

    public function testErrorsAreNotTreatedAsMissing(): void
    {
        // Only 404 means "missing". Other errors are not to make a release skipped.
        $fetcher = $this->createFetcher([self::API . '/contents/extension.json?ref=1.0.0' => new Response(500)]);

        $this->expectException(RuntimeException::class);

        $fetcher->fetchExtensionJson(self::URL, null, '1.0.0');
    }
}
