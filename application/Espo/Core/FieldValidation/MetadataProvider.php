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

namespace Espo\Core\FieldValidation;

use Espo\Core\Utils\Metadata;
use Espo\ORM\Entity;
use stdClass;

/**
 * @internal
 *
 * @since 11.0.0
 */
class MetadataProvider
{
    public function __construct(
        private Metadata $metadata,
    ) {}

    /**
     * @return string[]
     */
    public function getFieldTypeValidationList(string $fieldType): array
    {
        return $this->metadata->get("fields.$fieldType.validationList") ?? [];
    }

    /**
     * @return string[]
     */
    public function getFieldTypeMandatoryValidationList(string $fieldType): array
    {
        return $this->metadata->get("fields.$fieldType.mandatoryValidationList") ?? [];
    }

    public function getFieldTypeAttributeType(string $fieldType): ?string
    {
        return $this->metadata->get("fields.$fieldType.fieldDefs.type");
    }

    /**
     * @return ?class-string
     */
    public function getFieldTypeValidatorClassName(string $fieldType): ?string
    {
        return $this->metadata->get("fields.$fieldType.validatorClassName");
    }

    /**
     * @return array<string, class-string<Validator<Entity>>>
     */
    public function getFieldTypeValidatorClassNameMap(string $fieldType): array
    {
        return $this->metadata->get("fields.$fieldType.validatorClassNameMap") ?? [];
    }

    public function getFieldType(string $entityType, string $field): ?string
    {
        return $this->metadata->get("entityDefs.$entityType.fields.$field.type");
    }

    /**
     * @return ?class-string
     */
    public function getFieldValidatorClassName(string $entityType, string $field): ?string
    {
        return $this->metadata->get("entityDefs.$entityType.fields.$field.validatorClassName");
    }

    /**
     * @return array<string, class-string<Validator<Entity>>>
     */
    public function getFieldValidatorClassNameMap(string $entityType, string $field): array
    {
        return $this->metadata->get("entityDefs.$entityType.fields.$field.validatorClassNameMap") ?? [];
    }

    /**
     * @return class-string<Validator<Entity>>[]
     */
    public function getFieldValidatorClassNameList(string $entityType, string $field): array
    {
        return $this->metadata->get("entityDefs.$entityType.fields.$field.validatorClassNameList") ?? [];
    }

    /**
     * @return ?string[]
     */
    public function getFieldValidationList(string $entityType, string $field): ?array
    {
        return $this->metadata->get("entityDefs.$entityType.fields.$field.validationList");
    }

    /**
     * @return ?string[]
     */
    public function getFieldMandatoryValidationList(string $entityType, string $field): ?array
    {
        return $this->metadata->get("entityDefs.$entityType.fields.$field.mandatoryValidationList");
    }

    /**
     * @return string[]
     */
    public function getFieldSuppressValidationList(string $entityType, string $field): array
    {
        return $this->metadata->get("entityDefs.$entityType.fields.$field.suppressValidationList") ?? [];
    }

    public function hasFieldRequiredLogic(string $entityType, string $field): bool
    {
        return (bool) $this->metadata->get("logicDefs.$entityType.fields.$field.required");
    }

    /**
     * @return ?stdClass[]
     */
    public function getFieldRequiredConditionGroup(string $entityType, string $field): ?array
    {
        $group = $this->metadata->getObjects("logicDefs.$entityType.fields.$field.required.conditionGroup");

        if (!is_array($group)) {
            return null;
        }

        return $group;
    }
}
