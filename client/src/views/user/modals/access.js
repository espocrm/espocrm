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

import ModalView from 'views/modal';
import {hbs} from 'util/template';

export default class extends ModalView {

    cssName = 'user-access'
    multiple = false

    // language=Handlebars
    template = hbs`
        <div class="panel panel-default no-side-margin">
            <div class="panel-body">
                {{#each valuePermissionRowList}}
                    <div class="row">
                        {{#each this}}
                            <div class="cell col-sm-3 form-group" data-name="{{name}}">
                                <label
                                    class="control-label"
                                    data-name="{{name}}"
                                >{{translate name category="fields" scope="Role"}}</label>
                                <div class="field" data-name="{{name}}">
                                    <span class="text-{{lookup ../../styleMap value}}">
                                        {{translateOption value scope="Role" field="assignmentPermission" translatedOptions=../../levelListTranslation}}
                                    </span>
                                </div>
                            </div>
                        {{/each}}
                    </div>
                {{/each}}
            </div>
        </div>

        <div class="user-access-table no-side-margin">{{{table}}}</div>
    `

    backdrop = true

    styleMap = {
        yes: 'success',
        all: 'success',
        account: 'info',
        contact: 'info',
        team: 'info',
        own: 'warning',
        no: 'danger',
        enabled: 'success',
        disabled: 'danger',
        'not-set': 'default',
    }

    data() {
        return {
            valuePermissionRowList: this.getValuePermissionRowList(),
            levelListTranslation: this.getLanguage().get('Role', 'options', 'levelList') || {},
            styleMap: this.styleMap,
        };
    }

    getValuePermissionList() {
        const list = this.getMetadata().get(['app', 'acl', 'valuePermissionList'], []);
        const dataList = [];

        list.forEach(item => {
            const o = {};
            o.name = item;
            o.value = this.options.aclData[item];

            dataList.push(o);
        });

        return dataList;
    }

    /**
     * @private
     * @return {{name: string, value: string}[][]}
     */
    getValuePermissionRowList() {
        const dataList = this.getValuePermissionList();
        const columnCount = 4;
        const rowList = [];

        for (let i = 0; i < dataList.length; i += columnCount) {
            rowList.push(dataList.slice(i, i + columnCount));
        }

        return rowList;
    }

    setup() {
        this.buttonList = [
            {
                name: 'cancel',
                label: 'Cancel',
            }
        ];

        const fieldTable = Espo.Utils.cloneDeep(this.options.aclData.fieldTable || {});

        for (const scope in fieldTable) {
            const scopeData = fieldTable[scope] || {};

            for (const field in scopeData) {
                if (
                    this.getMetadata()
                        .get(['app', 'acl', 'mandatory', 'scopeFieldLevel', scope, field]) !== null
                ) {
                    delete scopeData[field];
                }

                if (
                    scopeData[field] &&
                    this.getMetadata().get(['entityDefs', scope, 'fields', field, 'readOnly'])
                ) {
                    if (scopeData[field].edit === 'no' && scopeData[field].read === 'yes') {
                        delete scopeData[field];
                    }
                }
            }
        }

        this.createView('table', 'views/role/record/table', {
            acl: {
                data: this.options.aclData.table,
                fieldData: fieldTable,
            },
            final: true,
            selector: '.user-access-table',
        });

        this.headerText = this.translate('Access');
    }
}
