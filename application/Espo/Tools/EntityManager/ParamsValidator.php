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

namespace Espo\Tools\EntityManager;

use Espo\Core\Binding\BindingContainer;
use Espo\Core\Binding\BindingContainerBuilder;
use Espo\Core\FieldValidation\CheckerClassNameProvider;
use Espo\Core\FieldValidation\Exceptions\ValidationError;
use Espo\Core\FieldValidation\Failure;
use Espo\Core\FieldValidation\MetadataProvider;
use Espo\Core\FieldValidation\Validator;
use Espo\Core\FieldValidation\Validator\Data;
use Espo\Core\InjectableFactory;
use Espo\ORM\BaseEntity;
use Espo\ORM\Defs;
use Espo\ORM\Defs\Params\AttributeParam;
use Espo\ORM\Defs\Params\EntityParam;
use Espo\ORM\Defs\Params\FieldParam;
use Espo\ORM\Entity;
use Espo\ORM\Metadata as OrmMetadata;
use Espo\ORM\MetadataDataProvider;
use Espo\ORM\Type\AttributeType;
use stdClass;

/**
 * Validates parameters described with field definitions.
 * Only field types that have a single attribute named as the field are supported.
 * Only values that have definitions are validated.
 *
 * @internal
 */
class ParamsValidator
{
    private const string TYPE_VALID = 'valid';

    public function __construct(
        private InjectableFactory $injectableFactory,
        private MetadataProvider $metadataProvider,
        private CheckerClassNameProvider $checkerClassNameProvider,
    ) {}

    /**
     * Validate.
     *
     * @param string $entityType An entity type to be used in a failure.
     * @param array<string, array{type: string, ...<string, mixed>}> $fieldDefsMap
     * @param array<string, mixed> $currentValues Current values.
     * @param array<string, mixed> $values New values.
     * @param array<string, string> $extraAttributeTypes Types of attributes that do not have definitions
     *     but should be available in the stub entity.
     * @throws ValidationError
     */
    public function assertValid(
        string $entityType,
        string $stubEntityType,
        array $fieldDefsMap,
        array $currentValues,
        array $values,
        array $extraAttributeTypes = [],
    ): void {

        $validatedValues = array_intersect_key($values, $fieldDefsMap);

        foreach ($validatedValues as $param => $value) {
            $attributeType = $this->getAttributeType($fieldDefsMap[$param]);

            if (!$this->isValueTypeAllowed($attributeType, $value)) {
                $failure = new Failure($entityType, $param, self::TYPE_VALID);

                throw ValidationError::create($failure);
            }
        }

        $entity = $this->prepareEntity(
            stubEntityType: $stubEntityType,
            fieldDefsMap: $fieldDefsMap,
            currentValues: $currentValues,
            values: $values,
            extraAttributeTypes: $extraAttributeTypes,
        );

        $binding = BindingContainerBuilder::create()
            ->bindInstance(Defs::class, $this->createDefs($stubEntityType, $fieldDefsMap))
            ->build();

        foreach (array_keys($validatedValues) as $param) {
            $failedType = $this->validateParam(
                param: $param,
                fieldDefs: $fieldDefsMap[$param],
                entity: $entity,
                data: (object) $values,
                binding: $binding,
            );

            if ($failedType !== null) {
                $failure = new Failure($entityType, $param, $failedType);

                throw ValidationError::create($failure);
            }
        }
    }

    /**
     * @param array{type: string, ...<string, mixed>} $fieldDefs
     * @return ?string A failed validation type.
     */
    private function validateParam(
        string $param,
        array $fieldDefs,
        BaseEntity $entity,
        stdClass $data,
        BindingContainer $binding,
    ): ?string {

        $checker = $this->createChecker($fieldDefs, $binding);

        $validationMap = $this->getValidationMap($fieldDefs);
        $validators = $this->createValidators($fieldDefs, array_keys($validationMap), $binding);

        foreach ($validationMap as $type => $validationValue) {
            $isValid = $this->check(
                validator: $validators[$type] ?? null,
                checker: $checker,
                entity: $entity,
                data: $data,
                param: $param,
                type: $type,
                validationValue: $validationValue,
            );

            if (!$isValid) {
                return $type;
            }
        }

        return null;
    }

    /**
     * @param array{type: string, ...<string, mixed>} $fieldDefs
     */
    private function getAttributeType(array $fieldDefs): string
    {
        $fieldType = $fieldDefs[FieldParam::TYPE];

        return $this->metadataProvider->getFieldTypeAttributeType($fieldType) ?? $fieldType;
    }

    private function isValueTypeAllowed(string $attributeType, mixed $value): bool
    {
        if ($attributeType === AttributeType::BOOL) {
            return is_bool($value);
        }

        if ($value === null) {
            return true;
        }

        return match ($attributeType) {
            AttributeType::VARCHAR, AttributeType::TEXT => is_string($value),
            AttributeType::INT => is_int($value),
            AttributeType::FLOAT => is_int($value) || is_float($value),
            default => true,
        };
    }

