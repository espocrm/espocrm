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
    {{#unless noEdit}}
    <div class="pull-right right-container">
    {{{right}}}
    </div>
    {{/unless}}

    <div class="stream-head-container">
        <div class="avatar-container">
            {{{avatar}}}
        </div>
        <div class="stream-head-text-container">
            {{#if iconHtml}}{{{iconHtml}}}{{/if}}<span class="message">{{{message}}}</span>
        </div>
    </div>

    {{#if statusText}}
        <div class="stream-post-container">
            <span class="label label-state label-{{statusStyle}}">{{statusText}}</span>
        </div>
    {{/if}}

    {{#if fieldDataList.length}}
        <div class="stream-details-container">
            <a
                role="button"
                tabindex="0"
                data-action="expandDetails"
                class="text-muted no-underline"
            ><span class="fas fa-chevron-down text-soft" data-role="icon"></span>
                <span style="user-select: none"> </span>
                <span class="fields small">{{fieldsString}}</span>
            </a>
        </div>
    {{/if}}

    <div class="hidden details stream-details-container">
        <table class="table audited-summary-table">
            <tbody>
            {{#each fieldDataList}}
                <tr class="row" data-name="{{field}}">
                    <td style="width: 30%">
                        <span class="">{{label}}</span>
                    </td>
                    <td style="width: 30%" class="cell-was">
                        {{#unless noValues}}
                            {{{var was ../this}}}
                        {{/unless}}
                    </td>
                    <td style="width: 10%; text-align: center;">
                        {{#unless noValues}}
                            <span class="text-muted small fas fa-arrow-right"></span>
                        {{/unless}}
                    </td>
                    <td style="width: 30%" class="cell-became">
                        {{#unless noValues}}
                            {{{var became ../this}}}
                        {{/unless}}
                    </td>
                </tr>
            {{/each}}
            </tbody>
        </table>
    </div>

    <div class="stream-date-container">
        <a class="small" href="#Note/view/{{model.id}}">{{{createdAt}}}</a>
    </div>
`;
