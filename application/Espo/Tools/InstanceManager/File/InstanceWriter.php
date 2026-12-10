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

use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Tools\InstanceManager\RequirementRegistry;
use Espo\Tools\InstanceManager\RepositoryRegistry;

class InstanceWriter
{
    private string $filePath = 'data/instance.json';

    public function __construct(
        private FileManager $fileManager,
    ) {}

    public function write(
        RequirementRegistry $requirementRegistry,
        RepositoryRegistry $repositoryRegistry,
    ): void {

        $repositoriesRaw = [];

        foreach ($repositoryRegistry->getAllNonMandatory() as $meta) {
            $it = (object) [
                'name' => $meta->name,
                'url' => $meta->url,
                'type' => $meta->type,
            ];

            if ($meta->owns !== null) {
                $it->owns = $meta->owns;
            }

            if ($meta->params !== []) {
                $it->params = (object) $meta->params;
            }

            $repositoriesRaw[] = $it;
        }

        $requirementsRaw = [];

        foreach ($requirementRegistry->getAll() as $requirement) {
            $requirementsRaw[$requirement->name] = $requirement->constraint;
        }

        $raw = (object) [
            'repositories' => $repositoriesRaw,
            'requirements' => (object) $requirementsRaw,
        ];

        $this->fileManager->putJsonContents($this->filePath, $raw);
    }
}
