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
    {{#if emailAddressData}}
        {{#each emailAddressData}}
            <div>
                {{~#if invalid~}}
                    <span
                        class="fas fa-exclamation-circle fa-sm text-muted"
                        title="{{translate 'Invalid' scope='EmailAddress'}}"
                    ></span>
                    {{~null~}}<span style="user-select: none">&nbsp;</span>{{~null~}}
                {{/if~}}
                {{~#unless invalid}}
                {{~#unless erased}}
                <a
                    role="button"
                    tabindex="0"
                    data-email-address="{{emailAddress}}"
                    data-action="mailTo"
                    class="selectable"
                >
                {{~/unless~}}
                {{~/unless~}}
                <span
                    class="{{#if optOut}} text-strikethrough {{/if}}"
                >{{emailAddress}}</span>
                {{#unless invalid}}
                {{#unless erased}}
                </a>
                {{/unless}}
                {{/unless}}
            </div>
        {{/each}}
    {{else}}
        {{#if value}}
        <a
            role="button"
            tabindex="0"
            data-email-address="{{value}}"
            data-action="mailTo"
            class="selectable"
        >{{value}}</a>
        {{else}}
            {{#if valueIsSet}}<span class="none-value">{{translate 'None'}}</span>{{else}}
            <span class="loading-value"></span>{{/if}}
        {{/if}}
    {{/if}}
`;
