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

import PersonNameFieldView from 'views/fields/person-name';
import {hbs} from 'util/template';

export default class extends PersonNameFieldView {

    // language=Handlebars
    listTemplate = hbs`
        {{~{avatar}}}<a
            href="#{{frontScope}}/view/{{model.id}}"
            class="link{{#if isOwn}} text-warning{{/if}}"
            data-id="{{model.id}}"
            title="{{value}}"
        >{{value}}</a>
        {{~null~}}
    `

    listLinkTemplate = this.listTemplate

    data() {
        const model = /** @type {import('models/user').default} */this.model;

        // noinspection JSValidateTypes
        return {
            ...super.data(),
            avatar: this.getAvatarHtml(),
            frontScope: model.isPortal() ? 'PortalUser': 'User',
            isOwn: this.model.id === this.getUser().id,
        };
    }

    getAvatarHtml() {
        return this.getHelper().getAvatarHtml(this.model.id, 'small', 20, 'avatar-link');
    }
}
