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

use Espo\Core\FieldValidation\Exceptions\ValidationError;
use Espo\Core\Name\Field;
use Espo\ORM\Type\AttributeType;

/**
 * @internal
 */
class AdditionalParamValidator
{
    private const string STUB_ENTITY_TYPE = 'EntityTypeManagerParams';

    /** @var array<string, string> */
    private const array EXTRA_ATTRIBUTE_TYPES = [
        Field::NAME => AttributeType::VARCHAR,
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
        private ParamsValidator $paramsValidator,
    ) {}

    /**
     * @param array<string, array{type: string, ...<string, mixed>}> $fieldDefsMap Additional parameters.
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

        $currentValues = [...$currentValues, Field::NAME => $entityType];

        $this->paramsValidator->assertValid(
            entityType: $entityType,
            stubEntityType: self::STUB_ENTITY_TYPE,
            fieldDefsMap: $fieldDefsMap,
            currentValues: $currentValues,
            values: $values,
            extraAttributeTypes: self::EXTRA_ATTRIBUTE_TYPES,
        );
    }
}
