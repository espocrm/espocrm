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
        {{options searchTypeList searchType field='searchRanges'}}
    </select>

    <div class="link-group-container hidden">

        <div class="link-container list-group"></div>

        <div class="input-group add-team">
            <input
                class="main-element form-control input-sm"
                type="text"
                value=""
                autocomplete="espo-{{name}}"
                placeholder="{{translate 'Select'}}"
                spellcheck="false"
            >
            <span class="input-group-btn">
                <button
                    data-action="selectLink"
                    class="btn btn-default btn-icon btn-sm"
                    type="button"
                    title="{{translate 'Select'}}"
                ><span class="fas fa-angle-up"></span></button>
            </span>
        </div>

        <input type="hidden" data-name="{{name}}Ids" value="{{searchParams.value}}" class="ids">
    </div>
`;
