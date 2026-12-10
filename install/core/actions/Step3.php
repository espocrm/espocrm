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
class Step3 implements Action
{
    /**
     * @param array<string, array<string, mixed>> $languages
     */
    public function __construct(
        private TemplateData $templateData,
        private array $languages,
    ) {}

    public function run(): void
    {
        $fields = [
            'user-name' => [
                'default' => $this->languages['labels']['admin'] ?? 'admin',
            ],
            'user-pass' => [],
            'user-confirm-pass' => [],
        ];

        foreach ($fields as $fieldName => $field) {
            if (isset($_SESSION['install'][$fieldName])) {
                $fields[$fieldName]['value'] = $_SESSION['install'][$fieldName];
            } else {
                $fields[$fieldName]['value'] = $field['default'] ?? '';
            }
        }

        $this->templateData->set('fields', $fields);
    }
}
