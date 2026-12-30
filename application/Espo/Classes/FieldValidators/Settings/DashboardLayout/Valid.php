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

namespace Espo\Classes\FieldValidators\Settings\DashboardLayout;

use Espo\Core\FieldValidation\Validator;
use Espo\Core\FieldValidation\Validator\Data;
use Espo\Core\FieldValidation\Validator\Failure;
use Espo\Entities\DashboardTemplate;
use Espo\Entities\Portal;
use Espo\Entities\Preferences;
use Espo\Entities\Settings;
use Espo\ORM\Entity;
use stdClass;

/**
 * @implements Validator<Settings|Preferences|Portal|DashboardTemplate>
 */
class Valid implements Validator
{
    /** @var string[] */
    private array $numberParamList = [
        'x',
        'y',
        'width',
        'height',
    ];

    public function validate(Entity $entity, string $field, Data $data): ?Failure
    {
        $list = $entity->get($field);

        if (!is_array($list)) {
            return null;
        }

        foreach ($list as $tab) {
            if (!$this->isTabValid($tab)) {
                return Failure::create();
            }
        }

        return null;
    }

    private function isTabValid(mixed $tab): bool
    {
        if (!$tab instanceof stdClass) {
            return false;
        }

        if (!$this->isIdAndNameValid($tab)) {
            return false;
        }

        $layout = $tab->layout ?? [];

        if (!is_array($layout)) {
            return false;
        }

        foreach ($layout as $item) {
            if (!$this->isItemValid($item)) {
                return false;
            }
        }

        return true;
    }

    private function isItemValid(mixed $item): bool
    {
        if (!$item instanceof stdClass) {
            return false;
        }

        if (!$this->isIdAndNameValid($item)) {
            return false;
        }

        foreach ($this->numberParamList as $param) {
            $value = $item->$param ?? null;

            if ($value !== null && !is_numeric($value)) {
                return false;
            }
        }

        return true;
    }

    private function isIdAndNameValid(stdClass $item): bool
    {
        $id = $item->id ?? null;
        $name = $item->name ?? null;

        // The frontend may convert a numeric string ID to a number.
        if ($id !== null && !is_string($id) && !is_int($id)) {
            return false;
        }

        return $name === null || is_string($name);
    }
}
