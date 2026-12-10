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
class SetupConfirmation implements Action
{
    /**
     * @param array<string, array<string, mixed>> $sanitizedLanguages
     */
    public function __construct(
        private Installer $installer,
        private TemplateData $templateData,
        private array $sanitizedLanguages,
    ) {}

    public function run(): void
    {
        $phpRequirementList = $this->installer->getSystemRequirementList('php');

        $installData = $_SESSION['install'];
        $hostData = explode(':', $installData['host-name']);

        $dbConfig = [
            'host' => $hostData[0] ?? '',
            'port' => $hostData[1] ?? '',
            'dbname' => $installData['db-name'],
            'user' => $installData['db-user-name'],
            'password' => $installData['db-user-password'],
            'platform' => $installData['db-platform'] ?? null,
        ];

        $mysqlRequirementList = $this->installer
            ->getSystemRequirementList('database', false, ['databaseParams' => $dbConfig]);

        $permissionRequirementList = $this->installer->getSystemRequirementList('permission');

        $this->templateData->set('phpRequirementList', $this->prepareRequirementRows($phpRequirementList));
        $this->templateData->set('mysqlRequirementList', $this->prepareRequirementRows($mysqlRequirementList));
        $this->templateData->set(
            'permissionRequirementList',
            $this->prepareRequirementRows($permissionRequirementList)
        );
    }

    /**
     * @param array<string, array<string, mixed>> $requirementList
     * @return array<int, array<string, mixed>>
     */
    private function prepareRequirementRows(array $requirementList): array
    {
        $rows = [];

        foreach ($requirementList as $name => $item) {
            $type = $item['type'] ?? null;

            $rows[] = [
                // Lang labels are already sanitized; the name is escaped as it's output raw.
                'label' => $this->sanitizedLanguages['systemRequirements'][$name] ??
                    htmlspecialchars($name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'actual' => $item['actual'] ?? null,
                'required' => $item['required'] ?? null,
                'isAcceptable' => !empty($item['acceptable']),
                'isLib' => $type === 'lib',
                'isParam' => $type === 'param',
                'typeLabel' => $this->sanitizedLanguages['systemRequirements'][$type] ?? '',
            ];
        }

        return $rows;
    }
}
