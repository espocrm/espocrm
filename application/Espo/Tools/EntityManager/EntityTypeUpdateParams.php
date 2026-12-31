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

use TypeError;

/**
 * Only parameters that were set are updated. Setting null clears a value.
 *
 * @since 11.0.0
 */
readonly class EntityTypeUpdateParams
{
    public const string STREAM = 'stream';
    public const string DISABLED = 'disabled';
    public const string LABEL_SINGULAR = 'labelSingular';
    public const string LABEL_PLURAL = 'labelPlural';
    public const string STATUS_FIELD = 'statusField';
    public const string SORT_BY = 'sortBy';
    public const string SORT_DIRECTION = 'sortDirection';
    public const string TEXT_FILTER_FIELDS = 'textFilterFields';
    public const string FULL_TEXT_SEARCH = 'fullTextSearch';
    public const string COUNT_DISABLED = 'countDisabled';
    public const string KANBAN_VIEW_MODE = 'kanbanViewMode';
    public const string KANBAN_STATUS_IGNORE_LIST = 'kanbanStatusIgnoreList';
    public const string PROGRESS_BAR = 'progressBar';
    public const string COLOR = 'color';
    public const string ICON_CLASS = 'iconClass';

    public const string OPTIMISTIC_CONCURRENCY_CONTROL = 'optimisticConcurrencyControl';

    /**
     * @param array<string, mixed> $data
     */
    private function __construct(
        private array $data = [],
    ) {}

    public static function create(): self
    {
        return new self();
    }

    public function withStream(bool $stream): self
    {
        return $this->set(self::STREAM, $stream);
    }

    public function withDisabled(bool $disabled): self
    {
        return $this->set(self::DISABLED, $disabled);
    }

    public function withLabelSingular(string $labelSingular): self
    {
        return $this->set(self::LABEL_SINGULAR, $labelSingular);
    }

    public function withLabelPlural(string $labelPlural): self
    {
        return $this->set(self::LABEL_PLURAL, $labelPlural);
    }

    public function withStatusField(?string $statusField): self
    {
        return $this->set(self::STATUS_FIELD, $statusField);
    }

    public function withSortBy(string $sortBy): self
    {
        return $this->set(self::SORT_BY, $sortBy);
    }

    /**
     * Applied only along with the sort-by parameter.
     */
    public function withSortDirection(string $sortDirection): self
    {
        return $this->set(self::SORT_DIRECTION, $sortDirection);
    }

    /**
     * @param string[] $textFilterFields
     */
    public function withTextFilterFields(array $textFilterFields): self
    {
        return $this->set(self::TEXT_FILTER_FIELDS, $textFilterFields);
    }

    public function withFullTextSearch(bool $fullTextSearch): self
    {
        return $this->set(self::FULL_TEXT_SEARCH, $fullTextSearch);
    }

    public function withCountDisabled(bool $countDisabled): self
    {
        return $this->set(self::COUNT_DISABLED, $countDisabled);
    }

    public function withKanbanViewMode(bool $kanbanViewMode): self
    {
        return $this->set(self::KANBAN_VIEW_MODE, $kanbanViewMode);
    }

    /**
     * @param ?string[] $kanbanStatusIgnoreList
     */
    public function withKanbanStatusIgnoreList(?array $kanbanStatusIgnoreList): self
    {
        return $this->set(self::KANBAN_STATUS_IGNORE_LIST, $kanbanStatusIgnoreList);
    }

    public function withProgressBar(bool $progressBar): self
    {
        return $this->set(self::PROGRESS_BAR, $progressBar);
    }

    public function withColor(?string $color): self
    {
        return $this->set(self::COLOR, $color);
    }

    public function withIconClass(?string $iconClass): self
    {
        return $this->set(self::ICON_CLASS, $iconClass);
    }

    /**
     * Set a parameter by name. Additional parameters are defined in metadata: app > entityManagerParams.
     *
     * @throws TypeError If a value type is not allowed for the parameter. Additional parameters are not checked.
     */
    public function with(string $name, mixed $value): self
    {
        return match ($name) {
            self::STREAM => $this->withStream($value),
            self::DISABLED => $this->withDisabled($value),
            self::LABEL_SINGULAR => $this->withLabelSingular($value),
            self::LABEL_PLURAL => $this->withLabelPlural($value),
            self::STATUS_FIELD => $this->withStatusField($value),
            self::SORT_BY => $this->withSortBy($value),
            self::SORT_DIRECTION => $this->withSortDirection($value),
            self::TEXT_FILTER_FIELDS => $this->withTextFilterFields($value),
            self::FULL_TEXT_SEARCH => $this->withFullTextSearch($value),
            self::COUNT_DISABLED => $this->withCountDisabled($value),
            self::KANBAN_VIEW_MODE => $this->withKanbanViewMode($value),
            self::KANBAN_STATUS_IGNORE_LIST => $this->withKanbanStatusIgnoreList($value),
            self::PROGRESS_BAR => $this->withProgressBar($value),
            self::COLOR => $this->withColor($value),
            self::ICON_CLASS => $this->withIconClass($value),
            default => $this->set($name, $value),
        };
    }

    /**
     * Unset a parameter.
     */
    public function without(string $name): self
    {
        $data = $this->data;
        unset($data[$name]);

        return new self($data);
    }

    /**
     * Whether a parameter is set.
     */
    public function has(string $name): bool
    {
        return array_key_exists($name, $this->data);
    }

    public function get(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }

    /**
     * @internal
     * @return array<string, mixed>
     */
    public function toAssoc(): array
    {
        return $this->data;
    }

    private function set(string $name, mixed $value): self
    {
        $data = $this->data;
        $data[$name] = $value;

        return new self($data);
    }

    public static function isBuiltInParam(string $name): bool
    {
        $list = [
            self::STREAM,
            self::DISABLED,
            self::LABEL_SINGULAR,
            self::LABEL_PLURAL,
            self::STATUS_FIELD,
            self::SORT_BY,
            self::SORT_DIRECTION,
            self::TEXT_FILTER_FIELDS,
            self::FULL_TEXT_SEARCH,
            self::COUNT_DISABLED,
            self::KANBAN_VIEW_MODE,
            self::KANBAN_STATUS_IGNORE_LIST,
            self::PROGRESS_BAR,
            self::COLOR,
            self::ICON_CLASS,
        ];

        return in_array($name, $list);
    }
}
