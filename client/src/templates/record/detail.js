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
    <div class="detail" id="{{id}}" data-scope="{{scope}}" tabindex="-1">
        {{#unless buttonsDisabled}}
        <div class="detail-button-container button-container record-buttons">
            <div class="sub-container clearfix">
                <div
                    class="btn-group actions-btn-group"
                    role="group"
                >{{{buttons}}}</div>
                {{#if navigateButtonsEnabled}}
                    <div class="pull-end">
                        <div class="btn-group" role="group">
                            <button
                                type="button"
                                class="btn btn-text btn-icon action {{#unless previousButtonEnabled}} disabled{{/unless}}"
                                data-action="previous"
                                title="{{translate 'Previous Entry'}}"
                                {{#unless previousButtonEnabled}}disabled="disabled"{{/unless}}
                            >
                                <span class="fas fa-chevron-left"></span>
                            </button>
                            <button
                                type="button"
                                class="btn btn-text btn-icon action {{#unless nextButtonEnabled}} disabled{{/unless}}"
                                data-action="next"
                                title="{{translate 'Next Entry'}}"
                                {{#unless nextButtonEnabled}}disabled="disabled"{{/unless}}
                            >
                                <span class="fas fa-chevron-right"></span>
                            </button>
                        </div>
                    </div>
                {{/if}}
            </div>
        </div>
        <div class="detail-button-container button-container edit-buttons hidden">
            <div class="sub-container clearfix">
                <div
                    class="btn-group actions-btn-group"
                    role="group"
                >{{{editButtons}}}</div>
                <div
                    class="btn-group pull-end"
                    role="group"
                >{{{editSideButtons}}}</div>
            </div>
        </div>
        {{/unless}}

        {{#if hasBar}}
            <div class="bar-container">{{{bar}}}</div>
        {{/if}}

        <div class="record-grid{{#if isWide}} record-grid-wide{{/if}}{{#if isSmall}} record-grid-small{{/if}}">
            <div class="left">
                {{#if hasMiddleTabs}}
                <div class="tabs middle-tabs btn-group">
                    {{#each middleTabDataList}}
                    <button
                        class="btn btn-text btn-wide{{#if isActive}} active{{/if}}{{#if hidden}} hidden{{/if}}"
                        data-tab="{{@key}}"
                    >{{label}}</button>
                    {{/each}}
                </div>
                {{/if}}
                <div class="middle">{{{middle}}}</div>
                <div class="extra">{{{extra}}}</div>
                <div class="bottom">{{{bottom}}}</div>
            </div>
            <div class="side{{#if hasMiddleTabs}} tabs-margin{{/if}}">
            {{{side}}}
            </div>
        </div>
    </div>
`;
