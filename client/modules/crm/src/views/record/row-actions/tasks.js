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

import RelationshipNoUnlinkActionsView from 'views/record/row-actions/relationship-no-unlink';

export default class TasksRowActionsView extends RelationshipNoUnlinkActionsView {

    getActionList() {
        const list = [{
            action: 'quickView',
            label: 'View',
            data: {
                id: this.model.id
            },
            link: '#' + this.model.entityType + '/view/' + this.model.id,
            groupIndex: 0,
            iconClass: RelationshipNoUnlinkActionsView.ICON_CLASS_VIEW,
        }];

        if (this.options.acl.edit) {
            list.push({
                action: 'quickEdit',
                label: 'Edit',
                data: {
                    id: this.model.id
                },
                link: '#' + this.model.entityType + '/edit/' + this.model.id,
                groupIndex: 0,
                iconClass: RelationshipNoUnlinkActionsView.ICON_CLASS_EDIT,
            });

            /** @type {string[]} */
            const completedStatusList = this.getMetadata()
                .get(`scopes.${this.model.entityType}.completedStatusList`, []);

            const notActualStatuses = [
                ...completedStatusList,
                ...this.getMetadata().get(`scopes.${this.model.entityType}.canceledStatusList`, []),
            ];

            if (completedStatusList.length && !notActualStatuses.includes(this.model.attributes.status)) {
                list.push({
                    action: 'Complete',
                    text: this.translate('Complete', 'labels', 'Task'),
                    data: {
                        id: this.model.id
                    },
                    groupIndex: 1,
                    iconClass: 'fas fa-check',
                });
            }
        }

        if (this.options.acl.delete) {
            list.push({
                action: 'removeRelated',
                label: 'Remove',
                data: {
                    id: this.model.id
                },
                groupIndex: 0,
                iconClass: RelationshipNoUnlinkActionsView.ICON_CLASS_REMOVE,
            });
        }

        return list;
    }
}
