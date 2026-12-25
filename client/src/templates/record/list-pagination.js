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
    <div class="btn-group pagination clearfix">
        <div class="btn-group">
            <a
                class="pagination-btn-middle btn btn-text dropdown-toggle"
                role="button"
                tabindex="0"
                data-toggle="dropdown"
                {{#unless noTotal}}title="{{translate 'Total'}}: {{total}}"{{/unless}}
            >{{#unless noData}}{{from}}–{{/unless}}{{to}}{{#unless noTotal}} / {{total}}{{/unless}}</a>
            <ul class="dropdown-menu pull-right">
                <li>
                    <a
                        role="button"
                        tabindex="0"
                        data-page="first"
                        class="{{#unless previous}}disabled{{/unless}}"
                    >{{translate 'First Page'}}</a>
                </li>
                <li>
                    <a
                        role="button"
                        tabindex="0"
                        data-page="last"
                        class="{{#unless last}}disabled{{/unless}}"
                    >{{translate 'Last Page'}}{{#if hasLastPageNumber}} · {{lastPageNumber}}{{/if}}</a>
                </li>
                {{#if hasGoToPage}}
                    <li class="divider"></li>
                    <li>
                        <div class="input-group page-input-group">
                            <span class="input-group-addon">{{translate 'Page'}}</span>
                            <input
                                class="form-control page-input"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                value="{{currentPageNumber}}"
                            >
                        </div>
                    </li>
                {{/if}}
            </ul>
        </div>
        <a
            class="pagination-btn btn btn-text btn-icon{{#unless previous}} disabled{{/unless}}"
            role="button"
            tabindex="0"
            data-page="previous"
            title="{{translate 'Previous Page'}}"
        ><span class="fas fa-chevron-left"></span></a>
        <a
            class="pagination-btn btn btn-text btn-icon{{#unless next}} disabled{{/unless}}"
            role="button"
            tabindex="0"
            data-page="next"
            title="{{translate 'Next Page'}}"
        ><span class="fas fa-chevron-right"></span></a>
    </div>
`;
