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

use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Json;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository;
use Espo\Tools\InstanceManager\Repository\DownloadResult;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use SensitiveParameter;
use stdClass;

class EspoRepository implements Repository
{
    private const int CHUNK_SIZE = 128 * 1024;
    private const int MAX_SIZE_MB = 64;

    private const string PACKAGE_URL_TEMPLATE = 'packages/{name}/meta.json';
    private const string RELEASE_DOWNLOAD_URL_TEMPLATE = 'packages/{name}/downloads/{name}-{version}.zip';

    /**
     * @var int[]
     */
    private const array SUPPORTED_PROTOCOLS = [
        1,
    ];

    private ?Discovery $discovery = null;

    public function __construct(
        private FileManager $fileManager,
        private Fetcher $fetcher,
        private string $url,
        #[SensitiveParameter]
        private ?string $token = null,
    ) {}

    public function fetchReleases(string $name): ?iterable
    {
        $url = $this->getDiscovery()->getPackageUrl($name);

        $body = $this->fetchJson($url, nullOnNotFound: true);

        if ($body === null) {
            return null;
        }

        if (!$body instanceof stdClass) {
            throw new RuntimeException("Invalid response on $url.");
        }

        $list = $body->releases ?? null;

        if (!is_array($list)) {
            throw new RuntimeException("No 'releases' in response.");
        }

        $output = [];

        foreach ($list as $it) {
            if (!$it instanceof stdClass) {
                throw new RuntimeException("Invalid 'releases' item in response.");
            }

            $output[] = $this->createReleaseFromRaw($it, $name);
        }

        return PackageUtil::sortPackageReleases($output);
    }

    public function download(Release $release): DownloadResult
    {
        $url = $this->getDiscovery()->getDownloadUrl($release);

        $response = $this->fetch($url, stream: true);

        $body = $response->getBody();

        $maxSize = $this->getMaxSize();
        $size = 0;

        $filePath = tempnam(sys_get_temp_dir(), 'espo-extension');

        register_shutdown_function(function () use ($filePath): void {
            if ($this->fileManager->isFile($filePath)) {
                $this->fileManager->remove($filePath);
            }
        });

        while (!$body->eof()) {
            $part = $body->read(self::CHUNK_SIZE);

            $size += strlen($part);

            if ($size > $maxSize) {
                $body->close();

                throw new RuntimeException("Extension size exceeded {$maxSize}Mb.");
            }

            $this->fileManager->putContents($filePath, $part, FILE_APPEND);
        }

        return new DownloadResult(
            filePath: $filePath,
        );
    }

    private function getDiscovery(): Discovery
    {
        return $this->discovery ??= $this->loadDiscovery();
    }

    private function loadDiscovery(): Discovery
    {
        $body = $this->fetchJson($this->url);

        if (!$body instanceof stdClass) {
            throw new RuntimeException("Invalid response on request to $this->url.");
        }

        $meta = $this->extractProtocolMeta($body);

        if ($meta === null) {
            throw new RuntimeException("No supported protocols.");
        }

        return new Discovery(
            url: $this->url,
            packageUrlTemplate: $meta['packageUrlTemplate'],
            downloadUrlTemplate: $meta['releaseDownloadUrlTemplate'],
        );
    }

    private function fetchJson(string $url, bool $nullOnNotFound = false): mixed
    {
        $response = $this->fetch($url, nullOnNotFound: $nullOnNotFound);

        if ($response->getStatusCode() === 404 && $nullOnNotFound) {
            return null;
        }

        return Json::decode((string) $response->getBody());
    }

    /**
     * @return ?array{
     *     version: int,
     *     packageUrlTemplate: string,
     *     releaseDownloadUrlTemplate: string,
     * }
     */
    private function extractProtocolMeta(stdClass $parsedBody): ?array
    {
        $protocols = $parsedBody->protocols ?? null;

        if (!is_array($protocols)) {
            throw new RuntimeException("Bad or no 'protocols' in discovery document.");
        }

        foreach ($protocols as $it) {
            if (!$it instanceof stdClass) {
                throw new RuntimeException("Invalid protocol item in discovery document.");
            }

            $version = $it->version ?? null;

            if (!is_int($version)) {
                throw new RuntimeException("Bad or no version.");
            }

            if (!in_array($version, self::SUPPORTED_PROTOCOLS)) {
                continue;
            }

            $resources = $it->resources ?? (object) [];

            if (!$resources instanceof stdClass) {
                throw new RuntimeException("Bad 'resources' in discovery document item.");
            }

            $packageResource = $resources->package ?? (object) [];
            $releaseDownloadResource = $resources->releaseDownload ?? (object) [];

            $packageUrlTemplate = $packageResource->urlTemplate ?? self::PACKAGE_URL_TEMPLATE;
            $releaseDownloadUrlTemplate = $releaseDownloadResource->urlTemplate ?? self::RELEASE_DOWNLOAD_URL_TEMPLATE;

            if (!is_string($packageUrlTemplate) || !is_string($releaseDownloadUrlTemplate)) {
                throw new RuntimeException("Bad `urlTemplate`.");
            }

            return [
                'version' => $version,
                'packageUrlTemplate' => $packageUrlTemplate,
                'releaseDownloadUrlTemplate' => $releaseDownloadUrlTemplate,
            ];
        }

        return null;
    }

    private function createReleaseFromRaw(stdClass $it, string $name): Release
    {
        $version = $it->version ?? throw new RuntimeException("No version.");
        $integrity = $it->integrity ?? null;

        $requirementsDependencies = ($it->requirements->dependencies ?? null) ?
            get_object_vars($it->requirements->dependencies) : [];

        $requirements = new Release\Requirements(
            espo: $it->requirements->espo ?? throw new RuntimeException("No 'espo' requirements."),
            php: $it->requirements->php ?? '*',
            dependencies: $requirementsDependencies,
        );

        return new Release(
            name: $name,
            version: $version,
            integrity: $integrity,
            requirements: $requirements,
        );
    }

    private function fetch(
        string $url,
        bool $stream = false,
        bool $nullOnNotFound = false,
    ): ResponseInterface {

        return $this->fetcher->fetch(
            url: $url,
            repoUrl: $this->url,
            token: $this->token,
            stream: $stream,
            nullOnNotFound: $nullOnNotFound,
        );
    }

    private function getMaxSize(): int
    {
        return self::MAX_SIZE_MB * 1024 * 1024;
    }
}
