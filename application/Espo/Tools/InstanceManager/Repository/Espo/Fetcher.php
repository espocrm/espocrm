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

namespace Espo\Tools\InstanceManager\Repository\Espo;

use Espo\Core\Api\Method;
use Espo\Core\HttpClient;
use Espo\Core\HttpClient\ClientFactory;
use Espo\Core\HttpClient\Exceptions\SendException;
use Espo\Core\HttpClient\Options;
use Espo\Core\HttpClient\RequestCreator;
use Espo\Core\Utils\File\Manager as FileManager;
use GuzzleHttp\Psr7\LazyOpenStream;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Uri;
use LogicException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use SensitiveParameter;

/**
 * @internal
 */
class Fetcher
{
    public function __construct(
        private ClientFactory $clientFactory,
        private FileManager $fileManager,
    ) {}

    public function fetch(
        string $url,
        string $repoUrl,
        #[SensitiveParameter]
        ?string $token = null,
        bool $stream = false,
        bool $nullOnNotFound = false,
    ): ResponseInterface {

        self::assertUrl($url, $repoUrl);

        if (self::getUrlScheme($url) === 'file') {
            $response = $this->fetchLocal($url);

            if ($response->getStatusCode() === 404 && !$nullOnNotFound) {
                throw new RuntimeException("File '$url' not found.");
            }

            return $response;
        }

        $request = RequestCreator::create(Method::GET, $url);

        if ($token !== null && self::isSameOrigin($url, $repoUrl)) {
            $request = $request->withAddedHeader('Authorization', 'Bearer ' . $token);
        }

        $options = new Options(
            redirect: new HttpClient\Options\Redirect(
                allow: true,
                protocols: [HttpClient\Protocol::https],
            ),
            stream: $stream,
        );

        $client = $this->clientFactory->create($options);

        try {
            $response = $client->send($request);
        } catch (SendException $e) {
            throw new RuntimeException($e->getMessage(), previous: $e);
        }

        $code = $response->getStatusCode();

        if ($nullOnNotFound && $code === 404) {
            return $response;
        }

        if ($code === 401) {
            throw new RuntimeException("'$url' returned $code. Check the token.");
        }

        if ($code === 403) {
            throw new RuntimeException("'$url' returned $code. Access forbidden.");
        }

        if ($code < 200 || $code >= 300) {
            throw new RuntimeException("'$url' returned $code.");
        }

        return $response;
    }

    private static function assertUrl(string $url, string $repoUrl): void
    {
        $uri = new Uri($url);

        $scheme = $uri->getScheme();
        $host = strtolower($uri->getHost());

        if ($scheme === 'file') {
            $repoUri = new Uri($repoUrl);

            $repoScheme = $repoUri->getScheme();

            if ($repoScheme !== 'file') {
                $message = "URL '$url' is not allowed. Local files are only supported for local repositories.";

                throw new RuntimeException($message);
            }

            return;
        }

        $isLocal = in_array($host, [
            'localhost',
            '127.0.0.1',
            '[::1]',
        ], true);

        if ($scheme === 'http' && $isLocal) {
            return;
        }

        if ($scheme !== 'https') {
            throw new RuntimeException("URL '$url' is not allowed. Only HTTPS is supported.");
        }
    }

    private static function getUrlScheme(string $url): string
    {
        $uri = new Uri($url);

        return $uri->getScheme();
    }

    private static function isSameOrigin(string $url, string $repoUrl): bool
    {
        $repoUri = new Uri($repoUrl);

        $uri = new Uri($url);

        return
            strtolower($uri->getHost()) === strtolower($repoUri->getHost()) &&
            $uri->getPort() === $repoUri->getPort();
    }

    private function fetchLocal(string $url): Response
    {
        $originalFilePath = self::uriToFilePath($url);

        if (!$this->fileManager->isFile($originalFilePath)) {
            return new Response(404);
        }

        if (!$this->fileManager->isReadable($originalFilePath)) {
            throw new RuntimeException("File '$originalFilePath' is not readable.");
        }

        return new Response(200, [], new LazyOpenStream($originalFilePath, 'rb'));
    }

    private static function uriToFilePath(string $url): string
    {
        $uri = new Uri($url);

        if ($uri->getScheme() !== 'file') {
            throw new LogicException("Non-file URL '$uri'.");
        }

        $host = strtolower($uri->getHost());

        if ($host !== '' && $host !== 'localhost') {
            throw new RuntimeException("Not supported host '$host' in file URL.");
        }

        $path = rawurldecode($uri->getPath());

        if ($path === '' || str_contains($path, "\0")) {
            throw new RuntimeException("Bad file URL '$uri'.");
        }

        return $path;
    }
}
