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

namespace Espo\Tools\LinkManager;

/**
 * @since 11.0.0
 */
readonly class LinkCreateParams
{
    /**
     * @param string $foreignLink
     * @param ?string $foreignEntityType Null only for children-to-parent.
     * @param ?string $relationName Only for many-to-many. If not specified, it's generated from entity type names.
     * @param ?string[] $parentEntityTypeList Only for children-to-parent.
     * @param ?string[] $foreignLinkEntityTypeList Only for children-to-parent.
     */
    public function __construct(
        public RelationshipType $type,
        public string $entityType,
        public string $link,
        public string $foreignLink,
        public string $label,
        public string $foreignLabel,
        public ?string $foreignEntityType = null,
        public ?string $relationName = null,
        public bool $linkMultipleField = false,
        public bool $foreignLinkMultipleField = false,
        public bool $audited = false,
        public bool $foreignAudited = false,
        public ?string $layout = null,
        public ?string $foreignLayout = null,
        public ?string $selectFilter = null,
        public ?string $foreignSelectFilter = null,
        public ?array $parentEntityTypeList = null,
        public ?array $foreignLinkEntityTypeList = null,
    ) {}
}
