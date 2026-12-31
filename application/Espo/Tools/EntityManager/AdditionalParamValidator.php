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
use Espo\Core\Name\Field;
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
 * Only field types that have a single attribute named as the field are supported.
 *
 * @internal
 */
class AdditionalParamValidator
{
    private const string TYPE_VALID = 'valid';

    private const string STUB_ENTITY_TYPE = 'EntityManagerParams';

    /** @var array<string, string> */
    private const array BUILT_IN_ATTRIBUTE_TYPES = [
        EntityTypeUpdateParams::STREAM => AttributeType::BOOL,
        EntityTypeUpdateParams::DISABLED => AttributeType::BOOL,
        EntityTypeUpdateParams::LABEL_SINGULAR => AttributeType::VARCHAR,
        EntityTypeUpdateParams::LABEL_PLURAL => AttributeType::VARCHAR,
        EntityTypeUpdateParams::STATUS_FIELD => AttributeType::VARCHAR,
        EntityTypeUpdateParams::SORT_BY => AttributeType::VARCHAR,
        EntityTypeUpdateParams::SORT_DIRECTION => AttributeType::VARCHAR,
        EntityTypeUpdateParams::TEXT_FILTER_FIELDS => AttributeType::JSON_ARRAY,
        EntityTypeUpdateParams::FULL_TEXT_SEARCH => AttributeType::BOOL,
        EntityTypeUpdateParams::COUNT_DISABLED => AttributeType::BOOL,
        EntityTypeUpdateParams::KANBAN_VIEW_MODE => AttributeType::BOOL,
        EntityTypeUpdateParams::KANBAN_STATUS_IGNORE_LIST => AttributeType::JSON_ARRAY,
        EntityTypeUpdateParams::PROGRESS_BAR => AttributeType::BOOL,
        EntityTypeUpdateParams::COLOR => AttributeType::VARCHAR,
        EntityTypeUpdateParams::ICON_CLASS => AttributeType::VARCHAR,
    ];

    public function __construct(
        private InjectableFactory $injectableFactory,
        private MetadataProvider $metadataProvider,
        private CheckerClassNameProvider $checkerClassNameProvider,
    ) {}

    /**
     * @param array<string, array{type: string, ...<string, mixed>}> $fieldDefsMap Definitions of additional parameters.
     * @param array<string, mixed> $currentValues
     * @param array<string, mixed> $values
     * @throws ValidationError
     */
    public function assertValid(
        string $entityType,
        array $fieldDefsMap,
        array $currentValues,
        array $values,
    ): void {

        $additionalValues = array_intersect_key($values, $fieldDefsMap);

        foreach ($additionalValues as $param => $value) {
            $attributeType = $this->getAttributeType($fieldDefsMap[$param]);

            if (!$this->isValueTypeAllowed($attributeType, $value)) {
                $failure = new Failure($entityType, $param, self::TYPE_VALID);

                throw ValidationError::create($failure);
            }
        }

        $entity = $this->prepareEntity(
            entityType: $entityType,
            fieldDefsMap: $fieldDefsMap,
            currentValues: $currentValues,
            values: $values,
        );

        $binding = BindingContainerBuilder::create()
            ->bindInstance(Defs::class, $this->createDefs($fieldDefsMap))
            ->build();

        foreach (array_keys($additionalValues) as $param) {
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
    private function createDefs(array $fieldDefsMap): Defs
    {
        $data = [
            self::STUB_ENTITY_TYPE => [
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
     * The order must be the same as in FieldValidationManager.
     *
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
     */
    private function prepareEntity(
        string $entityType,
        array $fieldDefsMap,
        array $currentValues,
        array $values,
    ): BaseEntity {

        $attributes = [
            Field::NAME => [
                AttributeParam::TYPE => AttributeType::VARCHAR,
            ],
        ];

        foreach (self::BUILT_IN_ATTRIBUTE_TYPES as $param => $attributeType) {
            $attributes[$param] = [
                AttributeParam::TYPE => $attributeType,
            ];
        }

        foreach ($fieldDefsMap as $param => $fieldDefs) {
            $attributes[$param] = [
                AttributeParam::TYPE => $this->getAttributeType($fieldDefs),
            ];
        }

        $entity = new BaseEntity(
            entityType: self::STUB_ENTITY_TYPE,
            defs: [
                EntityParam::ATTRIBUTES => $attributes,
            ],
        );

        $entity->set(Field::NAME, $entityType);
        $entity->setMultiple($currentValues);
        $entity->setAsFetched();
        $entity->setMultiple($values);

        return $entity;
    }
}
