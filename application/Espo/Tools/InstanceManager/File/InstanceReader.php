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
use Espo\Tools\InstanceManager\RequirementRegistry;
use Espo\Tools\InstanceManager\RepositoryMeta;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use Espo\Tools\InstanceManager\Requirement;
use JsonException;
use RuntimeException;
use stdClass;

class InstanceReader
{
    private string $filePath = 'data/instance.json';

    public function __construct(
        private FileManager $fileManager,
    ) {}

    public function read(
        RepositoryRegistry $repositoryRegistry,
        RequirementRegistry $requirementRegistry,
    ): void {

        $meta = $this->getInstanceMetaRaw();

        $repositories = $meta->repositories ?? [];

        if (!is_array($repositories)) {
            throw new RuntimeException("Bad 'repositories'.");
        }

        $requirementsRaw = $meta->requirements ?? (object) [];

        if (!$requirementsRaw instanceof stdClass) {
            throw new RuntimeException("Bad 'requirements'.");
        }

        foreach ($repositories as $it) {
            $this->initRepositoryFromRaw($it, $repositoryRegistry);
        }

        foreach (get_object_vars($requirementsRaw) as $key => $constraint) {
            if (!is_string($constraint)) {
                throw new RuntimeException("Non-string version constraint for requirement '$key'.");
            }

            $this->assertConstraint($constraint);

            $requirement = new Requirement(
                name: $key,
                constraint: $constraint,
            );

            $requirementRegistry->register($requirement);
        }
    }

    public function fileExists(): bool
    {
        return $this->fileManager->isFile($this->filePath);
    }

    private function getInstanceMetaRaw(): stdClass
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
            throw new RuntimeException("Bad instance.json.");
        }

        return $meta;
    }

    private function initRepositoryFromRaw(mixed $it, RepositoryRegistry $repositoryRegistry): void
    {
        if (!$it instanceof stdClass) {
            throw new RuntimeException("Bad repository item.");
        }

        $name = $it->name ?? throw new RuntimeException("No 'name' in repository .");
        $type = $it->type ?? throw new RuntimeException("No 'type' in repository.");
        $url = $it->url ?? throw new RuntimeException("No 'url' in repository.");
        $owns = $this->extractOwnsFromRepositoryRaw($it, $name);
        $params = get_object_vars($it->params ?? (object) []);

        $meta = new RepositoryMeta(
            name: $name,
            type: $type,
            url: $url,
            owns: $owns,
            params: $params,
        );

        $repositoryRegistry->register($meta);
    }

    private function assertConstraint(string $constraint): void
    {
        new VersionParser()->parseConstraints($constraint);
    }

    /**
     * @return ?string[]
     */
    private function extractOwnsFromRepositoryRaw(stdClass $item, string $name): ?array
    {
        $owns = $item->owns ?? null;

        if ($owns !== null && !is_array($owns)) {
            throw new RuntimeException("Bad 'owns' in repository '$name'.");
        }

        if ($owns === null) {
            return null;
        }

        foreach ($owns as $it) {
            if (!is_string($it)) {
                throw new RuntimeException("Non-string item in 'owns' in repository '$name'.");
            }
        }

        return $owns;
    }
}
