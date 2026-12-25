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
        {{#if usePipeline}}
            <div class="btn-group">{{{pipelineDropdown}}}</div>
        {{/if}}

        {{#if displayTotalCount}}
            <div class="text-muted total-count">
                <span
                    title="{{translate 'Total'}}"
                    class="total-count-span"
                >{{totalCountFormatted}}</span>
            </div>
        {{/if}}

        {{#if settings}}
            <div class="settings-container pull-right">{{{settings}}}</div>
        {{/if}}

        {{#each buttonList}}
            {{button
                name
                scope=../scope
                label=label
                style=style
                class='list-action-item'
            }}
        {{/each}}
    </div>
    {{/if}}

    <div class="list-kanban-container">
    <div class="list-kanban" data-scope="{{scope}}" style="min-width: {{minTableWidthPx}}px">
        <div class="kanban-head-container">
        <table class="kanban-head">
            <thead>
                <tr class="kanban-row">
                    {{#each groupDataList}}
                        <th
                            data-name="{{name}}"
                            class="group-header{{#if style}} group-header-{{style}}{{/if}}"
                        >
                            <div>
                                <span class="kanban-group-label">{{label}}</span>
                                <a
                                    role="button"
                                    tabindex="0"
                                    title="{{translate 'Create'}}"
                                    class="create-button hidden"
                                    data-action="createInGroup"
                                    data-group="{{name}}"
                                >
                                    <span class="fas fa-plus fa-sm"></span>
                                </a>
                            </div>
                        </th>
                    {{/each}}
                </tr>
            </thead>
        </table>
        </div>
        <div class="kanban-columns-container">
        <table class="kanban-columns">
            {{#unless isEmptyList}}
            <tbody>
                <tr class="kanban-row">
                    {{#each groupDataList}}
                    <td class="group-column" data-name="{{name}}">
                        <div>
                            <div class="group-column-list" data-name="{{name}}">
                                {{#each dataList}}
                                <div
                                    class="item"
                                    data-id="{{id}}"
                                >{{{var key ../../this}}}</div>
                                {{/each}}
                            </div>
                            <div class="show-more">
                                <a
                                    data-action="groupShowMore"
                                    data-name="{{name}}"
                                    title="{{translate 'Show more'}}"
                                    class="{{#unless hasShowMore}}hidden {{/unless}}btn btn-link btn-sm"
                                ><span class="fas fa-ellipsis-h fa-sm"></span></a>
                            </div>
                        </div>
                    </td>
                    {{/each}}
                </tr>
            </tbody>
            {{/unless}}
        </table>
        </div>
    </div>
    </div>


    {{#if isEmptyList}}{{#unless noDataDisabled}}
        <div class="margin-top no-data">
            {{translate 'No Data'}}
        </div>
    {{/unless}}{{/if}}
`;
