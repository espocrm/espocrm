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

use Espo\Tools\InstanceManager\Release\Requirements;
use Espo\Tools\InstanceManager\Util\ManifestRequirementsUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ManifestRequirementsUtilTest extends TestCase
{
    public function testDefaults(): void
    {
        $this->assertEquals(new Requirements('*', '*', []), ManifestRequirementsUtil::fromManifest((object) [], 'x'));
    }

    public function testFromManifest(): void
    {
        $requirements = ManifestRequirementsUtil::fromManifest(
            (object) [
                'acceptableVersions' => ['>=9.0 <9.2', '>=9.3'],
                'php' => '>=8.3',
                'dependencies' => (object) [
                    'Other Ext' => '^1.0',
                    'third' => ['^1.0', '^2.0'],
                ],
            ],
            'manifest.json'
        );

        $this->assertEquals(
            new Requirements(
                espo: '>=9.0 <9.2 || >=9.3',
                php: '>=8.3',
                dependencies: ['other-ext' => '^1.0', 'third' => '^1.0 || ^2.0'],
            ),
            $requirements
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidProvider(): array
    {
        return [
            'acceptableVersions number' => [['acceptableVersions' => 9], 'acceptableVersions'],
            'php list with number' => [['php' => [8]], 'php'],
            'dependencies not object' => [['dependencies' => ['a']], 'dependencies'],
            'dependency null' => [['dependencies' => (object) ['a' => null]], 'dependencies'],
            'dependency number' => [['dependencies' => (object) ['a' => 1]], 'dependencies'],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('invalidProvider')]
    public function testInvalid(array $data, string $key): void
    {
        $this->expectException(RuntimeException::class);
        // The key and the source are included.
        $this->expectExceptionMessage("Bad '$key' in 'my-file'.");

        ManifestRequirementsUtil::fromManifest((object) $data, 'my-file');
    }
}
