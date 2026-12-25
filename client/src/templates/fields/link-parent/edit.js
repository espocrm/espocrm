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

import {hbs} from 'util/template';

// language=Handlebars
export default hbs`
    <div class="input-group input-group-link-parent">
        {{#if foreignScopeList.length}}
        <span class="input-group-item">
            <select class="form-control radius-left" data-name="{{typeName}}">
                {{options foreignScopeList foreignScope category='scopeNames'}}
            </select>
        </span>
        <span class="input-group-item input-group-item-middle">
            <input
                class="main-element form-control"
                type="text"
                data-name="{{nameName}}"
                value="{{nameValue}}"
                autocomplete="espo-{{name}}"
                placeholder="{{translate 'Select'}}"
                spellcheck="false"
            >
        </span>
        <span class="input-group-btn">
            <button
                data-action="selectLink"
                class="btn btn-default btn-icon"
                type="button"
                title="{{translate 'Select'}}"
            ><i class="fas fa-angle-up"></i></button>
            <button
                data-action="clearLink"
                class="btn btn-default btn-icon"
                type="button"
            ><i class="fas fa-times"></i></button>
        </span>
        {{else}}
        {{translate 'None'}}
        {{/if}}
    </div>
    <input type="hidden" data-name="{{idName}}" value="{{idValue}}">
`;
