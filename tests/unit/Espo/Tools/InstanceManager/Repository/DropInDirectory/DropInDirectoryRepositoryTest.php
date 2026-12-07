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

namespace tests\unit\Espo\Tools\InstanceManager\Repository\DropInDirectory;

use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository\DropInDirectory\DropInDirectoryRepository;
use Espo\Tools\InstanceManager\Repository\DropInDirectory\ZipOpener;
use Espo\Tools\InstanceManager\Util\IntegrityUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZipArchive;

class DropInDirectoryRepositoryTest extends TestCase
{
    private string $dir;

    /** @var string[] Paths passed to the zip opener. */
    private array $opened = [];

    /** @var array<string, int> A path => number of `close` calls. */
    private array $closed = [];

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/espo-drop-in-test-' . bin2hex(random_bytes(6));

        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (scandir($this->dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = "$this->dir/$item";

            is_dir($path) ? rmdir($path) : unlink($path);
        }

        rmdir($this->dir);
    }

    /**
     * Creates package files in the directory. Their manifests are served by a mocked zip opener.
     *
     * @param array<string, array<string, mixed>|string|null> $packages A file name => manifest. A string is used
     *   as raw manifest contents, null means no manifest in the archive.
     */
    private function createRepository(array $packages): DropInDirectoryRepository
    {
        $contents = [];

        foreach ($packages as $file => $manifest) {
            $path = "$this->dir/$file";

            file_put_contents($path, "package-$file");

            $contents[$path] = is_array($manifest) ? json_encode($manifest, JSON_THROW_ON_ERROR) : $manifest;
        }

        $zipOpener = $this->createStub(ZipOpener::class);

        $zipOpener->method('open')->willReturnCallback(function (string $path) use ($contents): ZipArchive {
            $this->opened[] = $path;

            $zip = $this->createStub(ZipArchive::class);

            $zip->method('getFromName')->willReturnCallback(
                fn (string $name) => $name === 'manifest.json' ? ($contents[$path] ?? false) : false
            );

            $zip->method('close')->willReturnCallback(function () use ($path): bool {
                $this->closed[$path] = ($this->closed[$path] ?? 0) + 1;

                return true;
            });

            return $zip;
        });

        return new DropInDirectoryRepository(
            fileManager: new FileManager(),
            integrityUtil: new IntegrityUtil(),
            zipOpener: $zipOpener,
            url: 'file://' . $this->dir,
        );
    }

    /**
     * @return Release[]
     */
    private static function fetch(DropInDirectoryRepository $repository): array
    {
        $releases = $repository->fetchReleases('my-ext');

        self::assertNotNull($releases);

        return iterator_to_array($releases, false);
    }

    public function testFetchReleases(): void
    {
        $repository = $this->createRepository([
            'my-ext-1.2.0.zip' => ['name' => 'My Ext', 'version' => '1.2.0'],
            'my-ext-1.3.0-beta.1.zip' => ['name' => 'my-ext', 'version' => '1.3.0-beta.1'],
            // Not listed.
            'other-ext-1.0.0.zip' => null,
            'my-ext-2fa-1.0.0.zip' => null,
            'My-Ext-1.4.0.zip' => null,
            'my-ext-1.5.zip' => null,
            'my-ext-1.6.0.zip.bak' => null,
        ]);

        mkdir("$this->dir/my-ext-9.9.9.zip");

        $releases = self::fetch($repository);

        $path = "$this->dir/my-ext-1.2.0.zip";

        $this->assertEquals(
            new Release(
                name: 'my-ext',
                version: '1.2.0',
                integrity: new IntegrityUtil()->compute($path),
                requirements: new Release\Requirements(espo: '*', php: '*', dependencies: []),
            ),
            $releases[1]
        );

        // Newest first.
        $this->assertSame(['1.3.0-beta.1', '1.2.0'], array_map(fn ($it) => $it->version, $releases));

        // Opened by the full path and closed.
        $this->assertEqualsCanonicalizing(
            [$path, "$this->dir/my-ext-1.3.0-beta.1.zip"],
            $this->opened
        );
        $this->assertSame([1, 1], array_values($this->closed));
    }

