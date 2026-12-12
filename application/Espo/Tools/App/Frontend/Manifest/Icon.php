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

namespace Espo\Tools\App\Frontend\Manifest;

use JsonSerializable;
use stdClass;

readonly class Icon implements JsonSerializable
{
    /**
     * @param string $src A source URL.
     * @param ?string $sizes Sizes. E.g. `196x196`, `any`.
     * @param ?string $type A MIME type.
     * @param ?string $purpose A purpose. E.g. `any`, `maskable`, `monochrome`.
     */
    public function __construct(
        public string $src,
        public ?string $sizes = null,
        public ?string $type = null,
        public ?string $purpose = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        $data = [
            'src' => $this->src,
            'sizes' => $this->sizes,
            'type' => $this->type,
            'purpose' => $this->purpose,
        ];

        return (object) array_filter($data, fn ($value) => $value !== null);
    }
}
