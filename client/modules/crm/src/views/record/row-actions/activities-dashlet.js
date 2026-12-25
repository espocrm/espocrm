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

import DefaultRowActionsView from 'views/record/row-actions/default';

export default class ActivitiesDashletRowActionsView extends DefaultRowActionsView {

    getActionList() {
        const actionList =  super.getActionList();

        const entityType = this.model.entityType;

        /** @type {string[]} */
        const options = this.model.getFieldParam('status', 'options') ?? [];

        /** @type {string[]} */
        const completedStatusList = this.getMetadata()
            .get(`scopes.${this.model.entityType}.completedStatusList`, []);

        const notActualStatuses = [
            ...completedStatusList,
            ...this.getMetadata().get(`scopes.${this.model.entityType}.canceledStatusList`, []),
        ];

        if (entityType === 'Task') {
            if (
                this.options.acl.edit &&
                completedStatusList.length &&
                !notActualStatuses.includes(this.model.attributes.status)
            ) {
                actionList.push({
                    action: 'setCompleted',
                    label: 'Complete',
                    data: {
                        id: this.model.id
                    },
                    groupIndex: 1,
                    iconClass: 'fas fa-check',
                });
            }
        } else if (
            this.options.acl.edit &&
            !notActualStatuses.includes(this.model.attributes.status)
        ) {
            if (options.includes('Held')) {
                actionList.push({
                    action: 'setHeld',
                    label: 'Set Held',
                    data: {
                        id: this.model.id,
                        scope: this.model.entityType
                    },
                    groupIndex: 1,
                    iconClass: 'fas fa-check',
                });
            }

            if (options.includes('Not Held')) {
                actionList.push({
                    action: 'setNotHeld',
                    label: 'Set Not Held',
                    data: {
                        id: this.model.id,
                        scope: this.model.entityType
                    },
                    groupIndex: 1,
                });
            }
        }

        return actionList;
    }
}
