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
    {{~#each panelList}}
        {{#if isRightAfterDelimiter}}
            <div class="panels-show-more-delimiter">
                <a
                    role="button"
                    tabindex="0"
                    data-action="showMorePanels"
                    title="{{translate 'Show more'}}"
                >
                    <span class="fas fa-ellipsis-h fa-lg"></span>
                </a>
            </div>
        {{/if}}
        {{#if isTabsBeginning}}
        <div class="tabs btn-group">
            {{#each ../tabDataList}}
            <button
                class="btn btn-text btn-wide{{#if isActive}} active{{/if}}{{#if hidden}} hidden{{/if}}"
                data-tab="{{@key}}"
            >{{label}}</button>
            {{/each}}
        </div>
        {{/if}}
        <div
            class="panel panel-{{#if style}}{{style}}{{else}}default{{/if}} panel-{{name}} headered{{#if hidden}} hidden{{/if}}{{#if sticked}} sticked{{/if}}{{#if tabHidden}} tab-hidden{{/if}}"
            data-name="{{name}}"
            data-style="{{#if style}}{{style}}{{/if}}"
            data-tab="{{tabNumber}}"
        >
            <div class="panel-heading">
                <div class="pull-right btn-group panel-actions-container">{{{var actionsViewKey ../this}}}</div>

                <h4 class="panel-title">
                {{#unless notRefreshable}}
                <span
                    style="cursor: pointer; user-select: none;"
                    class="action"
                    title="{{translate 'clickToRefresh' category='messages'}}"
                    data-action="refresh"
                    data-panel="{{name}}"
                >
                {{/unless}}
                {{#if titleHtml}}
                    {{{titleHtml}}}
                {{else}}
                    {{title}}
                {{/if}}
                {{#unless notRefreshable}}
                </span>
                {{/unless}}
                </h4>
            </div>

            <div class="panel-body{{#if isForm}} panel-body-form{{/if}}" data-name="{{name}}">
                {{{var name ../this}}}
            </div>
        </div>
    {{/each~}}
`;
