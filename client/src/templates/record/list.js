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
    {{#if hasStickyBar}}
        <div class="sticked-bar list-sticky-bar hidden">
            {{#if displayActionsButtonGroup}}
                <div class="btn-group">
                    <button
                        type="button"
                        class="btn btn-default btn-xs-wide dropdown-toggle actions-button hidden"
                        data-toggle="dropdown"
                    >{{translate 'Actions'}} <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu actions-menu">
                        {{#each massActionDataList}}
                            {{#if this}}
                                <li {{#if hidden}} class="hidden" {{/if}}>
                                    <a
                                        role="button"
                                        tabindex="0"
                                        data-action="{{name}}"
                                        class="mass-action"
                                    >
                                        {{~#if iconClass~}}
                                            <span class="item-icon {{iconClass}}"></span>
                                        {{~/if~}}
                                        <span
                                            class="item-text"
                                        >{{translate name category="massActions" scope=../scope}}</span>
                                        {{~null~}}
                                    </a>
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
            {{/if}}

            {{#if hasPagination}}
                {{{paginationSticky}}}
            {{/if}}
        </div>
    {{/if}}

    {{#if topBar}}
        <div class="list-buttons-container clearfix">
            {{#if displayActionsButtonGroup}}
                <div class="btn-group actions">
                    {{#if massActionDataList}}
                        <button
                            type="button"
                            class="btn btn-default btn-xs-wide dropdown-toggle actions-button hidden"
                            data-toggle="dropdown"
                        >{{translate 'Actions'}} <span class="caret"></span></button>
                    {{/if}}
                    {{#if buttonList.length}}
                        {{#each buttonList}}
                            {{button
                                name
                                scope=../scope
                                label=label
                                style=style
                                hidden=hidden
                                class='list-action-item'
                            }}
                        {{/each}}
                    {{/if}}

                    <div class="btn-group">
                        {{#if dropdownItemList.length}}
                            <button
                                type="button"
                                class="btn btn-text dropdown-toggle dropdown-item-list-button"
                                data-toggle="dropdown"
                            ><span class="fas fa-ellipsis-h"></span></button>
                            <ul class="dropdown-menu pull-left">
                                {{#each dropdownItemList}}
                                    {{#if this}}
                                        <li class="{{#if hidden}}hidden{{/if}}">
                                            <a
                                                role="button"
                                                tabindex="0"
                                                class="action list-action-item"
                                                data-action="{{name}}"
                                                data-name="{{name}}"
                                            >
                                            {{~#if html~}}
                                                {{{html}}}
                                            {{~else~}}
                                                {{~#if iconClass~}}
                                                    <span class="item-icon {{iconClass}}"></span>
                                                {{~/if~}}
                                                <span
                                                    class="item-text"
                                                >{{translate label scope=../entityType}}</span>
                                            {{~/if~}}
                                            </a>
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
                        {{/if}}
                    </div>

                    {{#if massActionDataList}}
                        <ul class="dropdown-menu actions-menu">
                            {{#each massActionDataList}}
                                {{#if this}}
                                    <li {{#if hidden}}class="hidden"{{/if}}>
                                        <a
                                            role="button"
                                            tabindex="0"
                                            data-action="{{name}}"
                                            class="mass-action"
                                        >
                                            {{~#if iconClass~}}
                                                <span class="item-icon {{iconClass}}"></span>
                                            {{~/if~}}
                                            <span
                                                class="item-text"
                                            >{{translate name category="massActions" scope=../scope}}</span>
                                            {{~null~}}
                                        </a></li>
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
                </div>
            {{/if}}

            {{#if hasPagination}}
                {{{pagination}}}
            {{/if}}

            {{#if settings}}
                <div class="settings-container pull-right">{{{settings}}}</div>
            {{/if}}

            {{#if displayTotalCount}}
                <div class="text-muted total-count">
            <span
                title="{{translate 'Total'}}"
                class="total-count-span"
            >{{totalCountFormatted}}</span>
                </div>
            {{/if}}
        </div>
    {{/if}}

    {{#if collectionLength}}
        <div
            class="list {{#if showMoreActive}} has-show-more {{/if}} {{#if selectable}} list-selectable {{/if}}"
            data-scope="{{scope}}"
            tabindex="-1"
        >
            <table
                class="table {{#if hasColumnResize~}} column-resizable {{~/if}}"
            >
                {{#if header}}
                <thead>
                    <tr>
                        {{#if checkboxes}}
                        <th
                            style="width: {{checkboxColumnWidth}}"
                            data-name="r-checkbox"
                            class="checkbox-cell"
                        >
                            <span
                                class="select-all-container"
                            ><input type="checkbox" class="select-all form-checkbox form-checkbox-small"></span>
                            {{#unless checkAllResultDisabled}}
                            <div class="btn-group checkbox-dropdown">
                                <a
                                    class="btn btn-link btn-sm dropdown-toggle"
                                    data-toggle="dropdown"
                                    tabindex="0"
                                    role="button"
                                >
                                    <span class="caret"></span>
                                </a>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a
                                            role="button"
                                            tabindex="0"
                                            data-action="selectAllResult"
                                        >
                                            {{~null~}}
                                            <span class="item-icon far fa-square-check"></span>
                                            {{~null~}}
                                            <span class="item-text">{{translate 'Select All Results'}}</span>
                                            {{~null~}}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                            {{/unless}}
                        </th>
                        {{/if}}
                        {{#each headerDefs}}
                        <th
                            style="{{#if width}}width: {{width}};{{/if}}{{#if align}} text-align: {{align}};{{/if}}"
                            class="{{#if className~}} {{className}} {{~/if}} field-header-cell"
                            {{#if name}}data-name="{{name}}"{{/if}}
                        >
                            {{#if this.isSortable}}
                                <a
                                    role="button"
                                    tabindex="0"
                                    class="sort"
                                    data-name="{{this.name}}"
                                    title="{{translate 'Sort'}}"
                                >{{label}}</a>
                                {{#if this.isSorted}}
                                    {{#unless this.isDesc}}
                                    <span class="fas fa-chevron-down fa-sm"></span>
                                    {{else}}
                                    <span class="fas fa-chevron-up fa-sm"></span>
                                    {{/unless}}
                                {{/if}}
                            {{else}}
                                {{#if html}}
                                {{{html}}}
                                {{else}}
                                {{label}}
                                {{/if}}
                            {{/if}}

                            {{#if resizable}}
                                <div class="column-resizer {{#if resizeOnRight}} column-resizer-right {{/if}}"></div>
                            {{/if}}
                        </th>
                        {{/each}}
                    </tr>
                </thead>
                {{/if}}
                <tbody>
                {{#each rowDataList}}
                    <tr
                        data-id="{{id}}"
                        class="list-row {{#if isStarred}} starred {{~/if}}"
                    >{{{var id ../this}}}</tr>
                {{/each}}
                </tbody>
            </table>

            {{#if showMoreEnabled}}
                <div
                    class="show-more {{#unless showMoreActive}} hidden {{/unless}}"
                    data-owner-cid="{{viewObject.cid}}"
                >
                    <a
                        type="button"
                        role="button"
                        tabindex="0"
                        class="btn btn-default btn-block"
                        data-action="showMore"
                        data-owner-cid="{{viewObject.cid}}"
                        {{#if showCount}}title="{{translate 'Total'}}: {{totalCountFormatted}}"{{/if}}
                    >
                        {{#if showCount}}
                        <div class="pull-right text-muted more-count">{{moreCountFormatted}}</div>
                        {{/if}}
                        <span>{{translate 'Show more'}}</span>
                    </a>
                </div>
            {{/if}}
        </div>
    {{else}}
        {{#unless noDataDisabled}}
        <div class="no-data">{{translate 'No Data'}}</div>
        {{/unless}}
    {{/if}}
`;
