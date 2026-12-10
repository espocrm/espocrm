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

use Espo\Core\Utils\File\Manager;
use Espo\Core\Utils\File\Permission;
use Espo\Core\Utils\System;

class SystemHelper extends System
{
    /** @var array<string, mixed> */
    private $config;
    private string $apiPath;
    private string $modRewriteUrl = '/';
    private string $writableDir = 'data';
    private string $combineOperator = '&&';
    /** @var array<string, array<string, mixed>> */
    private array $writableMap;

    public function __construct()
    {
        $this->config = include('config.php');

        $this->apiPath = $this->config['apiPath'];

        $permission = new Permission(new Manager());
        $this->writableMap = $permission->getWritableMap();
    }

    public function initWritable(): bool
    {
        if (is_writable($this->writableDir)) {
            return true;
        }

        return false;
    }

    public function getWritableDir(): string
    {
        return $this->writableDir;
    }

    public function getBaseUrl(): string
    {
        /** @noinspection HttpUrlsUsage */
        $pageUrl = 'http://';

        if (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] == 'https') {
            $pageUrl = 'https://';
        }

        if (isset($_SERVER['HTTPS']) && $_SERVER["HTTPS"] == 'on') {
            $pageUrl = 'https://';
        }

        if ($_SERVER["SERVER_PORT"] == '443') {
            $pageUrl = 'https://';
        }

        if (in_array($_SERVER["SERVER_PORT"], ['80', '443'])) {
            $pageUrl .= $_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
        } else {
            $pageUrl .= $_SERVER["SERVER_NAME"].":".$_SERVER["SERVER_PORT"].$_SERVER["REQUEST_URI"];
        }

        return str_ireplace('/install/index.php', '', $pageUrl);
    }

    public function getApiPath(): string
    {
        return $this->apiPath;
    }

    public function getModRewriteUrl(): string
    {
        return $this->apiPath . $this->modRewriteUrl;
    }

    /**
     * @param string|string[] $path
     */
    public function getChownCommand($path, bool $isSudo = false, bool $isCd = true): ?string
    {
        $path = empty($path) ? '.' : $path;

        if (is_array($path)) {
            $path = implode(' ', $path);
        }

        $owner = function_exists('posix_getuid') ? posix_getuid() : null;
        $group = function_exists('posix_getegid') ? posix_getegid() : null;

        $sudoStr = $isSudo ? 'sudo ' : '';

        if (empty($owner) || empty($group)) {
            return null;
        }

        $cd = '';

        if ($isCd) {
            $cd = $this->getCd(true);
        }

        return $cd.$sudoStr.'chown -R '.$owner.':'.$group.' '.$path;
    }

    /**
     * @param string|string[] $path
     * @param string|string[] $permissions
     */
    public function getChmodCommand(
        string|array $path,
        string|array $permissions = ['755'],
        bool $isRecursive = true,
        bool $isSudo = false,
        ?bool $isFile = null,
    ): string {

        $path = empty($path) ? '.' : $path;

        if (is_array($path)) {
            $path = implode(' ', $path);
        }

        $sudoStr = $isSudo ? 'sudo ' : '';

        if (is_string($permissions)) {
            $permissions = (array) $permissions;
        }

        if (!isset($isFile) && count($permissions) == 1) {
            if ($isRecursive) {
                return $sudoStr . 'find '. $path .' -type d -exec ' . $sudoStr . 'chmod '. $permissions[0] . ' {} +';
            }

            return $sudoStr . 'chmod '. $permissions[0] .' '. $path;
        }

        $bufPerm = (count($permissions) == 1) ?  array_fill(0, 2, $permissions[0]) : $permissions;

        $commands = [];

        if ($isRecursive) {
            $commands[] = $sudoStr. 'find '.$path.' -type f -exec ' . $sudoStr .'chmod '. $bufPerm[0] .' {} +';
            $commands[] = $sudoStr . 'find '.$path.' -type d -exec ' . $sudoStr . 'chmod '. $bufPerm[1] .' {} +';
        } else {
            if (file_exists($path) && is_file($path)) {
                $commands[] = $sudoStr . 'chmod '. $bufPerm[0] .' '. $path;
            } else {
                $commands[] = $sudoStr . 'chmod '. $bufPerm[1] .' '. $path;
            }
        }

        if (count($permissions) >= 2) {
            return implode(' ' . $this->combineOperator . ' ', $commands);
        }

        if (!$isRecursive) {
            return $commands[0];
        }

        return $isFile ? $commands[0] : $commands[1];
    }

    /**
     * Get permission commands.
     *
     * @param string|array{string|string[], string|string[]} $path A path or a chmod path and a chown path.
     * @param string|string[] $permissions
     */
    public function getPermissionCommands(
        $path,
        $permissions = ['644', '755'],
        bool $isSudo = false,
        ?bool $isFile = null,
        bool $changeOwner = true,
        bool $isCd = true
    ): string {

        if (is_string($path)) {
            $path = array_fill(0, 2, $path);
        }

        [$chmodPath, $chownPath] = $path;

        $commands = [];

        if ($isCd) {
            $commands[] = $this->getCd();
        }

        $chmodPath = (array) $chmodPath;

        $pathList = [];
        $recursivePathList = [];

        foreach ($chmodPath as $pathItem) {
            if (isset($this->writableMap[$pathItem]) && !$this->writableMap[$pathItem]['recursive']) {
                $pathList[] = $pathItem;

                continue;
            }

            $recursivePathList[] = $pathItem;
        }

        if (!empty($pathList)) {
            $commands[] = $this->getChmodCommand(
                path: $pathList,
                permissions: $permissions,
                isRecursive: false,
                isSudo: $isSudo,
                isFile: $isFile,
            );
        }

        if (!empty($recursivePathList)) {
            $commands[] = $this->getChmodCommand(
                path: $recursivePathList,
                permissions: $permissions,
                isSudo: $isSudo,
                isFile: $isFile,
            );
        }

        if ($changeOwner) {
            $chown = $this->getChownCommand(
                path: $chownPath,
                isSudo: $isSudo,
                isCd: false,
            );

            if (isset($chown)) {
                $commands[] = $chown;
            }
        }

        return implode(' ' . $this->combineOperator . ' ', $commands).';';
    }

    protected function getCd(bool $isCombineOperator = false): string
    {
        $cd = 'cd '.$this->getRootDir();

        if ($isCombineOperator) {
            $cd .= ' '.$this->combineOperator.' ';
        }

        return $cd;
    }

    /**
     * @return array<string, string>
     */
    public function getRewriteRules(): array
    {
        return $this->config['rewriteRules'];
    }
}
