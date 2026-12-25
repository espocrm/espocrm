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
    <div>
    {{#each emailAddressData}}
        <div class="input-group email-address-block {{#if ../onlyPrimary}} only-primary {{/if}}">
            <input
                type="email"
                class="form-control email-address{{#if optOut}} text-strikethrough{{/if}}{{#if invalid}} text-danger{{/if}}"
                value="{{emailAddress}}" autocomplete="espo-{{../name}}"
                maxlength={{../itemMaxLength}}
                spellcheck="false"
            >
            {{#unless ../onlyPrimary}}
            <span class="input-group-btn">
                <button
                    class="btn btn-default btn-icon email-property{{#if primary}} active{{/if}} hidden"
                    type="button"
                    data-action="switchEmailProperty"
                    data-property-type="primary"
                    data-toggle="tooltip"
                    data-placement="top"
                    title="{{translate 'Primary' scope='EmailAddress'}}"
                >
                    <span class="fas fa-star fa-sm{{#unless primary}} text-muted{{/unless}}"></span>
                </button>
                <button
                    class="btn btn-default btn-icon email-property{{#if optOut}} active{{/if}}"
                    type="button"
                    data-action="switchEmailProperty"
                    data-property-type="optOut"
                    data-toggle="tooltip"
                    data-placement="top"
                    title="{{translate 'Opted Out' scope='EmailAddress'}}"
                >
                    <span class="fas fa-ban{{#unless optOut}} text-muted{{/unless}}"></span>
                </button>
                <button
                    class="btn btn-default btn-icon radius-right email-property{{#if invalid}} active{{/if}}"
                    type="button"
                    data-action="switchEmailProperty"
                    data-property-type="invalid"
                    data-toggle="tooltip"
                    data-placement="top"
                    title="{{translate 'Invalid' scope='EmailAddress'}}"
                >
                    <span class="fas fa-exclamation-circle{{#unless invalid}} text-muted{{/unless}}"></span>
                </button>
                <button
                    class="btn btn-link btn-icon hidden"
                    type="button"
                    tabindex="-1"
                    data-action="removeEmailAddress"
                    data-toggle="tooltip"
                    data-placement="top"
                    title="{{translate 'Remove'}}"
                >
                    <span class="fas fa-times"></span>
                </button>
            </span>
            {{/unless}}
        </div>
    {{/each}}
    </div>

    {{#unless onlyPrimary}}
        <button
            class="btn btn-default btn-icon"
            type="button"
            data-action="addEmailAddress"
        ><span class="fas fa-plus"></span></button>
    {{/unless}}
`;
