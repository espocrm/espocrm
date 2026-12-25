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
    {{~#if actionList.length}}
    <div class="list-row-buttons btn-group pull-right">
        <button
            type="button"
            class="btn btn-link btn-sm dropdown-toggle"
            data-toggle="dropdown"
        ><span class="caret"></span></button>
        <ul class="dropdown-menu pull-right list-row-dropdown-menu" data-id="{{model.id}}">
        {{#each actionList}}
            {{#if this}}
                <li
                    {{#if viewKey}} data-view-key="{{viewKey}}" {{/if}}
                >
                    {{#if viewKey}}
                        {{{lookup ../this viewKey}}}
                    {{else}}
                        <a
                            {{#if link}} href="{{link}}" {{else}} role="button" {{/if}}
                                tabindex="0"
                                class="action"
                                {{#if action}}data-action="{{action}}"{{/if}}
                            {{#each data}}
                                data-{{hyphen @key}}="{{./this}}"
                            {{/each}}
                        >
                            {{~#if html~}}
                                {{{html}}}
                            {{~else~}}
                                {{~#if iconClass~}}
                                    <span class="{{iconClass}} item-icon"></span>
                                {{~/if~}}
                                <span class="item-text">
                                    {{~#if text}}{{text}}{{else}}{{translate label scope=../scope}}{{/if~}}
                                </span>
                            {{~/if~}}
                        </a>
                    {{/if}}
                </li>
            {{else}}
                {{#unless @first}}
                    {{#unless @last}}
                        <li class="divider"></li>
                    {{/unless}}
                {{/unless}}
            {{/if}}
        {{/each}}
        </ul>
    </div>
    {{/if~}}
`;
