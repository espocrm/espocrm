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

import View from 'view';
import {hbs} from 'util/template';

export default class extends View {

    // language=Handlebars
    template = hbs`
        {{#if notificationList}}
            <div class="panel panel-danger">
                <div class="panel-body">
                    <div class="list-container">
                        <div class="list-group list list-expanded">
                        {{#each notificationList}}
                            <div data-id="{{id}}" class="list-group-item notification-item">
                                <div class="text-danger complex-text">{{complexText message}}</div>
                            </div>
                        {{/each}}
                        </div>
                    </div>
                </div>
            </div>
        {{/if}}
    `

    data() {
        return {
            notificationList: this.notificationList,
        };
    }

    setup() {
        this.notificationList = [];

        Espo.Ajax.getRequest('Admin/action/adminNotificationList').then(notificationList => {
            this.notificationList = notificationList;

            if (this.isRendered() || this.isBeingRendered()) {
                this.reRender();
            }
        });
    }
}
