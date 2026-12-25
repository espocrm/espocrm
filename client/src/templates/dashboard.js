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
    <div class="page-header dashboard-header">
        <div class="row">
            <div class="col-sm-4">
                {{#if displayTitle}}
                <h3>{{translate 'Dashboard' category='scopeNames'}}</h3>
                {{/if}}
            </div>
            <div class="col-sm-8 clearfix">
                {{#unless layoutReadOnly}}
                <div class="btn-group pull-right dashboard-buttons">
                    <button
                        class="btn btn-text btn-icon dropdown-toggle"
                        data-toggle="dropdown"
                    ><span class="fas fa-ellipsis-h"></span></button>
                    <ul class="dropdown-menu pull-right">
                        <li>
                            <a role="button" tabindex="0" data-action="editTabs">
                                {{~null~}}
                                <span class="item-icon fas fa-pencil-alt fa-sm"></span>
                                <span class="item-text">{{translate 'Edit Dashboard'}}</span>
                                {{~null~}}
                            </a>
                        </li>
                        {{#if hasAdd}}
                        <li>
                            <a role="button" tabindex="0" data-action="addDashlet">
                                {{~null~}}
                                <span class="item-icon far fa-square-plus"></span>
                                <span class="item-text">{{translate 'Add Dashlet'}}</span>
                                {{~null~}}
                            </a>
                        </li>
                        {{/if}}
                    </ul>
                </div>
                {{/unless}}
                {{#ifNotEqual dashboardLayout.length 1}}
                <div class="btn-group pull-right dashboard-tabs">
                    {{#each dashboardLayout}}
                        <button
                            class="btn btn-text{{#ifEqual @index ../currentTab}} active{{/ifEqual}}"
                            data-action="selectTab"
                            data-tab="{{@index}}"
                        >{{name}}</button>
                    {{/each}}
                </div>
                {{/ifNotEqual}}
            </div>
        </div>
    </div>
    <div class="dashlets grid-stack grid-stack-12">{{{dashlets}}}</div>
`;
