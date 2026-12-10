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

use Composer\Semver\Comparator;
use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\Release;

class LogUtil
{
    public static function logUnregisterRelease(
        IO $io,
        Release $release,
        bool $dryRun,
    ): void {

        $message = !$dryRun ?
            "Dropping '{name}' {version}." :
            "Would drop '{name}' {version}.";

        $message = strtr($message, [
            '{name}' => $release->name,
            '{version}' => $release->version,
        ]);

        $io->writeLine($message);
    }

    public static function logRegisterRelease(
        IO $io,
        Release $release,
        ?Release $lockedRelease,
        bool $dryRun,
    ): void {

        if ($lockedRelease) {
            if (Comparator::equalTo($lockedRelease->version, $release->version)) {
                $message = "'{name}' {version} is up to date.";

                $message = strtr($message, [
                    '{name}' => $release->name,
                    '{version}' => $release->version,
                ]);

                $io->writeLine($message);

                return;
            }

            if (Comparator::greaterThan($lockedRelease->version, $release->version)) {
                $message = !$dryRun ?
                    "Downgrading '{name}' from {from} to {to}." :
                    "Would downgrade '{name}' from {from} to {to}.";
            } else {
                $message = !$dryRun ?
                    "Updating '{name}' from {from} to {to}." :
                    "Would update '{name}' from {from} to {to}.";
            }

            $message = strtr($message, [
                '{name}' => $release->name,
                '{from}' => $lockedRelease->version,
                '{to}' => $release->version,
            ]);
        } else {
            $message = !$dryRun ?
                "Adding '{name}' {version}." :
                "Would add '{name}' {version}.";

            $message = strtr($message, [
                '{name}' => $release->name,
                '{version}' => $release->version,
            ]);
        }

        $io->writeLine($message);
    }
}
