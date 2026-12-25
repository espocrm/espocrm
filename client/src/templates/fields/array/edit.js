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
    <div
        class="link-container list-group{{#if keepItems}} no-input{{/if}}"
    >{{#each itemHtmlList}}{{{./this}}}{{/each}}</div>
    <div class="array-control-container">
    {{#if hasAdd}}
    <button
        class="btn btn-default btn-block"
        type="button"
        data-action="showAddModal"
    >{{translate 'Add'}}</button>
    {{/if}}
    {{#if allowCustomOptions}}
    <div class="input-group">
        <input
            class="main-element form-control select"
            type="text"
            autocomplete="espo-{{name}}"
            placeholder="{{#if this.options}}{{translate 'Select'}}{{else}}{{translate 'typeAndPressEnter' category='messages'}}{{/if}}"
            {{#if maxItemLength}} maxlength="{{maxItemLength}}"{{/if}}
        >
        <span class="input-group-btn">
            <button
                data-action="addItem"
                class="btn btn-default btn-icon"
                type="button"
                tabindex="-1"
                title="{{translate 'Add Item'}}"
            ><span class="fas fa-plus"></span></button>
        </span>
    </div>
    {{/if}}
    </div>
`;
