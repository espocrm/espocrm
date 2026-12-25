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
    <div class="formula-edit-container clearfix">
        <div>
            <div id="{{containerId}}">{{value}}</div>
        </div>
        {{#if hasSide}}
        <div>
            <div class="button-container">
                <div class="btn-group pull-right">
                    {{#if hasCheckSyntax}}
                    <button
                        type="button"
                        class="btn btn-text btn-sm btn-icon"
                        data-action="checkSyntax"
                        title="{{translate 'Check Syntax' scope='Formula'}}"
                    ><span class="far fa-circle"></span></button>
                    {{/if}}
                    {{#if hasInsert}}
                    <button
                        type="button"
                        class="btn btn-text btn-sm dropdown-toggle btn-icon"
                        data-toggle="dropdown"
                    ><span class="fas fa-plus"></span></button>
                    <ul class="dropdown-menu pull-right">
                        {{#if targetEntityType}}
                        <li><a role="button" tabindex="0" data-action="addAttribute">{{translate 'Attribute'}}</a></li>
                        {{/if}}
                        <li><a role="button" tabindex="0" data-action="addFunction">{{translate 'Function'}}</a></li>
                    </ul>
                    {{/if}}
                </div>
            </div>
        </div>
        {{/if}}
    </div>
`;