    public function testLazy(): void
    {
        $repository = $this->createRepository([
            'my-ext-1.9.0.zip' => ['name' => 'My Ext', 'version' => '1.9.0'],
            'my-ext-1.10.0.zip' => ['name' => 'My Ext', 'version' => '1.10.0'],
            // Broken, but never opened.
            'my-ext-0.9.0.zip' => null,
            'my-ext-1.2.0.zip' => ['name' => 'My Ext', 'version' => '1.2.0'],
        ]);

        $releases = $repository->fetchReleases('my-ext');

        $this->assertNotNull($releases);
        // Nothing is opened until iterated.
        $this->assertSame([], $this->opened);

        foreach ($releases as $release) {
            // The newest, sorted by file names.
            $this->assertSame('1.10.0', $release->version);

            break;
        }

        $this->assertSame(["$this->dir/my-ext-1.10.0.zip"], $this->opened);
        $this->assertSame([1], array_values($this->closed));
    }

    public function testRequirements(): void
    {
        $repository = $this->createRepository([
            'my-ext-1.2.0.zip' => [
                'name' => 'My Ext',
                'version' => '1.2.0',
                'acceptableVersions' => '>=9.0',
                'php' => ['>=8.3 <8.5', '>=8.5'],
                'dependencies' => [
                    'Other Ext' => '^1.0',
                    'third' => ['^1.0', '^2.0'],
                ],
            ],
        ]);

        $requirements = self::fetch($repository)[0]->requirements;

        $this->assertSame('>=9.0', $requirements->espo);
        $this->assertSame('>=8.3 <8.5 || >=8.5', $requirements->php);
        // Canonical names.
        $this->assertSame(['other-ext' => '^1.0', 'third' => '^1.0 || ^2.0'], $requirements->dependencies);
    }

    public function testNoPackages(): void
    {
        $this->assertSame([], self::fetch($this->createRepository([])));
    }

    public function testNoDirectory(): void
    {
        $repository = new DropInDirectoryRepository(
            fileManager: new FileManager(),
            integrityUtil: new IntegrityUtil(),
            zipOpener: $this->createStub(ZipOpener::class),
            url: 'file://' . $this->dir . '/missing',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not exist');

        $repository->fetchReleases('my-ext');
    }

    /**
     * @return array<string, array{array<string, mixed>|string|null, string}>
     */
    public static function invalidProvider(): array
    {
        $manifest = ['name' => 'My Ext', 'version' => '1.2.0'];

        return [
            'no manifest' => [null, "'manifest.json' not found"],
            'invalid JSON' => ['{', 'Invalid JSON'],
            'not an object' => ['[]', 'Bad manifest.json'],
            'no name' => [['version' => '1.2.0'], "'name'"],
            'no version' => [['name' => 'My Ext'], "'version'"],
            'name mismatch' => [['name' => 'Other Ext', 'version' => '1.2.0'], 'Name in manifest'],
            'version mismatch' => [['name' => 'My Ext', 'version' => '1.3.0'], 'Version in manifest'],
            'bad acceptableVersions' => [[...$manifest, 'acceptableVersions' => 9], "'acceptableVersions'"],
            'bad php' => [[...$manifest, 'php' => [8]], "'php'"],
            'bad dependencies' => [[...$manifest, 'dependencies' => 'other-ext'], "'dependencies'"],
            'bad dependency constraint' => [[...$manifest, 'dependencies' => ['other-ext' => 1]], "'dependencies'"],
        ];
    }

    /**
     * @param array<string, mixed>|string|null $manifest
     */
    #[DataProvider('invalidProvider')]
    public function testInvalid(array|string|null $manifest, string $message): void
    {
        $repository = $this->createRepository(['my-ext-1.2.0.zip' => $manifest]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        try {
            // Releases are extracted lazily, when iterated.
            self::fetch($repository);
        } finally {
            // Closed on failure too.
            $this->assertSame([1], array_values($this->closed));
        }
    }

    public function testDownload(): void
    {
        $repository = $this->createRepository([
            'my-ext-1.2.0.zip' => ['name' => 'My Ext', 'version' => '1.2.0'],
        ]);

        $release = self::fetch($repository)[0];

        // The original file, not a copy.
        $this->assertSame("$this->dir/my-ext-1.2.0.zip", $repository->download($release)->filePath);
    }

    public function testDownloadMissing(): void
    {
        $repository = $this->createRepository([]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not exist');

        $repository->download(
            new Release(
                name: 'my-ext',
                version: '1.2.0',
                integrity: null,
                requirements: new Release\Requirements(espo: '*', php: '*'),
            )
        );
    }
}
