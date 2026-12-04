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

namespace tests\unit\Espo\Core\Upgrades\Util;

use Espo\Core\Upgrades\Util\CanonicalNameUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CanonicalNameUtilTest extends TestCase
{
    private const string FORMAT_PATTERN = '/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/';

    #[DataProvider('asciiProvider')]
    public function testAscii(string $name, string $expected): void
    {
        $this->assertSame($expected, CanonicalNameUtil::toCanonicalName($name));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function asciiProvider(): array
    {
        return [
            'simple' => ['Advanced Pack', 'advanced-pack'],
            'single word' => ['Sales', 'sales'],
            'already canonical' => ['advanced-pack', 'advanced-pack'],
            'surrounding whitespace' => ["  Sales Pack \t\n", 'sales-pack'],
            'mixed case' => ['VoIP Integration', 'voip-integration'],
            'hyphen' => ['Foo-Bar', 'foo-bar'],
            'underscore' => ['foo_bar', 'foo-bar'],
            'dot' => ['Foo.Bar', 'foo-bar'],
            'repeated separators' => ['Foo  --  Bar', 'foo-bar'],
            'punctuation' => ['Foo & Bar (Beta)!', 'foo-bar-beta'],
            'leading and trailing separators' => ['--Foo Bar--', 'foo-bar'],
            'digits inside' => ['Google Integration v2', 'google-integration-v2'],
            'leading digit' => ['1C Integration', 'ext-1c-integration'],
            'digits only' => ['123', 'ext-123'],
        ];
    }

    #[DataProvider('sameExtensionProvider')]
    public function testSameExtension(string $name1, string $name2): void
    {
        $this->assertSame(
            CanonicalNameUtil::toCanonicalName($name1),
            CanonicalNameUtil::toCanonicalName($name2)
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function sameExtensionProvider(): array
    {
        return [
            'case' => ['Foo Bar', 'foo bar'],
            'hyphen vs space' => ['Foo Bar', 'Foo-Bar'],
            'underscore vs space' => ['Foo Bar', 'Foo_Bar'],
            'whitespace' => ['Foo Bar', ' Foo   Bar '],
            'non-ascii surrounding whitespace' => ['Café', ' Café '],
        ];
    }

    public function testNonAsciiWithAsciiPart(): void
    {
        $result = CanonicalNameUtil::toCanonicalName('Café Pack');

        $this->assertMatchesRegularExpression('/^caf-pack-[0-9a-f]{8}$/', $result);
    }

    public function testNonAsciiOnly(): void
    {
        $result = CanonicalNameUtil::toCanonicalName('日本語');

        $this->assertMatchesRegularExpression('/^(ext-)?[0-9a-f]{8}$/', $result);
        $this->assertMatchesRegularExpression(self::FORMAT_PATTERN, $result);
    }

    public function testPunctuationOnly(): void
    {
        $result = CanonicalNameUtil::toCanonicalName('!!!');

        $this->assertMatchesRegularExpression('/^(ext-)?[0-9a-f]{8}$/', $result);
        $this->assertMatchesRegularExpression(self::FORMAT_PATTERN, $result);
    }

    public function testNonAsciiDistinct(): void
    {
        $this->assertNotSame(
            CanonicalNameUtil::toCanonicalName('Café'),
            CanonicalNameUtil::toCanonicalName('Cafè')
        );

        $this->assertNotSame(
            CanonicalNameUtil::toCanonicalName('日本語'),
            CanonicalNameUtil::toCanonicalName('中文')
        );
    }

    public function testDeterministic(): void
    {
        $this->assertSame(
            CanonicalNameUtil::toCanonicalName('日本語 Pack'),
            CanonicalNameUtil::toCanonicalName('日本語 Pack')
        );
    }

    #[DataProvider('formatProvider')]
    public function testFormat(string $name): void
    {
        $this->assertMatchesRegularExpression(self::FORMAT_PATTERN, CanonicalNameUtil::toCanonicalName($name));
    }

    #[DataProvider('formatProvider')]
    public function testIdempotent(string $name): void
    {
        $canonicalName = CanonicalNameUtil::toCanonicalName($name);

        $this->assertSame($canonicalName, CanonicalNameUtil::toCanonicalName($canonicalName));
    }

    /**
     * @return array<int, array{string}>
     */
    public static function formatProvider(): array
    {
        return [
            ['Advanced Pack'],
            ['1C Integration'],
            ['-'],
            ['!!!'],
            ['Café'],
            ['Ünïcödé Ëxtënsïön'],
            ['日本語'],
            ['Пакет'],
            ['😀 Emoji Pack'],
        ];
    }
}
