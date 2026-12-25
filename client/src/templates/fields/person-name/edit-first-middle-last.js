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
    <div class="row">
        <div class="col-sm-3 col-xs-3">
            <select data-name="salutation{{ucName}}" class="form-control">
                {{options salutationOptions salutationValue field=salutationField scope=scope}}
            </select>
        </div>
        <div class="col-sm-5 col-xs-5">
            <input
                type="text"
                class="form-control"
                data-name="first{{ucName}}"
                value="{{firstValue}}"
                placeholder="{{translate 'First Name'}}"
                {{#if firstMaxLength}}maxlength="{{firstMaxLength}}"{{/if}}
                autocomplete="espo-first{{ucName}}"
            >
        </div>
        <div class="col-sm-4 col-xs-4">
            <input
                type="text"
                class="form-control"
                data-name="middle{{ucName}}"
                value="{{middleValue}}"
                placeholder="{{translate 'Middle Name'}}"
                {{#if middleMaxLength}}maxlength="{{middleMaxLength}}"{{/if}}
                autocomplete="espo-middle{{ucName}}"
            >
        </div>
        <div class="col-sm-12 col-xs-12">
            <input
                type="text"
                class="form-control"
                data-name="last{{ucName}}"
                value="{{lastValue}}"
                placeholder="{{translate 'Last Name'}}"
                {{#if lastMaxLength}}maxlength="{{lastMaxLength}}"{{/if}}
                autocomplete="espo-last{{ucName}}"
            >
        </div>
    </div>
`;
