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

namespace Espo\Core\Utils\File;

use Espo\Core\Utils\Metadata;

class MimeType
{
    public function __construct(private Metadata $metadata)
    {}

    /**
     * @return string[]
     */
    public function getMimeTypeListByExtension(string $extension): array
    {
        $extensionLowerCase = strtolower($extension);

        /** @var string[] */
        return $this->metadata
            ->get(['app', 'file', 'extensionMimeTypeMap', $extensionLowerCase]) ?? [];
    }

    public function getMimeTypeByExtension(string $extension): ?string
    {
        $typeList = $this->getMimeTypeListByExtension($extension);

        return $typeList[0] ?? null;
    }

    public static function matchMimeTypeToAcceptToken(string $mimeType, string $token): bool
    {
        if ($mimeType === $token) {
            return true;
        }

        if (in_array($token, ['audio/*', 'video/*', 'image/*'])) {
            return strpos($mimeType, substr($token, 0, -2)) === 0;
        }

        return false;
    }

    /**
     * @since 11.0.0
     */
    public function isImage(string $mimeType): bool
    {
        return in_array($mimeType, $this->getImageTypeList(), true);
    }

    /**
     * @since 10.1.9
     */
    public static function isScript(string $mimeType): bool
    {
        return preg_match('/javascript|ecmascript|jscript|livescript/i', $mimeType) === 1;
    }

    /**
     * @return string[]
     */
    private function getImageTypeList(): array
    {
        /** @var string[]*/
        return $this->metadata->get('app.image.allowedFileTypeList') ?? [];
    }
}
