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

/**
 * @noinspection PhpUnused
 */
class Main implements Action
{
    public function __construct(
        private Installer $installer,
        private TemplateData $templateData,
    ) {}

    public function run(): void
    {
        $config = $this->installer->getConfig();

        $fields = [
            'user-lang' => [
                'default' => $config->get('language', 'en_US'),
            ],
            'theme' => [
                'default' => $config->get('theme'),
            ],
        ];

        foreach ($fields as $fieldName => $field) {
            if (isset($_SESSION['install'][$fieldName])) {
                $fields[$fieldName]['value'] = $_SESSION['install'][$fieldName];
            } else {
                $fields[$fieldName]['value'] = $field['default'] ?? '';
            }
        }

        $language = $this->installer->createLanguage($_SESSION['install']['user-lang'] ?? 'en_US');

        $themes = [];

        foreach ($this->installer->getThemeList() as $item) {
            $themes[$item] = $language->translate($item, 'themes');
        }

        $this->templateData->set('themeLabel', $language->translate('theme', 'fields', 'Settings'));

        $this->templateData->set(
            'languageOptions',
            Utils::prepareSelectOptions($this->installer->getLanguageList(), $fields['user-lang']['value'] ?? null)
        );

        $this->templateData->set(
            'themeOptions',
            Utils::prepareSelectOptions($themes, $fields['theme']['value'] ?? null)
        );
    }
}
