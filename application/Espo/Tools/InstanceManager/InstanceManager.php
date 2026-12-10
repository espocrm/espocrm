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

namespace Espo\Tools\InstanceManager;

use Espo\Tools\InstanceManager\File\InstanceReader;
use Espo\Tools\InstanceManager\File\InstanceWriter;
use Espo\Tools\InstanceManager\File\LockReader;
use Espo\Tools\InstanceManager\File\LockWriter;
use Espo\Tools\InstanceManager\Repository\DownloadResult;
use Espo\Tools\InstanceManager\Repository\MandatoryRepositoryMetaProvider;
use Espo\Tools\InstanceManager\Repository\RepositoryTypeRegistry;
use RuntimeException;

class InstanceManager
{
    /**
     * @var array<string, iterable<int, Release>>
     */
    private array $availableReleasesCache = [];

    public function __construct(
        private(set) RequirementRegistry $requirementRegistry,
        private(set) LockRegistry $lockRegistry,
        private(set) RepositoryRegistry $repositoryRegistry,
        private RepositoryManager $repositoryManager,
        private InstanceReader $instanceReader,
        private InstanceWriter $instanceWriter,
        private LockReader $lockReader,
        private LockWriter $lockWriter,
        private RepositoryTypeRegistry $repositoryTypeRegistry,
        private MandatoryRepositoryMetaProvider $mandatoryRepositoryMetaProvider,
    ) {
        $this->repositoryManager->setRegistry($this->repositoryRegistry);

        $this->init();
    }

    private function init(): void
    {
        foreach ($this->mandatoryRepositoryMetaProvider->getAll() as $repositoryMeta) {
            $this->repositoryRegistry->register($repositoryMeta, mandatory: true);
        }

        foreach ($this->repositoryTypeRegistry->getSupportedTypes() as $type) {
            $factoryClassName = $this->repositoryTypeRegistry->getFactoryClassName($type);

            $this->repositoryManager->registerType($type, $factoryClassName);
        }

        $this->instanceReader->read($this->repositoryRegistry, $this->requirementRegistry);
        $this->lockReader->read($this->lockRegistry);
    }

    public function instanceFileExists(): bool
    {
        return $this->instanceReader->fileExists();
    }

    public function lockFileExists(): bool
    {
        return $this->lockReader->fileExists();
    }

    public function writeInstance(): void
    {
        $this->instanceWriter->write($this->requirementRegistry, $this->repositoryRegistry);
    }

    public function writeLock(): void
    {
        $this->lockWriter->write($this->lockRegistry);
    }

    /**
     * @return iterable<int, Release> Ordered from newest to oldest.
     */
    public function getAvailableReleases(string $name): iterable
    {
        if (!array_key_exists($name, $this->availableReleasesCache)) {
            $this->availableReleasesCache[$name] = $this->fetchAvailableReleases($name);
        }

        return $this->availableReleasesCache[$name];
    }

    public function downloadRelease(Release $release): DownloadResult
    {
        $repository = $this->repositoryManager->get($release->repositoryName);

        return $repository->download($release);
    }

    private function fetchAvailableReleases(string $name): ReleaseList
    {
        $meta = $this->repositoryRegistry->getBound($name);

        if ($meta) {
            $foundRepository = $this->repositoryManager->get($meta->name);
            $releases = $foundRepository->fetchReleases($name);

            if ($releases === null) {
                throw new RuntimeException("Bound repository '$meta->name' does not contain '$name'.");
            }

            return new ReleaseList($releases, $meta->name);
        }

        $releases = null;
        $repositoryName = null;

        foreach ($this->repositoryRegistry->getOpen() as $itMeta) {
            $repository = $this->repositoryManager->get($itMeta->name);

            $list = $repository->fetchReleases($name);

            if ($list === null) {
                continue;
            }

            $repositoryName = $itMeta->name;
            $releases = $list;

            break;
        }

        if ($releases === null || $repositoryName === null) {
            throw new RuntimeException("No repository containing '$name' found.");
        }

        return new ReleaseList($releases, $repositoryName);
    }
}
