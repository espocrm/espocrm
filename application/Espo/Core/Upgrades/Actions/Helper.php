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

namespace Espo\Core\Upgrades\Actions;

use Espo\Core\Exceptions\Error;
use Espo\Core\Upgrades\Util\CanonicalNameUtil;
use Espo\Core\Upgrades\Util\ConflictUtil;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Util;
use Espo\Entities\Extension;
use Espo\ORM\EntityManager;
use RuntimeException;

class Helper
{
    /** @var string[]  */
    private const array EXTENSION_FORBIDDEN_MANIFEST_PARAMS = [
        'delete',
        'deleteBeforeCopy',
    ];

    /** @var string[]  */
    private const array EXTENSION_FORBIDDEN_DIRS = [
        'vendorFiles',
    ];

    private ?AbstractAction $actionObject = null;

    public function __construct(
        private EntityManager $entityManager,
        private ConflictUtil $conflictUtil,
        private FileManager $fileManager,
    ) {}

    public function setActionObject(AbstractAction $actionObject): void
    {
        $this->actionObject = $actionObject;
    }

    /**
     * Check dependencies.
     *
     * @param array<string, string[]|string> $dependencyList
     * @throws Error
     */
    public function assertDependencies(mixed $dependencyList): void
    {
        if (!$this->actionObject) {
            throw new RuntimeException("No action passed.");
        }

        if (!is_array($dependencyList)) {
            $dependencyList = (array) $dependencyList;
        }

        /** @var array<string, string[]|string> $dependencyList */

        foreach ($dependencyList as $name => $extensionVersion) {
            // If already a canonical form name, it will convert to the exact same string.
            $canonicalName = CanonicalNameUtil::toCanonicalName($name);

            $entity = $this->entityManager
                ->getRDBRepositoryByClass(Extension::class)
                ->where([
                    Extension::FIELD_CANONICAL_NAME => $canonicalName,
                    Extension::FIELD_IS_INSTALLED => true,
                ])
                ->findOne();

            $versionString = is_array($extensionVersion) ?
                implode(', ', $extensionVersion) :
                $extensionVersion;

            $errorMessage = "Extension '$name' of version '$versionString' is missing.";

            if (
                !$entity ||
                !$entity->getVersion()
            ) {
                throw new Error($errorMessage);
            }

            $this->actionObject->assertVersions(
                versionList: $extensionVersion,
                currentVersion: $entity->getVersion(),
                errorMessage: $errorMessage,
            );
        }
    }

    /**
     * Check whether the package version is known to be incompatible with the current EspoCRM version.
     *
     * @throws Error
     */
    public function assertConflict(): void
    {
        if (!$this->actionObject) {
            throw new RuntimeException("No action passed.");
        }

        $manifest = $this->actionObject->getManifest();

        $name = $manifest['name'] ?? null;
        $version = $manifest['version'] ?? null;

        if (!is_string($name) || !is_string($version)) {
            return;
        }

        $canonicalName = CanonicalNameUtil::toCanonicalName($name);

        if (!$this->conflictUtil->conflicts($canonicalName, $version)) {
            return;
        }

        $message = "Extension '$name' $version is incompatible with the current EspoCRM version.";

        $this->actionObject->throwErrorAndRemovePackage($message);
    }

    /**
     * Check that an extension package does not contain manifest parameters or directories not allowed in extensions.
     *
     * @throws Error
     */
    public function assertExtensionRestrictions(string $packagePath): void
    {
        if (!$this->actionObject) {
            throw new RuntimeException("No action passed.");
        }

        $manifest = $this->actionObject->getManifest();

        foreach (self::EXTENSION_FORBIDDEN_MANIFEST_PARAMS as $param) {
            if (!array_key_exists($param, $manifest)) {
                continue;
            }

            $message = "The manifest parameter '$param' is not allowed in extensions.";

            $this->actionObject->throwErrorAndRemovePackage($message);
        }

        foreach (self::EXTENSION_FORBIDDEN_DIRS as $dir) {
            if (!$this->fileManager->isDir(Util::concatPath($packagePath, $dir))) {
                continue;
            }

            $message = "The '$dir' directory is not allowed in extensions.";

            $this->actionObject->throwErrorAndRemovePackage($message);
        }
    }
}
