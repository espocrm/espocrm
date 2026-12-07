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

use Espo\Tools\InstanceManager\Util\UrlUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UrlUtilTest extends TestCase
{
    #[DataProvider('resolveProvider')]
    public function testResolve(string $baseUrl, string $url, string $expected): void
    {
        $this->assertSame($expected, UrlUtil::resolve($baseUrl, $url));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function resolveProvider(): array
    {
        return [
            'absolute url kept' => [
                'https://example.com/repo/index.json',
                'https://cdn.example.org/ext.zip',
                'https://cdn.example.org/ext.zip',
            ],
            'relative file' => [
                'https://example.com/repo/index.json',
                'ext.zip',
                'https://example.com/repo/ext.zip',
            ],
            'relative subdirectory' => [
                'https://example.com/repo/index.json',
                'packages/ext-1.0.0.zip',
                'https://example.com/repo/packages/ext-1.0.0.zip',
            ],
            'base with trailing slash' => [
                'https://example.com/repo/',
                'ext.zip',
                'https://example.com/repo/ext.zip',
            ],
            'base without trailing slash' => [
                'https://example.com/repo',
                'ext.zip',
                'https://example.com/ext.zip',
            ],
            'parent directory' => [
                'https://example.com/repo/sub/index.json',
                '../ext.zip',
                'https://example.com/repo/ext.zip',
            ],
            'root relative' => [
                'https://example.com/repo/index.json',
                '/files/ext.zip',
                'https://example.com/files/ext.zip',
            ],
            'protocol relative' => [
                'https://example.com/repo/index.json',
                '//cdn.example.org/ext.zip',
                'https://cdn.example.org/ext.zip',
            ],
            'query kept' => [
                'https://example.com/repo/index.json',
                'ext.zip?v=1',
                'https://example.com/repo/ext.zip?v=1',
            ],
            'base port kept' => [
                'http://localhost:8080/repo/index.json',
                'ext.zip',
                'http://localhost:8080/repo/ext.zip',
            ],
        ];
    }

    /**
     * @param array<string, string> $variables
     */
    #[DataProvider('expandProvider')]
    public function testExpand(string $template, array $variables, string $expected): void
    {
        $this->assertSame($expected, UrlUtil::expand($template, $variables));
    }

    /**
     * @return array<string, array{string, array<string, string>, string}>
     */
    public static function expandProvider(): array
    {
        return [
            'no placeholders' => [
                'https://example.com/index.json',
                ['name' => 'ext'],
                'https://example.com/index.json',
            ],
            'single' => [
                'https://example.com/{name}.json',
                ['name' => 'ext'],
                'https://example.com/ext.json',
            ],
            'multiple' => [
                'https://example.com/{name}/{version}.zip',
                ['name' => 'ext', 'version' => '1.0.0'],
                'https://example.com/ext/1.0.0.zip',
            ],
            'repeated' => [
                '{name}/{name}',
                ['name' => 'ext'],
                'ext/ext',
            ],
            'missing variable becomes empty' => [
                'https://example.com/{name}.json',
                [],
                'https://example.com/.json',
            ],
            'value is url-encoded' => [
                'https://example.com/{name}',
                ['name' => 'a b/c?d&e'],
                'https://example.com/a%20b%2Fc%3Fd%26e',
            ],
            'underscore and digits in key' => [
                '{package_name2}',
                ['package_name2' => 'x'],
                'x',
            ],
            'invalid key left as is' => [
                '{package-name}',
                ['package-name' => 'x'],
                '{package-name}',
            ],
            'value is not re-expanded' => [
                '{a}{b}',
                ['a' => '{b}', 'b' => 'x'],
                '%7Bb%7Dx',
            ],
        ];
    }
}
