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

namespace Espo\Tools\InstanceManager\Console;

use Espo\Tools\InstanceManager\Commands\PackageList;
use Espo\Tools\InstanceManager\Commands\PackageRequire;
use Espo\Tools\InstanceManager\Commands\Help;
use Espo\Tools\InstanceManager\Commands\Init;
use Espo\Tools\InstanceManager\Commands\Install;
use Espo\Tools\InstanceManager\Commands\Reinstall;
use Espo\Tools\InstanceManager\Commands\Remove;
use Espo\Tools\InstanceManager\Commands\RepositoryAdd;
use Espo\Tools\InstanceManager\Commands\RepositoryList;
use Espo\Tools\InstanceManager\Commands\RepositoryRemove;
use Espo\Tools\InstanceManager\Commands\RepositorySetToken;
use Espo\Tools\InstanceManager\Commands\RepositoryUpdate;
use Espo\Tools\InstanceManager\Commands\Update;

class CommandRegistry
{
    private const string DESC_FLAG_DRY_RUN = "Shows what would be done without making any changes.";

    /** @var array<string, CommandDefinition> */
    private array $map;

    public function __construct()
    {
        $map = [];

        foreach ($this->createDefinitions() as $definition) {
            $map[$definition->name] = $definition;
        }

        $this->map = $map;
    }

    /**
     * @param string $name A command name in camelCase.
     */
    public function get(string $name): ?CommandDefinition
    {
        return $this->map[lcfirst($name)] ?? null;
    }

    /**
     * @return CommandDefinition[]
     */
    public function getAll(): array
    {
        return array_values($this->map);
    }

    /**
     * @return CommandDefinition[]
     */
    private function createDefinitions(): array
    {
        return [
            new CommandDefinition(
                name: 'help',
                className: Help::class,
                description: "Shows the list of available commands or help for a specific command.",
                arguments: [
                    '[<command>]' => "A command to show help for.",
                ],
                flags: [
                    'help' => "Shows the list of available commands.",
                ],
            ),
            new CommandDefinition(
                name: 'init',
                className: Init::class,
                description: "Creates empty instance and lock files, so that they can be committed before " .
                    "adding anything. Existing files are not changed.",
            ),
            new CommandDefinition(
                name: 'require',
                className: PackageRequire::class,
                description: "Adds extensions to the requirements, updates the lock file and installs them.",
                arguments: [
                    '<name>[:<constraint>]...' =>
                        "One or more extension names with optional version constraints, e.g. 'my-extension:^1.2'. " .
                        "If no constraint is specified, it is determined from the latest stable release.",
                ],
                flags: [
                    'noInstall' => "Updates the requirements and the lock file without installing.",
                    'noUpdate' => "Only updates the requirements, without updating the lock file and installing. " .
                        "The lock file can be synced afterwards with 'update'.",
                    'reinstall' => "Re-installs the specified extensions if they are already installed.",
                    'dryRun' => self::DESC_FLAG_DRY_RUN,
                ],
            ),
            new CommandDefinition(
                name: 'install',
                className: Install::class,
                description: "Installs extensions from the lock file. If there is no lock file, it is created " .
                    "from the requirements.",
                flags: [
                    'dryRun' => self::DESC_FLAG_DRY_RUN,
                ],
            ),
            new CommandDefinition(
                name: 'remove',
                className: Remove::class,
                description: "Removes extensions from the requirements and the lock file and uninstalls them.",
                arguments: [
                    '<name>...' => "One or more extension names.",
                ],
                flags: [
                    'noInstall' => "Updates the requirements and the lock file without uninstalling.",
                    'dryRun' => self::DESC_FLAG_DRY_RUN,
                ],
            ),
            new CommandDefinition(
                name: 'update',
                className: Update::class,
                description: "Updates extensions to the latest releases satisfying the requirements, " .
                    "updates the lock file and installs the changes.",
                arguments: [
                    '[<name>...]' => 'Extension names to update. If omitted, all extensions are updated.',
                ],
                flags: [
                    'noInstall' => "Updates the lock file without installing or uninstalling.",
                    'dryRun' => self::DESC_FLAG_DRY_RUN,
                ],
            ),
            new CommandDefinition(
                name: 'reinstall',
                className: Reinstall::class,
                description: "Re-installs extensions from the lock file.",
                arguments: [
                    '[<name>...]' => "Extension names to reinstall. If omitted, all locked extensions are reinstalled.",
                ],
                flags: [
                    'dryRun' => self::DESC_FLAG_DRY_RUN,
                ],
            ),
            new CommandDefinition(
                name: 'list',
                className: PackageList::class,
                description: "Lists packages.",
                arguments: [],
            ),
            new CommandDefinition(
                name: 'repository:add',
                className: RepositoryAdd::class,
                description: 'Adds a repository.',
                arguments: [
                    '<name>' => 'A repository name.',
                    '<url>' => 'A repository URL.',
                ],
                options: [
                    'type' => "A repository type: 'espo' (default), 'drop-in-directory' or 'github'. " .
                        "A 'github' repository requires 'owns' with exactly one extension.",
                    'owns' => "A comma-separated list of extensions that will be fetched only from this repository. " .
                        "If omitted, the repository is used for any extension not bound to another repository.",
                ],
            ),
            new CommandDefinition(
                name: 'repository:update',
                className: RepositoryUpdate::class,
                description: "Updates a repository. Only the specified options are changed. " .
                    "The repository keeps its position in the lookup order and its stored token.",
                arguments: [
                    '<name>' => 'A repository name.',
                ],
                options: [
                    'url' => "A new repository URL.",
                    'type' => "A new repository type: 'espo', 'drop-in-directory' or 'github'.",
                    'owns' => "A new comma-separated list of extensions that will be fetched only from this " .
                        "repository. An empty value removes the restriction.",
                ],
            ),
            new CommandDefinition(
                name: 'repository:remove',
                className: RepositoryRemove::class,
                description: 'Removes a repository and its stored token.',
                arguments: [
                    '<name>' => "A repository name.",
                ],
            ),
            new CommandDefinition(
                name: 'repository:list',
                className: RepositoryList::class,
                description: "Lists repositories.",
            ),
            new CommandDefinition(
                name: 'repository:set-token',
                className: RepositorySetToken::class,
                description: "Stores an access token for a repository.",
                arguments: [
                    '<name>' => "A repository name.",
                ],
                options: [
                    'token' => "An access token. If omitted, it will be prompted for.",
                ],
            ),
        ];
    }
}
