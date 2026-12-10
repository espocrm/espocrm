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

namespace tests\unit\Espo\Tools\InstanceManager\Repository\Github;

use Espo\Tools\InstanceManager\Repository\Github\GitHubUrl;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GitHubUrlTest extends TestCase
{
    public function testParse(): void
    {
        $url = GitHubUrl::parse('https://GitHub.com/my-org/my.ext_1/');

        $this->assertSame('my-org', $url->owner);
        $this->assertSame('my.ext_1', $url->repo);
        $this->assertSame('my-org/my.ext_1', $url->getPath());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidProvider(): array
    {
        return [
            'http' => ['http://github.com/owner/repo'],
            'other host' => ['https://gitlab.com/owner/repo'],
            'API host' => ['https://api.github.com/owner/repo'],
            'no repo' => ['https://github.com/owner'],
            'extra path' => ['https://github.com/owner/repo/tree/main'],
            '.git' => ['https://github.com/owner/repo.git'],
            'query' => ['https://github.com/owner/repo?tab=readme'],
            'user info' => ['https://user@github.com/owner/repo'],
            'dot dot' => ['https://github.com/owner/..'],
            'port' => ['https://github.com:8443/owner/repo'],
        ];
    }

    #[DataProvider('invalidProvider')]
    public function testInvalid(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        GitHubUrl::parse($url);
    }
}
