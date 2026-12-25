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

import LinkFieldView from 'views/fields/link';
import {hbs} from 'util/template';

export default class extends LinkFieldView {

    // language=Handlebars
    editTemplate = hbs`
        <div class="input-group">
            <input
                class="main-element form-control"
                type="text"
                data-name="{{nameName}}"
                value="{{nameValue}}"
                autocomplete="espo-{{name}}"
                spellcheck="false"
            >
            <span class="input-group-btn">
                <button
                    data-action="selectLink"
                    class="btn btn-default btn-icon"
                    type="button"
                    tabindex="-1"
                    title="{{translate 'Select'}}"
                ><i class="fas fa-angle-up"></i></button>
            </span>
        </div>
        <input type="hidden" data-name="{{idName}}" value="{{idValue}}">
    `

    foreignScope = 'EmailTemplate'

    setup() {
        super.setup();

        this.on('change', () => {
            const id = this.model.get(this.idName);

            if (id) {
                this.loadTemplate(id);
            }
        });
    }

    getSelectPrimaryFilterName() {
        return 'actual';
    }

    loadTemplate(id) {
        let to = this.model.get('to') || '';
        let emailAddress = null;

        to = to.trim();

        if (to) {
            emailAddress = to.split(';')[0].trim();
        }

        Espo.Ajax
            .postRequest(`EmailTemplate/${id}/prepare`, {
                emailAddress: emailAddress,
                parentType: this.model.get('parentType'),
                parentId: this.model.get('parentId'),
                relatedType: this.model.get('relatedType'),
                relatedId: this.model.get('relatedId'),
            })
            .then(data => {
                this.model.trigger('insert-template', data);

                this.emptyField();
            })
            .catch(() => {
                this.emptyField();
            });
    }

    /**
     * @private
     */
    emptyField() {
        this.model.set(this.idName, null);
        this.model.set(this.nameName, null);
    }
}
