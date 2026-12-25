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
    <textarea
        class="form-control auto-height"
        data-name="{{name}}Street"
        rows="1" placeholder="{{translate 'Street'}}"
        autocomplete="espo-street"
        maxlength="{{streetMaxLength}}"
        style="resize: none;"
    >{{streetValue}}</textarea>
    <div class="row">
        <div class="col-sm-6 col-xs-6">
            <input
                type="text"
                class="form-control"
                data-name="{{name}}PostalCode"
                value="{{postalCodeValue}}"
                placeholder="{{translate 'PostalCode'}}"
                autocomplete="espo-postalCode"
                maxlength="{{postalCodeMaxLength}}"
                spellcheck="false"
            >
        </div>
        <div class="col-sm-6 col-xs-6">
            <input
                type="text"
                class="form-control"
                data-name="{{name}}City"
                value="{{cityValue}}"
                placeholder="{{translate 'City'}}"
                autocomplete="espo-city"
                maxlength="{{cityMaxLength}}"
            >
        </div>
    </div>
    <div class="row">
        <div class="col-sm-6 col-xs-6">
            <input
                type="text"
                class="form-control"
                data-name="{{name}}State"
                value="{{stateValue}}"
                placeholder="{{translate 'State'}}"
                autocomplete="espo-state"
                maxlength="{{stateMaxLength}}"
            >
        </div>
        <div class="col-sm-6 col-xs-6">
            <input
                type="text"
                class="form-control"
                data-name="{{name}}Country"
                value="{{countryValue}}"
                placeholder="{{translate 'Country'}}"
                autocomplete="espo-country"
                maxlength="{{countryMaxLength}}"
            >
        </div>
    </div>
`;
