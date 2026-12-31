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

namespace Espo\Tools\Layout\Validation;

use Espo\Core\Exceptions\BadRequest;
use Espo\Tools\DynamicLogic\Exceptions\BadCondition;
use Espo\Tools\DynamicLogic\Item;
use stdClass;

/**
 * @internal
 */
class PanelLogicHelper
{
    /** @var string[] */
    private const array PARAM_LIST = [
        'dynamicLogicVisible',
        'dynamicLogicStyled',
    ];

    /**
     * @throws BadRequest
     */
    public static function assertValid(stdClass $panel, string $label): void
    {
        foreach (self::PARAM_LIST as $param) {
            $logic = $panel->$param ?? null;

            if ($logic !== null && !self::isLogicValid($logic)) {
                throw new BadRequest("$label: $param is not valid.");
            }
        }
    }

    private static function isLogicValid(mixed $logic): bool
    {
        if (!$logic instanceof stdClass) {
            return false;
        }

        $group = $logic->conditionGroup ?? null;

        if (!is_array($group)) {
            return false;
        }

        if (array_any($group, fn ($item) => !$item instanceof stdClass)) {
            return false;
        }

        try {
            Item::fromGroupDefinition($group);
        } catch (BadCondition) {
            return false;
        }

        return true;
    }
}
