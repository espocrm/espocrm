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

namespace Espo\Tools\InstanceManager\File;

use Composer\Semver\VersionParser;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Json;
use Espo\Tools\InstanceManager\LockRegistry;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Requirement;
use JsonException;
use RuntimeException;
use stdClass;

class LockReader
{
    private string $filePath = 'data/instance-lock.json';

    public function __construct(
        private FileManager $fileManager,
    ) {}

    public function read(LockRegistry $registry): void
    {
        $meta = $this->getLockMetaRaw();

        $packagesRaw = $meta->packages ?? (object) [];

        if (!$packagesRaw instanceof stdClass) {
            throw new RuntimeException("Bad 'packages' in lock file.");
        }

        $requirements = $meta->requirements ?? (object) [];

        if (!$requirements instanceof stdClass) {
            throw new RuntimeException("Bad 'requirements'.");
        }

        foreach (get_object_vars($packagesRaw) as $name => $it) {
            if (!$it instanceof stdClass) {
                throw new RuntimeException("Bad package '$name' definition in lock file.");
            }

            $release = $this->prepareReleaseFromRaw($it, $name);

            $registry->registerRelease($release);
        }

        foreach (get_object_vars($requirements) as $key => $constraint) {
            if (!is_string($constraint)) {
                throw new RuntimeException("Non-string version constraint for requirement '$key'.");
            }

            $requirement = new Requirement(
                name: $key,
                constraint: $constraint,
            );

            $registry->registerRequirement($requirement);
        }
    }

    private function getLockMetaRaw(): stdClass
    {
        if (!$this->fileManager->isFile($this->filePath)) {
            return (object) [];
        }

        $raw = $this->fileManager->getContents($this->filePath);

        try {
            $meta = Json::decode($raw);
        } catch (JsonException $e) {
            throw new RuntimeException("Invalid JSON in '$this->filePath'.", previous: $e);
        }

        if (!$meta instanceof stdClass) {
            throw new RuntimeException("Bad instance-lock.json");
        }

        return $meta;
    }

    private function prepareReleaseFromRaw(stdClass $it, string $name): Release
    {
        $version = $it->version ?? null;
        $integrity = $it->integrity ?? null;
        $repositoryName = $it->repository ?? null;

        if (!is_string($version) || new VersionParser()->isValid($version) === false) {
            throw new RuntimeException("Invalid version `$version` for package '$name' in lock file.");
        }

        if ($integrity !== null && !is_string($integrity)) {
            throw new RuntimeException("Bad 'integrity' for package '$name' in lock file");
        }

        if (!is_string($repositoryName)) {
            throw new RuntimeException("No 'repository' for package '$name' in lock file");
        }

        $requirementsDependencies = ($it->requirements->dependencies ?? null) ?
            get_object_vars($it->requirements->dependencies) : [];

        $requirements = new Release\Requirements(
            espo: $it->requirements->espo ?? throw new RuntimeException("No 'espo' requirements for package '$name'."),
            php: $it->requirements->php ?? '*',
            dependencies: $requirementsDependencies,
        );

        return new Release(
            name: $name,
            version: $version,
            integrity: $integrity,
            requirements: $requirements,
            repositoryName: $repositoryName,
        );
    }

    public function fileExists(): bool
    {
        return $this->fileManager->isFile($this->filePath);
    }
}
