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

import View from 'view'
import {hbs} from 'util/template';

class FieldManagerHeaderView extends View {

    // language=Handlebars
    template = hbs`
        <h3>
            <a href="#Admin">{{translate 'Administration'}}</a>
            <span class="breadcrumb-separator"><span></span></span>
            <a href="#Admin/entityManager">{{translate 'Entity Manager' scope='Admin'}}</a>
            <span class="breadcrumb-separator"><span></span></span>
            <a href="#Admin/entityManager/scope={{scope}}">{{translate scope category='scopeNames'}}</a>
            <span class="breadcrumb-separator"><span></span></span>
            {{#if field}}
            <a href="#Admin/fieldManager/scope={{scope}}">{{translate 'Fields' scope='EntityManager'}}</a>
            {{else}}
            {{translate 'Fields' scope='EntityManager'}}
            {{/if}}
            {{#if field}}
            <span class="breadcrumb-separator"><span></span></span>
            {{translate field category='fields' scope=scope}}
            {{/if}}
        </h3>
    `

    data() {
        return {
            scope: this.scope,
            field: this.field,
        };
    }

    setup() {
        this.scope = this.options.scope;
        this.field = this.options.field;
    }

    setField(field) {
        this.field = field;

        if (this.isRendered()) {
            this.reRender();
        }
    }
}

export default FieldManagerHeaderView;
