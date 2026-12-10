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

use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Log;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository;
use Espo\Tools\InstanceManager\Repository\DownloadResult;
use Espo\Tools\InstanceManager\Util\ManifestRequirementsUtil;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use Generator;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use SensitiveParameter;

/**
 * Releases are semver tags having a published release with a `{name}-{version}.zip` asset and a valid
 * `extension.json`. Tags not meeting it are skipped, so that errors in the history do not make
 * the repository unusable.
 */
class GithubRepository implements Repository
{
    private const int CHUNK_SIZE = 128 * 1024;
    private const int MAX_SIZE_MB = 64;

    public function __construct(
        private GitHubFetcher $fetcher,
        private FileManager $fileManager,
        private Log $log,
        private string $name,
        private string $url,
        #[SensitiveParameter]
        private ?string $token,
    ) {}

    public function fetchReleases(string $name): ?iterable
    {
        $tags = $this->fetchVersionTags();

        if ($tags === null) {
            return null;
        }

        return $this->getGenerator(
            name: $name,
            tags: $tags,
        );
    }

    public function download(Release $release): DownloadResult
    {
        $assetName = self::getAssetName($release->name, $release->version);

        $asset = $this->fetcher->fetchAsset(
            url: $this->url,
            token: $this->token,
            tag: $release->version,
            assetName: $assetName,
            repoName: $this->name,
        );

        if (!$asset) {
            throw new RuntimeException("No '$assetName' asset in the GitHub release '$release->version'.");
        }

        $response = $this->fetcher->downloadAsset(
            url: $this->url,
            token: $this->token,
            assetId: $asset->id,
            repoName: $this->name,
        );

        $body = $response->getBody();

        $filePath = $this->createTempFile();

        $this->registerShutdown($filePath);
        $this->writeFile($body, $filePath);

        return new DownloadResult(
            filePath: $filePath,
        );
    }

    /**
     * @return ?string[] Newest first. Null if the repository does not exist.
     */
    private function fetchVersionTags(): ?array
    {
        $tags = $this->fetcher->fetchAllTags(
            url: $this->url,
            token: $this->token,
            repoName: $this->name,
        );

        if ($tags === null) {
            return null;
        }

        $tags = array_filter($tags, fn ($it) => PackageUtil::isValidSemver($it));
        $tags = array_values($tags);

        return PackageUtil::sortVersions($tags);
    }

    /**
     * @param string[] $tags
     * @return Generator<int, Release>
     */
    private function getGenerator(string $name, array $tags): Generator
    {
        foreach ($tags as $tag) {
            $release = $this->extractRelease(
                name: $name,
                tag: $tag,
            );

            if (!$release) {
                continue;
            }

            yield $release;
        }
    }

    /**
     * @return ?Release Null if the tag is not a valid release.
     */
    private function extractRelease(string $name, string $tag): ?Release
    {
        $assetName = self::getAssetName($name, $tag);

        $asset = $this->fetcher->fetchAsset(
            url: $this->url,
            token: $this->token,
            tag: $tag,
            assetName: $assetName,
            repoName: $this->name,
        );

        if (!$asset) {
            $this->logSkipped($tag, "No published release with the '$assetName' asset.");

            return null;
        }

        $data = $this->fetcher->fetchExtensionJson(
            url: $this->url,
            token: $this->token,
            tag: $tag,
            repoName: $this->name,
        );

        if (!$data) {
            $this->logSkipped($tag, "No valid 'extension.json'.");

            return null;
        }

        try {
            $requirements = ManifestRequirementsUtil::fromManifest($data, "extension.json at '$tag'");
        } catch (RuntimeException $e) {
            $this->logSkipped($tag, $e->getMessage());

            return null;
        }

        return new Release(
            name: $name,
            version: $tag,
            integrity: $asset->integrity,
            requirements: $requirements,
        );
    }

    private function logSkipped(string $tag, string $reason): void
    {
        $this->log->notice("GitHub repository '$this->url', tag '$tag' skipped. $reason");
    }

    private static function getAssetName(string $name, string $version): string
    {
        return "$name-$version.zip";
    }

    private function createTempFile(): string
    {
        return tempnam(sys_get_temp_dir(), 'espo-extension') ?:
            throw new RuntimeException("Could not create a temporary file.");
    }

    private function writeFile(StreamInterface $body, string $filePath): void
    {
        $maxSize = self::MAX_SIZE_MB * 1024 * 1024;
        $size = 0;

        while (!$body->eof()) {
            $part = $body->read(self::CHUNK_SIZE);

            $size += strlen($part);

            if ($size > $maxSize) {
                $body->close();

                throw new RuntimeException("Extension size exceeded " . self::MAX_SIZE_MB . "Mb.");
            }

            $this->fileManager->putContents($filePath, $part, FILE_APPEND);
        }
    }

    private function registerShutdown(string $filePath): void
    {
        register_shutdown_function(function () use ($filePath): void {
            if ($this->fileManager->isFile($filePath)) {
                $this->fileManager->remove($filePath);
            }
        });
    }
}
