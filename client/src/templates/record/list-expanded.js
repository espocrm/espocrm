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
    {{~#if collection.models.length}}
        {{#if hasStickyBar}}
            <div class="list-sticky-bar sticked-bar hidden">
                {{#if hasPagination}}
                    {{{paginationSticky}}}
                {{/if}}
            </div>
        {{/if}}

        {{#if topBar}}
            <div class="list-buttons-container clearfix">
                {{#if checkboxes}}{{#if massActionDataList}}
                    <div class="btn-group actions">
                        <button
                            type="button"
                            class="btn btn-default dropdown-toggle actions-button"
                            data-toggle="dropdown"
                            disabled
                        >{{translate 'Actions'}} <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            {{#each massActionDataList}}
                                <li {{#if hidden}}class="hidden"{{/if}}>
                                    <a
                                        role="button"
                                        tabindex="0"
                                        data-action="{{name}}"
                                        class="mass-action"
                                    >{{translate name category="massActions" scope=../scope}}</a>
                                </li>
                            {{/each}}
                        </ul>
                    </div>
                {{/if}}{{/if}}

                {{#each buttonList}}
                    {{button
                        name
                        scope=../scope
                        label=label
                        style=style
                        class='list-action-item'
                    }}
                {{/each}}

                {{#if hasPagination}}
                    {{{pagination}}}
                {{/if}}
            </div>
        {{/if}}

        <div class="list list-expanded">
            <ul class="list-group">
            {{#each rowDataList}}
                <li
                    data-id="{{id}}"
                    class="list-group-item list-row {{#if isStarred}} starred {{~/if}}"
                >{{{var id ../this}}}</li>
            {{/each}}
            </ul>

            {{#if showMoreEnabled}}
            {{#if showMoreActive}}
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
            {{/if}}
        </div>
    {{else}}
        {{#unless noDataDisabled}}
            <div class="no-data">{{translate 'No Data'}}</div>
        {{/unless}}
    {{/if~}}
`;
