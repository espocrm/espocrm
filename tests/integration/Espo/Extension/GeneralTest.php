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

namespace tests\integration\Espo\Extension;

use Espo\Core\Exceptions\Error;
use Espo\Core\Upgrades\ExtensionManager;
use Espo\Entities\Extension;
use Espo\Entities\User;
use integration\Core\NoTransaction;
use PHPUnit\Framework\Attributes\DataProvider;
use tests\integration\Core\BaseTestCase;
use ZipArchive;

class GeneralTest extends BaseTestCase
{
    protected ?string $password = '1';

    protected $packagePath = 'Extension/General.zip';

    protected function setUp(): void
    {
        parent::setUp();

        $this->createUser([
            'type' => User::TYPE_ADMIN,
            'userName' => 'admin',
            'lastName' => 'Admin',
            'password' => $this->password,
        ]);
    }

    protected function beforeSetUp(): void
    {
        $this->fullReset();
    }

    /**
     * If this test fails, an instance may become broken for consecutive test runs.
     */
    #[NoTransaction]
    public function testExtensionUploadInstallUninstallDelete(): void
    {
        $this->authenticate('admin');

        $extensionId = $this->testUninstall();

        $extensionManager = $this->getInjectableFactory()->create(ExtensionManager::class);
        $extensionManager->delete(['id' => $extensionId]);

        $this->assertFileDoesNotExist('data/.backup/extensions/' . $extensionId);
        $this->assertFileDoesNotExist('data/upload/extensions/' . $extensionId);
        $this->assertFileDoesNotExist('data/upload/extensions/' . $extensionId . 'z');

        $this->assertFileDoesNotExist('application/Espo/Modules/Test');
        $this->assertFileDoesNotExist('application/Espo/Modules/Test/Resources/metadata/scopes/TestEntity.json');
        $this->assertFileDoesNotExist('client/modules/test');
        $this->assertFileDoesNotExist('client/modules/test/src/views/test-entity/fields/custom-type.js');
    }

    private function testUpload(): string
    {
        $fileData = file_get_contents($this->normalizePath($this->packagePath));
        $fileData = 'data:application/zip;base64,' . base64_encode($fileData);

        return $this->upload($fileData);
    }

    private function upload(string $fileData): string
    {
        $extensionManager = $this->getInjectableFactory()->create(ExtensionManager::class);
        $extensionId = $extensionManager->upload($fileData);

        $this->assertStringMatchesFormat('%x', $extensionId);
        $this->assertFileExists('data/upload/extensions/' . $extensionId . 'z');
        $this->assertFileExists('data/upload/extensions/' . $extensionId);

        return $extensionId;
    }

    private function testInstall(): string
    {
        $extensionId = $this->testUpload();

        $extensionManager = $this->getInjectableFactory()->create(ExtensionManager::class);
        $extensionManager->install(['id' => $extensionId]);

        $this->assertFileExists('data/upload/extensions/' . $extensionId . 'z');
        $this->assertFileDoesNotExist('data/upload/extensions/' . $extensionId);
        $this->assertFileExists('data/.backup/extensions/' . $extensionId);

        $this->assertFileExists('application/Espo/Modules/Test');
        $this->assertFileExists('application/Espo/Modules/Test/Resources/metadata/scopes/TestEntity.json');
        $this->assertFileExists('client/modules/test');
        $this->assertFileExists('client/modules/test/src/views/test-entity/fields/custom-type.js');

        $extension = $this->getEntityManager()
            ->getRDBRepositoryByClass(Extension::class)
            ->getById($extensionId);

        $this->assertNotNull($extension);
        $this->assertTrue($extension->isInstalled());
        $this->assertSame('Test Extension', $extension->getName());
        $this->assertSame('test-extension', $extension->getCanonicalName());
        $this->assertSame('1.0.0', $extension->getVersion());

        return $extensionId;
    }

