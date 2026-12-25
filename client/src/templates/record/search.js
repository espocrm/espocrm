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
    <div class="row search-row">
        <div class="form-group {{#if isWide}} col-lg-7 {{/if}} col-md-10 col-sm-10">
            <div class="input-group">
                <div class="input-group-btn left-dropdown{{#unless leftDropdown}} hidden{{/unless}}">
                    <button
                        type="button"
                        class="btn btn-default dropdown-toggle filters-button"
                        title="{{translate 'Filter'}}"
                        data-toggle="dropdown"
                        tabindex="0"
                    >
                        <span class="filters-label"></span>
                        <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu pull-left filter-menu">
                        {{#unless primaryFiltersDisabled}}
                            <li>
                                <a
                                    class="preset"
                                    tabindex="0"
                                    role="button"
                                    data-name=""
                                    data-action="selectPreset"
                                ><div class="item-text">{{translate 'all' category='presetFilters' scope=entityType}}</div></a>
                            </li>
                            {{#each presetFilterList}}
                            <li
                                {{#if isUsers}} class="has-sub-dropdown" {{/if}}
                            >
                                <a
                                    class="preset"
                                    tabindex="0"
                                    role="button"
                                    data-name="{{name}}"
                                    data-action="selectPreset"
                                >
                                    <div class="item-text {{#if style}} text-{{style}} {{/if}}">
                                    {{~#if label}}{{label}}{{else}}{{translate name category='presetFilters' scope=../entityType}}{{/if~}}
                                    </div>
                                </a>
                                {{#if isUsers}}
                                    <div class="sub-dropdown">
                                        <a
                                            class="sub-dropdown-toggle"
                                            tabindex="0"
                                            role="button"
                                            data-action="togglePresetSubDropdown"
                                        ><span class="fas fa-caret-right fa-sm"></span></a>
                                        <template>
                                            <ul class="dropdown-menu">
                                                <li class="dropdown-header">{{translate 'Filter'}}</li>
                                                <li>
                                                    <a
                                                        tabindex="0"
                                                        role="button"
                                                        data-action="unpackPreset"
                                                        data-id="{{id}}"
                                                    >
                                                        {{~null~}}
                                                        <span class="item-icon far fa-object-ungroup fa-sm"></span>
                                                        {{~null~}}
                                                        <span class="item-text">{{translate 'Unpack'}}</span>
                                                        {{~null~}}
                                                    </a>
                                                </li>
                                                <li>
                                                    <a
                                                        tabindex="0"
                                                        role="button"
                                                        data-action="renamePreset"
                                                        data-id="{{id}}"
                                                    >
                                                        {{~null~}}
                                                        <span class="item-icon fas fa-pencil fa-sm"></span>
                                                        {{~null~}}
                                                        <span class="item-text">{{translate 'Rename'}}</span>
                                                        {{~null~}}
                                                    </a>
                                                </li>
                                                <li>
                                                    <a
                                                        tabindex="0"
                                                        role="button"
                                                        data-action="removePreset"
                                                        data-id="{{id}}"
                                                    >
                                                        {{~null~}}
                                                        <span class="item-icon fas fa-times"></span>
                                                        {{~null~}}
                                                        <span class="item-text">{{translate 'Remove'}}</span>
                                                        {{~null~}}
                                                    </a>
                                                </li>
                                                {{#if isMovable}}
                                                <li class="divider"></li>
                                                {{/if}}
                                                {{#if canMoveUp}}
                                                <li>
                                                    <a
                                                        tabindex="0"
                                                        role="button"
                                                        data-action="movePresetUp"
                                                        data-id="{{id}}"
                                                    >
                                                        {{~null~}}
                                                        <span class="item-icon fas fa-arrow-up fa-sm"></span>
                                                        {{~null~}}
                                                        <span class="item-text">{{translate 'Move Up'}}</span>
                                                        {{~null~}}
                                                    </a>
                                                </li>
                                                {{/if}}
                                                {{#if canMoveDown}}
                                                <li>
                                                    <a
                                                        tabindex="0"
                                                        role="button"
                                                        data-action="movePresetDown"
                                                        data-id="{{id}}"
                                                    >
                                                        {{~null~}}
                                                        <span class="item-icon fas fa-arrow-down fa-sm"></span>
                                                        {{~null~}}
                                                        <span class="item-text">{{translate 'Move Down'}}</span>
                                                        {{~null~}}
                                                    </a>
                                                </li>
                                                {{/if}}
                                            </ul>
                                        </template>
                                    </div>
                                {{/if}}
                            </li>
                            {{/each}}
                            <li class="divider preset-control hidden"></li>

                            <li class="preset-control save-preset hidden">
                                <a tabindex="0" role="button" data-action="savePreset">
                                    {{~null~}}
                                    <span class="item-icon far fa-floppy-disk"></span>
                                    {{~null~}}
                                    <span class="item-text">{{translate 'Save Filter'}}</span>
                                    {{~null~}}
                                </a>
                            </li>

                            {{#if boolFilterList.length}}
                                <li class="divider"></li>
                            {{/if}}
                        {{/unless}}

                        {{#each boolFilterList}}
                            <li class="checkbox">
                                <label>
                                    {{~null~}}
                                    <input
                                        type="checkbox"
                                        data-role="boolFilterCheckbox"
                                        data-name="{{./this}}"
                                        class="form-checkbox form-checkbox-small"
                                        {{#ifPropEquals ../bool this true}}checked{{/ifPropEquals}}
                                    ><span class="checkbox-text">{{translate this scope=../entityType category='boolFilters'}}</span>
                                    {{~null~}}
                                </label></li>
                        {{/each}}
                    </ul>
                </div>
                <input
                    type="search"
                    class="form-control text-filter"
                    data-name="textFilter"
                    value="{{textFilter}}"
                    tabindex="0"
                    autocomplete="espo-text-search"
                    spellcheck="false"
                    {{#if textFilterDisabled}}disabled="disabled"{{/if}}
                >
                <div class="input-group-btn">
                    <button
                        type="button"
                        class="btn btn-default search btn-icon btn-icon-x-wide"
                        data-action="search"
                        tabindex="0"
                        title="{{translate 'Search'}}"
                    >
                        <span class="fas fa-search"></span>
                    </button>
                </div>
                <div class="input-group-btn">
                    <button
                        type="button"
                        class="btn btn-text btn-icon btn-icon-wide dropdown-toggle add-filter-button"
                        data-toggle="dropdown"
                        tabindex="0"
                    >
                        <span class="fas fa-ellipsis-v"></span>
                    </button>
                    <button
                        type="button"
                        class="btn btn-text btn-icon btn-icon-wide"
                        data-action="reset"
                        title="{{translate 'Reset'}}"
                        tabindex="0"
                        style="visibility: hidden;"
                    >
                        <span class="fas fa-times"></span>
                    </button>
                    <ul class="dropdown-menu pull-right filter-list">
                        <li class="dropdown-header">{{translate 'Add Field'}}</li>
                        {{#if hasFieldQuickSearch}}
                        <li class="quick-search-list-item">
                            <input class="form-control field-filter-quick-search-input">
                        </li>
                        {{/if}}
                        {{#each filterFieldDataList}}
                            <li
                                data-name="{{name}}"
                                class="filter-item {{#if checked}} hidden{{/if}}"
                            ><a
                                role="button"
                                tabindex="0"
                                class="add-filter"
                                data-action="addFilter"
                                data-name="{{name}}"
                            >{{label}}</a></li>
                        {{/each}}
                    </ul>
                </div>
            </div>
        </div>
        <div class="form-group{{#if isWide}} col-lg-5{{/if}} col-md-2 col-sm-2">
            {{~#if hasViewModeSwitcher}}
            <div class="btn-group view-mode-switcher-buttons-group">
                {{#each viewModeDataList}}
                <button
                    type="button"
                    data-name="{{name}}"
                    data-action="switchViewMode"
                    class="btn btn-icon btn-text{{#ifEqual name ../viewMode}} active{{/ifEqual}}"
                    tabindex="0"
                    title="{{title}}"
                ><span class="{{iconClass}}"></span></button>
                {{/each}}
            </div>
            {{/if~}}
        </div>
    </div>

    <div class="bool-filters">{{{boolFilters}}}</div>

    <div class="advanced-filters hidden grid-auto-fill-sm">
    {{#each filterDataList}}
        <div class="filter filter-{{name}}" data-name="{{name}}">
            {{{var key ../this}}}
        </div>
    {{/each}}
    </div>

    <div class="advanced-filters-apply-container{{#unless toShowApplyFiltersButton}} hidden{{/unless}}">
        <a role="button" tabindex="0" class="btn btn-default btn-sm" data-action="applyFilters">
            <span class="fas fa-search fa-sm"></span>
            <span class="text-apply{{#if toShowResetFiltersText}} hidden{{/if}}">{{translate 'Apply'}}</span>
            <span class="text-reset{{#unless toShowResetFiltersText}} hidden{{/unless}}">{{translate 'Reset'}}</span>
        </a>
    </div>
`;
