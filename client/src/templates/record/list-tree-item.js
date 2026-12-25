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
    <div class="cell">
        <a
            role="button"
            tabindex="0"
            class="action{{#unless showFold}} hidden{{/unless}} small"
            data-action="fold"
            data-id="{{model.id}}"><span class="fas fa-chevron-down"></span></a>

        <a
            role="button"
            tabindex="0"
            class="action{{#unless showUnfold}} hidden{{/unless}} small"
            data-action="unfold"
            data-id="{{model.id}}"><span class="fas fa-chevron-right"></span></a>

        <span
            data-name="white-space"
            data-id="{{model.id}}"
            class="empty-icon{{#unless isEnd}} hidden{{/unless}}"
        >&nbsp;</span>

        {{#if isMovable}}
            <a
                role="button"
                class=""
                data-id="{{model.id}}"
                data-role="moveHandle"
                data-title="{{name}}"
            ><span class="fas fa-grip fa-sm"></span></a>
        {{/if}}

        <a
            href="#{{model.entityType}}/view/{{model.id}}"
            class="link{{#if isSelected}} text-bold{{/if}}"
            data-id="{{model.id}}"
            title="{{name}}"
            {{#unless readOnly}} draggable="false" {{/unless}}
        >{{name}}</a>

        {{#unless readOnly}}
         <a
             role="button"
             tabindex="0"
             class="action small remove-link hidden"
             data-action="remove"
             data-id="{{model.id}}"
             title="{{translate 'Remove'}}"
        >
            <span class="fas fa-times"></span>
        </a>
        {{/unless}}
    </div>
    <div class="children{{#unless isUnfolded}} hidden{{/unless}}">{{{children}}}</div>
`;
