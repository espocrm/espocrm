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

use Espo\ORM\Defs\Params\FieldParam;
use stdClass;
use TypeError;

/**
 * Field parameters. When updating a field, only parameters that were set are updated.
 *
 * @since 11.0.0
 */
readonly class FieldParams
{
    public const string LABEL = 'label';
    public const string TOOLTIP_TEXT = 'tooltipText';
    public const string TRANSLATED_OPTIONS = 'translatedOptions';
    public const string DYNAMIC_LOGIC_VISIBLE = 'dynamicLogicVisible';
    public const string DYNAMIC_LOGIC_READ_ONLY = 'dynamicLogicReadOnly';
    public const string DYNAMIC_LOGIC_REQUIRED = 'dynamicLogicRequired';
    public const string DYNAMIC_LOGIC_OPTIONS = 'dynamicLogicOptions';
    public const string DYNAMIC_LOGIC_INVALID = 'dynamicLogicInvalid';
    public const string DYNAMIC_LOGIC_READ_ONLY_SAVED = 'dynamicLogicReadOnlySaved';
    public const string DYNAMIC_LOGIC_CASCADING = 'dynamicLogicCascading';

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

    /**
     * A field type. Required when creating a field.
     */
    public function withType(string $type): self
    {
        return $this->set(FieldParam::TYPE, $type);
    }

    public function withLabel(string $label): self
    {
        return $this->set(self::LABEL, $label);
    }

    /**
     * An empty string removes the text. Null leaves it unchanged.
     */
    public function withTooltipText(?string $tooltipText): self
    {
        return $this->set(self::TOOLTIP_TEXT, $tooltipText);
    }

    /**
     * @param stdClass $translatedOptions An option => label map.
     */
    public function withTranslatedOptions(stdClass $translatedOptions): self
    {
        return $this->set(self::TRANSLATED_OPTIONS, $translatedOptions);
    }

    /**
     * @param ?stdClass $logic Null removes the logic.
     */
    public function withDynamicLogicVisible(?stdClass $logic): self
    {
        return $this->set(self::DYNAMIC_LOGIC_VISIBLE, $logic);
    }

    /**
     * @param ?stdClass $logic Null removes the logic.
     */
    public function withDynamicLogicReadOnly(?stdClass $logic): self
    {
        return $this->set(self::DYNAMIC_LOGIC_READ_ONLY, $logic);
    }

    /**
     * @param ?stdClass $logic Null removes the logic.
     */
    public function withDynamicLogicRequired(?stdClass $logic): self
    {
        return $this->set(self::DYNAMIC_LOGIC_REQUIRED, $logic);
    }

    /**
     * @param ?stdClass[] $logic Null removes the logic.
     */
    public function withDynamicLogicOptions(?array $logic): self
    {
        return $this->set(self::DYNAMIC_LOGIC_OPTIONS, $logic);
    }

    /**
     * @param ?stdClass $logic Null removes the logic.
     */
    public function withDynamicLogicInvalid(?stdClass $logic): self
    {
        return $this->set(self::DYNAMIC_LOGIC_INVALID, $logic);
    }

    /**
     * @param ?stdClass $logic Null removes the logic.
     */
    public function withDynamicLogicReadOnlySaved(?stdClass $logic): self
    {
        return $this->set(self::DYNAMIC_LOGIC_READ_ONLY_SAVED, $logic);
    }

    /**
     * @param ?stdClass $logic Null removes the logic.
     */
    public function withDynamicLogicCascading(?stdClass $logic): self
    {
        return $this->set(self::DYNAMIC_LOGIC_CASCADING, $logic);
    }

    /**
     * Set a parameter by name. Parameters specific for a field type are defined in metadata: fields > {type} > params.
     * Parameters not supported by a field are ignored.
     *
     * @throws TypeError If a value type is not allowed for the parameter. Parameters that do not have
     *     a dedicated method are not checked.
     */
    public function with(string $name, mixed $value): self
    {
        return match ($name) {
            FieldParam::TYPE => $this->withType($value),
            self::LABEL => $this->withLabel($value),
            self::TOOLTIP_TEXT => $this->withTooltipText($value),
            self::TRANSLATED_OPTIONS => $this->withTranslatedOptions($value),
            self::DYNAMIC_LOGIC_VISIBLE => $this->withDynamicLogicVisible($value),
            self::DYNAMIC_LOGIC_READ_ONLY => $this->withDynamicLogicReadOnly($value),
            self::DYNAMIC_LOGIC_REQUIRED => $this->withDynamicLogicRequired($value),
            self::DYNAMIC_LOGIC_OPTIONS => $this->withDynamicLogicOptions($value),
            self::DYNAMIC_LOGIC_INVALID => $this->withDynamicLogicInvalid($value),
            self::DYNAMIC_LOGIC_READ_ONLY_SAVED => $this->withDynamicLogicReadOnlySaved($value),
            self::DYNAMIC_LOGIC_CASCADING => $this->withDynamicLogicCascading($value),
            default => $this->set($name, $value),
        };
    }

    /**
     * Set multiple parameters. Parameters that were set before and are not in the map are kept.
     *
     * @param array<string, mixed> $params A name => value map.
     * @throws TypeError If a value type is not allowed for a parameter.
     */
    public function withMultiple(array $params): self
    {
        $obj = $this;

        foreach ($params as $name => $value) {
            $obj = $obj->with($name, $value);
        }

        return $obj;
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
}
