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
    {{#each buttonList}}
        <button
            type="button"
            class="btn btn-{{#if ../defs.style}}{{../defs.style}}{{else}}default{{/if}} btn-sm panel-action action{{#if hidden}} hidden{{/if}}"
            {{#if action}}data-action="{{action}}"{{/if}}
            {{#if name}}data-name="{{name}}"{{/if}}
            data-panel="{{../defs.name}}" {{#each data}} data-{{hyphen @key}}="{{./this}}"{{/each}}
            title="{{#if title}}{{translate title scope=../scope}}{{/if}}"
        >{{#if html}}{{{html}}}{{else}}{{#if text}}{{text}}{{else}}{{translate label scope=../scope}}{{/if}}{{/if}}</button>
    {{/each}}

    {{#if actionList}}
        <button
            type="button"
            class="btn btn-{{#if defs.style}}{{defs.style}}{{else}}default{{/if}} btn-sm dropdown-toggle"
            data-toggle="dropdown"
        ><span class="fas fa-ellipsis-h"></span></button>
        <ul class="dropdown-menu">
            {{#each actionList}}
                {{#if this}}
                    {{dropdownItem
                        action
                        scope=../scope
                        label=label
                        labelTranslation=labelTranslation
                        html=html
                        title=title
                        text=text
                        hidden=hidden
                        disabled=disabled
                        data=data
                        link=link
                        className='panel-action'
                        iconClass=iconClass
                    }}
                {{else}}
                    {{#unless @first}}
                        {{#unless @last}}
                            <li class="divider"></li>
                        {{/unless}}
                    {{/unless}}
                {{/if}}
            {{/each}}
        </ul>
    {{/if}}
`;
