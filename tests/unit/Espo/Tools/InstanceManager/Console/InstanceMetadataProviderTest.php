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

namespace tests\unit\Espo\Tools\InstanceManager\Console;

use Espo\Tools\InstanceManager\Console\CommandRegistry;
use Espo\Tools\InstanceManager\Console\InstanceMetadataProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InstanceMetadataProviderTest extends TestCase
{
    private function createProvider(): InstanceMetadataProvider
    {
        return new InstanceMetadataProvider(new CommandRegistry());
    }

    /**
     * @return array<string, array{string, ?int}>
     */
    public static function maxArgumentCountProvider(): array
    {
        // Names as passed by the command manager.
        return [
            'no arguments' => ['Install', 0],
            'one argument' => ['Repository:remove', 1],
            'two arguments' => ['Repository:add', 2],
            'optional argument' => ['Help', 1],
            'variadic' => ['Remove', null],
            'optional variadic' => ['Update', null],
            'not existing command' => ['notExisting', null],
        ];
    }

    #[DataProvider('maxArgumentCountProvider')]
    public function testGetMaxArgumentCount(string $name, ?int $expected): void
    {
        $this->assertSame($expected, $this->createProvider()->getMaxArgumentCount($name));
    }

    public function testAllowedFlagsAndOptions(): void
    {
        $provider = $this->createProvider();

        $this->assertSame(['dryRun'], $provider->getAllowedFlags('Install'));
        $this->assertSame([], $provider->getAllowedOptions('Install'));

        $this->assertNull($provider->getAllowedFlags('notExisting'));
        $this->assertNull($provider->getAllowedOptions('notExisting'));
    }
}
