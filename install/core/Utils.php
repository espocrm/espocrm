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

use DevTheorem\Handlebars\Handlebars;
use DevTheorem\Handlebars\Options;

class Utils
{
    static public string $templatePath = 'install/core/tpl';

    static public function checkActionExists(string $actionName): bool
    {
        return in_array($actionName, [
            'saveSettings',
            'buildDatabase',
            'checkPermission',
            'createUser',
            'errors',
            'finish',
            'main',
            'savePreferences',
            'settingsTest',
            'setupConfirmation',
            'step1',
            'step2',
            'step3',
            'step4',
        ]);
    }

    /**
     * @param string $name A template name.
     * @param array<string, mixed> $data
     */
    static public function renderTemplate(string $name, array $data): string
    {
        $options = new Options(
            partialResolver: fn (string $partialName) => self::getTemplateContents($partialName),
        );

        $renderer = Handlebars::compile(self::getTemplateContents($name), $options);

        return $renderer($data);
    }

    static private function getTemplateContents(string $name): string
    {
        $contents = file_get_contents(self::$templatePath . '/' . $name . '.hbs');

        if ($contents === false) {
            throw new RuntimeException("Template '$name' not found.");
        }

        return $contents;
    }

    /**
     * Prepare select options for a template.
     *
     * @param array<int|string, mixed> $options
     * @param bool $useKeys Use keys as values and items as labels. Otherwise, items are used as both.
     * @return array{value: string, label: string, selected: bool}[]
     */
    static public function prepareSelectOptions(array $options, mixed $selectedValue, bool $useKeys = true): array
    {
        $list = [];

        foreach ($options as $key => $item) {
            $value = (string) ($useKeys ? $key : $item);

            $list[] = [
                'value' => $value,
                'label' => (string) $item,
                'selected' => $value === (string) $selectedValue,
            ];
        }

        return $list;
    }
}
