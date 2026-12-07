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

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use LogicException;
use RuntimeException;

class UrlUtil
{
    /**
     * Resolves a URL against a base URL (RFC 3986). Absolute URLs are returned as is.
     */
    public static function resolve(string $baseUrl, string $url): string
    {
        return (string) UriResolver::resolve(new Uri($baseUrl), new Uri($url));
    }

    /**
     * @param array<string, string> $variables
     */
    public static function expand(string $template, array $variables): string
    {
        return preg_replace_callback(
            pattern: '/\{([A-Za-z0-9_]+)}/',
            callback: fn (array $m) => rawurlencode(($variables[$m[1]] ?? '')),
            subject: $template,
        ) ?? throw new LogicException();
    }

    public static function urlToFilePath(string $url): string
    {
        $uri = new Uri($url);

        if ($uri->getScheme() !== 'file') {
            throw new LogicException("Non-file URL '$url'.");
        }

        $host = strtolower($uri->getHost());

        if ($host !== '' && $host !== 'localhost') {
            throw new RuntimeException("Not supported host '$host' in file URL.");
        }

        $path = rawurldecode($uri->getPath());

        if ($path === '' || str_contains($path, "\0")) {
            throw new RuntimeException("Bad file URL '$url'.");
        }

        return $path;
    }
}
