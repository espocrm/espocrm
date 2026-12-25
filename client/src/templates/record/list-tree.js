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
    {{#if topBar}}
    <div class="list-buttons-container clearfix">
        {{#each buttonList}}
            {{button name scope=../scope label=label style=style}}
        {{/each}}
    </div>
    {{/if}}

    {{#if noData}}
    <div class="no-data">{{translate 'No Data'}}</div>
    {{/if}}

    <div
        class="list list-expanded list-tree {{#if noData}} hidden {{/if}}"
        {{#if isEditable}} data-editable="true" {{/if}}
    >
        {{#if showRoot}}
        <div class="root-item">
        <a
            href="#{{scope}}"
            class="action link{{#if rootIsSelected}} text-bold{{/if}}"
            data-action="selectRoot"
        >{{rootName}}</a>
            {{#if hasExpandToggle}}
             <a
                role="button"
                data-role="expandButtonContainer"
                title="{{#if isExpanded}}{{translate 'Expanded'}}{{else}}{{translate 'Collapsed'}}{{/if}}"
                data-action="toggleExpandedFromNavigation"
                class="{{#if expandToggleInactive}} disabled {{/if}}"
            >
                {{#if isExpanded}}
                    <span class="fas fa-level-down-alt fa-sm text-soft"></span>
                {{else}}
                    <span class="fas fa-level-down-alt fa-rotate-270 fa-sm text-soft"></span>
                {{/if}}
            </a>
            {{/if}}
        </div>
        {{/if}}

        <ul class="list-group list-group-tree list-group-no-border">
        {{#each rowList}}
            <li data-id="{{./this}}" class="list-group-item">
            {{{var this ../this}}}
            </li>
        {{/each}}
        {{#unless createDisabled}}
        <li class="list-group-item">
            <div>
                <a
                    role="button"
                    tabindex="0"
                    data-action="create"
                    class="action small"
                    title="{{translate 'Add'}}"
                ><span class="fas fa-plus"></span></a>
            </div>
        </li>
        {{/unless}}
        </ul>
    </div>
`;
