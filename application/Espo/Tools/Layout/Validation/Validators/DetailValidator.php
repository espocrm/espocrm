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

namespace Espo\Tools\Layout\Validation\Validators;

use Espo\Core\Exceptions\BadRequest;
use Espo\Tools\Layout\Validation\LayoutTypeValidator;
use Espo\Tools\Layout\Validation\PanelLogicHelper;
use Espo\Tools\Layout\Validation\ParamHelper;
use Espo\Tools\Layout\Validation\ParamType;
use stdClass;

/**
 * @internal
 */
class DetailValidator implements LayoutTypeValidator
{
    /** @var array<string, ParamType> */
    private array $panelParamMap = [
        'name' => ParamType::string,
        'label' => ParamType::string,
        'customLabel' => ParamType::string,
        'rows' => ParamType::separatelyValidated,
        'columns' => ParamType::separatelyValidated,
        'style' => ParamType::style,
        'hidden' => ParamType::boolean,
        'tabBreak' => ParamType::boolean,
        'tabLabel' => ParamType::string,
        'dynamicLogicVisible' => ParamType::separatelyValidated,
        'dynamicLogicStyled' => ParamType::separatelyValidated,
        'noteText' => ParamType::string,
        'noteStyle' => ParamType::style,
    ];

    /** @var array<string, ParamType> */
    private array $cellParamMap = [
        'name' => ParamType::string,
        'label' => ParamType::string,
        'customLabel' => ParamType::string,
        'noLabel' => ParamType::boolean,
        'fullWidth' => ParamType::boolean,
        'readOnly' => ParamType::boolean,
        'inlineEditDisabled' => ParamType::boolean,
    ];

    public function assertValid(mixed $data): void
    {
        if (!is_array($data)) {
            throw new BadRequest("Layout must be a list.");
        }

        foreach ($data as $i => $panel) {
            $this->assertPanelValid($panel, $i + 1);
        }
    }

    /**
     * @throws BadRequest
     */
    private function assertPanelValid(mixed $panel, int $number): void
    {
        if (!$panel instanceof stdClass) {
            throw new BadRequest("Panel $number: must be an object.");
        }

        ParamHelper::assertValid($panel, $this->panelParamMap, "Panel $number");

        PanelLogicHelper::assertValid($panel, "Panel $number");

        if (isset($panel->rows) && isset($panel->columns)) {
            throw new BadRequest("Panel $number: rows and columns cannot be used together.");
        }

        $param = isset($panel->columns) ? 'columns' : 'rows';

        $rows = $panel->$param ?? null;

        if (!is_array($rows)) {
            throw new BadRequest("Panel $number: $param must be a list.");
        }

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new BadRequest("Panel $number: $param must contain only lists of cells.");
            }

            $this->assertCellsValid($row, $number);
        }
    }

    /**
     * @param array<int, mixed> $cells
     * @throws BadRequest
     */
    private function assertCellsValid(array $cells, int $panelNumber): void
    {
        foreach ($cells as $cell) {
            if (!$this->isCellValid($cell)) {
                throw new BadRequest("Panel $panelNumber: a cell must be false or an object with a string name.");
            }

            if ($cell instanceof stdClass) {
                ParamHelper::assertValid($cell, $this->cellParamMap, "Panel $panelNumber, cell");
            }
        }
    }

    private function isCellValid(mixed $cell): bool
    {
        if ($cell === false) {
            return true;
        }

        if (!$cell instanceof stdClass) {
            return false;
        }

        $name = $cell->name ?? null;

        // The frontend skips cells without a name.
        return $name === null || is_string($name);
    }
}
