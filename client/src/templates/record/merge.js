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
    <div class="merge">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th style="width: 20%"></th>
                    {{#each dataList}}
                    <th style="vertical-align: middle; width: 5%">
                        <input
                            type="radio"
                            name="check-all"
                            value="{{id}}"
                            data-id="{{id}}"
                            class="pull-right form-radio"
                        >
                    </th>
                    <th style="width: {{../width}}%">
                        <a
                            href="#{{../scope}}/view/{{id}}"
                            target="_BLANK"
                            class="text-large"
                        >{{name}}</a>
                    </th>
                    {{/each}}
                </tr>
            </thead>
            <tbody>
                {{#if hasCreatedAt}}
                <tr>
                    <td style="text-align: right">
                        {{translate 'createdAt' scope=scope category='fields'}}
                    </td>
                    {{#each dataList}}
                    <td></td>
                    <td data-id="{{id}}">
                        <div class="field" data-name="createdAt">
                            {{{var createdAtViewName ../this}}}
                        </div>
                    </td>
                    {{/each}}
                </tr>
                {{/if}}
                {{#each rows}}
                <tr>
                    <td style="text-align: right">
                        {{translate name scope=../scope category='fields'}}
                    </td>
                    {{#each columns}}
                    <td>
                        {{#unless isReadOnly}}
                        <input
                            type="radio"
                            name="{{../name}}"
                            value="{{id}}"
                            data-id="{{id}}"
                            class="pull-right field-radio form-radio"
                        >
                        {{/unless}}
                    </td>
                    <td data-id="{{id}}">
                        <div class="field" data-name="{{../name}}">
                            {{{var fieldVariable ../../this}}}
                        </div>
                    </td>
                    {{/each}}
                </tr>
                {{/each}}
            </tbody>
        </table>
        <div class="button-container">
            <div class="btn-group">
                <button
                    class="btn btn-danger btn-xs-wide"
                    data-action="merge"
                >{{translate 'Merge'}}</button>
                <button
                    class="btn btn-default btn-xs-wide"
                    data-action="cancel"
                >{{translate 'Cancel'}}</button>
            </div>
        </div>
    </div>
`;
