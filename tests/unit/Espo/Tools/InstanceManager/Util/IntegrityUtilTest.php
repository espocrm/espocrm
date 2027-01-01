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

use Espo\Tools\InstanceManager\Util\IntegrityUtil;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IntegrityUtilTest extends TestCase
{
    private const string SHA256 = 'sha256-uU0nuZNNPgilLlLX2n2r+sSE7+N6U4DukIj3rOLvzek=';
    private const string SHA384 = 'sha384-/b2OdaZ/KfcBpOBAOF4uI5hjA+oQI5IRr5B/y7g1eLPkF8txzmRu/QgZ3YwIjeG9';
    private const string SHA512 =
        'sha512-MJ7MSJwS1utMxA9QyQLytNDtd+5RGnx6m808qG1M2G+YndNbxf9JlnDaNCVbRbDP2DDoH2Bdz33FVC6TrpzXbw==';

    private const string WRONG_SHA256 = 'sha256-AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
    private const string WRONG_SHA512 =
        'sha512-AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA==';

    private IntegrityUtil $util;
    private string $path;

    protected function setUp(): void
    {
        $this->util = new IntegrityUtil();

        $path = tempnam(sys_get_temp_dir(), 'espo-integrity-test');

        $this->assertIsString($path);

        $this->path = $path;

        file_put_contents($this->path, 'hello world');
    }

    protected function tearDown(): void
    {
        if (file_exists($this->path)) {
            unlink($this->path);
        }
    }

    public function testComputeDefaultsToSha512(): void
    {
        $this->assertSame(self::SHA512, $this->util->compute($this->path));
    }

    #[DataProvider('algorithmProvider')]
    public function testCompute(string $algorithm, string $expected): void
    {
        $this->assertSame($expected, $this->util->compute($this->path, $algorithm));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function algorithmProvider(): array
    {
        return [
            'sha256' => ['sha256', self::SHA256],
            'sha384' => ['sha384', self::SHA384],
            'sha512' => ['sha512', self::SHA512],
        ];
    }

    /** @noinspection PhpUnusedParameterInspection */
    #[DataProvider('algorithmProvider')]
    public function testVerifyValid(string $algorithm, string $integrity): void
    {
        $this->assertTrue($this->util->verify($this->path, $integrity));
    }

    #[DataProvider('algorithmProvider', false)]
    public function testVerifyComputedRoundTrip(string $algorithm): void
    {
        $integrity = $this->util->compute($this->path, $algorithm);

        $this->assertTrue($this->util->verify($this->path, $integrity));
    }

    public function testVerifyWrongDigest(): void
    {
        $this->assertFalse($this->util->verify($this->path, self::WRONG_SHA512));
    }

    public function testVerifyModifiedFile(): void
    {
        $integrity = $this->util->compute($this->path);

        file_put_contents($this->path, 'hello world!');

        $this->assertFalse($this->util->verify($this->path, $integrity));
    }

    #[DataProvider('unusableIntegrityProvider')]
    public function testVerifyUnusableIntegrity(string $integrity): void
    {
        $this->assertFalse($this->util->verify($this->path, $integrity));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unusableIntegrityProvider(): array
    {
        $md5 = 'md5-' . base64_encode(md5('hello world', true));
        $sha1 = 'sha1-' . base64_encode(sha1('hello world', true));

        return [
            'empty' => [''],
            'whitespace only' => [" \t\n "],
            'unsupported md5' => [$md5],
            'unsupported sha1' => [$sha1],
            'no separator' => ['sha512'],
            'empty digest' => ['sha512-'],
            'uppercase algorithm' => [strtoupper(substr(self::SHA512, 0, 6)) . substr(self::SHA512, 6)],
            'raw digest without algorithm' => [substr(self::SHA512, 7)],
        ];
    }

    public function testVerifyIgnoresOptions(): void
    {
        $this->assertTrue($this->util->verify($this->path, self::SHA512 . '?some-option'));
    }

    public function testVerifyTrimsAndSplitsOnAnyWhitespace(): void
    {
        $integrity = "\n  " . self::WRONG_SHA512 . "\t\n" . self::SHA512 . "  \n";

        $this->assertTrue($this->util->verify($this->path, $integrity));
    }

    public function testVerifyAnyDigestOfSameAlgorithmMatches(): void
    {
        $integrity = self::WRONG_SHA512 . ' ' . self::SHA512;

        $this->assertTrue($this->util->verify($this->path, $integrity));
    }

    public function testVerifyUsesStrongestAlgorithmOnly(): void
    {
        // A valid weaker digest does not compensate for an invalid stronger one.
        $integrity = self::SHA256 . ' ' . self::SHA384 . ' ' . self::WRONG_SHA512;

        $this->assertFalse($this->util->verify($this->path, $integrity));
    }

    public function testVerifyStrongestAlgorithmValidWeakerInvalid(): void
    {
        $integrity = self::WRONG_SHA256 . ' ' . self::SHA384;

        $this->assertTrue($this->util->verify($this->path, $integrity));
    }

    public function testVerifyIgnoresUnsupportedAlgorithms(): void
    {
        $integrity = 'md5-AAA== ' . self::SHA256 . ' foo-bar';

        $this->assertTrue($this->util->verify($this->path, $integrity));
    }
}
