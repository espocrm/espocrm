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
 * Only parameters that were set are updated.
 *
 * @since 11.0.0
 */
readonly class LinkUpdateParams
{
    public const string LABEL = 'label';
    public const string FOREIGN_LABEL = 'foreignLabel';
    public const string LINK_MULTIPLE_FIELD = 'linkMultipleField';
    public const string FOREIGN_LINK_MULTIPLE_FIELD = 'foreignLinkMultipleField';
    public const string AUDITED = 'audited';
    public const string FOREIGN_AUDITED = 'foreignAudited';
    public const string LAYOUT = 'layout';
    public const string FOREIGN_LAYOUT = 'foreignLayout';
    public const string SELECT_FILTER = 'selectFilter';
    public const string FOREIGN_SELECT_FILTER = 'foreignSelectFilter';
    public const string PARENT_ENTITY_TYPE_LIST = 'parentEntityTypeList';
    public const string FOREIGN_LINK_ENTITY_TYPE_LIST = 'foreignLinkEntityTypeList';

    /**
     * @param array<string, mixed> $data
     */
    private function __construct(
        public string $entityType,
        public string $link,
        public ?string $foreignEntityType,
        public ?string $foreignLink,
        private array $data = [],
    ) {}

    /**
     * @param ?string $foreignEntityType Null only for children-to-parent.
     * @param ?string $foreignLink Null only for children-to-parent.
     */
    public static function create(
        string $entityType,
        string $link,
        ?string $foreignEntityType = null,
        ?string $foreignLink = null,
    ): self {

        return new self(
            entityType: $entityType,
            link: $link,
            foreignEntityType: $foreignEntityType,
            foreignLink: $foreignLink,
        );
    }

    public function withLabel(string $label): self
    {
        return $this->set(self::LABEL, $label);
    }

    public function withForeignLabel(string $foreignLabel): self
    {
        return $this->set(self::FOREIGN_LABEL, $foreignLabel);
    }

    public function withLinkMultipleField(bool $linkMultipleField): self
    {
        return $this->set(self::LINK_MULTIPLE_FIELD, $linkMultipleField);
    }

    public function withForeignLinkMultipleField(bool $foreignLinkMultipleField): self
    {
        return $this->set(self::FOREIGN_LINK_MULTIPLE_FIELD, $foreignLinkMultipleField);
    }

    public function withAudited(bool $audited): self
    {
        return $this->set(self::AUDITED, $audited);
    }

    public function withForeignAudited(bool $foreignAudited): self
    {
        return $this->set(self::FOREIGN_AUDITED, $foreignAudited);
    }

    /**
     * Null sets the default layout.
     */
    public function withLayout(?string $layout): self
    {
        return $this->set(self::LAYOUT, $layout);
    }

    /**
     * Null sets the default layout.
     */
    public function withForeignLayout(?string $foreignLayout): self
    {
        return $this->set(self::FOREIGN_LAYOUT, $foreignLayout);
    }

    public function withSelectFilter(?string $selectFilter): self
    {
        return $this->set(self::SELECT_FILTER, $selectFilter);
    }

    public function withForeignSelectFilter(?string $foreignSelectFilter): self
    {
        return $this->set(self::FOREIGN_SELECT_FILTER, $foreignSelectFilter);
    }

    /**
     * @param string[] $parentEntityTypeList
     */
    public function withParentEntityTypeList(array $parentEntityTypeList): self
    {
        return $this->set(self::PARENT_ENTITY_TYPE_LIST, $parentEntityTypeList);
    }

    /**
     * @param string[] $foreignLinkEntityTypeList
     */
    public function withForeignLinkEntityTypeList(array $foreignLinkEntityTypeList): self
    {
        return $this->set(self::FOREIGN_LINK_ENTITY_TYPE_LIST, $foreignLinkEntityTypeList);
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->data);
    }

    public function get(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }

    private function set(string $name, mixed $value): self
    {
        $data = $this->data;
        $data[$name] = $value;

        return new self(
            entityType: $this->entityType,
            link: $this->link,
            foreignEntityType: $this->foreignEntityType,
            foreignLink: $this->foreignLink,
            data: $data,
        );
    }
}
