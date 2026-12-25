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
    {{~#unless isLoading}}
    <div class="list-nested-categories">
        <div class="clearfix">
            <div class="btn-group pull-right">
                <a
                    role="button"
                    tabindex="0"
                    class="dropdown-toggle btn btn-text"
                    data-toggle="dropdown"
                >
                    <span class="fas fa-ellipsis-h"></span>
                </a>

                <ul class="dropdown-menu dropdown-menu-with-icons">
                    {{#if showCreate}}
                        <li>
                            <a
                                href="{{createLink}}"
                                class="action"
                                data-action="createCategory"
                            >
                                <span class="fas fa-folder-plus fa-sm"></span><span class="item-text">{{createCategoryLabel}}</span>
                            </a>
                        </li>
                    {{/if}}
                    {{#if showEditLink}}
                    <li>
                        <a
                            href="#{{scope}}"
                            class="action manage-categories-link"
                            data-action="manageCategories"
                        >
                            <span class="fas fa-folder-tree fa-sm"></span><span class="item-text">{{translate 'Manage Categories' scope=scope}}</span>
                        </a>
                    </li>
                    <li class="divider"></li>
                    {{/if}}

                    {{#if hasExpandedToggler}}
                        {{#if isExpanded}}
                            <li>
                                <a
                                    role="button"
                                    tabindex="0"
                                    class="category-expanded-toggle-link action"
                                    data-action="collapse"
                                ><span class="fas fa-level-up-alt fa-sm fa-flip-horizontal"></span><span class="item-text">{{translate 'Collapse'}}</span></a>
                            </li>
                        {{else}}
                            <li>
                                <a
                                    role="button"
                                    tabindex="0"
                                    class="category-expanded-toggle-link action"
                                    data-action="expand"
                                ><span class="fas fa-level-down-alt fa-sm"></span><span class="item-text">{{translate 'Expand'}}</span></a>
                            </li>
                        {{/if}}
                    {{/if}}
                    {{#unless isExpanded}}
                        <li>
                            <a
                                role="button"
                                tabindex="0"
                                class="navigation-toggle-link action"
                                data-action="toggleNavigationPanel"
                            >
                                <span class="fas fa-check check-icon pull-right {{#unless hasNavigationPanel}} hidden {{/unless}}"></span>
                                <div>
                                    <span class="fas"></span><span class="item-text">{{translate 'Navigation Panel'}}</span>
                                </div>
                            </a>
                        </li>
                    {{/unless}}
                </ul>
            </div>
            {{#if isExpandedResult}}
                <div class="input-text-block pull-right" style="user-select: none;">
                    <span class="label label-default">{{translate 'Expanded'}}</span>
                </div>
            {{/if}}
            {{#if currentId}}
            <div class="category-item category-item-move-up">
                <a
                    href="{{upperLink}}"
                    class="action folder-icon btn-text"
                    data-action="openCategory"
                    data-id="{{categoryData.upperId}}"
                    data-name="{{categoryData.upperName}}"
                    title="{{translate 'Up'}}"
                ><span class="fas fa-arrow-up text-soft transform-flip-x"></span></a>
            </div>
            {{/if}}
        </div>

        {{#if showFolders}}
            <div class="grid-auto-fill-xs">
                {{#each list}}
                    <div class="category-cell">
                        <div class="category-item" data-id="{{id}}">
                            <a
                                href="{{link}}"
                                class="action text-default"
                                data-action="openCategory"
                                data-id="{{id}}"
                                data-name="{{name}}"
                                title="{{name}}"
                            ><span class="folder-icon far fa-folder text-soft"></span> <span class="category-item-name">{{name}}</span></a>
                        </div>
                    </div>
                {{/each}}

                {{#if showMoreIsActive}}
                    <div class="category-cell">
                        <div
                            class="category-item show-more"
                            data-owner-cid="{{viewObject.cid}}"
                        >
                            <span class="category-item-name">
                                <a
                                    role="button"
                                    tabindex="0"
                                    class="action"
                                    data-action="showMore"
                                    data-owner-cid="{{viewObject.cid}}"
                                    title="{{translate 'Show more'}}"
                                >...</a>
                        </span>
                        </div>
                    </div>
                {{/if}}
            </div>
        {{/if}}

    </div>
    {{/unless~}}
`;
