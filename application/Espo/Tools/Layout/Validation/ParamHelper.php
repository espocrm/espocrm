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
use stdClass;

/**
 * @internal
 */
class ParamHelper
{
    /** @var array<string, ParamType> */
    public const array PANEL_PARAM_MAP = [
        'name' => ParamType::string,
        'disabled' => ParamType::boolean,
        'index' => ParamType::number,
        'order' => ParamType::number,
        'hidden' => ParamType::boolean,
        'style' => ParamType::style,
        'sticked' => ParamType::boolean,
        'dynamicLogicVisible' => ParamType::separatelyValidated,
        'dynamicLogicStyled' => ParamType::separatelyValidated,
        'tabBreak' => ParamType::boolean,
        'tabLabel' => ParamType::string,
        'select' => ParamType::boolean,
        'create' => ParamType::boolean,
    ];

    /** @var string[] */
    private const array ALIGN_LIST = [
        'left',
        'right',
    ];

    /** @var string[] */
    private const array STYLE_LIST = [
        'default',
        'success',
        'danger',
        'warning',
        'info',
        'primary',
    ];

    /**
     * @param array<string, ParamType> $paramMap Allowed parameters.
     * @throws BadRequest
     */
    public static function assertValid(stdClass $item, array $paramMap, string $label): void
    {
        foreach (get_object_vars($item) as $param => $value) {
            $type = $paramMap[$param] ?? null;

            if (!$type) {
                throw new BadRequest("$label: $param is not allowed.");
            }

            if ($value !== null && !self::isValueValid($type, $value)) {
                $requirement = self::getRequirement($type);

                throw new BadRequest("$label: $param must be $requirement.");
            }
        }
    }

    private static function isValueValid(ParamType $type, mixed $value): bool
    {
        return match ($type) {
            ParamType::boolean => is_bool($value),
            ParamType::string => is_string($value),
            ParamType::number => is_int($value) || is_float($value),
            ParamType::align => in_array($value, self::ALIGN_LIST, true),
            ParamType::style => in_array($value, self::STYLE_LIST, true),
            ParamType::separatelyValidated => true,
        };
    }

    private static function getRequirement(ParamType $type): string
    {
        return match ($type) {
            ParamType::boolean => 'a boolean',
            ParamType::string => 'a string',
            ParamType::number => 'a number',
            ParamType::align => 'one of: ' . implode(', ', self::ALIGN_LIST),
            ParamType::style => 'one of: ' . implode(', ', self::STYLE_LIST),
            ParamType::separatelyValidated => 'valid',
        };
    }
}