    /**
     * @param array{type: string, ...<string, mixed>} $fieldDefs
     */
    private function createChecker(array $fieldDefs, BindingContainer $binding): ?object
    {
        $className = $this->checkerClassNameProvider->getForFieldType($fieldDefs[FieldParam::TYPE]);

        if (!$className) {
            return null;
        }

        return $this->injectableFactory->createWithBinding($className, $binding);
    }

    /**
     * @param array{type: string, ...<string, mixed>} $fieldDefs
     * @param string[] $typeList
     * @return array<string, Validator<Entity>>
     */
    private function createValidators(array $fieldDefs, array $typeList, BindingContainer $binding): array
    {
        $fieldType = $fieldDefs[FieldParam::TYPE];

        /** @var array<string, class-string<Validator<Entity>>> $classNameMap */
        $classNameMap = array_merge(
            $this->metadataProvider->getFieldTypeValidatorClassNameMap($fieldType),
            $fieldDefs['validatorClassNameMap'] ?? [],
        );

        $validators = [];

        foreach ($typeList as $type) {
            $className = $classNameMap[$type] ?? null;

            if ($className) {
                $validators[$type] = $this->injectableFactory->createWithBinding($className, $binding);
            }
        }

        return $validators;
    }

    /**
     * @param array<string, array{type: string, ...<string, mixed>}> $fieldDefsMap
     */
    private function createDefs(string $stubEntityType, array $fieldDefsMap): Defs
    {
        $data = [
            $stubEntityType => [
                EntityParam::FIELDS => $fieldDefsMap,
            ],
        ];

        $dataProvider = new class ($data) implements MetadataDataProvider {
            /**
             * @param array<string, mixed> $data
             */
            public function __construct(
                private array $data,
            ) {}

            public function get(): array
            {
                return $this->data;
            }
        };

        $ormMetadata = new OrmMetadata($dataProvider);

        return $ormMetadata->getDefs();
    }

    /**
     * @param array{type: string, ...<string, mixed>} $fieldDefs
     * @return array<string, mixed>
     */
    private function getValidationMap(array $fieldDefs): array
    {
        $fieldType = $fieldDefs[FieldParam::TYPE];

        /** @var string[] $list */
        $list = $fieldDefs['validationList'] ??
            $this->metadataProvider->getFieldTypeValidationList($fieldType);

        /** @var string[] $mandatoryList */
        $mandatoryList = $fieldDefs['mandatoryValidationList'] ??
            $this->metadataProvider->getFieldTypeMandatoryValidationList($fieldType);

        $map = [];

        foreach (array_merge($list, $mandatoryList) as $type) {
            $validationValue = $fieldDefs[$type] ?? null;

            if (in_array($type, $mandatoryList) || ($validationValue !== null && $validationValue !== false)) {
                $map[$type] = $validationValue;
            }
        }

        return $map;
    }

    /**
     * @param ?Validator<Entity> $validator
     */
    private function check(
        ?Validator $validator,
        ?object $checker,
        BaseEntity $entity,
        stdClass $data,
        string $param,
        string $type,
        mixed $validationValue,
    ): bool {

        if ($validator && $validator->validate($entity, $param, new Data($data))) {
            return false;
        }

        if (!$checker) {
            return true;
        }

        $methodName = 'check' . ucfirst($type);

        if (
            method_exists($checker, $methodName) &&
            !$checker->$methodName($entity, $param, $validationValue)
        ) {
            return false;
        }

        $rawMethodName = 'rawCheck' . ucfirst($type);

        if (
            method_exists($checker, $rawMethodName) &&
            !$checker->$rawMethodName($data, $param, $validationValue)
        ) {
            return false;
        }

        return true;
    }

    /**
     * @param array<string, array{type: string, ...<string, mixed>}> $fieldDefsMap
     * @param array<string, mixed> $currentValues
     * @param array<string, mixed> $values
     * @param array<string, string> $extraAttributeTypes
     */
    private function prepareEntity(
        string $stubEntityType,
        array $fieldDefsMap,
        array $currentValues,
        array $values,
        array $extraAttributeTypes,
    ): BaseEntity {

        $attributes = array_map(fn ($attributeType) => [AttributeParam::TYPE => $attributeType], $extraAttributeTypes);

        foreach ($fieldDefsMap as $param => $fieldDefs) {
            $attributes[$param] = [
                AttributeParam::TYPE => $this->getAttributeType($fieldDefs),
            ];
        }

        $entity = new BaseEntity(
            entityType: $stubEntityType,
            defs: [
                EntityParam::ATTRIBUTES => $attributes,
            ],
        );

        $entity->setMultiple($currentValues);
        $entity->setAsFetched();
        $entity->setMultiple($values);

        return $entity;
    }
}
