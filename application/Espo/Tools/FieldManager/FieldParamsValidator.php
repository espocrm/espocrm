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

namespace Espo\Tools\FieldManager;

use Espo\Core\FieldValidation\Exceptions\ValidationError;
use Espo\Core\FieldValidation\Failure;
use Espo\Core\FieldValidation\MetadataProvider;
use Espo\Core\Name\Field;
use Espo\Core\ORM\Type\FieldType;
use Espo\Core\Utils\Metadata;
use Espo\Core\Utils\Util;
use Espo\ORM\Defs\Params\FieldParam;
use Espo\ORM\Type\AttributeType;
use Espo\Tools\DynamicLogic\Exceptions\BadCondition;
use Espo\Tools\DynamicLogic\Item;
use Espo\Tools\EntityManager\ParamsValidator;
use stdClass;

/**
 * @internal
 */
class FieldParamsValidator
{
    private const string STUB_ENTITY_TYPE = 'FieldManagerParams';

    private const string TYPE_VALID = 'valid';

    /** @var string[] */
    private const array LOGIC_PARAM_LIST = [
        FieldParams::DYNAMIC_LOGIC_VISIBLE,
        FieldParams::DYNAMIC_LOGIC_READ_ONLY,
        FieldParams::DYNAMIC_LOGIC_REQUIRED,
        FieldParams::DYNAMIC_LOGIC_INVALID,
        FieldParams::DYNAMIC_LOGIC_READ_ONLY_SAVED,
    ];

    public function __construct(
        private ParamsValidator $paramsValidator,
        private MetadataProvider $metadataProvider,
        private Metadata $metadata,
    ) {}

    /**
     * @param array<string, array{type: string, ...<string, mixed>}> $paramDefsMap
     * @param ?array<string, mixed> $currentValues Null if new.
     * @param array<string, mixed> $values
     * @throws ValidationError
     */
    public function assertValid(
        string $entityType,
        string $field,
        array $paramDefsMap,
        ?array $currentValues,
        array $values,
    ): void {

        $this->assertLogicValid($entityType, $values);

        $paramDefsMap = array_filter($paramDefsMap, fn ($defs) => $this->isTypeSupported($defs[FieldParam::TYPE]));
        $values = array_intersect_key($values, $paramDefsMap);

        if ($currentValues !== null) {
            $values = $this->filterChanged($paramDefsMap, $currentValues, $values);
        }

        $currentValues = array_intersect_key($currentValues ?? [], $paramDefsMap);
        $currentValues[Field::NAME] = $field;

        $this->paramsValidator->assertValid(
            entityType: $entityType,
            stubEntityType: self::STUB_ENTITY_TYPE,
            fieldDefsMap: $paramDefsMap,
            currentValues: $currentValues,
            values: $this->normalizeValues($paramDefsMap, $values),
            extraAttributeTypes: [Field::NAME => AttributeType::VARCHAR],
        );
    }

    /**
     * @param array<string, mixed> $values
     * @throws ValidationError
     */
    private function assertLogicValid(string $entityType, array $values): void
    {
        foreach (self::LOGIC_PARAM_LIST as $param) {
            $logic = $values[$param] ?? null;

            if ($logic !== null && !$this->isLogicValid($logic)) {
                $this->throwLogicNotValid($entityType, $param);
            }
        }

        /** @var array<int, mixed> $options */
        $options = $values[FieldParams::DYNAMIC_LOGIC_OPTIONS] ?? [];

        if (!array_all($options, fn ($item) => $this->isLogicOptionsItemValid($item))) {
            $this->throwLogicNotValid($entityType, FieldParams::DYNAMIC_LOGIC_OPTIONS);
        }
    }

    private function isLogicOptionsItemValid(mixed $item): bool
    {
        // Conditions are not set. The UI allows it.
        if ($item instanceof stdClass && !isset($item->conditionGroup)) {
            return true;
        }

        return $this->isLogicValid($item);
    }

    private function isLogicValid(mixed $logic): bool
    {
        if (!$logic instanceof stdClass) {
            return false;
        }

        $group = $logic->conditionGroup ?? null;

        if (!is_array($group)) {
            return false;
        }

        try {
            Item::fromGroupDefinition($group);
        } catch (BadCondition) {
            return false;
        }

        return true;
    }

    /**
     * @throws ValidationError
     */
    private function throwLogicNotValid(string $entityType, string $param): never
    {
        $failure = new Failure($entityType, $param, self::TYPE_VALID);

        throw ValidationError::create($failure);
    }

    /**
     * Only simple fields are supported.
     */
    private function isTypeSupported(string $type): bool
    {
        return !$this->metadata->get("fields.$type.actualFields");
    }

    /**
     * @param array<string, array{type: string, ...<string, mixed>}> $paramDefsMap
     * @param array<string, mixed> $currentValues
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private function filterChanged(array $paramDefsMap, array $currentValues, array $values): array
    {
        $changedValues = [];

        foreach ($values as $param => $value) {
            $defaultValue = $paramDefsMap[$param][FieldParam::TYPE] === FieldType::BOOL ? false : null;

            $currentValue = array_key_exists($param, $currentValues) ?
                $currentValues[$param] :
                $defaultValue;

            if (!Util::areValuesEqual($currentValue, $value)) {
                $changedValues[$param] = $value;
            }
        }

        return $changedValues;
    }

    /**
     * @param array<string, array{type: string, ...<string, mixed>}> $paramDefsMap
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private function normalizeValues(array $paramDefsMap, array $values): array
    {
        foreach ($values as $param => $value) {
            $type = $paramDefsMap[$param][FieldParam::TYPE];
            $attributeType = $this->metadataProvider->getFieldTypeAttributeType($type) ?? $type;

            if ($attributeType === AttributeType::INT) {
                $values[$param] = $this->normalizeInteger($value);
            }
        }

        return $values;
    }

    private function normalizeInteger(mixed $value): mixed
    {
        if (!is_string($value) && !is_float($value)) {
            return $value;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        if ($integer === false) {
            return $value;
        }

        return $integer;
    }
}