    /**
     * A package with a different name but the same canonical name is treated as an upgrade.
     *
     * @noinspection PhpUnhandledExceptionInspection
     */
    private function testUpgrade(): string
    {
        $previousId = $this->testInstall();

        $extensionId = $this->upload(
            $this->createPackageData([
                'name' => 'Test-Extension',
                'version' => '1.0.1',
            ])
        );

        $extensionManager = $this->getInjectableFactory()->create(ExtensionManager::class);
        $extensionManager->install(['id' => $extensionId]);

        $this->assertNotSame($previousId, $extensionId);

        $repository = $this->getEntityManager()->getRDBRepositoryByClass(Extension::class);

        // The previous version is uninstalled and deleted.
        $this->assertNull($repository->getById($previousId));
        $this->assertFileDoesNotExist('data/.backup/extensions/' . $previousId);
        $this->assertFileDoesNotExist('data/upload/extensions/' . $previousId . 'z');

        $installedCount = $repository
            ->where([
                Extension::FIELD_CANONICAL_NAME => 'test-extension',
                Extension::FIELD_IS_INSTALLED => true,
            ])
            ->count();

        $this->assertSame(1, $installedCount);

        $extension = $repository->getById($extensionId);

        $this->assertNotNull($extension);
        $this->assertTrue($extension->isInstalled());
        $this->assertSame('Test-Extension', $extension->getName());
        $this->assertSame('test-extension', $extension->getCanonicalName());
        $this->assertSame('1.0.1', $extension->getVersion());

        $this->assertFileExists('data/upload/extensions/' . $extensionId . 'z');
        $this->assertFileExists('data/.backup/extensions/' . $extensionId);

        $this->assertFileExists('application/Espo/Modules/Test/Resources/metadata/scopes/TestEntity.json');
        $this->assertFileExists('client/modules/test/src/views/test-entity/fields/custom-type.js');

        return $extensionId;
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, string>, string}>
     */
    public static function forbiddenPackageItemProvider(): array
    {
        return [
            'delete' => [
                ['delete' => ['upgrade.php']],
                [],
                "The manifest parameter 'delete' is not allowed in extensions.",
            ],
            'deleteBeforeCopy' => [
                ['deleteBeforeCopy' => ['upgrade.php']],
                [],
                "The manifest parameter 'deleteBeforeCopy' is not allowed in extensions.",
            ],
            'vendorFiles' => [
                [],
                ['vendorFiles/test/test.php' => '<?php'],
                "The 'vendorFiles' directory is not allowed in extensions.",
            ],
        ];
    }

    /**
     * @param array<string, mixed> $manifestOverrides
     * @param array<string, string> $files
     */
    #[NoTransaction]
    #[DataProvider('forbiddenPackageItemProvider')]
    public function testUploadForbiddenPackageItem(array $manifestOverrides, array $files, string $message): void
    {
        $this->authenticate('admin');

        $fileData = $this->createPackageData($manifestOverrides, $files);

        $listBefore = $this->getUploadedPackageList();

        $extensionManager = $this->getInjectableFactory()->create(ExtensionManager::class);

        try {
            $extensionManager->upload($fileData);

            $this->fail('The upload is expected to be rejected.');
        } catch (Error $e) {
            $this->assertSame($message, $e->getMessage());
        }

        // The rejected package is removed.
        $this->assertSame($listBefore, $this->getUploadedPackageList());
    }

    /**
     * @return string[]
     */
    private function getUploadedPackageList(): array
    {
        $dir = 'data/upload/extensions';

        if (!is_dir($dir)) {
            return [];
        }

        return array_values(array_diff(scandir($dir), ['.', '..']));
    }

    /**
     * Creates a copy of the test package with manifest values overridden and files added.
     *
     * @param array<string, mixed> $manifestOverrides
     * @param array<string, string> $files File contents by path in the package.
     */
    private function createPackageData(array $manifestOverrides, array $files = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'espo-extension-test-');

        $this->assertNotFalse($path);
        $this->assertTrue(copy($this->normalizePath($this->packagePath), $path));

        $zip = new ZipArchive();

        $this->assertTrue($zip->open($path));

        $manifestContents = $zip->getFromName('manifest.json');

        $this->assertIsString($manifestContents);

        $manifest = json_decode($manifestContents, true);
        $manifest = array_merge($manifest, $manifestOverrides);

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        foreach ($files as $filePath => $contents) {
            $zip->addFromString($filePath, $contents);
        }

        $zip->close();

        $fileData = file_get_contents($path);

        unlink($path);

        return 'data:application/zip;base64,' . base64_encode($fileData);
    }

    private function testUninstall(): string
    {
        $extensionId = $this->testUpgrade();

        $extensionManager = $this->getInjectableFactory()->create(ExtensionManager::class);
        $extensionManager->uninstall(['id' => $extensionId]);

        $this->assertFileDoesNotExist('data/.backup/extensions/' . $extensionId);
        $this->assertFileDoesNotExist('data/upload/extensions/' . $extensionId);
        $this->assertFileExists('data/upload/extensions/' . $extensionId . 'z');

        $this->assertFileDoesNotExist('application/Espo/Modules/Test');
        $this->assertFileDoesNotExist('application/Espo/Modules/Test/Resources/metadata/scopes/TestEntity.json');
        $this->assertFileDoesNotExist('client/modules/test');
        $this->assertFileDoesNotExist('client/modules/test/src/views/test-entity/fields/custom-type.js');

        return $extensionId;
    }
}
