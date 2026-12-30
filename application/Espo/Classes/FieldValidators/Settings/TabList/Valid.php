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

namespace Espo\Classes\FieldValidators\Settings\TabList;

use Espo\Core\FieldValidation\Validator;
use Espo\Core\FieldValidation\Validator\Data;
use Espo\Core\FieldValidation\Validator\Failure;
use Espo\Entities\Portal;
use Espo\Entities\Preferences;
use Espo\Entities\Settings;
use Espo\ORM\Entity;
use stdClass;

/**
 * @implements Validator<Settings|Preferences|Portal>
 */
class Valid implements Validator
{
    private const string TYPE_GROUP = 'group';
    private const string TYPE_DIVIDER = 'divider';
    private const string TYPE_URL = 'url';

    /** @var string[] */
    private array $stringParamList = [
        'text',
        'url',
        'color',
        'iconClass',
        'aclScope',
    ];

    public function validate(Entity $entity, string $field, Data $data): ?Failure
    {
        $list = $entity->get($field);

        if (!is_array($list)) {
            return null;
        }

        foreach ($list as $item) {
            if (
                !$this->isItemValid($item) &&
                !$this->isGroupValid($item)
            ) {
                return Failure::create();
            }
        }

        return null;
    }

    private function isItemValid(mixed $item): bool
    {
        if (is_string($item)) {
            return true;
        }

        if (!$item instanceof stdClass) {
            return false;
        }

        $type = $item->type ?? null;

        if (!in_array($type, [self::TYPE_DIVIDER, self::TYPE_URL])) {
            return false;
        }

        return $this->areParamsValid($item);
    }

    private function isGroupValid(mixed $item): bool
    {
        if (!$item instanceof stdClass) {
            return false;
        }

        // Items without a type are treated as groups.
        $type = $item->type ?? self::TYPE_GROUP;

        if ($type !== self::TYPE_GROUP) {
            return false;
        }

        $itemList = $item->itemList ?? [];

        if (!is_array($itemList)) {
            return false;
        }

        foreach ($itemList as $subItem) {
            if (!$this->isItemValid($subItem)) {
                return false;
            }
        }

        return $this->areParamsValid($item);
    }

    private function areParamsValid(stdClass $item): bool
    {
        foreach ($this->stringParamList as $param) {
            $value = $item->$param ?? null;

            if ($value !== null && !is_string($value)) {
                return false;
            }
        }

        return true;
    }
}
