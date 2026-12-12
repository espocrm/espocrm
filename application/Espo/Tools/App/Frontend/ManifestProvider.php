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

namespace Espo\Tools\App\Frontend;

use Espo\Core\Utils\Client\ManifestUrlProvider;
use Espo\Core\Utils\Config\ApplicationConfig;
use Espo\Core\Utils\Metadata;
use Espo\Tools\App\Frontend\Manifest\Icon;

/**
 * @internal
 */
class ManifestProvider
{
    private const string DISPLAY = 'minimal-ui';

    public function __construct(
        private ApplicationConfig $applicationConfig,
        private Metadata $metadata,
    ) {}

    public function get(): Manifest
    {
        $name = $this->applicationConfig->getApplicationName();
        $rootPath = $this->getRootPath();

        return new Manifest(
            name: $name,
            shortName: $name,
            description: $this->applicationConfig->getApplicationDescription(),
            startUrl: $rootPath,
            scope: $rootPath,
            display: self::DISPLAY,
            icons: $this->getIcons($rootPath),
        );
    }

    private function getRootPath(): string
    {
        $depth = substr_count(ManifestUrlProvider::PATH, '/');

        return str_repeat('../', $depth);
    }

    /**
     * @return Icon[]
     */
    private function getIcons(string $rootPath): array
    {
        /**
         * @var array{
         *     src: string,
         *     sizes?: string,
         *     type?: string,
         *     purpose?: string,
         * }[] $list
         */
        $list = $this->metadata->get('app.client.manifestIconList') ?? [];

        return array_map(
            callback: fn ($item) => new Icon(
                src: $this->prepareSrc($item['src'], $rootPath),
                sizes: $item['sizes'] ?? null,
                type: $item['type'] ?? null,
                purpose: $item['purpose'] ?? null,
            ),
            array: $list,
        );
    }

    private function prepareSrc(string $src, string $rootPath): string
    {
        if (
            str_starts_with($src, '/') ||
            str_starts_with($src, 'http://') ||
            str_starts_with($src, 'https://')
        ) {
            return $src;
        }

        return $rootPath . $src;
    }
}
