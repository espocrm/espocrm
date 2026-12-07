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

namespace tests\unit\Espo\Tools\InstanceManager;

use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Repository;
use Espo\Tools\InstanceManager\Repository\DownloadResult;
use Espo\Tools\InstanceManager\Util\PackageUtil;
use LogicException;

/**
 * An in-memory repository for tests.
 */
class FakeRepository implements Repository
{
    public int $fetchCount = 0;

    /**
     * @param array<string, string[]> $packages A package name => versions, in any order.
     */
    public function __construct(
        private array $packages,
    ) {}

    public function fetchReleases(string $name): ?iterable
    {
        $this->fetchCount++;

        if (!array_key_exists($name, $this->packages)) {
            return null;
        }

        $releases = array_map(
            fn ($version) => new Release(
                name: $name,
                version: $version,
                integrity: null,
                requirements: new Release\Requirements(espo: '*', php: '*'),
            ),
            $this->packages[$name]
        );

        // Newest first, as required by the contract.
        return PackageUtil::sortPackageReleases($releases);
    }

    public function download(Release $release): DownloadResult
    {
        throw new LogicException();
    }
}
