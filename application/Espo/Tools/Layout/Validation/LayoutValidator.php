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
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Metadata;
use Espo\Tools\Layout\LayoutName;
use Espo\Tools\Layout\Validation\Validators\DetailValidator;
use Espo\Tools\Layout\Validation\Validators\ListValidator;
use Espo\Tools\Layout\Validation\Validators\NamedItemListValidator;
use Espo\Tools\Layout\Validation\Validators\NameListValidator;
use Espo\Tools\Layout\Validation\Validators\PanelMapValidator;
use Espo\Tools\Layout\Validation\Validators\RelationshipListValidator;

/**
 * @internal
 */
class LayoutValidator
{
    /** @var array<string, class-string<LayoutTypeValidator>> */
    private array $validatorClassNameMap = [
        LayoutName::DETAIL => DetailValidator::class,
        LayoutName::DETAIL_SMALL => DetailValidator::class,
        LayoutName::DETAIL_CONVERT => DetailValidator::class,
        LayoutName::LIST => ListValidator::class,
        LayoutName::LIST_SMALL => ListValidator::class,
        LayoutName::KANBAN => ListValidator::class,
        LayoutName::FILTERS => NameListValidator::class,
        LayoutName::MASS_UPDATE => NameListValidator::class,
        LayoutName::RELATIONSHIPS => RelationshipListValidator::class,
        LayoutName::DEFAULT_SIDE_PANEL => NamedItemListValidator::class,
        LayoutName::SIDE_PANELS_DETAIL => PanelMapValidator::class,
        LayoutName::SIDE_PANELS_EDIT => PanelMapValidator::class,
        LayoutName::SIDE_PANELS_DETAIL_SMALL => PanelMapValidator::class,
        LayoutName::SIDE_PANELS_EDIT_SMALL => PanelMapValidator::class,
        LayoutName::BOTTOM_PANELS_DETAIL => PanelMapValidator::class,
        LayoutName::BOTTOM_PANELS_EDIT => PanelMapValidator::class,
        LayoutName::BOTTOM_PANELS_DETAIL_SMALL => PanelMapValidator::class,
        LayoutName::BOTTOM_PANELS_EDIT_SMALL => PanelMapValidator::class,
    ];

    public function __construct(
        private Metadata $metadata,
        private InjectableFactory $injectableFactory,
    ) {}

    /**
     * Layouts of unknown types are not validated.
     *
     * @throws BadRequest
     */
    public function assertValid(string $scope, string $name, mixed $data): void
    {
        $validator = $this->getTypeValidator($scope, $name);

        $validator?->assertValid($data);
    }

    private function getTypeValidator(string $scope, string $name): ?LayoutTypeValidator
    {
        $type = $this->metadata->get("clientDefs.$scope.additionalLayouts.$name.type") ?? $name;

        $className = $this->validatorClassNameMap[$type] ?? null;

        if (!$className) {
            return null;
        }

        return $this->injectableFactory->create($className);
    }
}
