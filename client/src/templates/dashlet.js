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
      id="dashlet-{{id}}"
      class="panel panel-default headered dashlet{{#if isDoubleHeight}} double-height{{/if}}"
      data-name="{{name}}"
      data-id="{{id}}"
    >
        <div class="panel-heading">
            <div class="btn-group pull-right">
                {{#each buttonList}}
                <button
                  type="button"
                  class="btn btn-{{#if ../style}}{{../style}}{{else}}default{{/if}} dashlet-action btn-sm action{{#if hidden}} hidden{{/if}}"
                  data-action="{{name}}"
                  data-name="{{name}}"
                  title="{{#if title}}{{translate title}}{{/if}}"
                >{{#if html}}{{{html}}}{{else}}{{#if text}}{{text}}{{else}}{{translate label}}{{/if}}{{/if}}</button>
                {{/each}}
                <button
                  class="dropdown-toggle btn btn-{{#if ../style}}{{../style}}{{else}}default{{/if}} btn-sm menu-button"
                  data-toggle="dropdown"
                ><span class="fas fa-ellipsis-h"></span></button>
                <ul class="dropdown-menu dropdown-menu-with-icons" role="menu">
                {{#each actionList}}
                    {{#if this}}
                        <li>
                            <a
                              data-action="{{name}}"
                              data-name="{{name}}"
                              class="action dashlet-action"
                              {{#if url}}href="{{url}}"{{else}}role="button"{{/if}}
                              tabindex="0"
                              {{#each data}} data-{{hyphen @key}}="{{./this}}"{{/each}}
                            >
                                {{~#if iconHtml}}{{{iconHtml}}}
                                {{~else~}}
                                    {{~#if iconClass~}}
                                        <span class="{{iconClass}} item-icon"></span>
                                    {{~/if~}}
                                {{~/if~}}
                                <span class="item-text">{{#if html}}{{{html}}}{{else}}{{#if text}}{{text}}{{else}}{{translate label}}{{/if}}{{/if}}</span>
                            </a>
                        </li>
                    {{else}}
                        <li class="divider"></li>
                    {{/if}}
                {{/each}}
                </ul>
            </div>
            <h4 class="panel-title">
                <span
                    data-action="refresh"
                    class="action"
                    title="{{translate 'Refresh'}}"
                >
                    {{~#if color}}<span class="color-icon fas fa-square" style="color: {{color}}"></span><span>&nbsp;</span>{{/if~}}
                    {{~#if title}}{{title}}{{else}}&nbsp;{{/if~}}
                </span>
            </h4>
        </div>
        <div class="dashlet-body panel-body{{#if noPadding}} no-padding{{/if}}">{{{body}}}</div>
    </div>
`;
