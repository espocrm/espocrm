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

namespace Espo\Tools\InstanceManager\Repository\DropInDirectory;

use Composer\Semver\Comparator;
use Espo\Core\Upgrades\Util\CanonicalNameUtil;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Json;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository;
use Espo\Tools\InstanceManager\Repository\DownloadResult;
use Espo\Tools\InstanceManager\Util\IntegrityUtil;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use Espo\Tools\InstanceManager\Util\UrlUtil;
use Generator;
use JsonException;
use LogicException;
use RuntimeException;
use stdClass;
use ZipArchive;

class DropInDirectoryRepository implements Repository
{
    public function __construct(
        private FileManager $fileManager,
        private IntegrityUtil $integrityUtil,
        private ZipOpener $zipOpener,
        private string $url,
    ) {}

    public function fetchReleases(string $name): ?iterable
    {
        $dir = $this->getDir();

        if (!$this->fileManager->isDir($dir)) {
            throw new RuntimeException("Directory '$dir' does not exist.");
        }

        $filter = '(?-i)^' . preg_quote($name, '/') .
            '-\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?(?:\+[0-9A-Za-z.-]+)?\.zip$';

        /** @var string[] $files */
        $files = $this->fileManager->getFileList($dir, filter: $filter, onlyFileType: true);

        usort($files, function ($a, $b) use ($name) {
            $v1 = self::extractVersion($a, $name);
            $v2 = self::extractVersion($b, $name);

            return Comparator::compare($v1, '>', $v2) ? -1 : 1;
        });

        return $this->getGenerator(
            dir: $dir,
            name: $name,
            files: $files,
        );
    }

    /**
     * @param string[] $files
     * @return Generator<int, Release>
     */
    private function getGenerator(string $dir, string $name, array $files): Generator
    {
        foreach ($files as $file) {
            $release = $this->extractRelease(
                dir: $dir,
                file: $file,
                name: $name,
            );

            yield $release;
        }
    }

    public function download(Release $release): DownloadResult
    {
        $filePath = $this->getDir() . $release->name . '-' . $release->version . '.zip';

        if (!$this->fileManager->isFile($filePath)) {
            throw new RuntimeException("File '$filePath' does not exist.");
        }

        if (!$this->fileManager->isReadable($filePath)) {
            throw new RuntimeException("File '$filePath' is not readable.");
        }

        return new DownloadResult(
            filePath: $filePath,
        );
    }

    /**
     * @phpstan-assert string[] $value
     */
    private static function assertArrayOfStrings(mixed $value, string $file, string $key): void
    {
        if (!is_array($value)) {
            throw new RuntimeException("Bad '$key' in '$file'.");
        }

        foreach ($value as $it) {
            if (!is_string($it)) {
                throw new RuntimeException("Bad '$key' in '$file'.");
            }
        }
    }

    private function extractRelease(string $dir, string $file, string $name): Release
    {
        $filePath = $dir . $file;

        $zip = $this->zipOpener->open($filePath);

        try {
            return $this->extractReleaseInternal(
                zip: $zip,
                file: $file,
                name: $name,
                filePath: $filePath,
            );
        } finally {
            $zip->close();
        }
    }

    private function getDir(): string
    {
        $dir = UrlUtil::urlToFilePath($this->url);

        return rtrim($dir, "/\\") . '/';
    }

    private function extractReleaseInternal(ZipArchive $zip, string $file, string $name, string $filePath): Release
    {
        $content = $zip->getFromName('manifest.json');

        if ($content === false) {
            throw new RuntimeException("File 'manifest.json' not found in '$file'.");
        }

        try {
            $manifest = Json::decode($content);
        } catch (JsonException $e) {
            throw new RuntimeException("Invalid JSON in manifest.json in '$file'.", previous: $e);
        }

        if (!$manifest instanceof stdClass) {
            throw new RuntimeException("Bad manifest.json in '$file'.");
        }

        $actualName = $manifest->name ?? null;
        $version = $manifest->version ?? null;

        if (!is_string($actualName)) {
            throw new RuntimeException("Bad or no 'name' in '$file'.");
        }

        if (!is_string($version)) {
            throw new RuntimeException("No 'version' in '$file'.");
        }

        if (!PackageUtil::isValidSemver($version)) {
            throw new RuntimeException("Invalid 'version' in '$file'.");
        }

        if (CanonicalNameUtil::toCanonicalName($actualName) !== $name) {
            throw new RuntimeException("Name in manifest does not match the file name in '$file'.");
        }

        if ($file !== $name . '-' . $version . '.zip') {
            throw new RuntimeException("Version in manifest does not match the file name in '$file'.");
        }

        $acceptableVersions = $manifest->acceptableVersions ?? null;
        $php = $manifest->php ?? null;
        $dependencies = $manifest->dependencies ?? (object) [];

        if (is_string($acceptableVersions)) {
            $acceptableVersions = [$acceptableVersions];
        }

        if (is_string($php)) {
            $php = [$php];
        }

        if ($acceptableVersions !== null) {
            self::assertArrayOfStrings($acceptableVersions, $file, 'acceptableVersions');
        }

        if ($php !== null) {
            self::assertArrayOfStrings($php, $file, 'php');
        }

        if (!$dependencies instanceof stdClass) {
            throw new RuntimeException("Bad 'dependencies' in manifest in '$file'.");
        }

        $preparedDependencies = $this->prepareDependencies($file, $dependencies);

        return new Release(
            name: $name,
            version: $version,
            integrity: $this->integrityUtil->compute($filePath),
            requirements: new Release\Requirements(
                espo: $acceptableVersions ? implode(' || ', $acceptableVersions) : '*',
                php: $php ? implode(' || ', $php) : '*',
                dependencies: $preparedDependencies,
            )
        );
    }

    /**
     * @return array<string, string>
     */
    private function prepareDependencies(string $file, stdClass $dependencies): array
    {
        $output = array_map(function ($it) use ($file) {
            if (is_string($it)) {
                return $it;
            }

            self::assertArrayOfStrings($it, $file, 'dependencies');

            return implode(' || ', $it);
        }, get_object_vars($dependencies));

        return array_combine(
            keys: array_map(fn ($key) => CanonicalNameUtil::toCanonicalName($key), array_keys($output)),
            values: $output,
        );
    }

    private static function extractVersion(string $file, string $name): string
    {
        $prefix = $name . '-';
        $suffix = '.zip';

        if (!str_starts_with($file, $prefix) || !str_ends_with($file, $suffix)) {
            throw new LogicException("Unexpected file name '$file'.");
        }

        return substr($file, strlen($prefix), - strlen($suffix));
    }
}
