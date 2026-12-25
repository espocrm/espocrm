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
    <select class="form-control search-type input-sm">
        {{options searchTypeList searchType field='dateSearchRanges'}}
    </select>
    <div class="input-group primary">
        <input
            class="main-element form-control input-sm numeric-text"
            type="text"
            data-name="{{name}}"
            value="{{dateValue}}"
            autocomplete="espo-{{name}}"
        >
        <span class="input-group-btn">
            <button
                type="button"
                class="btn btn-default btn-icon btn-sm date-picker-btn"
                tabindex="-1"
            ><i class="far fa-calendar"></i></button>
        </span>
    </div>
    <div class="input-group input-daterange{{#ifNotEqual searchType 'between'}} hidden{{/ifNotEqual}} additional">
        <input
            class="main-element form-control input-sm filter-from numeric-text"
            type="text"
            value="{{dateValue}}"
            autocomplete="espo-{{name}}"
        >
        <div class="input-group-addon input-sm"> – </div>
        <input
            class="main-element form-control input-sm filter-to numeric-text"
            type="text"
            value="{{dateValueTo}}"
            autocomplete="espo-{{name}}"
        >
    </div>
    <div class="hidden additional-number">
        <input
            class="main-element form-control input-sm number numeric-text"
            type="number"
            value="{{number}}"
            placeholder ="{{translate 'Number'}}"
            autocomplete="espo-{{name}}"
        >
    </div>
`;
