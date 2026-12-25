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

import BaseRecordView from 'views/record/base';
import {hbs} from 'util/template';

export default class extends BaseRecordView {

    // language=Handlebars
    template = hbs`
        {{#each attributeDataList}}
        <div class="row">
            <div
                class="cell form-group {{#if isWide}}col-md-12{{else}}col-md-6{{/if}}"
                data-name="{{name}}"
            >
                <label
                    class="control-label"
                    data-name="{{name}}"
                >{{label}}</label>
                <div
                    class="field"
                    data-name="{{name}}"
                >{{{var viewKey ../this}}}</div>
            </div>
        </div>
        {{/each}}
    `

    /** @internal Important for dynamic logic working. */
    mode = 'edit'

    data() {
        return {
            attributeDataList: this.getAttributeDataList()
        };
    }

    getAttributeDataList() {
        const list = [];

        this.attributeList.forEach(attribute => {
            const defs = this.attributeDefs[attribute] || {};

            const type = defs.type;

            const isWide = !['enum', 'bool', 'int', 'float', 'varchar'].includes(type) &&
                attribute !== 'widthComplex';

            list.push({
                name: attribute,
                viewKey: attribute + 'Field',
                isWide: isWide,
                label: this.translate(defs.label || attribute, 'fields', 'LayoutManager'),
            });
        });

        return list;
    }

    setup() {
        super.setup();

        this.attributeList = this.options.attributeList || [];
        this.attributeDefs = this.options.attributeDefs || {};

        this.attributeList.forEach(field => {
            const params = this.attributeDefs[field] || {};
            const type = params.type || 'base';

            const viewName = params.view || this.getFieldManager().getViewName(type);

            this.createField(field, viewName, params);
        });
    }
}
