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

namespace Espo\Tools\InstanceManager\Repository\Github;

use Espo\Core\Api\Method;
use Espo\Core\HttpClient\ClientFactory;
use Espo\Core\HttpClient\Exceptions\SendException;
use Espo\Core\HttpClient\Options;
use Espo\Core\HttpClient\Options\Redirect;
use Espo\Core\HttpClient\Protocol;
use Espo\Core\HttpClient\RequestCreator;
use Espo\Core\Utils\Json;
use GuzzleHttp\Psr7\Uri;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use SensitiveParameter;
use stdClass;

class GitHubFetcher
{
    private const string API_URL = 'https://api.github.com';
    private const string API_HOST = 'api.github.com';
    private const string API_VERSION = '2022-11-28';
    private const string USER_AGENT = 'EspoCRM-Instance-Manager';

    private const string ACCEPT_JSON = 'application/vnd.github+json';
    private const string ACCEPT_RAW = 'application/vnd.github.raw+json';
    private const string ACCEPT_BINARY = 'application/octet-stream';

    private const int PER_PAGE = 100;
    private const int MAX_PAGES = 100;

    public function __construct(
        private ClientFactory $clientFactory,
    ) {}

    /**
     * @return ?string[] Tag names. Null if the repository does not exist.
     */
    public function fetchAllTags(
        string $url,
        #[SensitiveParameter]
        ?string $token,
        ?string $repoName = null,
    ): ?array {

        $next = self::API_URL . '/repos/' . self::getPath($url) . '/tags?per_page=' . self::PER_PAGE;

        $tags = [];

        for ($page = 0; $next !== null; $page++) {
            if ($page === self::MAX_PAGES) {
                throw new RuntimeException("Too many tag pages in '$url'.");
            }

            $response = $this->request(
                url: $next,
                token: $token,
                allowNotFound: $page === 0,
                repoName: $repoName,
            );

            if (!$response) {
                return null;
            }

            $list = $this->decode($response, $next);

            if (!is_array($list)) {
                throw new RuntimeException("Bad tag list response from '$next'.");
            }

            foreach ($list as $it) {
                $tagName = $it->name ?? null;

                if (!is_string($tagName)) {
                    throw new RuntimeException("Bad tag item in response from '$next'.");
                }

                $tags[] = $tagName;
            }

            $next = self::getNextPageUrl($response);
        }

        return $tags;
    }

    /**
     * Fields `acceptableVersions`, `php`, `dependencies` are not validated.
     *
     * @return ?stdClass Null if does not exist or is not a JSON object.
     */
    public function fetchExtensionJson(
        string $url,
        #[SensitiveParameter]
        ?string $token,
        string $tag,
        ?string $repoName = null,
    ): ?stdClass {

        $requestUrl = self::API_URL . '/repos/' . self::getPath($url) .
            '/contents/extension.json?ref=' . rawurlencode($tag);

        $response = $this->request(
            url: $requestUrl,
            token: $token,
            accept: self::ACCEPT_RAW,
            allowNotFound: true,
            repoName: $repoName,
        );

        if (!$response) {
            return null;
        }

        try {
            $data = Json::decode((string) $response->getBody());
        } catch (JsonException) {
            return null;
        }

        if (!$data instanceof stdClass) {
            return null;
        }

        return $data;
    }

    /**
     * Finds an asset by name in the published release of a tag.
     *
     * @return ?GitHubAsset Null if there's no published release or no single asset with the name.
     */
    public function fetchAsset(
        string $url,
        #[SensitiveParameter]
        ?string $token,
        string $tag,
        string $assetName,
        ?string $repoName = null,
    ): ?GitHubAsset {

        $requestUrl = self::API_URL . '/repos/' . self::getPath($url) .
            '/releases/tags/' . rawurlencode($tag);

        $response = $this->request(
            url: $requestUrl,
            token: $token,
            allowNotFound: true,
            repoName: $repoName,
        );

        if (!$response) {
            return null;
        }

        $release = $this->decode($response, $requestUrl);

        if (!$release instanceof stdClass || ($release->draft ?? false) === true) {
            return null;
        }

        $assets = $release->assets ?? [];

        if (!is_array($assets)) {
            return null;
        }

        $matched = array_filter($assets, fn ($it) => $it instanceof stdClass && ($it->name ?? null) === $assetName);
        $matched = array_values($matched);

        if (count($matched) !== 1 || !is_int($matched[0]->id ?? null)) {
            return null;
        }

        $digest = $matched[0]->digest ?? null;

        return new GitHubAsset(
            id: $matched[0]->id,
            integrity: is_string($digest) ? self::digestToIntegrity($digest) : null,
        );
    }

