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

namespace tests\unit\Espo\Tools\InstanceManager\Util;

use Espo\Core\Console\IO;
use Espo\Tools\InstanceManager\Release;
use Espo\Tools\InstanceManager\Release\Requirements;
use Espo\Tools\InstanceManager\Util\LogUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LogUtilTest extends TestCase
{
    private function createRelease(string $version): Release
    {
        return new Release(
            name: 'my-ext',
            version: $version,
            integrity: null,
            requirements: new Requirements('*', '*'),
        );
    }

    private function createIo(string $expectedLine): IO
    {
        $io = $this->createMock(IO::class);

        $io->expects($this->once())
            ->method('writeLine')
            ->with($expectedLine);

        return $io;
    }

    public function testLogUnregisterRelease(): void
    {
        $io = $this->createIo("Dropping 'my-ext' 1.2.0.");

        LogUtil::logUnregisterRelease($io, $this->createRelease('1.2.0'), false);
    }

    public function testLogUnregisterReleaseDryRun(): void
    {
        $io = $this->createIo("Would drop 'my-ext' 1.2.0.");

        LogUtil::logUnregisterRelease($io, $this->createRelease('1.2.0'), true);
    }

    #[DataProvider('registerProvider')]
    public function testLogRegisterRelease(string $version, ?string $lockedVersion, bool $dryRun, string $expected): void
    {
        $io = $this->createIo($expected);

        $lockedRelease = $lockedVersion !== null ? $this->createRelease($lockedVersion) : null;

        LogUtil::logRegisterRelease($io, $this->createRelease($version), $lockedRelease, $dryRun);
    }

    /**
     * @return array<string, array{string, ?string, bool, string}>
     */
    public static function registerProvider(): array
    {
        return [
            'add' => ['1.0.0', null, false, "Adding 'my-ext' 1.0.0."],
            'add dry run' => ['1.0.0', null, true, "Would add 'my-ext' 1.0.0."],
            'up to date' => ['1.0.0', '1.0.0', false, "'my-ext' 1.0.0 is up to date."],
            'up to date dry run' => ['1.0.0', '1.0.0', true, "'my-ext' 1.0.0 is up to date."],
            'update' => ['1.2.0', '1.0.0', false, "Updating 'my-ext' from 1.0.0 to 1.2.0."],
            'update dry run' => ['1.2.0', '1.0.0', true, "Would update 'my-ext' from 1.0.0 to 1.2.0."],
            'update from pre-release' => ['1.0.0', '1.0.0-beta1', false, "Updating 'my-ext' from 1.0.0-beta1 to 1.0.0."],
            'update numeric order' => ['1.10.0', '1.9.0', false, "Updating 'my-ext' from 1.9.0 to 1.10.0."],
            'downgrade' => ['1.0.0', '1.2.0', false, "Downgrading 'my-ext' from 1.2.0 to 1.0.0."],
            'downgrade dry run' => ['1.0.0', '1.2.0', true, "Would downgrade 'my-ext' from 1.2.0 to 1.0.0."],
        ];
    }
}
