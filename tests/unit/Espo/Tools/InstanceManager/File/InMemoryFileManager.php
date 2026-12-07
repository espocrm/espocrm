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

namespace tests\unit\Espo\Tools\InstanceManager\File;

use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Json;
use RuntimeException;

/**
 * Keeps files in memory, so that tests don't touch the `data` directory.
 */
class InMemoryFileManager extends FileManager
{
    /**
     * @param array<string, string> $files A path => contents.
     */
    public function __construct(
        public array $files = [],
    ) {
        parent::__construct();
    }

    public function isFile(string $path): bool
    {
        return array_key_exists($path, $this->files);
    }

    public function getContents(string $path): string
    {
        return $this->files[$path] ?? throw new RuntimeException("No file '$path'.");
    }

    public function putJsonContents(string $path, $data): bool
    {
        // The same options as in the parent.
        $this->files[$path] = Json::encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return true;
    }
}