    public function downloadAsset(
        string $url,
        #[SensitiveParameter]
        ?string $token,
        int $assetId,
        ?string $repoName = null,
    ): ResponseInterface {

        $requestUrl = self::API_URL . '/repos/' . self::getPath($url) . '/releases/assets/' . $assetId;

        return $this->request(
            url: $requestUrl,
            token: $token,
            accept: self::ACCEPT_BINARY,
            stream: true,
            repoName: $repoName,
        ) ?? throw new RuntimeException("Asset not found at '$requestUrl'.");
    }

    private static function digestToIntegrity(string $digest): ?string
    {
        if (!preg_match('/^sha256:([0-9a-f]{64})$/i', $digest, $matches)) {
            return null;
        }

        return 'sha256-' . base64_encode((string) hex2bin($matches[1]));
    }

    private static function getNextPageUrl(ResponseInterface $response): ?string
    {
        if (!preg_match('/<([^>]+)>;\s*rel="next"/', $response->getHeaderLine('Link'), $matches)) {
            return null;
        }

        return $matches[1];
    }

    private function decode(ResponseInterface $response, string $url): mixed
    {
        try {
            return Json::decode((string) $response->getBody());
        } catch (JsonException $e) {
            throw new RuntimeException("Invalid JSON in response from '$url'.", previous: $e);
        }
    }

    /**
     * @return ?ResponseInterface Null on 404, if allowed.
     */
    private function request(
        string $url,
        #[SensitiveParameter]
        ?string $token,
        string $accept = self::ACCEPT_JSON,
        bool $stream = false,
        bool $allowNotFound = false,
        ?string $repoName = null,
    ): ?ResponseInterface {

        $uri = new Uri($url);

        if ($uri->getScheme() !== 'https' || strtolower($uri->getHost()) !== self::API_HOST) {
            throw new RuntimeException("Not allowed GitHub API URL '$url'.");
        }

        $request = RequestCreator::create(Method::GET, $url)
            ->withHeader('Accept', $accept)
            ->withHeader('X-GitHub-Api-Version', self::API_VERSION)
            ->withHeader('User-Agent', self::USER_AGENT);

        if ($token !== null) {
            $request = $request->withHeader('Authorization', 'Bearer ' . $token);
        }

        $client = $this->clientFactory->create(
            new Options(
                protocols: [Protocol::https],
                redirect: new Redirect(
                    allow: true,
                    protocols: [Protocol::https],
                ),
                stream: $stream,
            )
        );

        try {
            $response = $client->send($request);
        } catch (SendException $e) {
            throw new RuntimeException($e->getMessage(), previous: $e);
        }

        $code = $response->getStatusCode();

        if ($code === 404 && $allowNotFound) {
            return null;
        }

        if ($code === 401) {
            throw new RuntimeException("GitHub returned 401 for '$url'. Check the token.");
        }

        if ($code === 429 || $code === 403 && $response->getHeaderLine('X-RateLimit-Remaining') === '0') {
            $message =
                "GitHub API rate limit exceeded. Obtain a read-only token from GitHub. ".
                "Then, set that token for the repository with:\n" .
                "bin/instance repository:set-token {name}.";

            if ($repoName !== null) {
                $message = strtr($message, ['{name}' => $repoName]);
            }

            throw new RuntimeException($message);
        }

        if ($code === 403) {
            throw new RuntimeException("GitHub returned 403 for '$url'. Access forbidden.");
        }

        if ($code < 200 || $code >= 300) {
            throw new RuntimeException("GitHub returned $code for '$url'.");
        }

        return $response;
    }

    private static function getPath(string $url): string
    {
        return GitHubUrl::parse($url)->getPath();
    }
}
