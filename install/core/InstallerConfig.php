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

use Espo\Core\Utils\File\Manager as FileManager;

class InstallerConfig
{
    /** @var ?array<string, mixed> */
    private ?array $data = null;

    private FileManager $fileManager;

    private string $configPath = 'install/config.php';

    public function __construct()
    {
        $this->fileManager = new FileManager();
    }

    /**
     * @return array<string, mixed>
     */
    private function loadData(): array
    {
        if (file_exists($this->configPath)) {
            $data = include($this->configPath);

            if (is_array($data)) {
                return $data;
            }
        }

        return [];
    }

    public function get(string $name, mixed $default = []): mixed
    {
        if (!$this->data) {
            $this->data = $this->loadData();
        }

        if (array_key_exists($name, $this->data)) {
            return $this->data[$name];
        }

        return $default;
    }

    /**
     * @param string|array<string, mixed> $name
     */
    public function set(string|array $name, mixed $value = null): void
    {
        if (!is_array($name)) {
            $name = [$name => $value];
        }

        foreach ($name as $key => $value) {
            $this->data[$key] = $value;
        }
    }

    public function save(): bool
    {
        $data = $this->loadData();

        if (is_array($this->data)) {
            foreach ($this->data as $key => $value) {
                $data[$key] = $value;
            }
        }

        try {
            $result = $this->fileManager->putPhpContents($this->configPath, $data);
        } catch (Exception $e) {
            $GLOBALS['log']->warning($e->getMessage());

            $result = false;
        }

        if ($result) {
            $this->data = null;
        }

        return $result;
    }
}
