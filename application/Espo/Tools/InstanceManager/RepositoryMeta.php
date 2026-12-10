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

namespace Espo\Tools\InstanceManager;

readonly class RepositoryMeta
{
    /**
     * @param ?string[] $owns
     * @param array<string, mixed> $params
     */
    public function __construct(
        public string $name,
        public string $type,
        public string $url,
        public ?array $owns = null,
        public array $params = [],
    ) {}

    /**
     * Whether all values are the same. The order of `owns` does not matter.
     */
    public function equals(self $other): bool
    {
        return
            $this->name === $other->name &&
            $this->url === $other->url &&
            $this->type === $other->type &&
            $this->params === $other->params &&
            self::ownsAreSame($this->owns, $other->owns);
    }

    /**
     * @param ?string[] $owns1
     * @param ?string[] $owns2
     */
    private static function ownsAreSame(?array $owns1, ?array $owns2): bool
    {
        if ($owns1 === null || $owns2 === null) {
            return $owns1 === $owns2;
        }

        return
            array_diff($owns1, $owns2) === [] &&
            array_diff($owns2, $owns1) === [];
    }
}
