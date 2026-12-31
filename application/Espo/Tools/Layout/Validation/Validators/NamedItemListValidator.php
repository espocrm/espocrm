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

namespace Espo\Tools\Layout\Validation\Validators;

use Espo\Core\Exceptions\BadRequest;
use Espo\Tools\Layout\Validation\LayoutTypeValidator;
use Espo\Tools\Layout\Validation\ParamHelper;
use Espo\Tools\Layout\Validation\ParamType;
use stdClass;

/**
 * @internal
 */
class NamedItemListValidator implements LayoutTypeValidator
{
    /** @var array<string, ParamType> */
    private array $paramMap = [
        'name' => ParamType::string,
        'customLabel' => ParamType::string,
    ];

    public function assertValid(mixed $data): void
    {
        if (!is_array($data)) {
            throw new BadRequest("Layout must be a list.");
        }

        foreach ($data as $i => $item) {
            $number = $i + 1;

            $name = $item instanceof stdClass ?
                $item->name ?? null :
                $item;

            if (!is_string($name)) {
                throw new BadRequest("Item $number: must be a string or an object with a string name.");
            }

            if ($item instanceof stdClass) {
                ParamHelper::assertValid($item, $this->paramMap, "Item $number");
            }
        }
    }
}
