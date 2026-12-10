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

namespace Espo\Tools\InstanceManager\Util;

use Composer\Semver\Semver;
use Espo\Core\Utils\Config\SystemConfig;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Release\Requirements;

class RequirementsUtil
{
    private const string DEV_VERSION = '@@version';

    public function __construct(
        private SystemConfig $systemConfig,
        private PhpVersionProvider $phpVersionProvider,
    ) {}

    public function check(Requirements $requirements): bool
    {
        if (!$this->checkEspo($requirements)) {
            return false;
        }

        if (!$this->checkPhp($requirements)) {
            return false;
        }

        if (!$this->checkDependencies($requirements)) {
            return false;
        }

        return true;
    }

    public function checkEspo(Requirements $requirements): bool
    {
        return
            $this->systemConfig->getVersion() === self::DEV_VERSION ||
            Semver::satisfies($this->systemConfig->getVersion(), $requirements->espo);
    }

    public function checkPhp(Requirements $requirements): bool
    {
        return Semver::satisfies($this->phpVersionProvider->get(), $requirements->php);
    }

    /**
     * Not supported currently.
     *
     * @todo Consider supporting
     */
    public function checkDependencies(Requirements $requirements): bool
    {
        return true;
    }

    /**
     * @param Release[] $releases Releases.
     * @return string[] Problems.
     */
    public static function massCheckDependencies(array $releases): array
    {
        $problems = [];

        $map = array_column($releases, null, 'name');

        foreach ($releases as $release) {
            foreach ($release->requirements->dependencies as $depName => $constraint) {
                $depRelease = $map[$depName] ?? null;

                if (!$depRelease) {
                    $problems[] =
                        "'$release->name' $release->version requires '$depName' $constraint, " .
                        "which is missing. Add it with `bin/instance require $depName`, " .
                        "or run update if it is already required.";

                    continue;
                }

                if (!Semver::satisfies($depRelease->version, $constraint)) {
                    $problems[] =
                        "'$release->name' $release->version requires '$depName' $constraint, " .
                        "but $depRelease->version is selected.";
                }
            }
        }

        return $problems;
    }
}
