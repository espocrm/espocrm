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

import PopupNotificationView from 'views/popup-notification';
import {hbs} from 'util/template';

class MeetingPopupNotificationView extends PopupNotificationView {

    // language=Handlebars
    template = hbs`
        {{~#if closeButton~}}
            <a
                role="button"
                tabindex="0"
                class="pull-right close"
                data-action="close"
                aria-hidden="true"
                title="{{translate 'Close'}}"
            ><span class="fas fa-times"></span></a>
        {{~/if~}}
        {{#if collapseButton~}}
            <a
                role="button"
                tabindex="0"
                class="pull-right text-muted"
                data-action="collapse"
                aria-hidden="true"
                title="{{translate 'Collapse'}}"
            ><span class="fas fa-minus"></span></a>
        {{~/if~}}
        <h4>{{header}}</h4>

        <div class="cell form-group">
            <div class="field">
                <a
                    href="#{{notificationData.entityType}}/view/{{notificationData.id}}"
                    data-action="close"
                >{{notificationData.name}}</a>
            </div>
        </div>

        <div class="cell form-group" data-name="{{dateField}}">
            <div class="field" data-name="{{dateField}}">
                {{{date}}}
            </div>
        </div>
    `

    type = 'event'
    style = 'primary'
    closeButton = true
    collapseButton = true

    setup() {
        if (!this.notificationData.entityType) {
            return;
        }

        const promise = this.getModelFactory().create(this.notificationData.entityType, model => {
            const field = this.notificationData.dateField;
            const fieldType = model.getFieldParam(field, 'type') || 'base';
            const viewName = this.getFieldManager().getViewName(fieldType);

            model.set(this.notificationData.attributes);

            this.createView('date', viewName, {
                model: model,
                mode: 'detail',
                selector: `.field[data-name="${field}"]`,
                name: field,
                readOnly: true,
            });
        });

        this.wait(promise);
    }

    data() {
        return {
            header: this.translate(this.notificationData.entityType, 'scopeNames'),
            dateField: this.notificationData.dateField,
            ...super.data(),
        };
    }

    onCancel() {
        Espo.Ajax.deleteRequest(`Activities/reminders/${this.notificationId}`);
    }

    getTitle() {
        return this.notificationData.name ??
            this.translate(this.notificationData.entityType, 'scopeNames');
    }
}

export default MeetingPopupNotificationView;
