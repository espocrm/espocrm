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

namespace Espo\Tools\FieldManager\ParamValidators;

use Espo\Core\FieldValidation\Validator;
use Espo\Core\FieldValidation\Validator\Data;
use Espo\Core\FieldValidation\Validator\Failure;
use Espo\Core\Name\Field;
use Espo\Core\ORM\Type\FieldType;
use Espo\Core\Utils\FieldUtil;
use Espo\ORM\Defs\Params\FieldParam;
use Espo\ORM\Entity;
use stdClass;

/**
 * @implements Validator<Entity>
 * @internal
 */
class DefaultAttributesValid implements Validator
{
    /** @var string[] */
    private const array LINK_TYPE_LIST = [
        FieldType::LINK,
        FieldType::LINK_ONE,
        FieldType::LINK_PARENT,
        FieldType::FILE,
        FieldType::IMAGE,
    ];

    /** @var string[] */
    private const array LINK_MULTIPLE_TYPE_LIST = [
        FieldType::LINK_MULTIPLE,
        FieldType::ATTACHMENT_MULTIPLE,
    ];

    public function __construct(
        private FieldUtil $fieldUtil,
    ) {}

    public function validate(Entity $entity, string $field, Data $data): ?Failure
    {
        $map = $entity->get($field);

        if ($map === null) {
            return null;
        }

        if (!$map instanceof stdClass) {
            return Failure::create();
        }

        $name = $entity->get(Field::NAME);
        $type = $entity->get(FieldParam::TYPE);

        $attributeList = $this->fieldUtil->getFieldTypeAttributeList($type, $name);

        foreach (get_object_vars($map) as $attribute => $value) {
            if (!in_array($attribute, $attributeList, true)) {
                return Failure::create();
            }

            if (!$this->isValueValid($name, $type, $attribute, $value)) {
                return Failure::create();
            }
        }

        return null;
    }

    private function isValueValid(string $name, string $type, string $attribute, mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (in_array($type, self::LINK_TYPE_LIST)) {
            return is_string($value);
        }

        if (!in_array($type, self::LINK_MULTIPLE_TYPE_LIST)) {
            return true;
        }

        if ($attribute === $name . 'Ids') {
            return is_array($value) && $this->areStrings($value);
        }

        return $value instanceof stdClass && $this->areStringsOrNull(get_object_vars($value));
    }

    /**
     * @param array<int, mixed> $values
     */
    private function areStrings(array $values): bool
    {
        return array_all($values, fn ($value) => is_string($value));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function areStringsOrNull(array $values): bool
    {
        return array_all($values, fn ($value) => $value === null || is_string($value));
    }
}
