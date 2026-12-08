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

namespace Espo\Tools\InstanceManager\Repository\Github;

use GuzzleHttp\Psr7\Uri;
use InvalidArgumentException;

/**
 * A GitHub repository URL, e.g. `https://github.com/owner/repo`.
 */
readonly class GitHubUrl
{
    private const string PART_PATTERN = '/^(?!\.{1,2}$)[A-Za-z0-9_.-]+$/';

    private function __construct(
        public string $owner,
        public string $repo,
    ) {}

    /**
     * @throws InvalidArgumentException If not a GitHub repository URL.
     */
    public static function parse(string $url): self
    {
        $uri = new Uri($url);

        $parts = explode('/', trim($uri->getPath(), '/'));

        if (
            $uri->getScheme() !== 'https' ||
            strtolower($uri->getHost()) !== 'github.com' ||
            $uri->getPort() !== null ||
            $uri->getQuery() !== '' ||
            $uri->getFragment() !== '' ||
            $uri->getUserInfo() !== '' ||
            count($parts) !== 2 ||
            str_ends_with($parts[1], '.git') ||
            !preg_match(self::PART_PATTERN, $parts[0]) ||
            !preg_match(self::PART_PATTERN, $parts[1])
        ) {
            $message = "Bad GitHub repository URL '$url'. Expected 'https://github.com/{owner}/{repo}'.";

            throw new InvalidArgumentException($message);
        }

        return new self(
            owner: $parts[0],
            repo: $parts[1],
        );
    }

    public function getPath(): string
    {
        return rawurlencode($this->owner) . '/' . rawurlencode($this->repo);
    }
}
